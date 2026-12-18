<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Ciudades (mapa y «Cerca de ti»): una lista cerrada de ciudades con el centro de cada una. La gente
// elige su ciudad (opcional) y una convocatoria puede decir en qué ciudad se juega. Solo ciudad:
// nunca dirección ni GPS.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cities', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            // Para las direcciones del mapa (#/andalucia/cadiz)
            $table->string('slug', 80)->unique();
            $table->string('province', 60);
            $table->string('community', 60);
            // Centro de la ciudad (grados): basta para distancias entre ciudades
            $table->decimal('latitude', 8, 5);
            $table->decimal('longitude', 8, 5);
        });

        Schema::table('users', function (Blueprint $table) {
            // Opcional; si se borrara una ciudad, la cuenta se queda sin ciudad
            $table->foreignId('city_id')->nullable()->constrained('cities')->nullOnDelete();
        });

        Schema::table('posts', function (Blueprint $table) {
            // Solo en convocatorias («Faltan jugadores»): dónde se juega. El resto sale de su autor
            $table->foreignId('city_id')->nullable()->after('location')->constrained('cities')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('city_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('city_id');
        });

        Schema::dropIfExists('cities');
    }
};
