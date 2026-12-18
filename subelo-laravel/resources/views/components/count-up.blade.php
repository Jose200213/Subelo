@props(['value'])

{{-- Cifra que cuenta desde 0 la primera vez que se ve (resources/js/interacciones.js, countUp).
     La cifra real va siempre en el HTML para lectores de pantalla (sr-only) y la animación solo
     toca una copia con aria-hidden: dentro de una región aria-live no se anuncia ningún paso.
     Sin JavaScript o con movimiento reducido, la copia ya muestra la cifra real. --}}
<span {{ $attributes }} data-countup="{{ (int) $value }}"><span class="sr-only">{{ (int) $value }}</span><span aria-hidden="true">{{ (int) $value }}</span></span>
