<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('movies', function (Blueprint $table) {
            $table->id();
            $table->string('section', 20);
            $table->string('catalogue_id', 40);
            $table->text('title');
            $table->string('year', 4)->nullable();
            $table->text('poster')->nullable();
            $table->timestamps();
            $table->unique(['section', 'catalogue_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('movies');
    }
};
