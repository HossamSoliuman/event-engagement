<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cartoon_sponsors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('logo_path');
            $table->string('processed_logo_path')->nullable();
            $table->string('card_color', 7)->nullable();
            $table->string('brand_color', 7)->nullable();
            $table->string('role', 8)->default('main');
            $table->json('placements')->nullable();
            $table->unsignedSmallInteger('share')->default(1);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['event_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cartoon_sponsors');
    }
};
