<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Posts guardados («Guardados»): un usuario guarda un post como mucho una vez.
     * Si se borra el usuario o el post, sus marcadores se van con ellos.
     */
    public function up(): void
    {
        Schema::create('bookmarks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->foreignId('post_id')
                ->constrained('posts', 'post_id')
                ->cascadeOnDelete();
            $table->timestamps();

            // Un marcador por usuario y post; sirve también para «¿lo tengo guardado?»
            $table->unique(['user_id', 'post_id'], 'bookmarks_user_post_unique');
            // La página de guardados: los de un usuario, del más reciente al más antiguo
            $table->index(['user_id', 'created_at'], 'bookmarks_user_created_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookmarks');
    }
};
