
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('river_locations', function (Blueprint $table) {
            $table->string('location_name')->nullable()->after('river_name');
            $table->text('description')->nullable()->after('location_name');
        });
    }

    public function down(): void
    {
        Schema::table('river_locations', function (Blueprint $table) {
            $table->dropColumn(['location_name', 'description']);
        });
    }
};
