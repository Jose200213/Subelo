<!DOCTYPE html>
<html lang="es">

<head>
    @include('layouts.partials.head')
</head>

<body class="min-h-screen">
    <a href="#contenido" class="skip-link">Saltar al contenido</a>

    {{ $slot }}

    @livewireScripts
</body>

</html>
