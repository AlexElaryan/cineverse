<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('series', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('title');
            $table->string('original_title')->nullable();
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->date('release_date')->nullable()->index();
            $table->string('country', 100)->nullable();
            $table->string('language', 100)->nullable();
            $table->json('cast')->nullable();
            $table->decimal('rating', 3, 1)->nullable()->index();
            $table->string('poster_url')->nullable();
            $table->string('backdrop_url')->nullable();
            $table->string('trailer_url')->nullable();
            $table->boolean('is_published')->default(false)->index();
            $table->timestamp('published_at')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('series_genre', function (Blueprint $table) {
            $table->uuid('series_id');
            $table->foreignId('genre_id')->constrained()->cascadeOnDelete();
            $table->primary(['series_id', 'genre_id']);
            $table->foreign('series_id')->references('id')->on('series')->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('seasons', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('series_id');
            $table->foreign('series_id')->references('id')->on('series')->cascadeOnDelete();
            $table->unsignedInteger('season_number');
            $table->string('title')->nullable();
            $table->text('description')->nullable();
            $table->string('poster_url')->nullable();
            $table->date('release_date')->nullable();
            $table->timestamps();
            $table->unique(['series_id', 'season_number']);
        });

        Schema::create('episodes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('season_id');
            $table->foreign('season_id')->references('id')->on('seasons')->cascadeOnDelete();
            $table->unsignedInteger('episode_number');
            $table->string('title');
            $table->text('description')->nullable();
            $table->date('release_date')->nullable();
            $table->unsignedInteger('runtime_minutes')->nullable();
            $table->string('thumbnail_url')->nullable();
            $table->boolean('is_published')->default(false)->index();
            $table->timestamp('published_at')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['season_id', 'episode_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('episodes');
        Schema::dropIfExists('seasons');
        Schema::dropIfExists('series_genre');
        Schema::dropIfExists('series');
    }
};
