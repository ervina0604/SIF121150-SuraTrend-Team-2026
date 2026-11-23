
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->foreignId('location_id')
                ->nullable()
                ->change();

            $table->string('detected_river', 255)
                ->nullable()
                ->change();
        });
    }

    public function down(): void
    {
        // Jangan kembalikan kolom menjadi NOT NULL
        // selama masih ada postingan yang belum memiliki lokasi.
    }
};
