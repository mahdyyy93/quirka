<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('catalog_products', function (Blueprint $table) {
            $table->id();
            $table->string('printlet_id')->unique();
            $table->unsignedInteger('revision')->default(1);
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('status')->default('active');
            $table->boolean('requires_phone_model')->default(false);
            $table->json('phone_models')->nullable();
            $table->boolean('is_enabled')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('catalog_products');
    }
};
