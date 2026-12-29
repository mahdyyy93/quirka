<?php

namespace App\Models;

use Database\Factories\ArtistProgramSettingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Singleton settings for the artist program, such as how many artists become Founding Artists.
 */
class ArtistProgramSetting extends Model
{
    /** @use HasFactory<ArtistProgramSettingFactory> */
    use HasFactory;

    public const DEFAULT_FOUNDING_ARTIST_LIMIT = 20;

    protected $fillable = [
        'founding_artist_limit',
    ];

    protected function casts(): array
    {
        return [
            'founding_artist_limit' => 'integer',
        ];
    }

    /**
     * Retrieve the singleton settings record, creating it with defaults if not present.
     */
    public static function current(): self
    {
        return static::firstOrCreate([], [
            'founding_artist_limit' => self::DEFAULT_FOUNDING_ARTIST_LIMIT,
        ]);
    }
}
