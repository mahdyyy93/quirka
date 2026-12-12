<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->uuid('merchant_order_id')->nullable()->unique()->after('id');
            $table->string('submit_token', 64)->nullable()->unique();
            $table->timestamp('printlet_submitted_at')->nullable();
            $table->json('recipient')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['merchant_order_id']);
            $table->dropUnique(['submit_token']);
            $table->dropColumn(['merchant_order_id', 'submit_token', 'printlet_submitted_at', 'recipient']);
        });
    }
};
