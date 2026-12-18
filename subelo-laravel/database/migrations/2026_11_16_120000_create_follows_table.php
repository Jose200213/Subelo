<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Seguir a otros usuarios: una fila por pareja (clave única). Nadie se sigue a sí mismo
     * (lo impiden FollowPolicy y FollowUser). Si se borra cualquiera de los dos, se va.
     */
    public function up(): void
    {
        Schema::create('follows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('follower_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('followed_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('created_at')->nullable();

            // Una por pareja; también sirve para «a quién sigo» (pestaña Siguiendo del Inicio)
            $table->unique(['follower_id', 'followed_id'], 'follows_pair_unique');
            // «Quién me sigue» (contador de seguidores del perfil)
            $table->index('followed_id', 'follows_followed_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('follows');
    }
};
