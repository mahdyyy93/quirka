<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Customers keep their (E.164) phone and when it was last proven by a WhatsApp code; an order records
     * whether it was placed from a verified phone so COD can be confirmed with Printlet automatically.
     */
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->string('phone', 20)->nullable()->after('email')->index();
            $table->timestamp('phone_verified_at')->nullable()->after('phone');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->timestamp('phone_verified_at')->nullable()->after('recipient');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('phone_verified_at');
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->dropIndex(['phone']);
            $table->dropColumn(['phone', 'phone_verified_at']);
        });
    }
};
