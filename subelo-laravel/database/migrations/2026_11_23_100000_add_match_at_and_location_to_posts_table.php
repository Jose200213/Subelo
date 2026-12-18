<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Convocatorias con calendario: cuándo y dónde se juega un «Faltan jugadores». Las convocatorias
// anteriores no tienen fecha (columnas vacías) y siguen funcionando como antes.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            // Hora de Europe/Madrid (APP_TIMEZONE), como el resto de fechas de la base
            $table->dateTime('match_at')->nullable()->after('slots');
            $table->string('location', 120)->nullable()->after('match_at');
        });
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->dropColumn(['match_at', 'location']);
        });
    }
};
