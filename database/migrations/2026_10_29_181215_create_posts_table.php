<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('posts', function (Blueprint $table) {
            $table->id();

            $table->foreignId('location_id')
                ->constrained('river_locations')
                ->cascadeOnDelete();

            $table->enum('source_type', ['instagram', 'berita']);
            $table->string('source_post_id', 255);
            $table->longText('caption');
            $table->string('source_url', 255);
            $table->string('author_or_source_name', 255);
            $table->integer('likes_count')->nullable();
            $table->integer('comments_count')->nullable();
            $table->timestamp('upload_date');
            $table->boolean('is_river_related')->default(false);
            $table->string('detected_river', 255);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('posts');
    }
};
