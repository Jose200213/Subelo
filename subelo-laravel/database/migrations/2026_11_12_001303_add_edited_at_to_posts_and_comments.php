<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Fecha de la última edición (para la marca "(editado)").
     * Posts y comentarios no usan timestamps de Laravel, por eso una columna propia.
     */
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->timestamp('edited_at')->nullable()->after('creation_date');
        });

        Schema::table('comments', function (Blueprint $table) {
            $table->timestamp('edited_at')->nullable()->after('creation_date');
        });
    }

    public function down(): void
    {
        Schema::table('posts', fn (Blueprint $table) => $table->dropColumn('edited_at'));
        Schema::table('comments', fn (Blueprint $table) => $table->dropColumn('edited_at'));
    }
};
