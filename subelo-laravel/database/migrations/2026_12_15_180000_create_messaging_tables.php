<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Mensajería privada 1 a 1 (con contexto opcional de un post) y chat de grupo
 * para convocatorias «Faltan jugadores», más bloqueos entre usuarios.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conversations', function (Blueprint $table) {
            $table->id();
            // 'direct' (1 a 1) o 'signup' (chat de convocatoria «Faltan jugadores»)
            $table->string('kind', 20);
            // Obligatorio y único en 'signup'; null en 'direct' (MariaDB y SQLite permiten varios NULL)
            $table->foreignId('post_id')->nullable()->unique()->constrained('posts', 'post_id')->cascadeOnDelete();
            // En 'direct': «menorId-mayorId» para garantizar una sola conversación por pareja; null en 'signup'
            $table->string('pair_key', 40)->nullable()->unique();
            $table->timestamp('last_message_at')->nullable()->index();
            $table->timestamps();

            $table->index(['kind', 'last_message_at'], 'conversations_kind_last_message_index');
        });

        Schema::create('conversation_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained('conversations')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('last_read_at')->nullable();
            $table->timestamps();

            $table->unique(['conversation_id', 'user_id'], 'conversation_user_unique');
            $table->index(['user_id', 'last_read_at'], 'conversation_user_user_read_index');
        });

        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained('conversations')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->text('body');
            // Post opcional de contexto («Sobre: título»); si el post se borra, el mensaje sigue existiendo
            $table->foreignId('post_id')->nullable()->constrained('posts', 'post_id')->nullOnDelete();
            // Borrado propio o retirada por moderación: la fila permanece para mostrar el aviso en el hilo
            $table->timestamp('deleted_at')->nullable();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['conversation_id', 'created_at'], 'messages_conversation_created_index');
            $table->index('user_id', 'messages_user_index');
        });

        Schema::create('user_blocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('blocker_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('blocked_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['blocker_id', 'blocked_id'], 'user_blocks_pair_unique');
            $table->index('blocked_id', 'user_blocks_blocked_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_blocks');
        Schema::dropIfExists('messages');
        Schema::dropIfExists('conversation_user');
        Schema::dropIfExists('conversations');
    }
};
