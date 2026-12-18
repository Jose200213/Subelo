@props(['post', 'live' => false])

{{-- Sello «Resultado verificado»: tres o más personas confirman que estuvieron en el partido.
     Sale de confirmations_count (Post::forCards): aquí no se consulta nada.
     Con live (detalle del post), se enciende o se apaga al confirmar sin recargar. --}}
@php($verificado = $post->isVerified())

@if ($live)
    <span {{ $attributes->merge(['class' => 'verified-badge']) }} x-data="{ on: @js($verificado) }" x-show="on"
        @unless ($verificado) style="display: none" @endunless
        x-on:post-confirmation-changed.window="if ($event.detail.postId === {{ $post->post_id }}) on = $event.detail.verified"
        title="Al menos {{ App\Models\Post::CONFIRMATIONS_TO_VERIFY }} personas confirman que estuvieron en el partido">
        <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
        Resultado verificado
    </span>
@elseif ($verificado)
    <span {{ $attributes->merge(['class' => 'verified-badge']) }}
        title="Al menos {{ App\Models\Post::CONFIRMATIONS_TO_VERIFY }} personas confirman que estuvieron en el partido">
        <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
        Resultado verificado
    </span>
@endif
