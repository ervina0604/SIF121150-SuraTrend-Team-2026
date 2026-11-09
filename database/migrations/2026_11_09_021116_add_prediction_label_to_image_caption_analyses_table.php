
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('image_caption_analyses', function (Blueprint $table) {
            $table->string('prediction_label', 30)
                ->nullable()
                ->after('relevance_score');
        });
    }

    public function down(): void
    {
        Schema::table('image_caption_analyses', function (Blueprint $table) {
            $table->dropColumn('prediction_label');
        });
    }
};
