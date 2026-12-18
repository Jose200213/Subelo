@props(['position', 'size' => 'md'])

{{-- Trofeo de temporada: copa en oro, plata o bronce (tokens --trophy-*), con su nombre para
     lectores de pantalla. Neutro: no se pulsa. --}}
@php($trofeo = App\Models\SeasonResult::TROFEOS[$position] ?? null)
@if ($trofeo)
    <span {{ $attributes->class(['trophy', 'trophy-'.$trofeo['slug'], 'is-'.$size]) }} title="{{ $trofeo['nombre'] }} · {{ $trofeo['puesto'] }} puesto">
        <i class="fa-solid fa-trophy" aria-hidden="true"></i>
        <span class="sr-only">{{ $trofeo['nombre'] }} ({{ $trofeo['puesto'] }} puesto)</span>
    </span>
@endif
