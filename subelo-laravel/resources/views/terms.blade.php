<x-guest-layout>
    <x-slot name="title">Condiciones del servicio</x-slot>

    <main id="contenido" tabindex="-1" class="min-h-screen flex flex-col items-center px-4 py-10 focus:outline-none">
        <x-authentication-card-logo />

        <div class="card w-full max-w-2xl mt-8 p-6 sm:p-8 post-content">
            {!! $terms !!}
        </div>
    </main>
</x-guest-layout>
