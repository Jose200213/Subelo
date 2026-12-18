@props([
    'jugadores',
    'puntosDelLider',
    // Desde qué puesto se numera (la página de una temporada pinta del 4.º en adelante aparte)
    'desde' => 1,
    // Campo con los puntos que dan el nivel (en una temporada, los globales: el nivel no cambia con
    // ella). false: sin nivel (null no vale: @props pondría el valor por defecto)
    'nivelCon' => 'puntos',
    'podio' => true,
])

{{-- Tabla de liga: una fila por jugador. Desde 640 px los tres primeros suben a un podio
     (2.º · 1.º · 3.º) solo con CSS (.has-podium): el orden del HTML sigue siendo 1, 2, 3. --}}
<ol {{ $attributes->class(['standings is-ranked', 'has-podium' => $podio])->merge($desde > 1 ? ['start' => $desde] : []) }}>
    @foreach ($jugadores as $jugador)
        @php
            $puesto = $desde + $loop->index;
            $esPodio = $podio && $puesto <= 3;
            $diferencia = $puntosDelLider - $jugador->puntos;
            $perfil = route('users.show', $jugador->username);
        @endphp
        <li @class(['squad-row', 'is-podium' => $esPodio]) data-puesto="{{ $puesto }}">
            <span @class(['rank', 'is-podium' => $esPodio])>{{ $puesto }}<span class="sr-only">.º</span></span>

            <a href="{{ $perfil }}" class="shrink-0" tabindex="-1" aria-hidden="true">
                @if ($puesto === 1 && $podio)
                    <i class="fa-solid fa-crown podium-crown"></i>
                @endif
                <x-avatar :user="$jugador" :size="$esPodio ? 'size-12 sm:size-16' : 'size-10'" data-author-avatar />
            </a>

            <div class="min-w-0 flex-1">
                <a href="{{ $perfil }}"
                    @class([
                        'inline-flex items-center max-w-full min-h-11 sm:min-h-0 text-ink hover:text-brand-text transition-colors duration-150',
                        'display text-xl sm:text-[1.625rem]' => $esPodio,
                        'font-semibold' => ! $esPodio,
                    ])>
                    <span class="truncate">{{ $jugador->username }}</span>
                </a>
                @if ($nivelCon)
                    <div class="sm:mt-1">
                        <x-level-badge :nivel="App\Support\Reputacion::nivelPara((int) $jugador->{$nivelCon})" />
                    </div>
                @endif
            </div>

            <p class="squad-points">
                @if ($esPodio)
                    <x-count-up :value="$jugador->puntos" class="score text-ink text-4xl sm:text-5xl" />
                @else
                    <span class="score text-ink text-2xl">{{ $jugador->puntos }}</span>
                @endif
                <span class="text-sm text-muted">
                    {{ $jugador->puntos === 1 ? 'punto' : 'puntos' }}
                    {{-- Como en una tabla de liga: la distancia con el primero --}}
                    @if ($diferencia > 0)
                        <span class="block text-xs">a {{ $diferencia }} del líder</span>
                    @elseif ($diferencia === 0)
                        <span class="block text-xs">{{ $puesto === 1 ? 'líder' : 'empatado con el líder' }}</span>
                    @endif
                </span>
            </p>
        </li>
    @endforeach
</ol>
