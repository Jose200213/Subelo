{{-- Página 02 del álbum: colección de 6 medallas en rejilla 3+3 --}}
<section class="book-page book-page-right" aria-labelledby="medallas-titulo">
    <div class="page-running-head medals-title-row">
        <h2 id="medallas-titulo" class="display">Medallas</h2>
        <span class="medals-count tabular-nums">{{ $medallasOk }} de {{ count($medallas) }}</span>
    </div>

    <div class="page-right-main">
        <ol class="album-slots">
            @foreach ($medallas as $idx => $medalla)
                @php
                    $num = str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT);
                    $tilt = $inclinaciones[$idx % count($inclinaciones)];
                @endphp
                <li @class(['medal', 'is-pending' => ! $medalla['obtenida']]) data-medal="{{ $medalla['slug'] }}">
                    {{-- Hueco numerado del álbum (visible cuando la medalla está pendiente) --}}
                    <div class="slot-head">
                        <span class="slot-num score">{{ $num }}</span>
                        @unless ($medalla['obtenida'])
                            <span class="slot-pending-dot" aria-hidden="true"></span>
                        @endunless
                    </div>

                    <div class="slot-silhouette" aria-hidden="true">
                        <i class="fa-solid {{ $medalla['icono'] }}"></i>
                    </div>

                    <div class="slot-empty-copy">
                        <p class="slot-empty-title">
                            <span>{{ $medalla['nombre'] }}</span>
                            @unless ($medalla['obtenida'])
                                <span class="medal-state">Pendiente</span>
                            @endunless
                        </p>
                        <p class="slot-empty-desc">{{ $medalla['descripcion'] }}</p>
                    </div>

                    @if ($medalla['obtenida'])
                        <div class="sticker-card" style="--tilt: {{ $tilt }}; --stick-d: {{ 180 + $idx * 110 }}ms" data-sticker="spread1">
                            <span class="peel-corner" aria-hidden="true"></span>
                            <div class="sticker-inner">
                                <div class="sticker-art">
                                    <span class="sticker-art-num score">Nº {{ $num }}</span>
                                    <span class="medal-icon sticker-art-icon" aria-hidden="true">
                                        <i class="fa-solid {{ $medalla['icono'] }}"></i>
                                    </span>
                                </div>
                                <div class="sticker-caption">
                                    <p class="sticker-name">{{ $medalla['nombre'] }}</p>
                                    <p class="sticker-desc">{{ $medalla['descripcion'] }}</p>
                                </div>
                            </div>
                        </div>
                    @endif
                </li>
            @endforeach
        </ol>
    </div>

    <div class="page-folio">
        <span class="collection-pips" aria-hidden="true">
            @foreach ($medallas as $medalla)
                <span @class(['pip', 'is-on' => $medalla['obtenida']])></span>
            @endforeach
        </span>
        <span class="page-num score">Pág. 02</span>
    </div>

    {{-- Esquina inferior derecha clicable para pasar a la doble página 2 --}}
    <button type="button" class="page-corner-btn is-next" data-album-next
        aria-label="Pasar a las páginas 3 y 4" title="Pasar página (3–4)">
        <span class="page-corner-fold" aria-hidden="true"></span>
        <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
    </button>
</section>
