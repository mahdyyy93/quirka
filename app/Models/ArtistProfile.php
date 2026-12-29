<?php

namespace App\Models;

use Database\Factories\ArtistProfileFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * The part of an artist's public page they edit themselves: address (handle), bio, location, portfolio
 * links and cover image. Name and photo live on the user.
 *
 * @property array<int, mixed>|null $portfolio_links
 */
class ArtistProfile extends Model
{
    /** @use HasFactory<ArtistProfileFactory> */
    use HasFactory;

    public const MAX_PORTFOLIO_LINKS = 10;

    /** @var list<string> */
    protected $fillable = [
        'handle',
        'bio',
        'location',
        'portfolio_links',
        'cover_image_path',
        'cover_framing',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'portfolio_links' => 'array',
            'cover_framing' => 'array',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function coverImageUrl(): ?string
    {
        return filled($this->cover_image_path)
            ? Storage::disk(User::profilePhotoDisk())->url($this->cover_image_path)
            : null;
    }

    /**
     * @return list<array{platform: string, url: string}>
     */
    public function links(): array
    {
        $links = [];

        foreach ((array) $this->portfolio_links as $link) {
            $platform = is_array($link) ? trim((string) ($link['platform'] ?? '')) : '';
            $url = is_array($link) ? trim((string) ($link['url'] ?? '')) : '';

            if ($platform !== '' && preg_match('#^https?://#i', $url)) {
                $links[] = ['platform' => $platform, 'url' => $url];
            }
        }

        return $links;
    }
}
