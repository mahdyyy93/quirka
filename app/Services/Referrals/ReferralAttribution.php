<?php

namespace App\Services\Referrals;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

/**
 * Remembers which artist's referral link (`?ref=<code>`) brought a visitor, and credits the order they place
 * within the cookie window to that artist. The last valid link clicked wins; unknown codes and codes of
 * non-artists are ignored, and nobody is credited for their own order. The cookie holds the artist's user id
 * and is encrypted by the framework, so it cannot be forged.
 */
class ReferralAttribution
{
    public const COOKIE = 'quirka_ref';

    public function capture(Request $request): void
    {
        $code = $request->query('ref');

        if (! is_string($code) || $code === '' || strlen($code) > 32) {
            return;
        }

        $artist = User::where('referral_code', $code)->first();

        if (! $artist?->isArtist()) {
            return;
        }

        $minutes = (int) config('shop.referrals.cookie_days', 30) * 24 * 60;

        Cookie::queue(self::COOKIE, (string) $artist->id, $minutes);
    }

    /**
     * The artist to credit for an order this customer is placing now, or null.
     */
    public function referrerIdFor(Request $request, Customer $customer): ?int
    {
        $id = $request->cookie(self::COOKIE);

        if (! is_string($id) || ! ctype_digit($id)) {
            return null;
        }

        $artist = User::find((int) $id);

        if (! $artist?->isArtist() || $artist->id === $customer->user_id) {
            return null;
        }

        return $artist->id;
    }
}
