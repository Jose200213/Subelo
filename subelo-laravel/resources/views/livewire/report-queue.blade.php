<section id="reportes" class="panel-section" aria-labelledby="reportes-titulo">
    <div class="panel-section-head">
        <h2 id="reportes-titulo" class="display text-2xl text-ink">Reportes pendientes</h2>
        <p class="text-sm text-muted">
            Total: {{ $reports->count() }} reportes
            @if ($arbitroActivo && $reports->isNotEmpty())
                · Valoraciones disponibles hoy: {{ $usosIaRestantes }}
                @if ($arbitroFalso)
                    (pruebas)
                @endif
            @endif
        </p>
    </div>

    @if ($reports->isEmpty())
        <div class="px-4 sm:px-0 py-6 flex items-center gap-4 border-t border-line-strong">
            <span class="inline-grid place-items-center size-12 rounded-tile bg-brand-soft text-brand-text text-lg shrink-0" aria-hidden="true">
                <i class="fa-solid fa-check"></i>
            </span>
            <p class="text-muted"><strong class="text-ink">No hay reportes pendientes.</strong> Cuando alguien reporte un post, un comentario o un mensaje aparecerá aquí.</p>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col">Contenido</th>
                        <th scope="col">Autor</th>
                        <th scope="col">Motivo</th>
                        <th scope="col">Reportado por</th>
                        <th scope="col" class="!text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($reports as $report)
                        @php($content = $report->reportable)
                        <tr wire:key="report-{{ $report->id }}">
                            <td class="max-w-xs min-w-48">
                                <span class="text-xs font-semibold text-muted">{{ ucfirst($report->contentLabel()) }}</span>
                                @if ($url = $report->contentUrl())
                                    <a href="{{ $url }}" class="link block truncate py-3 sm:py-0">
                                        {{ Str::limit($content?->title ?? $content?->content, 60) }}
                                    </a>
                                @elseif ($content instanceof App\Models\Message)
                                    <p class="text-sm text-ink break-words line-clamp-2">{{ Str::limit($content->body, 80) }}</p>
                                    <button type="button" wire:click="verContextoMensaje({{ $report->id }})"
                                        class="link text-xs mt-1 inline-flex items-center gap-1 min-h-9 sm:min-h-0">
                                        <i class="fa-regular fa-comments" aria-hidden="true"></i>
                                        {{ $contextoReportId === $report->id ? 'Ocultar contexto' : 'Ver mensaje y 2 anteriores' }}
                                    </button>
                                @else
                                    <span class="block text-sm text-muted">Contenido no disponible</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap">
                                @if ($content?->user)
                                    <x-persona :nombre="$content->user->username" :foto="$content->user->profile_photo_url"
                                        :url="route('users.show', $content->user->username)" />
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td class="max-w-xs min-w-40 break-words">{{ $report->reason }}</td>
                            <td class="whitespace-nowrap">
                                @if ($report->reporter)
                                    <x-persona :nombre="$report->reporter->username" :foto="$report->reporter->profile_photo_url"
                                        :url="route('users.show', $report->reporter->username)"
                                        :detalle="$report->created_at?->diffForHumans()" />
                                @else
                                    <x-persona nombre="Usuario eliminado" :apagado="true" :detalle="$report->created_at?->diffForHumans()" />
                                @endif
                            </td>
                            <td class="whitespace-nowrap">
                                @can('resolve', $report)
                                    <div class="flex flex-wrap items-center justify-end gap-2">
                                        {{-- Sin «Pedir opinión» en mensajes privados: su texto no sale de la web --}}
                                        @if ($arbitroActivo && ! $content instanceof App\Models\Message)
                                            <button type="button" class="btn btn-secondary btn-sm arbitro-btn"
                                                wire:click="pedirOpinion({{ $report->id }})"
                                                wire:loading.attr="disabled"
                                                wire:target="pedirOpinion({{ $report->id }})"
                                                title="Pedir una segunda opinión orientativa al asistente"
                                                @disabled($iaParada)>
                                                <span wire:loading.remove wire:target="pedirOpinion({{ $report->id }})" class="inline-flex items-center gap-1.5">
                                                    <span class="arbitro-btn-marca" aria-hidden="true">
                                                        <x-sparkle-icon class="size-3.5" />
                                                    </span>
                                                    Pedir opinión
                                                </span>
                                                <span wire:loading.inline-flex wire:target="pedirOpinion({{ $report->id }})" class="items-center gap-1.5">
                                                    <span class="arbitro-btn-marca" aria-hidden="true">
                                                        <i class="fa-solid fa-spinner fa-spin-pulse text-[0.6875rem]"></i>
                                                    </span>
                                                    Analizando…
                                                </span>
                                            </button>
                                        @endif
                                        <x-secondary-button class="btn-sm" wire:click="reject({{ $report->id }})" wire:loading.attr="disabled">
                                            Rechazar
                                        </x-secondary-button>
                                        <x-secondary-button class="btn-sm" wire:click="openAccept({{ $report->id }})" wire:loading.attr="disabled">
                                            Aceptar
                                        </x-secondary-button>
                                    </div>
                                @endcan
                            </td>
                        </tr>

                        @if ($contextoReportId === $report->id && $contextoMensajes->isNotEmpty())
                            <tr wire:key="report-context-{{ $report->id }}">
                                <td colspan="5">
                                    <div class="rounded-control border border-line bg-sunken p-4 space-y-2.5">
                                        <div class="flex items-center justify-between gap-2">
                                            <p class="text-xs font-semibold uppercase tracking-wide text-muted">
                                                Contexto acotado (mensaje reportado y hasta 2 anteriores · solo lectura)
                                            </p>
                                            <button type="button" wire:click="cerrarContextoMensaje" class="icon-btn !min-h-8 !min-w-8"
                                                aria-label="Cerrar contexto del mensaje" title="Cerrar contexto">
                                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                            </button>
                                        </div>
                                        <ol class="space-y-2">
                                            @foreach ($contextoMensajes as $ctx)
                                                @php($esReportado = $ctx->id === $report->reportable_id)
                                                <li @class(['rounded-control px-3 py-2 text-sm border', 'bg-warn-soft border-warn-line' => $esReportado, 'bg-surface border-line' => ! $esReportado])>
                                                    <div class="flex items-center justify-between gap-2 text-xs text-muted mb-1">
                                                        <span class="font-semibold text-ink">
                                                            {{ $ctx->user?->username ?? 'Usuario eliminado' }}
                                                            @if ($esReportado)
                                                                <span class="ms-1 text-warn-text">(reportado)</span>
                                                            @endif
                                                        </span>
                                                        <time class="tabular-nums">{{ $ctx->created_at?->format('d/m/Y H:i') }}</time>
                                                    </div>
                                                    <p class="text-ink whitespace-pre-line break-words">{{ $ctx->textoVisible() }}</p>
                                                </li>
                                            @endforeach
                                        </ol>
                                    </div>
                                </td>
                            </tr>
                        @endif

                        @if (isset($opiniones[$report->id]) || isset($erroresOpinion[$report->id]))
                            <tr class="arbitro-fila" wire:key="report-opinion-{{ $report->id }}">
                                <td colspan="5">
                                    @if (isset($opiniones[$report->id]))
                                        @php($opinion = $opiniones[$report->id])
                                        <div class="arbitro-panel arbitro-panel-{{ $opinion['recomendacion'] }}" role="status" aria-live="polite">
                                            <div class="arbitro-panel-head">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <span class="arbitro-kicker">
                                                        <span class="arbitro-emblema" aria-hidden="true">
                                                            <x-sparkle-icon class="size-3.5" />
                                                        </span>
                                                        Segunda opinión
                                                    </span>
                                                    <span class="arbitro-badge arbitro-badge-{{ $opinion['recomendacion'] }}">
                                                        {{ $opinion['etiqueta'] }}
                                                    </span>
                                                    <span class="arbitro-confianza">
                                                        <span class="arbitro-barras" aria-hidden="true">
                                                            @foreach ([1, 2, 3] as $nivelBarra)
                                                                <span class="{{ $nivelBarra <= ($opinion['barras'] ?? 1) ? 'is-on' : '' }}"></span>
                                                            @endforeach
                                                        </span>
                                                        <span>Confianza {{ $opinion['confianza'] }}</span>
                                                    </span>
                                                    @if ($opinion['falsa'])
                                                        <span class="pregunta-badge-prueba">Modo de pruebas</span>
                                                    @endif
                                                </div>
                                                <button type="button" class="icon-btn arbitro-cerrar"
                                                    wire:click="cerrarOpinion({{ $report->id }})"
                                                    aria-label="Cerrar valoración orientativa" title="Cerrar valoración">
                                                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                                </button>
                                            </div>
                                            <p class="arbitro-motivo">{{ $opinion['motivo'] }}</p>
                                            <p class="arbitro-nota">
                                                <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
                                                Valoración orientativa del asistente: tú decides si aceptar, rechazar o sancionar.
                                            </p>
                                        </div>
                                    @else
                                        <div class="arbitro-error-wrap" role="status" aria-live="polite">
                                            <p @class(['notice flex-1', 'notice-warn' => $iaParada, 'notice-danger' => ! $iaParada])>
                                                <i class="fa-solid {{ $iaParada ? 'fa-hourglass-half' : 'fa-triangle-exclamation' }} mt-0.5 shrink-0" aria-hidden="true"></i>
                                                <span>{{ $erroresOpinion[$report->id] }}</span>
                                            </p>
                                            <button type="button" class="icon-btn arbitro-cerrar"
                                                wire:click="cerrarOpinion({{ $report->id }})"
                                                aria-label="Cerrar aviso del asistente" title="Cerrar aviso">
                                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                            </button>
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @endif
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <x-dialog-modal wire:model="accepting">
        <x-slot name="title">Aceptar el reporte</x-slot>

        <x-slot name="content">
            @if ($selected)
                <p class="notice">
                    <span>
                        Reporte de <strong>{{ $selected->reporter?->username }}</strong> sobre un
                        {{ $selected->contentLabel() }} de <strong>{{ $selected->reportable?->user?->username }}</strong>:
                        «{{ $selected->reason }}»
                    </span>
                </p>

                @if ($selected->reportable instanceof App\Models\Message && $contextoModal->isNotEmpty())
                    <div class="rounded-control border border-line bg-sunken p-3 space-y-2">
                        <p class="text-xs font-semibold text-muted">Mensaje reportado y hasta 2 anteriores (solo lectura)</p>
                        <ol class="space-y-1.5">
                            @foreach ($contextoModal as $ctx)
                                @php($esReportado = $ctx->id === $selected->reportable_id)
                                <li @class(['rounded-control px-2.5 py-1.5 text-sm border', 'bg-warn-soft border-warn-line' => $esReportado, 'bg-surface border-line' => ! $esReportado])>
                                    <span class="text-xs font-semibold text-ink">{{ $ctx->user?->username ?? 'Usuario eliminado' }}</span>
                                    @if ($esReportado)
                                        <span class="text-xs text-warn-text font-semibold ms-1">(reportado)</span>
                                    @endif
                                    <p class="text-ink whitespace-pre-line break-words mt-0.5">{{ $ctx->textoVisible() }}</p>
                                </li>
                            @endforeach
                        </ol>
                    </div>
                @endif

                @if ($selected->reportable instanceof App\Models\Message)
                    @can('retire', $selected->reportable)
                        <label class="flex items-center gap-3 min-h-11 cursor-pointer">
                            <x-checkbox wire:model="deleteContent" />
                            Retirar también el mensaje
                        </label>
                    @endcan
                @else
                    @can('delete', $selected->reportable)
                        <label class="flex items-center gap-3 min-h-11 cursor-pointer">
                            <x-checkbox wire:model="deleteContent" />
                            Borrar también el {{ $selected->contentLabel() }}
                        </label>
                    @endcan
                @endif

                @if ($selected->contentAuthor())
                    @can('create', [App\Models\Sanction::class, $selected->contentAuthor()])
                        <label class="flex items-center gap-3 min-h-11 cursor-pointer">
                            <x-checkbox wire:model.live="sanctionAuthor" />
                            Sancionar a {{ $selected->contentAuthor()->username }}
                        </label>

                        @if ($sanctionAuthor)
                            <div class="ps-8">
                                <x-sanction-fields model="sanctionForm" :type="$sanctionForm->type" />
                            </div>
                        @endif
                    @endcan
                @endif
            @endif
        </x-slot>

        <x-slot name="footer">
            <x-secondary-button wire:click="$set('accepting', false)">{{ __('Cancelar') }}</x-secondary-button>
            <button type="button" class="btn btn-neutral" wire:click="accept" wire:loading.attr="disabled">
                {{ __('Aceptar reporte') }}
            </button>
        </x-slot>
    </x-dialog-modal>
</section>
