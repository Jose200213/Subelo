<?php

namespace App\Livewire;

use App\Actions\Messages\BlockUser;
use App\Actions\Messages\DeleteMessage;
use App\Actions\Messages\MarkConversationRead;
use App\Actions\Messages\SendMessage;
use App\Actions\Messages\UnblockUser;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Post;
use App\Models\User;
use App\Models\UserBlock;
use App\Support\Mensajes;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

// Conversación abierta: reautoriza en el servidor en CADA acción y en cada sondeo (404 a ajenos).
// Texto plano (sin Markdown), contexto «Sobre: título del post», borrado propio y sondeo cada 5 s visible.
class ConversationView extends Component
{
    public const LIMITE_INICIAL = 60;

    public const PASO_CARGA = 40;

    #[Locked]
    public int $conversationId;

    #[Locked]
    public ?int $contextPostId = null;

    #[Locked]
    public int $limite = self::LIMITE_INICIAL;

    public string $body = '';

    public int $messageCount = 0;

    // Cache solo en memoria para esta petición HTTP/Livewire (cada petición nueva reautoriza en BD)
    private ?Conversation $convEnPeticion = null;

    public function mount(int $conversationId, ?int $contextPostId = null): void
    {
        $this->conversationId = $conversationId;
        $conversation = $this->cargarYAutorizar();

        if ($contextPostId !== null && $conversation->isDirect()) {
            $existe = Post::where('post_id', $contextPostId)->exists();
            $this->contextPostId = $existe ? $contextPostId : null;
        }
    }

    public function send(SendMessage $accion): void
    {
        $conversation = $this->cargarYAutorizar();
        $viewer = Auth::user();

        if (! Gate::forUser($viewer)->allows('send', $conversation)) {
            $this->addError('body', $this->motivoBloqueo($viewer, $conversation) ?? 'No puedes enviar mensajes en esta conversación.');

            return;
        }

        $contextPost = ($this->contextPostId !== null && $conversation->isDirect())
            ? Post::find($this->contextPostId)
            : null;

        $accion->handle($viewer, $conversation, $this->body, $contextPost);

        $this->resetErrorBag('body');
        $this->body = '';
        $this->contextPostId = null;

        $this->dispatch('message-sent');
        $this->dispatch('messages-read');
    }

    public function deleteMessage(int $messageId, DeleteMessage $accion): void
    {
        $conversation = $this->cargarYAutorizar();

        $message = Message::where('conversation_id', $conversation->id)
            ->findOrFail($messageId);
        $message->setRelation('conversation', $conversation);

        $accion->handle(Auth::user(), $message);
        $this->dispatch('message-sent');
    }

    public function dismissContext(): void
    {
        $this->cargarYAutorizar();
        $this->contextPostId = null;
    }

    public function cargarAnteriores(): void
    {
        $this->cargarYAutorizar();
        $this->limite += self::PASO_CARGA;
    }

    public function toggleBlock(BlockUser $bloquear, UnblockUser $desbloquear): void
    {
        $conversation = $this->cargarYAutorizar();

        if (! $conversation->isDirect()) {
            abort(404);
        }

        $viewer = Auth::user();
        $other = $conversation->otherParticipant($viewer);

        if ($other === null || $other->isBanned()) {
            return;
        }

        if (UserBlock::hasBlocked((int) $viewer->id, (int) $other->id)) {
            $desbloquear->handle($viewer, $other);
        } else {
            $bloquear->handle($viewer, $other);
        }
    }

