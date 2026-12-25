<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('catalog_techniques', function (Blueprint $table) {
            // Printlet's per-unit printing price for our market (market_prices); 0 or null means not given.
            $table->decimal('printlet_price', 10, 2)->nullable()->after('design_box');
            // Entered by an admin when Printlet gives no price.
            $table->decimal('manual_price', 10, 2)->nullable()->after('printlet_price');
        });
    }

    public function down(): void
    {
        Schema::table('catalog_techniques', function (Blueprint $table) {
            $table->dropColumn(['printlet_price', 'manual_price']);
        });
    }
};
