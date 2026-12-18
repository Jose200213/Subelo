{{-- Ayudante de crónica (App\Livewire\AyudanteBorrador). Plegado tras un botón para no alargar el
     formulario. El borrador vuelve con el evento de navegador «ayudante-borrador» y lo inserta
     resources/js/easymde.js como texto en el editor.

     Solo en el navegador:
     - al escribir en las notas, el textarea se marca con data-tocado y una regla CSS (:has) oculta
       al momento los errores y avisos del intento anterior, sin pedir nada al servidor. La marca no
       la pinta el servidor, así que la siguiente respuesta de Livewire la quita sola. (Con x-show no
       vale: tras un repintado de Livewire, x-show deja de seguir al estado de Alpine.)
     - el borrador que se deja sin insertar al pulsar «Cancelar» (o Esc) en «Reemplazar / Añadir al
       final» lo pinta easymde.js en el hueco wire:ignore [data-ayudante-pendiente] (Livewire no lo toca),
       con «Insertar el borrador». Vive solo en el navegador hasta la siguiente generación o recarga. --}}
<div>
    @if ($activo)
        <div class="ayudante" x-data="{
                abierto: false,
                generar() {
                    this.$refs.notas.removeAttribute('data-tocado');
                    // Generar otro descarta el borrador guardado (easymde.js)
                    window.dispatchEvent(new CustomEvent('ayudante-generando'));
                    this.$wire.generar(this.$wire.$parent.form.kind, this.$wire.$parent.form.category_id);
                },
            }">
            <button type="button" class="ayudante-toggle" aria-controls="ayudante-panel" x-bind:aria-expanded="abierto"
                x-on:click="abierto = ! abierto; if (abierto) $nextTick(() => $refs.notas.focus())">
                {{-- El icono va dentro de un span: Font Awesome fija display fuera de las capas --}}
                <span class="ayudante-toggle-icon" aria-hidden="true"><i class="fa-solid fa-wand-magic-sparkles"></i></span>
                <span class="ayudante-toggle-text">
                    <span class="font-semibold text-ink">¿Te ayudo a escribirlo?</span>
                    <span class="text-sm text-muted">Ayudante de crónica: de tus notas a un borrador</span>
                </span>
                <i class="fa-solid fa-chevron-down ayudante-chevron" aria-hidden="true"></i>
            </button>

            <div id="ayudante-panel" class="ayudante-panel" x-show="abierto" x-cloak>
                <label for="ayudanteNotas" class="block font-medium text-sm text-ink">Tus notas</label>
                <p id="ayudanteNotasAyuda" class="text-sm text-muted">
                    Apunta lo que pasó, a lo bruto. Elige antes el tipo de post y el deporte: el borrador
                    se adapta a ellos. Luego lo revisas y lo cambias a tu gusto.
                </p>
                <textarea id="ayudanteNotas" x-ref="notas" wire:model="notas" rows="4" x-on:input="$el.dataset.tocado = ''"
                    maxlength="{{ $maximo }}" aria-describedby="ayudanteNotasAyuda ayudantePrivacidad"
                    class="mt-1 w-full" placeholder="Ej.: ganamos 3-1, remontada en la segunda parte, golazo de falta…"
                    @disabled($parado)></textarea>
                <div class="ayudante-ocultable">
                    <x-input-error for="notas" class="mt-1" />
                    <x-input-error for="kind" class="mt-1" />
                </div>

                <p id="ayudantePrivacidad" class="ayudante-privacidad">
                    <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
                    <span>Tus notas se envían a Google para generar el borrador (el nivel gratuito puede usarlas para
                        mejorar sus productos). No incluyas datos personales de nadie.</span>
                </p>

                <div class="ayudante-acciones">
                    <button type="button" class="btn btn-secondary" x-on:click="generar()"
                        wire:loading.attr="disabled" wire:target="generar" @disabled($parado)>
                        <span wire:loading.remove wire:target="generar">
                            <i class="fa-solid fa-wand-magic-sparkles" aria-hidden="true"></i> Generar borrador
                        </span>
                        <span wire:loading wire:target="generar">
                            <i class="fa-solid fa-spinner fa-spin-pulse" aria-hidden="true"></i> Generando…
                        </span>
                    </button>
                    <p class="text-sm text-muted">
                        @if ($restantes === 1)
                            Te queda 1 uso hoy
                        @else
                            Te quedan {{ $restantes }} usos hoy
                        @endif
                        @if ($falso)
                            · modo de pruebas
                        @endif
                    </p>
                </div>

                {{-- Borrador cancelado: lo pinta easymde.js aquí («Insertar el borrador»), a salvo de Livewire --}}
                <div wire:ignore class="ayudante-pendiente-hueco" data-ayudante-pendiente></div>

                {{-- Estados para lectores de pantalla y a la vista --}}
                <div role="status" aria-live="polite" class="ayudante-estado">
                    <span wire:loading wire:target="generar" class="sr-only">Generando el borrador…</span>
                    @if ($aviso)
                        {{-- Los avisos que paran el botón (límites) no se ocultan al escribir --}}
                        <p @class(['notice', 'notice-warn' => $parado, 'notice-danger ayudante-ocultable' => ! $parado]) wire:key="aviso-{{ md5($aviso) }}">
                            <i class="fa-solid {{ $parado ? 'fa-hourglass-half' : 'fa-triangle-exclamation' }} mt-0.5" aria-hidden="true"></i>
                            <span>{{ $aviso }}</span>
                        </p>
                    @elseif ($listo)
                        <p class="text-sm text-brand-text ayudante-ocultable ayudante-listo" wire:key="listo">
                            <i class="fa-solid fa-check" aria-hidden="true"></i>
                            Borrador listo en el editor. Revísalo antes de publicar.
                        </p>
                    @endif
                </div>
            </div>
        </div>
    @endif
</div>
