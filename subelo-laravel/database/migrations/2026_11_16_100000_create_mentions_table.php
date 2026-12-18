<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menciones @usuario en posts y comentarios: una fila por usuario y contenido.
     * La clave única hace que el aviso salga una sola vez aunque se edite el texto
     * o se guarde dos veces a la vez. El contenido es polimórfico (POST/COMMENT,
     * como votos y reportes): lo limpia App\Support\Limpieza al borrarlo.
     */
    public function up(): void
    {
        Schema::create('mentions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('mentionable_type', 10);
            $table->unsignedBigInteger('mentionable_id');
            $table->timestamp('created_at')->nullable();

            $table->unique(['mentionable_type', 'mentionable_id', 'user_id'], 'mentions_content_user_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mentions');
    }
};
