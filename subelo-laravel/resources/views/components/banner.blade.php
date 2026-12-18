@props(['style' => session('flash.bannerStyle', 'success'), 'message' => session('flash.banner')])

{{-- Avisos flotantes (toasts): confirman una acción sin mover la página. Se apilan (tres como
     mucho), se anuncian a lectores de pantalla y se cierran solos a los 5 segundos, con su botón
     o con Esc; con el ratón o el foco encima esperan. Llegan de tres sitios: el mensaje flash de la sesión,
     el evento `banner-message` de Jetstream y window.toast() (resources/js/interacciones.js). --}}
<div x-data="toasts({{ Js::from(['message' => $message, 'style' => $style]) }})" x-on:toast.window="add($event.detail)"
    x-on:banner-message.window="add($event.detail)" x-on:keydown.escape.window="dismissAll()" class="toast-stack"
    role="status" aria-live="polite">
    <template x-for="toast in items" :key="toast.id">
        <div class="toast" :class="{ 'is-leaving': toast.leaving }" :data-style="toast.style"
            x-on:mouseenter="hold(toast)" x-on:mouseleave="release(toast)" x-on:focusin="hold(toast)"
            x-on:focusout="release(toast)">
            <span class="toast-icon" aria-hidden="true"><i class="fa-solid" :class="icon(toast.style)"></i></span>

            <p class="flex-1 min-w-0" x-text="toast.message"></p>

            <template x-if="toast.href">
                <a class="link shrink-0 inline-flex items-center min-h-11 sm:min-h-9 px-1 text-sm" :href="toast.href"
                    x-text="toast.label">Ver</a>
            </template>

            <button type="button" class="icon-btn shrink-0" aria-label="Cerrar aviso" title="Cerrar aviso"
                x-on:click="dismiss(toast.id)">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </div>
    </template>
</div>
