<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Encuestas: una por post como mucho (en cualquier tipo), de 2 a 5 opciones y un voto por persona
 * (se puede cambiar mientras esté abierta). Todo se va en cascada con el post, la encuesta, la
 * opción o el usuario; App\Support\Limpieza lo borra además en bloque, como el resto.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('polls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->unique()->constrained('posts', 'post_id')->cascadeOnDelete();
            // Cierre opcional (hora de Madrid); sin fecha, abierta mientras exista el post
            $table->dateTime('closes_at')->nullable();
            $table->timestamps();
        });

        Schema::create('poll_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('poll_id')->constrained('polls')->cascadeOnDelete();
            $table->string('text', 80);
            $table->unsignedTinyInteger('position');

            $table->unique(['poll_id', 'position'], 'poll_options_poll_position_unique');
        });

        Schema::create('poll_votes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('poll_id')->constrained('polls')->cascadeOnDelete();
            $table->foreignId('poll_option_id')->constrained('poll_options')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            // Un voto por persona y encuesta (cambiar de opción actualiza la fila)
            $table->unique(['poll_id', 'user_id'], 'poll_votes_poll_user_unique');
            // Recuento por opción y limpieza al borrar un usuario
            $table->index('poll_option_id', 'poll_votes_option_index');
            $table->index('user_id', 'poll_votes_user_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('poll_votes');
        Schema::dropIfExists('poll_options');
        Schema::dropIfExists('polls');
    }
};
