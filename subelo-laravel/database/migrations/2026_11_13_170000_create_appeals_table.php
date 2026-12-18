<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Apelaciones de sanciones: una como mucho por sanción (clave única).
     * Al resolverla se guarda quién, cuándo y una nota opcional.
     */
    public function up(): void
    {
        Schema::create('appeals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sanction_id')
                ->unique()
                ->constrained('sanctions')
                ->cascadeOnDelete();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->text('message');
            $table->string('status', 10)->default('PENDING');
            $table->foreignId('resolved_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('resolution_note', 255)->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            // La cola de los paneles: pendientes, de la más antigua a la más nueva
            $table->index(['status', 'created_at'], 'appeals_status_created_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appeals');
    }
};
