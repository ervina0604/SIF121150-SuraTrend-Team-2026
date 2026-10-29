<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('image_caption_analyses', function (Blueprint $table) {
            $table->id();

            $table->foreignId('post_id')
                ->constrained('posts')
                ->cascadeOnDelete();

            $table->foreignId('image_id')
                ->constrained('post_images')
                ->cascadeOnDelete();

            $table->decimal('relevance_score', 10, 4);
            $table->string('model_name', 255);
            $table->string('model_version', 255);
            $table->timestamp('analyzed_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('image_caption_analyses');
    }
};
