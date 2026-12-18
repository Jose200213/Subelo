{{-- Botón de acción destructiva: solo dentro de una confirmación (.btn .btn-danger) --}}
<button {{ $attributes->merge(['type' => 'button', 'class' => 'btn btn-danger']) }}>
    {{ $slot }}
</button>
