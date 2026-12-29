<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * When an artist became a Founding Artist (one of the first artists approved, up to the admin's limit). The
 * badge is permanent. Existing approved artists are backfilled in approval order, up to the default limit.
 */
return new class extends Migration
{
    private const DEFAULT_LIMIT = 20;

    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('founding_artist_at')->nullable()->index();
        });

        $firstApproved = DB::table('artist_applications')
            ->join('users', 'users.id', '=', 'artist_applications.user_id')
            ->where('artist_applications.status', 'approved')
            ->whereNull('users.deleted_at')
            ->orderBy('artist_applications.reviewed_at')
            ->orderBy('artist_applications.id')
            ->get(['artist_applications.user_id', 'artist_applications.reviewed_at'])
            ->unique('user_id')
            ->take(self::DEFAULT_LIMIT);

        foreach ($firstApproved as $row) {
            DB::table('users')->where('id', $row->user_id)->update(['founding_artist_at' => $row->reviewed_at ?? now()]);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['founding_artist_at']);
            $table->dropColumn('founding_artist_at');
        });
    }
};
