<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('printlet_operations', function (Blueprint $table) {
            $table->id();
            $table->string('operation');
            $table->morphs('subject');
            $table->uuid('idempotency_key')->unique();
            $table->string('request_fingerprint', 64);
            $table->string('status')->default('pending');
            $table->string('printlet_resource_id')->nullable();
            $table->unsignedInteger('attempts')->default(0);
            $table->string('last_error_code')->nullable();
            $table->string('last_request_id')->nullable();
            $table->timestamps();

            $table->index(['subject_type', 'subject_id', 'operation']);
        });

        Schema::create('printlet_sync_cursors', function (Blueprint $table) {
            $table->string('stream')->primary();
            $table->text('cursor')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('printlet_sync_cursors');
        Schema::dropIfExists('printlet_operations');
    }
};
