<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * «MVP de la semana»: votos a posts de los últimos días agrupados por post.
     * Con (type, vote_date, object_id) es un rango del índice sin leer la tabla;
     * sin él recorría todos los votos (o calculaba los de cada post).
     */
    public function up(): void
    {
        Schema::table('votes', function (Blueprint $table) {
            $table->index(['type', 'vote_date', 'object_id'], 'votes_type_date_object_index');
        });
    }

    public function down(): void
    {
        Schema::table('votes', function (Blueprint $table) {
            $table->dropIndex('votes_type_date_object_index');
        });
    }
};
