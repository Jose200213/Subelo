@props(['post'])

{{-- Fecha corta de una convocatoria con calendario («dom 24, 20:00») para filas y fichas. Sale de
     las columnas del propio post: no consulta nada. Las convocatorias sin fecha no pintan nada. --}}
@if ($post->hasMatchDate())
    @php($jugado = $post->isPlayed())
    <span {{ $attributes->merge(['class' => 'match-date'.($jugado ? ' is-played' : '')]) }}
        title="{{ ($jugado ? 'Se jugó el ' : 'Se juega el ').$post->match_at->format('d/m/Y \a \l\a\s H:i') }}{{ $post->location ? ' · '.$post->location : '' }}">
        <i class="fa-regular {{ $jugado ? 'fa-calendar-check' : 'fa-calendar' }}" aria-hidden="true"></i>
        <time datetime="{{ $post->match_at->toIso8601String() }}"><span class="sr-only">{{ $jugado ? 'Ya jugado: ' : 'Partido: ' }}</span>{{ $post->matchShortLabel() }}</time>
    </span>
@endif
