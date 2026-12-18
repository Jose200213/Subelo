<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Temporadas: cada día a las 00:10 de Madrid cierra las que hayan terminado (el día 1, el mes
// anterior). A diario y no solo el día 1: si ese día no se ejecuta, el siguiente lo recupera; el
// resto de días no hace nada. En local lo lanza `schedule:work` (incluido en `composer run dev`)
Schedule::command('temporadas:cerrar')
    ->dailyAt('00:10')
    ->timezone('Europe/Madrid')
    ->withoutOverlapping();

// Demo: las convocatorias de las cuentas de ejemplo que ya se han jugado pasan a la semana
// siguiente (misma hora y día), para que el mapa y «Cerca de ti» no se queden vacíos con el tiempo
Schedule::command('demo:partidos')
    ->dailyAt('00:20')
    ->timezone('Europe/Madrid')
    ->withoutOverlapping();
