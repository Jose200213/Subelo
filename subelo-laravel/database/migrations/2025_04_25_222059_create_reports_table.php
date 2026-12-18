<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('reports', function (Blueprint $table) {
            $table->id();                                   // BIGINT UNSIGNED auto-increment
            $table->foreignId('reporter_id')
                  ->constrained('users')
                  ->cascadeOnDelete();
            $table->morphs('reportable');                   // crea reportable_id (BIGINT), reportable_type (VARCHAR)
            $table->string('reason', 255);
            $table->enum('status', ['PENDING','ACCEPTED','REJECTED'])
                  ->default('PENDING');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};
