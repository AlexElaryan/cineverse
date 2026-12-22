<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('advertisements', function (Blueprint $table): void {
            $table->json('locale_targets')->nullable()->after('vast_url');
            $table->unsignedBigInteger('impression_limit')->nullable()->after('priority');
            $table->unsignedBigInteger('impressions_count')->default(0)->after('impression_limit');
        });

        Schema::table('ad_events', function (Blueprint $table): void {
            $table->uuid('event_id')->nullable()->after('id');
            $table->unique('event_id');
        });
    }

    public function down(): void
    {
        Schema::table('ad_events', function (Blueprint $table): void {
            $table->dropUnique(['event_id']);
            $table->dropColumn('event_id');
        });

        Schema::table('advertisements', function (Blueprint $table): void {
            $table->dropColumn([
                'locale_targets',
                'impression_limit',
                'impressions_count',
            ]);
        });
    }
};
