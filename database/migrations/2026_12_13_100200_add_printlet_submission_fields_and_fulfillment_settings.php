<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedInteger('printlet_resource_version')->nullable();
            $table->string('printlet_payment_status')->nullable();
            $table->text('submission_error')->nullable();
        });

        Schema::create('fulfillment_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('auto_commit_prepaid')->default(false);
            $table->boolean('auto_commit_cod')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fulfillment_settings');
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['printlet_resource_version', 'printlet_payment_status', 'submission_error']);
        });
    }
};
