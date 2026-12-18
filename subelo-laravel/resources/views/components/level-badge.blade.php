@props(['nivel', 'onDark' => false])

{{-- Insignia de nivel de reputación. $nivel es una entrada de App\Support\Reputacion::NIVELES.
     No se pulsa: es neutra (estilos en app.css, .level-badge) --}}
<span {{ $attributes->class(['level-badge', "level-{$nivel['slug']}", 'level-badge-on-dark' => $onDark]) }} data-level="{{ $nivel['slug'] }}">
    <i class="fa-solid {{ $nivel['icono'] }}" aria-hidden="true"></i>
    <span><span class="sr-only">Nivel: </span>{{ $nivel['nombre'] }}</span>
</span>
