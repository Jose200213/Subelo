<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comments', function (Blueprint $table) {
            
            $table->increments('comment_id');

            // Campos de contenido y fecha
            $table->text('content');
            $table->timestamp('creation_date')->useCurrent();

            // post_id como BIGINT UNSIGNED, igual que posts.post_id
            $table->foreignId('post_id')
                  ->constrained('posts', 'post_id')
                  ->cascadeOnDelete();

            // user_id como BIGINT UNSIGNED, igual que users.id
            $table->foreignId('user_id')
                  ->constrained('users')
                  ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comments');
    }
};
