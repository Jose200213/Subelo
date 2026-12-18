<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * «¡Me apunto!»: quién ocupa una plaza de un post «Faltan jugadores». Una por usuario y post
     * (clave única); que no se pasen de las plazas lo controla SignUpForPost bloqueando el post.
     * Si se borra el usuario o el post, se van con ellos.
     */
    public function up(): void
    {
        Schema::create('post_signups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained('posts', 'post_id')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('created_at')->nullable();

            // Una por post y usuario; sirve también para contar las de cada post (forCards)
            $table->unique(['post_id', 'user_id'], 'post_signups_post_user_unique');
            // «¿Me he apuntado?» y la cascada al borrar un usuario
            $table->index('user_id', 'post_signups_user_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('post_signups');
    }
};
