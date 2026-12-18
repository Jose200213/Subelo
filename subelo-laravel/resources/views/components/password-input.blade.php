@props(['id'])

{{-- Campo de contraseña con botón para verla mientras se escribe (evita errores al teclear,
     sobre todo en móvil). Estilos en app.css: .password-field --}}
<div class="password-field mt-1" x-data="{ visible: false }">
    <input id="{{ $id }}" type="password" x-bind:type="visible ? 'text' : 'password'"
        {{ $attributes->merge(['class' => 'block w-full shadow-xs disabled:opacity-60']) }}>

    <button type="button" class="icon-btn" x-on:click="visible = ! visible" x-bind:aria-pressed="visible.toString()"
        aria-pressed="false" aria-label="Mostrar la contraseña" title="Mostrar u ocultar la contraseña">
        <i class="fa-solid fa-eye" x-show="! visible" aria-hidden="true"></i>
        <i class="fa-solid fa-eye-slash" x-show="visible" x-cloak aria-hidden="true"></i>
    </button>
</div>
