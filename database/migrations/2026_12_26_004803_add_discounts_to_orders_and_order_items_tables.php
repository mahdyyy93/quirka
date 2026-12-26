<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The discount an order was placed with. Each line keeps its list-price breakdown and records how much of
 * its discount came out of the artist's profit and how much out of Quirka's cut.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('discount_code_id')->nullable()->after('shipping_amount')->constrained('discount_codes')->restrictOnDelete();
            $table->string('discount_code', 32)->nullable()->after('discount_code_id');
            $table->decimal('discount_amount', 10, 2)->default(0)->after('discount_code');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->decimal('artist_discount', 10, 2)->default(0)->after('platform_fixed_fee');
            $table->decimal('platform_discount', 10, 2)->default(0)->after('artist_discount');
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn(['artist_discount', 'platform_discount']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('discount_code_id');
            $table->dropColumn(['discount_code', 'discount_amount']);
        });
    }
};
