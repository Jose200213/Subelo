<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Índices compuestos de cobertura detectados en el benchmark de 100.000 posts / 1.000.000 votos:
 * - `votes (type, object_id, user_id, value)`: cubre recuentos de votos, reputación y perfil sin leer filas de tabla.
 * - `votes (type, vote_date, object_id, user_id)`: cubre «MVP de la semana» y «Temporadas» desde el índice.
 * - `posts (creation_date, post_id)`: ordenación «Más recientes» con lectura inversa sin filesort.
 * - `posts (province_id, kind, creation_date)`: filtra «Cerca de ti» y hojas de provincia del mapa.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('votes', function (Blueprint $table) {
            $table->index(['type', 'object_id', 'user_id', 'value'], 'votes_type_object_user_value_idx');
            $table->index(['type', 'vote_date', 'object_id', 'user_id'], 'votes_type_date_object_user_idx');
        });

        Schema::table('posts', function (Blueprint $table) {
            $table->index(['creation_date', 'post_id'], 'posts_creation_date_post_id_idx');
            $table->index(['province_id', 'kind', 'creation_date'], 'posts_province_kind_date_idx');
        });
    }

    public function down(): void
    {
        Schema::table('votes', function (Blueprint $table) {
            $table->dropIndex('votes_type_object_user_value_idx');
            $table->dropIndex('votes_type_date_object_user_idx');
        });

        Schema::table('posts', function (Blueprint $table) {
            $table->dropIndex('posts_creation_date_post_id_idx');
            $table->dropIndex('posts_province_kind_date_idx');
        });
    }
};
