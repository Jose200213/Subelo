{{-- Resumen de errores de un formulario. En el login y el registro los errores salen una sola vez:
     aquí (credenciales, demasiados intentos…) o debajo de su campo, nunca en los dos sitios. --}}
@props(['except' => []])

@php
    $messages = collect($errors->getMessages())->except($except)->flatten()->unique();
@endphp

@if ($messages->isNotEmpty())
    <div {{ $attributes->merge(['class' => 'notice notice-danger']) }} role="alert">
        <i class="fa-solid fa-circle-exclamation mt-0.5" aria-hidden="true"></i>
        <div>
            <p class="font-semibold">{{ $messages->count() === 1 ? 'Revisa este dato:' : 'Revisa estos datos:' }}</p>
            <ul class="mt-1 space-y-0.5">
                @foreach ($messages as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@endif
