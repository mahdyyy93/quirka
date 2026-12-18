<?php

namespace App\Support;

/**
 * Egyptian mobile numbers in E.164 (+201XXXXXXXXX). Accepts the local 01… form, 00201… and +201…,
 * with spaces or dashes; anything that is not an Egyptian mobile number normalizes to null.
 */
final class EgyptianPhone
{
    public static function normalize(?string $input): ?string
    {
        if ($input === null) {
            return null;
        }

        $digits = preg_replace('/[\s\-().]/', '', trim($input)) ?? '';

        $national = match (true) {
            str_starts_with($digits, '+20') => substr($digits, 3),
            str_starts_with($digits, '0020') => substr($digits, 4),
            str_starts_with($digits, '20') && strlen($digits) === 12 => substr($digits, 2),
            str_starts_with($digits, '0') => substr($digits, 1),
            default => $digits,
        };

        if (preg_match('/^1[0125]\d{8}$/', $national) !== 1) {
            return null;
        }

        return '+20'.$national;
    }

    /**
     * Local display form (01X XXXX XXXX) of an E.164 number.
     */
    public static function display(string $e164): string
    {
        $national = '0'.substr($e164, 3);

        return substr($national, 0, 3).' '.substr($national, 3, 4).' '.substr($national, 7);
    }
}
