@props(['on'])

<div x-data="{ shown: false, timeout: null }" x-init="@this.on('{{ $on }}', () => { clearTimeout(timeout);
    shown = true;
    timeout = setTimeout(() => { shown = false }, 2500); })" x-show="shown"
    x-transition:leave="transition-opacity duration-500" x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0" style="display: none;" role="status"
    {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 text-sm font-medium text-brand-text']) }}>
    <i class="fa-solid fa-check" aria-hidden="true"></i>
    {{ $slot->isEmpty() ? 'Guardado.' : $slot }}
</div>
