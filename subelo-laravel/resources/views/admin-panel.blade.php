<x-app-layout>
    <x-slot name="title">Panel de administración</x-slot>

    <x-panel-layout title="Panel de administración"
        intro="Reportes y apelaciones pendientes, usuarios (roles, sanciones y bajas), posts y registro de actividad."
        :show-audit="true">
        {{-- Cola de reportes --}}
        <livewire:report-queue />

        {{-- Cola de apelaciones de suspensiones --}}
        <livewire:appeal-queue />

        {{-- Usuarios --}}
        <x-manage-users :users="$users" />

        {{-- Posts --}}
        <x-manage-posts :posts="$posts" />

        {{-- Registro de actividad de moderación (solo administradores) --}}
        <livewire:audit-log-table />
    </x-panel-layout>
</x-app-layout>
