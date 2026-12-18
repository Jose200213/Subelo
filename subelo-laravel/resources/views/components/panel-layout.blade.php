@props(['title', 'intro', 'showAudit' => false])

{{-- Estructura común de los paneles de administración y moderación.
     La fila de secciones (.panel-nav) se queda pegada bajo la cabecera al bajar por el panel. --}}
<div class="max-w-6xl mx-auto py-6 lg:py-10 space-y-4">
    <div class="px-4 sm:px-6">
        <h1 class="display text-4xl sm:text-5xl text-ink">{{ $title }}</h1>
        <p class="mt-1 text-muted">{{ $intro }}</p>
    </div>

    <nav aria-label="Secciones del panel" class="panel-nav">
        <ul class="sport-strip flex gap-2 overflow-x-auto no-scrollbar px-4 sm:px-6">
            <li><a href="#reportes" class="filter-chip is-all"><i class="fa-solid fa-flag text-muted" aria-hidden="true"></i> Reportes</a></li>
            <li><a href="#apelaciones" class="filter-chip is-all"><i class="fa-solid fa-scale-balanced text-muted" aria-hidden="true"></i> Apelaciones</a></li>
            <li><a href="#usuarios" class="filter-chip is-all"><i class="fa-solid fa-users text-muted" aria-hidden="true"></i> Usuarios</a></li>
            <li><a href="#posts" class="filter-chip is-all"><i class="fa-solid fa-newspaper text-muted" aria-hidden="true"></i> Posts</a></li>
            @if ($showAudit)
                <li><a href="#equipo" class="filter-chip is-all"><i class="fa-solid fa-user-shield text-muted" aria-hidden="true"></i> Equipo</a></li>
                <li><a href="#registro" class="filter-chip is-all"><i class="fa-solid fa-clock-rotate-left text-muted" aria-hidden="true"></i> Registro</a></li>
            @endif
        </ul>
    </nav>

    <div class="sm:px-6 pt-2 space-y-12">
        {{ $slot }}
    </div>
</div>
