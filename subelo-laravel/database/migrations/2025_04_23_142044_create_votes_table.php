<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('votes', function (Blueprint $table) {
            $table->increments('vote_id');

            // user_id como BIGINT UNSIGNED referenciando users.id
            $table->foreignId('user_id')
                  ->constrained('users')      // asume users.id
                  ->cascadeOnDelete();

            // no añadimos FK para object_id (polimórfico)
            $table->enum('type', ['POST','COMMENT']);
            $table->unsignedInteger('object_id');

            $table->tinyInteger('value');
            $table->timestamp('vote_date')->useCurrent();

            // restricción para evitar votos duplicados
            $table->unique(['user_id','type','object_id'], 'unique_vote');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('votes');
    }
};

