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
        Schema::create('posts', function (Blueprint $table) {
            $table->bigIncrements('post_id');
            $table->string('title', 255);
            $table->text('content');
            $table->timestamp('creation_date')->useCurrent();
        
            // user_id como BIGINT UNSIGNED, igual que users.id
            $table->foreignId('user_id')
                  ->constrained('users')
                  ->cascadeOnDelete();
        
            // category_id como BIGINT UNSIGNED, igual que categories.id
            $table->foreignId('category_id')
                  ->nullable()
                  ->constrained('categories', 'category_id')
                  ->nullOnDelete();
            

        });
        
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('posts');
    }
};
