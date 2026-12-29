<?php

namespace App\Support;

/**
 * How an image sits in its frame: a focus point (x and y as percentages) and a zoom factor. Shown with
 * CSS (`object-position` plus a scale around the same point), so the stored upload is never cropped.
 */
class ImageFraming
{
    public const MIN_ZOOM = 1.0;

    public const MAX_ZOOM = 3.0;

    /**
     * @return array{x: float, y: float, zoom: float}
     */
    public static function default(): array
    {
        return ['x' => 50.0, 'y' => 50.0, 'zoom' => 1.0];
    }

    /**
     * A clean framing from untrusted input; missing or invalid parts fall back to centred, unzoomed.
     *
     * @return array{x: float, y: float, zoom: float}
     */
    public static function normalize(mixed $framing): array
    {
        $framing = is_array($framing) ? $framing : [];
        $default = self::default();

        $number = fn (string $key, float $min, float $max): float => is_numeric($framing[$key] ?? null)
            ? round(min($max, max($min, (float) $framing[$key])), 2)
            : $default[$key];

        return [
            'x' => $number('x', 0, 100),
            'y' => $number('y', 0, 100),
            'zoom' => $number('zoom', self::MIN_ZOOM, self::MAX_ZOOM),
        ];
    }

    /**
     * Inline style for an `object-cover` image filling its frame.
     */
    public static function style(mixed $framing): string
    {
        ['x' => $x, 'y' => $y, 'zoom' => $zoom] = self::normalize($framing);

        return "object-position: {$x}% {$y}%; transform-origin: {$x}% {$y}%; transform: scale({$zoom});";
    }

    /**
     * Validation rules for a framing submitted under `$field`.
     *
     * @return array<string, list<string>>
     */
    public static function rules(string $field): array
    {
        return [
            $field => ['nullable', 'array'],
            "$field.x" => ['nullable', 'numeric', 'between:0,100'],
            "$field.y" => ['nullable', 'numeric', 'between:0,100'],
            "$field.zoom" => ['nullable', 'numeric', 'between:'.self::MIN_ZOOM.','.self::MAX_ZOOM],
        ];
    }
}
