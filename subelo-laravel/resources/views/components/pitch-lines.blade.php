{{-- Líneas de cal de un campo visto desde arriba (decorativo). Va dentro de un contenedor .pitch.
     pathLength="1" en cada forma: con .pitch-draw en el contenedor, las líneas se trazan al cargar
     (app.css, Movimiento) con un único valor de trazo para todas. --}}
<svg class="pitch-lines" viewBox="0 0 1200 600" preserveAspectRatio="xMidYMid slice" fill="none"
    stroke="currentColor" stroke-width="3" aria-hidden="true" focusable="false">
    {{-- Banda y línea de medio campo --}}
    <rect x="40" y="40" width="1120" height="520" rx="2" pathLength="1" />
    <line x1="820" y1="40" x2="820" y2="560" pathLength="1" />
    {{-- Círculo central y punto de saque --}}
    <circle cx="820" cy="300" r="118" pathLength="1" />
    <circle cx="820" cy="300" r="5" fill="currentColor" stroke="none" />
    {{-- Área grande, área pequeña y semicírculo del área (lado derecho) --}}
    <rect x="1000" y="150" width="160" height="300" pathLength="1" />
    <rect x="1100" y="225" width="60" height="150" pathLength="1" />
    <path d="M1000 240 A 90 90 0 0 0 1000 360" pathLength="1" />
    {{-- Cuartos de círculo de las esquinas --}}
    <path d="M1160 68 A 28 28 0 0 1 1132 40" pathLength="1" />
    <path d="M1132 560 A 28 28 0 0 1 1160 532" pathLength="1" />
</svg>
