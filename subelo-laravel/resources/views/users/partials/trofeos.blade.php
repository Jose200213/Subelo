{{-- Trofeos de temporada: solo se muestran si el usuario ha conseguido algún podio --}}
@if ($trofeos->isNotEmpty())
    <section id="trofeos" class="album-section scroll-mt-24" aria-labelledby="trofeos-titulo" data-reveal>
        <div class="album-section-head">
            <div class="flex items-baseline gap-2.5">
                <h2 id="trofeos-titulo" class="display text-ink">Trofeos de temporada</h2>
                <span class="album-section-meta tabular-nums">{{ $trofeos->count() }} {{ $trofeos->count() === 1 ? 'podio' : 'podios' }}</span>
            </div>
            <a href="{{ route('seasons.index') }}" class="link inline-flex items-center min-h-11 sm:min-h-0 text-sm">Temporadas</a>
        </div>

        <ul class="trophy-stickers">
            @foreach ($trofeos as $idx => $trofeo)
                @php
                    $temporada = new App\Support\Temporada((int) $trofeo->year, (int) $trofeo->month);
                    $infoTrofeo = App\Models\SeasonResult::TROFEOS[$trofeo->position];
                    $tilt = $inclinacionesTrofeo[$idx % count($inclinacionesTrofeo)];
                @endphp
                <li class="trophy-sticker trophy-item" data-trophy="{{ $infoTrofeo['slug'] }}"
                    style="--tilt: {{ $tilt }}; --stick-d: {{ $idx * 110 }}ms" data-sticker="scroll">
                    <span class="peel-corner" aria-hidden="true"></span>
                    <div class="trophy-sticker-inner">
                        <div class="trophy-band">
                            <span>Edición {{ $infoTrofeo['nombre'] }}</span>
                            <span class="score">{{ $infoTrofeo['puesto'] }}</span>
                        </div>
                        <div class="trophy-center">
                            <div class="trophy-cup-frame" aria-hidden="true">
                                <x-trophy :position="$trofeo->position" size="lg" class="trophy-cup" />
                            </div>
                            <span class="trophy-pos score">{{ $infoTrofeo['puesto'] }}</span>
                            <p class="trophy-season">
                                <a href="{{ route('seasons.show', $temporada->slug()) }}" class="trophy-link">
                                    {{ $temporada->nombreCompleto() }}
                                </a>
                            </p>
                            <p class="trophy-pts tabular-nums">
                                {{ $infoTrofeo['nombre'] }} · {{ $infoTrofeo['puesto'] }} puesto con {{ $trofeo->points }} {{ $trofeo->points === 1 ? 'punto' : 'puntos' }}
                            </p>
                        </div>
                    </div>
                </li>
            @endforeach
        </ul>
    </section>
@endif
