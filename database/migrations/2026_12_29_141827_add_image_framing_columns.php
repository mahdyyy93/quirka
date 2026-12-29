<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * How the owner framed their profile picture and cover image: a focus point and zoom ({x, y, zoom}),
 * applied with CSS so the original upload is kept untouched.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->json('profile_photo_framing')->nullable()->after('profile_photo_path');
        });

        Schema::table('artist_profiles', function (Blueprint $table) {
            $table->json('cover_framing')->nullable()->after('cover_image_path');
        });
    }

    public function down(): void
    {
        Schema::table('artist_profiles', function (Blueprint $table) {
            $table->dropColumn('cover_framing');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('profile_photo_framing');
        });
    }
};
