<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * An artist's editable public profile (address, bio, location, portfolio links, cover). Existing approved
 * artists get one seeded from their approved application.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('artist_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('handle', 30)->unique();
            $table->text('bio')->nullable();
            $table->string('location', 80)->nullable();
            $table->json('portfolio_links')->nullable();
            $table->string('cover_image_path')->nullable();
            $table->timestamps();
        });

        $applications = DB::table('artist_applications')
            ->join('users', 'users.id', '=', 'artist_applications.user_id')
            ->where('artist_applications.status', 'approved')
            ->orderByDesc('artist_applications.reviewed_at')
            ->orderByDesc('artist_applications.id')
            ->get(['artist_applications.user_id', 'artist_applications.short_bio', 'artist_applications.portfolio_links', 'users.name'])
            ->unique('user_id');

        $taken = [];

        foreach ($applications as $application) {
            $base = Str::limit(Str::slug((string) $application->name), 26, '');
            $base = preg_match('/^[a-z]/', $base) ? $base : 'artist-'.$base;
            $base = rtrim(Str::limit($base, 26, ''), '-') ?: 'artist';
            $handle = $base;

            for ($suffix = 2; isset($taken[$handle]); $suffix++) {
                $handle = $base.'-'.$suffix;
            }

            $taken[$handle] = true;

            DB::table('artist_profiles')->insert([
                'user_id' => $application->user_id,
                'handle' => $handle,
                'bio' => $application->short_bio,
                'portfolio_links' => $application->portfolio_links,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('artist_profiles');
    }
};
