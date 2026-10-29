<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('river_galleries', function (Blueprint $table) {
            $table->id();

            $table->foreignId('location_id')
                ->constrained('river_locations')
                ->cascadeOnDelete();

            $table->string('image_path', 255);
            $table->string('caption', 255);
            $table->integer('display_order');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('river_galleries');
    }
};
