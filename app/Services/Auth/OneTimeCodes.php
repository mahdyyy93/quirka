<?php

namespace App\Services\Auth;

use App\Models\OneTimeCode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Issues and checks hashed six-digit one-time codes. A code expires after {@see self::TTL_MINUTES}, allows
 * {@see self::MAX_ATTEMPTS} wrong guesses, is consumed on success, and issuing a new code for the same
 * purpose and destination invalidates the older ones. Sending (and send throttling) is the caller's job.
 */
class OneTimeCodes
{
    public const TTL_MINUTES = 10;

    public const MAX_ATTEMPTS = 5;

    /**
     * Create a fresh code and return it in plain text, for the caller to deliver.
     */
    public function issue(string $purpose, string $channel, string $destination): string
    {
        $code = str_pad((string) random_int(0, 999_999), 6, '0', STR_PAD_LEFT);

        DB::transaction(function () use ($purpose, $channel, $destination, $code) {
            $this->pending($purpose, $destination)->update(['consumed_at' => now()]);

            OneTimeCode::create([
                'purpose' => $purpose,
                'channel' => $channel,
                'destination' => $destination,
                'code_hash' => Hash::make($code),
                'expires_at' => now()->addMinutes(self::TTL_MINUTES),
            ]);
        });

        return $code;
    }

    /**
     * Check a code; true consumes it. Wrong guesses count against the live code.
     */
    public function verify(string $purpose, string $destination, string $code): bool
    {
        return DB::transaction(function () use ($purpose, $destination, $code) {
            /** @var OneTimeCode|null $record */
            $record = $this->pending($purpose, $destination)
                ->where('expires_at', '>', now())
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if ($record === null || $record->attempts >= self::MAX_ATTEMPTS) {
                return false;
            }

            if (! Hash::check(trim($code), $record->code_hash)) {
                $record->increment('attempts');

                return false;
            }

            $record->update(['consumed_at' => now()]);

            return true;
        });
    }

    /**
     * @return Builder<OneTimeCode>
     */
    private function pending(string $purpose, string $destination): Builder
    {
        return OneTimeCode::query()
            ->where('purpose', $purpose)
            ->where('destination', $destination)
            ->whereNull('consumed_at');
    }
}
