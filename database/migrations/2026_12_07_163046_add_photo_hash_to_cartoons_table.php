<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cartoons', function (Blueprint $table) {
            $table->char('photo_hash', 16)->nullable()->after('photo_path');
        });
    }

    public function down(): void
    {
        Schema::table('cartoons', function (Blueprint $table) {
            $table->dropColumn('photo_hash');
        });
    }
};
