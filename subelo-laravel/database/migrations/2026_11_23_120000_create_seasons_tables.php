<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Temporadas: un mes natural (Europe/Madrid). La actual se calcula por fecha; aquí solo quedan las
 * que se cierran (temporadas:cerrar) con su podio. Solo se guardan los tres primeros: el resto de
 * puestos se recalcula al mirar la temporada.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seasons', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('month');
            $table->string('name', 60);
            // [starts_at, ends_at): del día 1 a las 00:00 al día 1 del mes siguiente (hora de Madrid)
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->dateTime('closed_at')->nullable();
            $table->timestamps();

            $table->unique(['year', 'month'], 'seasons_year_month_unique');
        });

        Schema::create('season_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('season_id')->constrained('seasons')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('position');
            $table->unsignedInteger('points');
            $table->timestamp('created_at')->nullable();

            $table->unique(['season_id', 'position'], 'season_results_season_position_unique');
            $table->unique(['season_id', 'user_id'], 'season_results_season_user_unique');
            // Trofeos de un usuario (perfil)
            $table->index('user_id', 'season_results_user_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('season_results');
        Schema::dropIfExists('seasons');
    }
};
