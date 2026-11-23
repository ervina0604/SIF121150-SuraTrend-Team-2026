<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->boolean('is_river_related')
                ->nullable()
                ->default(null)
                ->change();
        });
    }

    public function down(): void
    {
        // Pertahankan nullable agar data yang belum diklasifikasikan
        // tidak berubah menjadi false secara otomatis.
    }
};