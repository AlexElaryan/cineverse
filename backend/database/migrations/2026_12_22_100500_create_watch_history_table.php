<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('watch_history', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('movie_id')->nullable();
            $table->uuid('episode_id')->nullable();
            $table->unsignedBigInteger('position_seconds')->default(0);
            $table->unsignedBigInteger('duration_seconds')->nullable();
            $table->boolean('completed')->default(false)->index();
            $table->timestamp('last_watched_at')->index();
            $table->timestamps();
            $table->foreign('movie_id')->references('id')->on('movies')->nullOnDelete();
            $table->foreign('episode_id')->references('id')->on('episodes')->nullOnDelete();
            $table->unique(['user_id', 'movie_id']);
            $table->unique(['user_id', 'episode_id']);
            $table->index(['user_id', 'last_watched_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('watch_history');
    }
};
