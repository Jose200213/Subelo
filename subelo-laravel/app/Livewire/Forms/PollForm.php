<?php

namespace App\Livewire\Forms;

use App\Models\Poll;
use App\Models\PollOption;
use App\Models\PollVote;
use App\Models\Post;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Form;

/**
 * Encuesta opcional de un post («Añadir encuesta»): mismas reglas al crear (SendPost) y al editar
 * (EditPost). Va aparte de PostForm: se valida a la vez que el post y se guarda en la misma
 * transacción.
 *
 * Sin votos, el autor cambia opciones y cierre o la quita. Con votos, solo puede adelantar el
 * cierre (ni opciones, ni quitarla, ni alargarla). Qué votos hay se cuenta con la fila de la encuesta
 * bloqueada (lock()), igual que VoteInPoll al votar: nadie vota entre la comprobación y el guardado.
 */
class PollForm extends Form
{
    // Encuesta guardada en BD (solo en memoria de esta petición, recargada en lock(): no viaja en
    // el snapshot de Livewire para que ModelSynth no falle con 404 si se borra en otra pestaña)
    private ?Poll $current = null;

    // «Añadir encuesta» marcado
    public bool $enabled = false;

    /** @var list<string> */
    public array $options = ['', ''];

    // Cierre opcional (datetime-local, hora de Madrid)
    public $closes_at = '';

    // Solo para la vista (avisar de que está bloqueada); el servidor lo vuelve a contar al guardar
    public int $votes = 0;

    // Votos contados con la encuesta bloqueada (para las reglas)
    private int $votosAlValidar = 0;

    public function setPoll(?Poll $poll): void
    {
        $this->current = $poll;
        if ($poll === null) {
            return;
        }

        $this->enabled = true;
        $this->options = $poll->options->pluck('text')->all();
        $this->closes_at = $poll->closes_at?->format('Y-m-d\TH:i') ?? '';
        $this->votes = $poll->votes()->count();
    }

    public function addOption(): void
    {
        if (count($this->options) < Poll::MAX_OPTIONS) {
            $this->options[] = '';
        }
    }

    public function removeOption(int $indice): void
    {
        if (count($this->options) > Poll::MIN_OPTIONS && array_key_exists($indice, $this->options)) {
            unset($this->options[$indice]);
            $this->options = array_values($this->options);
        }
    }

    // Bloquea y recarga la encuesta real del post hasta el final de la transacción en curso:
    // si se creó, borró o adelantó su cierre desde otra pestaña, trabajamos sobre el dato real
    public function lock(Post $post): void
    {
        $this->current = Poll::where('post_id', $post->post_id)->lockForUpdate()->first();
    }

    public function current(): ?Poll
    {
        return $this->current;
    }

    /**
     * Valida con los votos que hay ahora (llamar dentro de la transacción, después de lock()).
     *
     * @throws ValidationException
     */
    public function validateForSave(): void
    {
        $this->options = array_values(array_map(fn ($texto) => trim((string) $texto), $this->options));
        $this->votosAlValidar = $this->current ? PollVote::where('poll_id', $this->current->id)->count() : 0;
        $this->votes = $this->votosAlValidar;

        $this->validate();
    }

    // ¿Hay algo que guardar o borrar?
    public function touchesDatabase(): bool
    {
        return $this->enabled || $this->current !== null;
    }

    /**
     * Guarda lo validado (dentro de la misma transacción). Sin votos, las opciones se rehacen; con
     * votos, solo cambia el cierre.
     */
    public function persist(Post $post): void
    {
        if (! $this->enabled) {
            // validateForSave() ya ha comprobado que no tiene votos
            $this->current?->delete();
            $this->current = null;

            return;
        }

        $poll = $this->current ?? new Poll(['post_id' => $post->post_id]);
        $poll->closes_at = $this->closesAt();
        $poll->save();

        if ($this->votosAlValidar === 0) {
            PollOption::where('poll_id', $poll->id)->delete();
            PollOption::insert(array_map(fn (int $i, string $texto) => [
                'poll_id' => $poll->id,
                'text' => $texto,
                'position' => $i + 1,
            ], array_keys($this->options), $this->options));
        }

        $this->current = $poll;
    }

    protected function rules(): array
    {
        $reglas = [
            'enabled' => [
                'boolean',
                function (string $attribute, mixed $value, Closure $fail) {
                    if (! $value && $this->votosAlValidar > 0) {
                        $fail('La encuesta ya tiene votos: no se puede quitar.');
                    }
                },
            ],
        ];

        if (! $this->enabled) {
            return $reglas;
        }

        return $reglas + [
            'options' => [
                'array',
                'min:'.Poll::MIN_OPTIONS,
                'max:'.Poll::MAX_OPTIONS,
                function (string $attribute, mixed $value, Closure $fail) {
                    if ($this->votosAlValidar > 0 && $value !== $this->current->options()->pluck('text')->all()) {
                        $fail('La encuesta ya tiene votos: las opciones no se pueden cambiar.');
                    }
                },
            ],
            'options.*' => ['required', 'string', 'max:'.Poll::OPTION_MAX, 'distinct:ignore_case'],
            'closes_at' => [
                // Con votos y cierre puesto, no se puede quitar (sería alargarla). Va aparte porque
                // con el campo vacío Laravel no ejecuta las reglas con closure
                Rule::requiredIf(fn () => $this->votosAlValidar > 0 && $this->current?->closes_at !== null),
                'nullable',
                'date_format:Y-m-d\TH:i',
                function (string $attribute, mixed $value, Closure $fail) {
                    $antes = $this->current?->closes_at;
                    $nuevo = $this->closesAt();

                    if ($this->votosAlValidar > 0) {
                        // Con votos, solo adelantar: ni quitar el cierre ni llevarlo más allá
                        if ($antes !== null && ($nuevo === null || $nuevo->gt($antes))) {
                            $fail('La encuesta ya tiene votos: solo puedes adelantar el cierre.');

                            return;
                        }
                    }

                    $cambia = $nuevo !== null && ($antes === null || ! $nuevo->equalTo($antes));
                    if ($cambia && ! $nuevo->isFuture()) {
                        $fail('El cierre tiene que ser una fecha futura.');
                    }
                },
            ],
        ];
    }

    protected function messages(): array
    {
        return [
            'options.min' => 'Pon al menos '.Poll::MIN_OPTIONS.' opciones.',
            'options.max' => 'Como mucho '.Poll::MAX_OPTIONS.' opciones.',
            'options.*.required' => 'Escribe la opción o quítala.',
            'options.*.max' => 'Cada opción puede tener como máximo '.Poll::OPTION_MAX.' caracteres.',
            'options.*.distinct' => 'Hay dos opciones iguales.',
            'closes_at.required' => 'La encuesta ya tiene votos: solo puedes adelantar el cierre.',
            'closes_at.date_format' => 'La fecha de cierre no es válida.',
        ];
    }

    private function closesAt(): ?CarbonImmutable
    {
        if (! filled($this->closes_at)) {
            return null;
        }

        try {
            $cuando = CarbonImmutable::createFromFormat('!Y-m-d\TH:i', (string) $this->closes_at, config('app.timezone'));
        } catch (\Throwable) {
            return null;
        }

        return $cuando ?: null;
    }
}
