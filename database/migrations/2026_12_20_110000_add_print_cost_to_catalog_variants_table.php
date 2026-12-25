<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('catalog_variants', function (Blueprint $table) {
            $table->decimal('print_cost', 10, 2)->nullable()->after('label');
        });
    }

    public function down(): void
    {
        Schema::table('catalog_variants', function (Blueprint $table) {
            $table->dropColumn('print_cost');
        });
    }
};
