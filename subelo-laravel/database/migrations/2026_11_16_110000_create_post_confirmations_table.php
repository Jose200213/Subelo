<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * «Yo estuve allí»: un usuario confirma que vio el partido de una crónica, una vez
     * como mucho (clave única). Si se borra el usuario o el post, se van con ellos.
     */
    public function up(): void
    {
        Schema::create('post_confirmations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('post_id')->constrained('posts', 'post_id')->cascadeOnDelete();
            $table->timestamps();

            // Una por usuario y post; sirve también para «¿la he confirmado?»
            $table->unique(['user_id', 'post_id'], 'post_confirmations_user_post_unique');
            // El contador de cada post (forCards)
            $table->index('post_id', 'post_confirmations_post_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('post_confirmations');
    }
};
