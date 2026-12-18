{{-- Botón de tema claro/oscuro. La lógica está en resources/js/app.js (toggleTheme) --}}
<button type="button" x-data="{ dark: document.documentElement.classList.contains('dark') }"
    x-on:theme-changed.window="dark = $event.detail.dark" x-on:click="toggleTheme()"
    x-bind:aria-pressed="dark.toString()" x-bind:title="dark ? 'Cambiar a tema claro' : 'Cambiar a tema oscuro'"
    x-bind:aria-label="dark ? 'Cambiar a tema claro' : 'Cambiar a tema oscuro'" aria-label="Cambiar tema"
    title="Cambiar tema" {{ $attributes->merge(['class' => 'icon-btn theme-toggle']) }}>
    <span class="grid place-items-center" aria-hidden="true">
        <i class="fa-solid fa-sun theme-icon theme-icon-sun"></i>
        <i class="fa-solid fa-moon theme-icon theme-icon-moon"></i>
    </span>
</button>
