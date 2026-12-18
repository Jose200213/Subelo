<?php

namespace App\Livewire\Forms;

use App\Models\Post;
use App\Models\Province;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Form;

// Datos de un post: mismas reglas al crear (SendPost) y al editar (EditPost)
class PostForm extends Form
{
    // Longitud máxima del cuerpo (también recorta el borrador del ayudante de crónica)
    public const MAX_CONTENT = 20000;

    // Longitud máxima del título (también ajusta el título sugerido por el ayudante)
    public const MAX_TITLE = 255;

    #[Locked]
    public ?Post $post = null;

    public $category_id = '';

    public $title = '';

    // «Qué buscas» (Post::KINDS)
    public $kind = Post::DEFAULT_KIND;

    // Plazas de un «Faltan jugadores» (en el resto se guarda vacío)
    public $slots = null;

    // Convocatoria con calendario: fecha y hora (input datetime-local, «2026-11-29T20:00», hora
    // de Europe/Madrid) y lugar. Solo en «Faltan jugadores»; en el resto se guardan vacíos
    public $match_at = '';

    public $location = '';

    // Provincia (todos los tipos): dónde se juega o de dónde habla. Al crear, la del autor si la tiene;
    // obligatoria en «Faltan jugadores» y «Busco rival» (sin ella, no salen en el mapa ni en «Cerca de ti»)
    public $province_id = '';

    public $content = '';

    protected function rules(): array
    {
        return [
            'category_id' => ['required', 'exists:categories,category_id'],
            'kind' => [
                'required',
                Rule::in(array_keys(Post::KINDS)),
                function (string $attribute, mixed $value, Closure $fail) {
                    if ($value !== $this->savedKind() && ($motivo = $this->kindLockReason())) {
                        $fail($motivo);
                    }
                },
            ],
            'slots' => [
                Rule::requiredIf(fn () => $this->wantsSlots()),
                'nullable',
                'integer',
                'min:'.$this->minSlots(),
                'max:'.Post::MAX_SLOTS,
            ],
            'match_at' => [
                Rule::requiredIf(fn () => $this->needsMatch() || ($this->isLegacyMatch() && filled($this->location))),
                'nullable',
                'date_format:'.self::MATCH_FORMATS,
                function (string $attribute, mixed $value, Closure $fail) {
                    if (! $this->wantsSlots() || ! filled($value) || ! ($cuando = self::parseMatch($value))) {
                        return;
                    }
                    if ($this->matchChanged($cuando)) {
                        if ($this->post?->isPlayed()) {
                            $fail('El partido ya se jugó: la fecha no se puede cambiar.');
                        } elseif ($cuando->lt(now()->addMinutes(Post::MIN_LEAD_MINUTES))) {
                            $fail('La fecha tiene que ser futura: al menos dentro de '.Post::MIN_LEAD_MINUTES.' minutos.');
                        }
                    }
                },
            ],
            'location' => [
                Rule::requiredIf(fn () => $this->needsMatch() || ($this->isLegacyMatch() && filled($this->match_at))),
                'nullable',
                'string',
                'max:'.Post::LOCATION_MAX,
                function (string $attribute, mixed $value, Closure $fail) {
                    if ($this->wantsSlots() && $this->post?->isPlayed() && trim((string) $value) !== (string) $this->post->location) {
                        $fail('El partido ya se jugó: el lugar no se puede cambiar.');
                    }
                },
            ],
            // La lista va en caché: validar no consulta la BD
            'province_id' => [Rule::requiredIf(fn () => $this->needsProvince()), 'nullable', Rule::in(array_keys(Province::opciones()))],
            'title' => ['required', 'string', 'max:'.self::MAX_TITLE],
            'content' => ['required', 'string', 'max:'.self::MAX_CONTENT],
        ];
    }

    protected function messages(): array
    {
        return [
            'category_id.required' => 'Debes seleccionar una categoría.',
            'category_id.exists' => 'La categoría seleccionada no es válida.',
            'kind.required' => 'Elige qué buscas con este post.',
            'kind.in' => 'El tipo de post no es válido.',
            'slots.required' => 'Indica cuántos jugadores te faltan.',
            'slots.integer' => 'Las plazas tienen que ser un número.',
            'slots.min' => ($min = $this->minSlots()) > Post::MIN_SLOTS
                ? 'Ya hay '.$min.' personas apuntadas: no puedes pedir menos plazas.'
                : 'Pide al menos '.Post::MIN_SLOTS.' plazas.',
            'slots.max' => 'Como mucho '.Post::MAX_SLOTS.' plazas.',
            'match_at.required' => 'Indica el día y la hora del partido.',
            'match_at.date_format' => 'La fecha no es válida.',
            'location.required' => 'Indica dónde se juega.',
            'location.max' => 'El lugar puede tener como máximo '.Post::LOCATION_MAX.' caracteres.',
            'province_id.required' => 'Indica en qué provincia se juega.',
            'province_id.in' => 'Elige una provincia de la lista.',
            'title.required' => 'El título es obligatorio.',
            'title.max' => 'El título puede tener como máximo 255 caracteres.',
            'content.required' => 'El contenido es obligatorio.',
            'content.max' => 'El contenido puede tener como máximo 20000 caracteres.',
        ];
    }

    public function setPost(Post $post): void
    {
        $this->post = $post;
        $this->category_id = $post->category_id;
        $this->title = $post->title;
        $this->kind = $post->kind ?? Post::DEFAULT_KIND;
        $this->slots = $post->slots;
        $this->match_at = $post->match_at?->format('Y-m-d\TH:i') ?? '';
        $this->location = $post->location ?? '';
        $this->province_id = (string) ($post->province_id ?? '');
        $this->content = $post->content;
    }

