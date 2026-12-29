<?php

namespace App\Services\Artists;

use App\Models\ArtistProgramSetting;
use App\Models\User;

/**
 * Founding Artists are the first artists approved, up to the admin's limit. The title is given at approval
 * and kept for good: lowering the limit later only affects future approvals.
 */
class FoundingArtists
{
    public function count(): int
    {
        return User::whereNotNull('founding_artist_at')->count();
    }

    public function hasOpenSpots(): bool
    {
        return $this->count() < ArtistProgramSetting::current()->founding_artist_limit;
    }

    /**
     * Make a newly approved artist a Founding Artist if a spot is open. Call inside the approval transaction.
     */
    public function claim(User $artist): bool
    {
        if ($artist->founding_artist_at !== null) {
            return true;
        }

        // Lock the settings row so two approvals can't both take the last spot.
        ArtistProgramSetting::current();
        $settings = ArtistProgramSetting::query()->lockForUpdate()->firstOrFail();

        if ($this->count() >= $settings->founding_artist_limit) {
            return false;
        }

        $artist->forceFill(['founding_artist_at' => now()])->save();

        return true;
    }
}
