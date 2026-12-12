<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('catalog_print_areas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('catalog_product_id')->constrained()->cascadeOnDelete();
            $table->string('printlet_id');
            $table->unsignedInteger('revision')->default(1);
            $table->string('key');
            $table->string('name');
            $table->timestamps();

            $table->unique(['catalog_product_id', 'printlet_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('catalog_print_areas');
    }
};