    public function store(): Post
    {
        $this->validate();

        return Post::create([
            'title' => $this->title,
            'content' => $this->content,
            'category_id' => $this->category_id,
            'kind' => $this->kind,
            'slots' => $this->slotsToSave(),
            ...$this->matchToSave(),
            'province_id' => $this->provinceToSave(),
            'user_id' => Auth::id(),
            'creation_date' => now(),
        ]);
    }

    /**
     * Bloquea y recarga la fila del post hasta el final de la transacción en curso: asegura que
     * tanto las reglas (plazas, fecha, cambio de tipo) como el guardado leen el estado real en BD.
     */
    public function lock(): void
    {
        if ($this->post) {
            $this->post = Post::whereKey($this->post->post_id)->lockForUpdate()->firstOrFail();
        }
    }

    /**
     * Valida y guarda con la fila del post bloqueada (como SignUpForPost al apuntar): nadie se
     * apunta ni confirma entre la comprobación de kindLockReason() y el guardado.
     */
    public function update(): void
    {
        DB::transaction(function () {
            $this->lock();

            $this->validate();

            $this->post->forceFill([
                'title' => $this->title,
                'content' => $this->content,
                'category_id' => $this->category_id,
                'kind' => $this->kind,
                'slots' => $this->slotsToSave(),
                ...$this->matchToSave(),
                'province_id' => $this->provinceToSave(),
                'edited_at' => now(),
            ])->save();
        });
    }

    private function savedKind(): ?string
    {
        return $this->post ? ($this->post->kind ?? Post::DEFAULT_KIND) : null;
    }

    /**
     * El tipo no se cambia si ya hay gente apuntada («Faltan jugadores») o que confirma haber
     * estado (crónica): cambiarlo dejaría esas filas colgando de un tipo que no las admite.
     * Se bloquea en vez de borrarlas porque son de otros usuarios. `verified_at` no se toca: es
     * la marca de «aviso ya enviado» y el sello solo se pinta en crónicas con confirmaciones.
     */
    private function kindLockReason(): ?string
    {
        if (! $this->post) {
            return null;
        }

        return match (true) {
            $this->post->signups()->exists() => 'Ya hay gente apuntada: no puedes cambiar el tipo de este post.',
            $this->post->confirmations()->exists() => 'Ya hay gente que confirma haber estado: no puedes cambiar el tipo de esta crónica.',
            default => null,
        };
    }

    private function wantsSlots(): bool
    {
        return $this->kind === Post::KIND_SIGNUPS;
    }

    // Al editar un «Faltan jugadores» no se pueden pedir menos plazas que apuntados hay ya.
    // Se consulta siempre en vivo (sin once()) para leer el dato ya bloqueado tras lock()
    private function minSlots(): int
    {
        $apuntados = $this->post && $this->wantsSlots()
            ? $this->post->signups()->count()
            : 0;

        return max(Post::MIN_SLOTS, $apuntados);
    }

    // Formatos que acepta la fecha: el de datetime-local, con o sin segundos
    private const MATCH_FORMATS = 'Y-m-d\TH:i,Y-m-d\TH:i:s';

    /**
     * Fecha y lugar obligatorios en toda convocatoria, salvo en las anteriores al calendario
     * (guardadas como «Faltan jugadores» sin fecha): ahí son opcionales, pero van juntos.
     */
    private function needsMatch(): bool
    {
        return $this->wantsSlots() && ! $this->isLegacyMatch();
    }

    private function isLegacyMatch(): bool
    {
        return $this->post !== null
            && $this->savedKind() === Post::KIND_SIGNUPS
            && $this->post->match_at === null;
    }

    // Obligatoria en «Faltan jugadores» y «Busco rival», salvo en los que ya se publicaron sin ella
    // (su autor puede corregir el título sin que se le pida nada nuevo; si cambia desde crónica/debate, sí se exige)
    private function needsProvince(): bool
    {
        $exigeProvincia = in_array($this->kind, Post::KINDS_REQUIRING_PROVINCE, true);
        $legacySinProvincia = $this->post !== null
            && in_array($this->savedKind(), Post::KINDS_REQUIRING_PROVINCE, true)
            && $this->post->province_id === null;

        return $exigeProvincia && ! $legacySinProvincia;
    }

    // ¿Pide otra hora que la guardada? (si no cambia, no se exige que siga siendo futura)
    private function matchChanged(CarbonImmutable $cuando): bool
    {
        return $this->post?->match_at === null || ! $cuando->equalTo($this->post->match_at);
    }

    // La hora escrita, en la zona de la aplicación (Europe/Madrid). Null si no se entiende
    private static function parseMatch(mixed $valor): ?CarbonImmutable
    {
        foreach (explode(',', self::MATCH_FORMATS) as $formato) {
            try {
                $cuando = CarbonImmutable::createFromFormat('!'.$formato, (string) $valor, config('app.timezone'));
            } catch (\Throwable) {
                continue;
            }
            if ($cuando instanceof CarbonImmutable && $cuando->format($formato) === (string) $valor) {
                return $formato === 'Y-m-d\TH:i:s' ? $cuando->second(0) : $cuando;
            }
        }

        return null;
    }

    /**
     * @return array{match_at: ?CarbonImmutable, location: ?string}
     */
    private function matchToSave(): array
    {
        if (! $this->wantsSlots() || ! filled($this->match_at)) {
            return ['match_at' => null, 'location' => null];
        }

        return [
            'match_at' => self::parseMatch($this->match_at),
            'location' => trim((string) $this->location),
        ];
    }

    private function provinceToSave(): ?int
    {
        return filled($this->province_id) ? (int) $this->province_id : null;
    }

    private function slotsToSave(): ?int
    {
        return $this->wantsSlots() ? (int) $this->slots : null;
    }
}
