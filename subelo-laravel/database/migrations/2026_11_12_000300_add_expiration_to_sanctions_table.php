<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Fin de la suspensión (null = sin fecha de fin, como un baneo o un aviso)
     * y, si un admin la levanta antes de tiempo, quién y cuándo (se conserva
     * en el historial en lugar de borrarla).
     */
    public function up(): void
    {
        Schema::table('sanctions', function (Blueprint $table) {
            $table->timestamp('expires_at')->nullable()->after('reason');
            $table->timestamp('revoked_at')->nullable()->after('expires_at');
            $table->foreignId('revoked_by')
                ->nullable()
                ->after('revoked_at')
                ->constrained('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('sanctions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('revoked_by');
            $table->dropColumn(['expires_at', 'revoked_at']);
        });
    }
};
