<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('designs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('original_path');
            $table->string('preview_path')->nullable();
            $table->string('mime', 50);
            $table->unsignedInteger('width');
            $table->unsignedInteger('height');
            $table->unsignedBigInteger('bytes');
            $table->timestamp('rights_attested_at');
            $table->string('status')->default('draft');
            $table->text('rejection_reason')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->unsignedInteger('featured_order')->nullable();

            // Filled by the Printlet integration (Phase B).
            $table->string('printlet_artwork_id')->nullable();
            $table->unsignedInteger('artwork_revision')->nullable();
            $table->string('artwork_status')->default('not_uploaded');
            $table->json('artwork_warnings')->nullable();

            $table->timestamps();

            $table->index(['status', 'is_featured']);
        });

        Schema::create('design_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('design_id')->constrained()->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('from_status')->nullable();
            $table->string('to_status');
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('design_status_histories');
        Schema::dropIfExists('designs');
    }
};
