<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('listing_previews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('listing_variant_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('printlet_preview_id')->nullable()->index();
            $table->string('status')->default('queued');
            $table->json('mockup_paths')->nullable();
            $table->text('error')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('listing_previews');
    }
};
