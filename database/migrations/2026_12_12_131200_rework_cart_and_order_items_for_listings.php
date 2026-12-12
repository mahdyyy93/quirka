<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Clean slate: carts referenced products and variants that no longer exist.
        DB::table('cart_items')->delete();

        Schema::table('cart_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('product_id');
            $table->dropConstrainedForeignId('variant_id');
            $table->dropColumn(['size', 'color']);
        });

        Schema::table('cart_items', function (Blueprint $table) {
            $table->foreignId('listing_variant_id')->after('line_key')->constrained()->cascadeOnDelete();
            $table->string('phone_model')->nullable()->after('quantity');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('product_id');
            $table->dropConstrainedForeignId('variant_id');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->foreignId('listing_id')->nullable()->after('order_id')->constrained()->nullOnDelete();
            $table->foreignId('listing_variant_id')->nullable()->after('listing_id')->constrained()->nullOnDelete();
            $table->foreignId('design_id')->nullable()->after('listing_variant_id')->constrained()->nullOnDelete();
            $table->string('merchant_line_id')->nullable()->after('design_id');
            $table->json('printlet_configuration')->nullable()->after('customizations');
        });
    }

    public function down(): void
    {
        // Irreversible clean-slate migration.
    }
};
