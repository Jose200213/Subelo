@props(['post', 'plazas' => true])

{{-- «Qué buscas»: el tipo del post (Post::KINDS). Neutra y sin color de deporte; la crónica es el
     tipo normal y no se marca (sería ruido en cada fila). No consulta nada. --}}
@if (($post->kind ?? App\Models\Post::DEFAULT_KIND) !== App\Models\Post::DEFAULT_KIND)
    @php
        $tipo = $post->kindInfo();
        // «Faltan jugadores» con plazas: cuántas quedan (de signups_count, en forCards). En el
        // detalle no: allí lo cuenta la convocatoria, que cambia sin recargar
        $libres = $plazas ? $post->slotsLeft() : null;
        $texto = match (true) {
            $libres === 0 => 'Equipo completo',
            $libres === 1 => 'Falta 1 jugador',
            $libres !== null => "Faltan {$libres} jugadores",
            default => $tipo['nombre'],
        };
    @endphp
    <span {{ $attributes->merge(['class' => 'kind-chip kind-'.$post->kind, 'data-full' => $libres === 0 ? 'true' : null]) }}>
        <i class="fa-solid {{ $libres === 0 ? 'fa-people-group' : $tipo['icono'] }}" aria-hidden="true"></i>
        <span><span class="sr-only">Tipo: </span>{{ $texto }}</span>
    </span>
@endif
