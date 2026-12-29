<?php

namespace App\Support;

/**
 * The "Questions? WhatsApp us" link: a wa.me chat with the number in SHOP_WHATSAPP_CONTACT. This is a plain
 * chat link for people to reach Quirka, separate from the Meta Cloud API used for COD verification codes.
 */
class WhatsAppContact
{
    /**
     * The chat link, prefilled with `$message` (or the configured default), or null when no number is set.
     */
    public static function url(?string $message = null): ?string
    {
        $digits = self::digits();

        if ($digits === null) {
            return null;
        }

        $text = $message ?? (string) config('shop.whatsapp_contact_message', '');

        return 'https://wa.me/'.$digits.($text !== '' ? '?text='.rawurlencode($text) : '');
    }

    /**
     * A chat link to a customer's number (E.164), prefilled with `$text`, for staff replying to them.
     */
    public static function chatWith(string $phone, string $text = ''): string
    {
        return 'https://wa.me/'.preg_replace('/\D+/', '', $phone).($text !== '' ? '?text='.rawurlencode($text) : '');
    }

    /**
     * The number in international format without "+" (what wa.me expects). Egyptian mobiles written locally
     * (e.g. 010…) are converted; anything else is used as written, digits only.
     */
    private static function digits(): ?string
    {
        $configured = trim((string) config('shop.whatsapp_contact', ''));

        if ($configured === '') {
            return null;
        }

        $number = EgyptianPhone::normalize($configured) ?? $configured;
        $digits = preg_replace('/\D+/', '', $number) ?? '';

        return strlen($digits) >= 8 ? $digits : null;
    }
}
