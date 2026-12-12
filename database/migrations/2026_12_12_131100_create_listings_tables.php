<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('listings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('design_id')->constrained()->cascadeOnDelete();
            $table->foreignId('catalog_product_id')->constrained()->restrictOnDelete();
            $table->string('slug')->unique();
            $table->boolean('is_active')->default(true);
            $table->decimal('artist_min_profit', 10, 2)->nullable();
            $table->decimal('artist_max_profit', 10, 2)->nullable();
            $table->timestamps();

            $table->unique(['design_id', 'catalog_product_id']);
        });

        Schema::create('listing_print_areas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('listing_id')->constrained()->cascadeOnDelete();
            $table->foreignId('catalog_print_area_id')->constrained()->restrictOnDelete();
            $table->foreignId('catalog_technique_id')->constrained()->restrictOnDelete();
            $table->string('placement_preset');
            $table->timestamps();

            $table->unique(['listing_id', 'catalog_print_area_id']);
        });

        Schema::create('listing_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('listing_id')->constrained()->cascadeOnDelete();
            $table->foreignId('catalog_variant_id')->constrained()->restrictOnDelete();
            $table->decimal('print_cost', 10, 2)->nullable();
            $table->decimal('price', 10, 2)->nullable();
            $table->decimal('artist_profit', 10, 2)->nullable();
            $table->decimal('platform_cut', 10, 2)->nullable();
            $table->decimal('platform_fixed_fee', 10, 2)->nullable();
            $table->string('cost_source')->default('manual');
            $table->timestamp('cost_quoted_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['listing_id', 'catalog_variant_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('listing_variants');
        Schema::dropIfExists('listing_print_areas');
        Schema::dropIfExists('listings');
    }
};
