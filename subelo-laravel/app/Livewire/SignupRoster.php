<?php

namespace App\Livewire;

use App\Actions\Signups\SignUpForPost;
use App\Models\Post;
use App\Models\PostSignup;
use App\Models\User;
use App\Support\Calendario;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

// «Convocatoria» de un post «Faltan jugadores»: las plazas con el avatar de quien se apunta, el
// botón «¡Me apunto!» / «Me bajo» y, si tiene fecha, cuándo y dónde se juega. Llega con los
// apuntados cargados desde PostController (una consulta, solo en estos posts): al montarse no
// consulta nada. Guarda datos sueltos, no modelos.
class SignupRoster extends Component
{
    use AuthorizesRequests;

    #[Locked]
    public int $postId;

    #[Locked]
    public int $authorId;

    #[Locked]
    public int $slots;

    // Cuándo y dónde (convocatoria con calendario); vacíos en las convocatorias antiguas
    #[Locked]
    public string $title = '';

    #[Locked]
    public ?string $matchAt = null;

    #[Locked]
    public ?string $location = null;

    /** @var list<array{id: int, username: string, photo: ?string}> */
    #[Locked]
    public array $players = [];

    public function mount(Post $post): void
    {
        $this->postId = $post->post_id;
        $this->authorId = $post->user_id;
        $this->datosDelPartido($post);
        $this->players = self::jugadores($post->signups);
    }

    public function join(SignUpForPost $signups)
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        $post = Post::findOrFail($this->postId);

        // Partido ya jugado: mensaje claro en vez de un 403 (la policy y la acción también lo rechazan)
        if ($post->isPlayed()) {
            $this->refrescar($post);
            $this->dispatch('signup-changed', joined: false, rejected: true, full: false, played: true);

            return;
        }

        // Sin sanción, nunca el autor y solo si el post sigue admitiendo apuntarse (PostSignupPolicy)
        $this->authorize('create', [PostSignup::class, $post]);

        $resultado = $signups->join($post, Auth::user());
        $this->refrescar($post);

        $this->dispatch('signup-changed',
            joined: $resultado['joined'],
            rejected: $resultado['rejected'],
            full: $resultado['full'],
            played: $resultado['played'],
        );
    }

    public function leave(SignUpForPost $signups)
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        $post = Post::findOrFail($this->postId);

        // Bajarse siempre se puede, también con el partido ya jugado (PostSignupPolicy::delete)
        $this->authorize('delete', [PostSignup::class, $post]);

        $resultado = $signups->leave($post, Auth::user());
        $this->refrescar($post);

        $this->dispatch('signup-changed', joined: false, rejected: false, full: $resultado['full'], played: false);
    }

    // Tras apuntarse o bajarse: plazas, fecha y apuntados recién leídos (incluye lo que otros hayan hecho)
    private function refrescar(Post $post): void
    {
        $this->datosDelPartido($post);
        $this->players = self::jugadores($post->signups()->with('user')->orderBy('id')->get());
    }

    private function datosDelPartido(Post $post): void
    {
        $this->title = $post->title;
        $this->slots = (int) $post->slots;
        $this->matchAt = $post->match_at?->format('Y-m-d H:i:s');
        $this->location = $post->location;
    }

    /**
     * @param  Collection<int, PostSignup>  $signups
     * @return list<array{id: int, username: string, photo: ?string}>
     */
    private static function jugadores(Collection $signups): array
    {
        return $signups
            ->filter(fn (PostSignup $signup) => $signup->user !== null)
            ->map(fn (PostSignup $signup) => [
                'id' => $signup->user->id,
                'username' => $signup->user->username,
                'photo' => $signup->user->profile_photo_path,
            ])
            ->values()
            ->all();
    }

    public function render()
    {
        // Usuarios en memoria (sin consultar) para <x-avatar>, que necesita el modelo
        $jugadores = collect($this->players)->map(fn (array $jugador) => (new User)->forceFill([
            'id' => $jugador['id'],
            'username' => $jugador['username'],
            'profile_photo_path' => $jugador['photo'],
        ]));

        $count = $jugadores->count();
        $partido = $this->matchAt ? CarbonImmutable::parse($this->matchAt, config('app.timezone')) : null;
        $played = $partido?->isPast() ?? false;

        // Para la policy y el enlace de Google Calendar sin consultar: el post en memoria
        $postMemoria = (new Post)->forceFill([
            'post_id' => $this->postId,
            'user_id' => $this->authorId,
            'title' => $this->title,
            'kind' => Post::KIND_SIGNUPS,
            'slots' => $this->slots,
            'match_at' => $partido,
            'location' => $this->location,
        ]);

        return view('livewire.signup-roster', [
            'jugadores' => $jugadores,
            'count' => $count,
            'full' => $count >= $this->slots,
            'joined' => Auth::check() && $jugadores->contains('id', Auth::id()),
            'isAuthor' => Auth::id() === $this->authorId,
            'partido' => $partido,
            'played' => $played,
            'googleCalendarUrl' => ($partido && ! $played) ? Calendario::enlaceGoogle($postMemoria) : null,
            'post' => $postMemoria,
        ]);
    }
}
