<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cuándo llegó el post por primera vez a las confirmaciones de «Resultado verificado».
     * El sello se calcula con las confirmaciones que tenga ahora; esta fecha solo sirve para
     * avisar al autor UNA vez (se pone con un UPDATE … WHERE verified_at IS NULL, que solo
     * gana una petición aunque lleguen dos a la vez o se quite y se vuelva a confirmar).
     */
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->timestamp('verified_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->dropColumn('verified_at');
        });
    }
};
