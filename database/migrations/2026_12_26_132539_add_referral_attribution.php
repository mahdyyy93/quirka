<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Referral attribution: each artist has a shareable code, orders remember which artist referred the
 * buyer, and order lines record the share of the platform cut moved to the artist by a referral tier.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('referral_code', 32)->nullable()->unique();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('referred_by_user_id')->nullable()->constrained('users')->nullOnDelete();
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->decimal('referral_bonus', 10, 2)->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn('referral_bonus');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('referred_by_user_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['referral_code']);
            $table->dropColumn('referral_code');
        });
    }
};
