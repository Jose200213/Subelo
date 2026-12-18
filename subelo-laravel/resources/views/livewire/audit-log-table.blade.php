<div class="space-y-12" wire:poll.30s.visible>
    {{-- Sección propia «Actividad del equipo» (indicador neutro, solo ADMIN; comparte consulta de personas con «Registro») --}}
    <section id="equipo" class="panel-section scroll-mt-24" aria-labelledby="equipo-titulo">
        <div class="panel-section-head">
            <div>
                <h2 id="equipo-titulo" class="display text-2xl text-ink">Actividad del equipo</h2>
                @unless ($hayActividadEquipo)
                    <p class="text-sm text-muted mt-0.5">Sin actividad del equipo en este periodo.</p>
                @endunless
            </div>

            <div class="flex items-center gap-2">
                <label for="equipo-filtro-dias" class="text-xs font-semibold text-muted whitespace-nowrap">Periodo</label>
                <select id="equipo-filtro-dias" wire:key="equipo-filtro-dias" wire:model.live="equipoDias"
                    class="min-h-11 sm:min-h-10 text-sm">
                    @foreach ($periodos as $valor => $etiqueta)
                        <option value="{{ $valor }}">{{ $etiqueta }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        {{-- Escritorio (≥ 640 px): tabla de 5 columnas sin desplazamiento horizontal a 1280 px --}}
        <div class="hidden sm:block overflow-x-auto" data-equipo-tabla>
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col">Persona</th>
                        <th scope="col" title="Aceptados / rechazados · porcentaje de aceptación">Reportes</th>
                        <th scope="col" title="Aceptadas / rechazadas">Apelaciones</th>
                        <th scope="col" title="Sanciones directas, levantadas, contenido borrado, cambios de rol y bajas">Otras acciones</th>
                        <th scope="col">Última actividad</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($resumenEquipo as $fila)
                        <tr wire:key="equipo-row-{{ $fila['clave'] }}">
                            <td class="whitespace-nowrap">
                                <x-persona :nombre="$fila['nombre']" :foto="$fila['foto']" :url="$fila['url']"
                                    :detalle="$fila['rol_texto']" :apagado="$fila['inactivo_equipo']"
                                    :titulo="$fila['titulo_estado']" />
                            </td>
                            <td class="tabular-nums text-ink whitespace-nowrap">
                                <span class="whitespace-nowrap">{{ $fila['reportes_aceptados'] }} {{ $fila['reportes_aceptados'] === 1 ? 'aceptado' : 'aceptados' }}</span>
                                <span class="text-muted">·</span>
                                <span class="whitespace-nowrap">{{ $fila['reportes_rechazados'] }} {{ $fila['reportes_rechazados'] === 1 ? 'rechazado' : 'rechazados' }}</span>
                                @if ($fila['porcentaje_aceptados'] !== null)
                                    <span class="block text-xs text-muted">{{ $fila['porcentaje_aceptados'] }} % aceptados</span>
                                @endif
                            </td>
                            <td class="tabular-nums text-ink whitespace-nowrap">
                                <span class="whitespace-nowrap">{{ $fila['apelaciones_aceptadas'] }} {{ $fila['apelaciones_aceptadas'] === 1 ? 'aceptada' : 'aceptadas' }}</span>
                                <span class="text-muted">·</span>
                                <span class="whitespace-nowrap">{{ $fila['apelaciones_rechazadas'] }} {{ $fila['apelaciones_rechazadas'] === 1 ? 'rechazada' : 'rechazadas' }}</span>
                            </td>
                            <td class="tabular-nums text-ink whitespace-nowrap">
                                {{ $fila['otras'] }}
                            </td>
                            <td class="tabular-nums whitespace-nowrap">
                                @if ($fila['ultima'])
                                    <time datetime="{{ $fila['ultima']->toIso8601String() }}"
                                        title="{{ $fila['ultima']->format('d/m/Y H:i:s') }}"
                                        class="text-ink">
                                        {{ $fila['ultima']->format('d/m/Y H:i') }}
                                    </time>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Móvil (< 640 px): bloques en lista de definición, sin cortes ni scroll horizontal --}}
        <ul class="sm:hidden divide-y divide-line border-t border-line-strong" data-equipo-movil>
            @foreach ($resumenEquipo as $fila)
                <li wire:key="equipo-card-{{ $fila['clave'] }}" class="px-4 py-3.5">
                    <x-persona :nombre="$fila['nombre']" :foto="$fila['foto']" :url="$fila['url']"
                        :detalle="$fila['rol_texto']" :apagado="$fila['inactivo_equipo']"
                        :titulo="$fila['titulo_estado']" />

                    <dl class="mt-1.5 grid grid-cols-2 gap-x-4 gap-y-2.5 text-sm">
                        <div>
                            <dt class="text-xs text-muted">Reportes</dt>
                            <dd class="tabular-nums text-ink mt-0.5">
                                <span class="whitespace-nowrap">{{ $fila['reportes_aceptados'] }} {{ $fila['reportes_aceptados'] === 1 ? 'aceptado' : 'aceptados' }}</span>
                                <span class="text-muted">·</span>
                                <span class="whitespace-nowrap">{{ $fila['reportes_rechazados'] }} {{ $fila['reportes_rechazados'] === 1 ? 'rechazado' : 'rechazados' }}</span>
                                @if ($fila['porcentaje_aceptados'] !== null)
                                    <span class="block text-xs text-muted">{{ $fila['porcentaje_aceptados'] }} % aceptados</span>
                                @endif
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs text-muted">Apelaciones</dt>
                            <dd class="tabular-nums text-ink mt-0.5">
                                <span class="whitespace-nowrap">{{ $fila['apelaciones_aceptadas'] }} {{ $fila['apelaciones_aceptadas'] === 1 ? 'aceptada' : 'aceptadas' }}</span>
                                <span class="text-muted">·</span>
                                <span class="whitespace-nowrap">{{ $fila['apelaciones_rechazadas'] }} {{ $fila['apelaciones_rechazadas'] === 1 ? 'rechazada' : 'rechazadas' }}</span>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs text-muted">Otras acciones</dt>
                            <dd class="tabular-nums text-ink mt-0.5">{{ $fila['otras'] }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-muted">Última actividad</dt>
                            <dd class="tabular-nums text-ink mt-0.5">
                                @if ($fila['ultima'])
                                    <time datetime="{{ $fila['ultima']->toIso8601String() }}"
                                        title="{{ $fila['ultima']->format('d/m/Y H:i:s') }}">
                                        {{ $fila['ultima']->format('d/m/Y H:i') }}
                                    </time>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </dd>
                        </div>
                    </dl>
                </li>
            @endforeach
        </ul>

        <details class="px-4 sm:px-0 pt-3 border-t border-line text-xs text-muted">
            <summary class="inline-flex items-center gap-1.5 min-h-11 sm:min-h-0 cursor-pointer select-none font-medium text-muted hover:text-ink">
                <i class="fa-regular fa-circle-question" aria-hidden="true"></i>
                ¿Cómo se cuenta?
            </summary>
            <p class="mt-2 max-w-3xl leading-relaxed">
                Reportes y apelaciones muestran cuántos se aceptaron y cuántos se rechazaron (las sanciones impuestas al aceptar un reporte cuentan dentro de «Reportes»).
                El porcentaje solo se calcula a partir de {{ App\Livewire\AuditLogTable::MIN_REPORTES_PORCENTAJE }} reportes resueltos y no es un veredicto:
                depende de los reportes que reciba cada persona; revisa los casos concretos en el registro.
            </p>
        </details>
    </section>

    {{-- Sección propia «Registro de actividad» --}}
    <section id="registro" class="panel-section scroll-mt-24" aria-labelledby="registro-titulo">
        <div class="panel-section-head">
            <h2 id="registro-titulo" class="display text-2xl text-ink">Registro de actividad</h2>
            <p class="text-sm text-muted">
                Total: <span class="tabular-nums">{{ $entries->total() }}</span>
                {{ $entries->total() === 1 ? 'entrada' : 'entradas' }}
            </p>
        </div>

        {{-- Filtros del registro --}}
        @if ($entries->total() > 0 || $hayFiltros || $actores->isNotEmpty())
            <div class="px-4 sm:px-0 py-3 border-t border-line flex flex-wrap items-end gap-3">
                <div class="flex flex-col gap-1 min-w-48 flex-1 sm:flex-initial">
                    <label for="registro-filtro-accion" class="text-xs font-semibold text-muted">Acción</label>
                    <select id="registro-filtro-accion" wire:key="registro-filtro-accion" wire:model.live="accion"
                        class="min-h-11 sm:min-h-10 text-sm">
                        <option value="">Todas las acciones</option>
                        @foreach ($acciones as $clave => $meta)
                            <option value="{{ $clave }}">{{ $meta['etiqueta'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex flex-col gap-1 min-w-52 flex-1 sm:flex-initial">
                    <label for="registro-filtro-actor" class="text-xs font-semibold text-muted">Quién</label>
                    <select id="registro-filtro-actor" wire:key="registro-filtro-actor" wire:model.live="actor"
                        class="min-h-11 sm:min-h-10 text-sm">
                        <option value="">Todo el equipo</option>
                        @foreach ($actores as $miembro)
                            <option value="{{ $miembro->id }}">
                                {{ $miembro->username }} · {{ App\Livewire\AuditLogTable::etiquetaRolCorto($miembro->role) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                @if ($hayFiltros)
                    <button type="button" wire:click="limpiarFiltros" wire:loading.attr="disabled"
                        class="btn btn-secondary btn-sm min-h-11 sm:min-h-9">
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        Limpiar filtros
                    </button>
                @endif
            </div>
        @endif

        @if ($entries->isEmpty())
            <div class="border-t border-line-strong">
                @if ($hayFiltros)
                    <x-empty-state icon="fa-filter-circle-xmark" title="No hay entradas con esos filtros">
                        Prueba a cambiar la acción o el miembro del equipo para ver el resto del historial.
                        <x-slot name="action">
                            <button type="button" wire:click="limpiarFiltros" class="btn btn-secondary">
                                Limpiar filtros
                            </button>
                        </x-slot>
                    </x-empty-state>
                @else
                    <x-empty-state icon="fa-clock-rotate-left" title="Todavía no hay actividad registrada">
                        Aquí quedarán anotados los cambios de rol, sanciones, reportes, apelaciones y borrados del equipo de moderación.
                    </x-empty-state>
                @endif
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">Fecha</th>
                            <th scope="col">Quién</th>
                            <th scope="col">Acción</th>
                            <th scope="col">Sobre qué</th>
                            <th scope="col">Detalles</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($entries as $entry)
                            @php($fechaMadrid = $entry->created_at?->timezone('Europe/Madrid'))
                            <tr wire:key="audit-{{ $entry->id }}">
                                <td class="whitespace-nowrap">
                                    @if ($fechaMadrid)
                                        <time datetime="{{ $fechaMadrid->toIso8601String() }}"
                                            title="{{ $fechaMadrid->format('d/m/Y H:i:s') }}"
                                            class="tabular-nums text-ink">
                                            {{ $fechaMadrid->format('d/m/Y H:i') }}
                                        </time>
                                        <span class="block text-xs text-muted">{{ $fechaMadrid->diffForHumans() }}</span>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap">
                                    @if ($entry->actor)
                                        <x-persona :nombre="$entry->actor->username"
                                            :foto="$entry->actor->profile_photo_url"
                                            :url="route('users.show', $entry->actor->username)" />
                                    @else
                                        <x-persona :nombre="$entry->actor_name" titulo="Cuenta eliminada" :apagado="true" />
                                    @endif
                                </td>
                                <td class="whitespace-nowrap">
                                    {{-- Icono de ancho fijo (fa-fw): así todos los textos de la columna empiezan en el mismo punto --}}
                                    <span class="inline-flex items-center gap-2 font-semibold text-ink">
                                        <i class="fa-solid fa-fw {{ $entry->iconoAccion() }} text-muted text-xs" aria-hidden="true"></i>
                                        {{ $entry->etiquetaAccion() }}
                                    </span>
                                </td>
                                <td class="max-w-xs min-w-40 break-words text-ink">
                                    {{ $entry->subject_label ?? '—' }}
                                </td>
                                <td class="max-w-md min-w-52 break-words text-muted">
                                    {{ $entry->resumenDetalles() }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($entries->hasPages())
                <div class="px-4 sm:px-0 py-4 border-t border-line">
                    {{ $entries->links(data: ['scrollTo' => '#registro']) }}
                </div>
            @endif
        @endif
    </section>
</div>
