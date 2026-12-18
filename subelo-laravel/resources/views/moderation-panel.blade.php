<x-app-layout>
    <x-slot name="title">Panel de moderación</x-slot>

    <x-panel-layout title="Panel de moderación"
        intro="Reportes sobre contenido de usuarios, apelaciones, sanciones e historial, y posts del foro.">
        {{-- Cola de reportes --}}
        <livewire:report-queue />

        {{-- Cola de apelaciones (solo de usuarios con rol USER) --}}
        <livewire:appeal-queue />

        {{-- Usuarios (sancionar y ver historial) --}}
        <x-manage-users :users="$users" />

        {{-- Posts --}}
        <x-manage-posts :posts="$posts" />
    </x-panel-layout>
</x-app-layout>
