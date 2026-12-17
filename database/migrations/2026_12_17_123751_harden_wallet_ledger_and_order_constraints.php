<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Database-level backstops for rules the code already relies on:
     * one ledger row per (wallet, reference, category), one platform wallet, one local order per Printlet order.
     */
    public function up(): void
    {
        Schema::table('wallet_transactions', function (Blueprint $table) {
            $table->unique(['wallet_id', 'reference_type', 'reference_id', 'category'], 'wallet_transactions_reference_unique');
        });

        Schema::table('wallets', function (Blueprint $table) {
            $table->string('platform_key')->nullable()->unique()->after('type');
        });

        $platformId = DB::table('wallets')->where('type', 'platform')->orderBy('id')->value('id');

        if ($platformId !== null) {
            DB::table('wallets')->where('id', $platformId)->update(['platform_key' => 'platform']);
        }

        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['printlet_order_id']);
            $table->unique('printlet_order_id');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['printlet_order_id']);
            $table->index('printlet_order_id');
        });

        Schema::table('wallets', function (Blueprint $table) {
            $table->dropUnique(['platform_key']);
            $table->dropColumn('platform_key');
        });

        Schema::table('wallet_transactions', function (Blueprint $table) {
            $table->dropUnique('wallet_transactions_reference_unique');
        });
    }
};
