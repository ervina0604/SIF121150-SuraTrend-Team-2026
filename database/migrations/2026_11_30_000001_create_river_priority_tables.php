<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('river_priority_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('river_location_id')->constrained('river_locations')->cascadeOnDelete();
            $table->string('period', 20);
            $table->decimal('preference_value', 6, 4)->nullable();
            $table->unsignedInteger('rank')->nullable();
            $table->string('priority_category', 50);
            $table->unsignedInteger('document_count')->default(0);
            $table->string('data_status', 100)->nullable();
            $table->timestamps();
            $table->index(['period', 'rank']);
        });

        Schema::create('river_priority_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('river_location_id')->constrained('river_locations')->cascadeOnDelete();
            $table->string('period', 20);
            $table->string('criteria_code', 5);
            $table->string('criteria_name', 100);
            $table->decimal('raw_value', 12, 4)->nullable();
            $table->decimal('normalized_value', 8, 4)->nullable();
            $table->decimal('weight', 4, 2)->nullable();
            $table->decimal('weighted_value', 8, 4)->nullable();
            $table->timestamps();
            $table->index(['period', 'river_location_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('river_priority_details');
        Schema::dropIfExists('river_priority_scores');
    }
};