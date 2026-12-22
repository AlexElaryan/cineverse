<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('video_assets', function (Blueprint $table): void {
            $table->string('name')->nullable()->after('provider_asset_id');
            $table->unsignedTinyInteger('processing_percentage')->nullable()->after('status');
            $table->boolean('playback_ready')->default(false)->after('processing_percentage')->index();
            $table->json('metadata')->nullable()->after('subtitles');
            $table->text('error_details')->nullable()->after('metadata');
            $table->timestamp('last_status_synced_at')->nullable()->after('processing_completed_at');
            $table->text('upload_url')->nullable()->after('last_status_synced_at');
        });
    }

    public function down(): void
    {
        Schema::table('video_assets', function (Blueprint $table): void {
            $table->dropIndex(['playback_ready']);
            $table->dropColumn([
                'name',
                'processing_percentage',
                'playback_ready',
                'metadata',
                'error_details',
                'last_status_synced_at',
                'upload_url',
            ]);
        });
    }
};
