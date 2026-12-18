<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Índices que justifican consultas reales de la portada:
     * - votes(type, object_id): contar los votos de cada post o comentario y ordenar
     *   por votos. El índice único existente empieza por user_id y no sirve para eso.
     * - posts(creation_date): orden "Más recientes" y filtros por fecha.
     */
    public function up(): void
    {
        Schema::table('votes', function (Blueprint $table) {
            $table->index(['type', 'object_id'], 'votes_type_object_index');
        });

        Schema::table('posts', function (Blueprint $table) {
            $table->index('creation_date', 'posts_creation_date_index');
        });
    }

    public function down(): void
    {
        Schema::table('votes', function (Blueprint $table) {
            $table->dropIndex('votes_type_object_index');
        });

        Schema::table('posts', function (Blueprint $table) {
            $table->dropIndex('posts_creation_date_index');
        });
    }
};