    public function render()
    {
        $conversation = $this->cargarYAutorizar();
        $viewer = Auth::user();

        // Al abrir o al recibir mensajes con la conversación abierta, queda marcada como leída
        // (ya se autorizó arriba en cargarYAutorizar() en esta misma petición)
        app(MarkConversationRead::class)->handle($viewer, $conversation, autorizar: false);

        $other = $conversation->isDirect() ? $conversation->otherParticipant($viewer) : null;
        $signupPost = $conversation->isSignup() ? $conversation->post()->first(['post_id', 'title', 'user_id', 'match_at', 'location']) : null;
        $contextPost = ($this->contextPostId !== null && $conversation->isDirect())
            ? Post::where('post_id', $this->contextPostId)->first(['post_id', 'title'])
            : null;

        // Últimos $limite mensajes + 1 para saber si hay más anteriores (1 sola consulta + eager load)
        $lote = $conversation->messages()
            ->with(['user:id,username,profile_photo_path,role', 'post:post_id,title'])
            ->withExists([
                'reports as viewer_has_reported' => fn ($r) => $r->pending()->where('reporter_id', $viewer->id),
            ])
            ->orderByDesc('id')
            ->limit($this->limite + 1)
            ->get();

        $hayMas = $lote->count() > $this->limite;
        $mensajes = $lote->take($this->limite)->reverse()->values();
        $this->messageCount = $mensajes->count();

        // Agrupación por día («Hoy», «Ayer», fecha) en memoria
        $grupos = [];
        foreach ($mensajes as $m) {
            $claveDia = $m->created_at->format('Y-m-d');
            if (! isset($grupos[$claveDia])) {
                $grupos[$claveDia] = [
                    'etiqueta' => Mensajes::etiquetaDia($m->created_at),
                    'mensajes' => [],
                ];
            }
            $grupos[$claveDia]['mensajes'][] = $m;
        }

        $otherBanned = $other !== null && $other->isBanned();
        $bloqueos = $other !== null
            ? UserBlock::query()
                ->where(function ($q) use ($viewer, $other) {
                    $q->where('blocker_id', $viewer->id)->where('blocked_id', $other->id);
                })
                ->orWhere(function ($q) use ($viewer, $other) {
                    $q->where('blocker_id', $other->id)->where('blocked_id', $viewer->id);
                })
                ->pluck('blocker_id')
                ->all()
            : [];
        $blockedAny = $bloqueos !== [];
        $viewerBlockedOther = in_array((int) $viewer->id, array_map('intval', $bloqueos), true);
        $canSend = $viewer->canParticipate() && ! $otherBanned && ! $blockedAny;
        $motivoNoEnvio = $canSend ? null : $this->motivoBloqueo($viewer, $conversation, $otherBanned, $blockedAny);

        return view('livewire.conversation-view', [
            'conversation' => $conversation,
            'other' => $other,
            'otherBanned' => $otherBanned,
            'viewerBlockedOther' => $viewerBlockedOther,
            'signupPost' => $signupPost,
            'contextPost' => $contextPost,
            'grupos' => array_values($grupos),
            'hayMas' => $hayMas,
            'canSend' => $canSend,
            'viewerCanParticipate' => $viewer->canParticipate(),
            'motivoNoEnvio' => $motivoNoEnvio,
            'viewerId' => (int) $viewer->id,
        ]);
    }

    private function cargarYAutorizar(): Conversation
    {
        if ($this->convEnPeticion !== null) {
            return $this->convEnPeticion;
        }

        $viewer = Auth::user();
        $conversation = Conversation::find($this->conversationId);

        if (! $viewer || ! $conversation || ! Gate::forUser($viewer)->allows('view', $conversation)) {
            abort(404);
        }

        return $this->convEnPeticion = $conversation;
    }

    private function motivoBloqueo(User $viewer, Conversation $conversation, ?bool $otherBanned = null, ?bool $blockedAny = null): ?string
    {
        if (! $viewer->canParticipate()) {
            return 'No puedes enviar mensajes mientras tu cuenta esté suspendida.';
        }

        if ($conversation->isDirect()) {
            $other = $conversation->otherParticipant($viewer);
            $otherBanned ??= ($other === null || $other->isBanned());

            if ($otherBanned) {
                return 'Cuenta no disponible';
            }

            $blockedAny ??= ($other !== null && UserBlock::existsBetween((int) $viewer->id, (int) $other->id));

            if ($blockedAny) {
                // Sin revelar quién bloqueó a quién
                return 'No puedes enviar mensajes a esta persona';
            }
        }

        return null;
    }
}
