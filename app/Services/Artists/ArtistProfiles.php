<?php

namespace App\Services\Artists;

use App\Enums\ArtistApplicationStatus;
use App\Models\ArtistProfile;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Creates artists' public profiles and their addresses (handles, as in /artists/{handle}).
 */
class ArtistProfiles
{
    public const HANDLE_MAX = 30;

    /**
     * The artist's profile, created on first use and seeded from their approved application.
     */
    public function ensureFor(User $artist): ArtistProfile
    {
        $existing = $artist->artistProfile()->first();

        if ($existing) {
            return $existing;
        }

        $application = $artist->artistApplications()
            ->where('status', ArtistApplicationStatus::APPROVED)
            ->latest('reviewed_at')
            ->first();

        $profile = $artist->artistProfile()->create([
            'handle' => $this->uniqueHandle((string) $artist->name),
            'bio' => $application?->short_bio,
            'portfolio_links' => $application?->portfolio_links,
        ]);

        $artist->setRelation('artistProfile', $profile);

        return $profile;
    }

    /**
     * A free handle made from `$name`: lowercase, starts with a letter, numbered on a clash.
     */
    public function uniqueHandle(string $name): string
    {
        $base = Str::limit(Str::slug($name), self::HANDLE_MAX - 4, '');
        $base = preg_match('/^[a-z]/', $base) ? $base : 'artist-'.$base;
        $base = rtrim(Str::limit($base, self::HANDLE_MAX - 4, ''), '-') ?: 'artist';
        $handle = $base;

        for ($suffix = 2; ArtistProfile::where('handle', $handle)->exists(); $suffix++) {
            $handle = $base.'-'.$suffix;
        }

        return $handle;
    }
}
