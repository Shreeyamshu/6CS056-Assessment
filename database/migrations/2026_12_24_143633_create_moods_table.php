<?php

use Database\Seeders\GenreSeeder;
use Database\Seeders\MoodSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('genres', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 50)->unique();
            $table->timestamps();
        });

        Schema::create('moods', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 40)->unique();
            $table->string('original_tag', 40)->nullable()->unique();
            $table->string('description')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('genre_mood', function (Blueprint $table): void {
            $table->foreignId('genre_id')->constrained()->cascadeOnDelete();
            $table->foreignId('mood_id')->constrained()->cascadeOnDelete();
            $table->primary(['genre_id', 'mood_id']);
        });

        (new GenreSeeder)->run();
        (new MoodSeeder)->run();
    }

    public function down(): void
    {
        Schema::dropIfExists('genre_mood');
        Schema::dropIfExists('moods');
        Schema::dropIfExists('genres');
    }
};
