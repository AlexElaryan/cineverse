<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('video_assets', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('provider', 50);
            $table->string('provider_asset_id');
            $table->string('assetable_type');
            $table->uuid('assetable_id');
            $table->string('status', 30)->default('pending')->index();
            $table->json('subtitles')->nullable();
            $table->unsignedBigInteger('duration_seconds')->nullable();
            $table->string('thumbnail_url')->nullable();
            $table->timestamp('processing_completed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['provider', 'provider_asset_id']);
            $table->index(['assetable_type', 'assetable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('video_assets');
    }
};
