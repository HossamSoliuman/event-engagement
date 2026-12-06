<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->boolean('module_cartoon')->default(false)->after('module_survey');
            $table->string('cartoon_title')->default('AI Cartoon')->after('survey_title');
            $table->string('cartoon_desc')->nullable()->after('survey_desc');
            $table->json('tile_cartoon_config')->nullable()->after('tile_survey_config');
            $table->json('cartoon_config')->nullable()->after('tile_cartoon_config');
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn(['module_cartoon', 'cartoon_title', 'cartoon_desc', 'tile_cartoon_config', 'cartoon_config']);
        });
    }
};
