<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Records when the artist was told about each sold line (first-sale email or daily summary), so every line is
 * reported exactly once. Lines of orders already paid before this ran count as told, so the first summary
 * does not email old history.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->timestamp('artist_notified_at')->nullable()->index();
        });

        DB::table('order_items')
            ->whereIn('order_id', DB::table('orders')->select('id')->whereIn('payment_status', ['paid', 'verified']))
            ->update(['artist_notified_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropIndex(['artist_notified_at']);
            $table->dropColumn('artist_notified_at');
        });
    }
};
