<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * La campana (cada 10 s por pestaña abierta) y el contador del menú móvil piden
     * las no leídas de un usuario: contarlas y las 5 más recientes. Con este índice
     * es un rango ya ordenado; sin él, con miles de avisos, recorría y ordenaba
     * todos los del usuario.
     */
    public function up(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->index(['notifiable_type', 'notifiable_id', 'read_at', 'created_at'], 'notifications_unread_index');
        });
    }

    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->dropIndex('notifications_unread_index');
        });
    }
};
