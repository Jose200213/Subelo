{{-- Botón principal (estilos en resources/css/app.css: .btn .btn-primary) --}}
<button {{ $attributes->merge(['type' => 'submit', 'class' => 'btn btn-primary']) }}>
    {{ $slot }}
</button>
