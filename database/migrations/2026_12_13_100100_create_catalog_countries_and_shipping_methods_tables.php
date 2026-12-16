<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('catalog_countries', function (Blueprint $table) {
            $table->id();
            $table->string('printlet_id')->unique();
            $table->unsignedInteger('revision')->default(1);
            $table->string('code', 2);
            $table->string('name');
            $table->string('currency', 3);
            $table->timestamps();
        });

        Schema::create('catalog_shipping_methods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('catalog_country_id')->constrained()->cascadeOnDelete();
            $table->string('printlet_id');
            $table->unsignedInteger('revision')->default(1);
            $table->string('name');
            $table->string('description')->nullable();
            $table->string('delivery_time')->nullable();
            $table->json('rates');
            $table->timestamps();

            $table->unique(['catalog_country_id', 'printlet_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('catalog_shipping_methods');
        Schema::dropIfExists('catalog_countries');
    }
};
