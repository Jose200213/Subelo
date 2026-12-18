{{-- Tarjeta base. En móvil ocupa todo el ancho (sin bordes laterales) y en escritorio lleva radio y sombra --}}
<div {{ $attributes->merge(['class' => 'card w-full p-5 sm:p-6 space-y-3 max-sm:rounded-none max-sm:border-x-0']) }}>
    {{ $slot }}
</div>
