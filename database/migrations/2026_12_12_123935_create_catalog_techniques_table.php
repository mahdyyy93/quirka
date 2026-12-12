<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('catalog_techniques', function (Blueprint $table) {
            $table->id();
            $table->foreignId('catalog_print_area_id')->constrained()->cascadeOnDelete();
            $table->string('printlet_id');
            $table->unsignedInteger('revision')->default(1);
            $table->string('name')->nullable();
            $table->json('placement_presets');
            $table->string('fill_mode')->nullable();
            $table->json('design_box')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['catalog_print_area_id', 'printlet_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('catalog_techniques');
    }
};
