<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ad_placements', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('provider', 30)->default('direct');
            $table->json('configuration')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('advertisements', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('ad_placement_id');
            $table->foreign('ad_placement_id')->references('id')->on('ad_placements')->cascadeOnDelete();
            $table->string('title');
            $table->string('image_url')->nullable();
            $table->string('destination_url')->nullable();
            $table->string('vast_url')->nullable();
            $table->unsignedInteger('priority')->default(0)->index();
            $table->timestamp('starts_at')->nullable()->index();
            $table->timestamp('ends_at')->nullable()->index();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('ad_events', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('advertisement_id')->nullable();
            $table->uuid('ad_placement_id')->nullable();
            $table->foreign('advertisement_id')->references('id')->on('advertisements')->nullOnDelete();
            $table->foreign('ad_placement_id')->references('id')->on('ad_placements')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('event_type', 20)->index();
            $table->string('session_id', 100)->nullable()->index();
            $table->string('ip_hash', 64)->nullable();
            $table->string('user_agent_hash', 64)->nullable();
            $table->timestamp('occurred_at')->index();
            $table->timestamps();
            $table->index(['advertisement_id', 'event_type', 'occurred_at'], 'ad_events_ad_event_time_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ad_events');
        Schema::dropIfExists('advertisements');
        Schema::dropIfExists('ad_placements');
    }
};
