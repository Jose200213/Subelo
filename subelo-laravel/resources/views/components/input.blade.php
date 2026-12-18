@props(['disabled' => false])

{{-- El aspecto de todos los campos está en la capa base de app.css --}}
<input {{ $disabled ? 'disabled' : '' }} {!! $attributes->merge(['class' => 'shadow-xs disabled:opacity-60']) !!}>
