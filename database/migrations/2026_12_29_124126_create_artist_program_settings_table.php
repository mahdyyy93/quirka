<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('artist_program_settings', function (Blueprint $table) {
            $table->id();
            // How many artists, in approval order, become Founding Artists. Never shown publicly.
            $table->unsignedInteger('founding_artist_limit')->default(20);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('artist_program_settings');
    }
};
