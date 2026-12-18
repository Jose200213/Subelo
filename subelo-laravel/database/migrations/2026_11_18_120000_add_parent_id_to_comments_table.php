<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Respuestas a comentarios (hilos): el comentario al que cuelga, o NULL si es de primer nivel.
     * Borrar un comentario borra en la BD sus respuestas (cascada); lo que cuelga de ellas sin
     * clave foránea (votos, reportes, menciones y avisos) lo limpia App\Support\Limpieza.
     * Los comentarios que ya existen quedan como de primer nivel.
     */
    public function up(): void
    {
        Schema::table('comments', function (Blueprint $table) {
            $table->unsignedInteger('parent_id')->nullable()->after('post_id');
            $table->index('parent_id');
            $table->foreign('parent_id')->references('comment_id')->on('comments')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('comments', function (Blueprint $table) {
            $table->dropForeign(['parent_id']);
            $table->dropIndex(['parent_id']);
            $table->dropColumn('parent_id');
        });
    }
};
