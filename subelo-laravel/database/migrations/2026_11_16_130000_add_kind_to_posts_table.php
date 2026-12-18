<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * «Qué buscas»: el tipo de post (crónica, debate, faltan jugadores, busco rival; los valores
     * válidos están en Post::KINDS). Los posts que ya existen quedan como crónica por el valor
     * por defecto. Índice para el filtro del Inicio.
     */
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->string('kind', 20)->default('cronica');
            $table->index('kind', 'posts_kind_index');
        });
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->dropIndex('posts_kind_index');
            $table->dropColumn('kind');
        });
    }
};
