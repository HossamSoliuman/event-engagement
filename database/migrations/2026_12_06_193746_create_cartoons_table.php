<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cartoons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->string('uploader_session')->nullable();
            $table->string('visitor_id', 32)->nullable();
            $table->boolean('is_test')->default(false);
            $table->string('photo_path')->nullable();
            $table->string('raw_path')->nullable();
            $table->string('framed_path')->nullable();
            $table->string('thumbnail_path')->nullable();
            $table->string('status', 12)->default('pending');
            $table->string('sport', 20);
            $table->string('style', 30);
            $table->string('scene', 40);
            $table->string('placement', 30);
            $table->string('bubble', 60)->nullable();
            $table->foreignId('main_sponsor_id')->nullable()->constrained('cartoon_sponsors')->nullOnDelete();
            $table->foreignId('co_sponsor_id')->nullable()->constrained('cartoon_sponsors')->nullOnDelete();
            $table->text('prompt')->nullable();
            $table->text('error')->nullable();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->unsignedInteger('output_tokens')->nullable();
            $table->timestamp('claimed_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->foreignId('foto_upload_id')->nullable()->constrained('foto_uploads')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'id']);
            $table->index(['event_id', 'is_test', 'status']);
            $table->index(['event_id', 'visitor_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cartoons');
    }
};
