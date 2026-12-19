<?php

namespace App\Models;

use App\Enums\DesignStatus;
use App\Jobs\Printlet\GenerateListingPreviewJob;
use App\Services\Printlet\Data\Artwork;
use Database\Factories\DesignFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * @property DesignStatus $status
 */
class Design extends Model
{
    /** @use HasFactory<DesignFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'title',
        'slug',
        'description',
        'original_path',
        'preview_path',
        'mime',
        'width',
        'height',
        'bytes',
        'rights_attested_at',
        'status',
        'rejection_reason',
        'is_featured',
        'featured_order',
        'deactivated_at',
        'printlet_artwork_id',
        'artwork_revision',
        'artwork_status',
        'artwork_warnings',
    ];

    /**
     * Never serialised: the private original's storage path and the moderation reason.
     *
     * @var list<string>
     */
    protected $hidden = [
        'original_path',
        'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'status' => DesignStatus::class,
            'rights_attested_at' => 'immutable_datetime',
            'is_featured' => 'boolean',
            'featured_order' => 'integer',
            'deactivated_at' => 'immutable_datetime',
            'artwork_revision' => 'integer',
            'artwork_warnings' => 'array',
            'width' => 'integer',
            'height' => 'integer',
            'bytes' => 'integer',
        ];
    }

    /** Private disk holding the untouched originals. */
    public static function disk(): string
    {
        return config('filesystems.design_originals');
    }

    /** Public disk holding the web previews. */
    public static function previewDisk(): string
    {
        return config('filesystems.public_media');
    }

    protected static function booted(): void
    {
        static::creating(function (Design $design) {
            if (empty($design->slug) && ! empty($design->title)) {
                $design->slug = static::generateUniqueSlug($design->title);
            }
        });
    }

    public static function generateUniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'design';
        $slug = $base;
        $counter = 1;

        while (static::withTrashed()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<Listing, $this>
     */
    public function listings(): HasMany
    {
        return $this->hasMany(Listing::class);
    }

    /**
     * @return HasMany<DesignStatusHistory, $this>
     */
    public function histories(): HasMany
    {
        return $this->hasMany(DesignStatusHistory::class)->orderBy('created_at')->orderBy('id');
    }

    /**
     * Whether the artwork can be printed. With PRINTLET_REQUIRE_READY_ARTWORK on, Printlet must
     * have validated the artwork (`ready`); otherwise moderation approval is the only gate.
     */
    public function isFulfillable(): bool
    {
        return ! config('services.printlet.require_ready_artwork') || $this->artwork_status === 'ready';
    }

    /**
     * Record Printlet's view of this design's artwork.
     */
    public function applyArtwork(Artwork $artwork): void
    {
        $becameReady = $artwork->isReady() && $this->artwork_status !== 'ready';

        $this->update([
            'printlet_artwork_id' => $artwork->id,
            'artwork_revision' => $artwork->revision,
            'artwork_status' => $artwork->status,
            'artwork_warnings' => $artwork->warnings === [] ? null : $artwork->warnings,
        ]);

        if ($becameReady && $this->isApproved()) {
            $this->listings()->with('variants')->get()->each(function (Listing $listing) {
                if ($variant = $listing->variants->first()) {
                    GenerateListingPreviewJob::dispatch($variant->id)->afterCommit();
                }
            });
        }
    }

    public function isApproved(): bool
    {
        return $this->status === DesignStatus::APPROVED;
    }

    public function isDeactivated(): bool
    {
        return $this->deactivated_at !== null;
    }

    /**
     * Whether shoppers may see the design at all; its listings still need a priced variant.
     */
    public function isOnSale(): bool
    {
        return $this->isApproved() && ! $this->isDeactivated() && ! $this->trashed();
    }

    /**
     * Web-sized preview for the storefront; the untouched original stays on the private disk.
     */
    public function imageUrl(): string
    {
        return $this->preview_path
            ? Storage::disk(self::previewDisk())->url($this->preview_path)
            : asset('favicon.svg');
    }

    public function deleteFiles(): void
    {
        Storage::disk(self::disk())->delete($this->original_path);

        if ($this->preview_path) {
            Storage::disk(self::previewDisk())->delete($this->preview_path);
        }
    }

    /**
     * Lowest purchasable price across loaded listings (eager-load listings.variants.catalogVariant).
     */
    public function startingPrice(): ?float
    {
        $prices = $this->listings
            ->flatMap(fn (Listing $listing) => $listing->variants)
            ->filter(fn (ListingVariant $variant) => $variant->isPurchasable())
            ->map(fn (ListingVariant $variant) => (float) $variant->price);

        return $prices->isEmpty() ? null : $prices->min();
    }

    /**
     * Approved designs that have at least one live listing.
     *
     * @param  Builder<Design>  $query
     * @return Builder<Design>
     */
    public function scopeOnSale($query)
    {
        return $query->approved()->whereIn('id', Listing::query()->live()->select('design_id'));
    }

    /**
     * @param  Builder<Design>  $query
     * @return Builder<Design>
     */
    public function scopeApproved($query)
    {
        return $query->where('status', DesignStatus::APPROVED->value);
    }

    /**
     * @param  Builder<Design>  $query
     * @return Builder<Design>
     */
    public function scopeFeatured($query)
    {
        return $query->onSale()
            ->where('is_featured', true)
            ->orderByRaw('featured_order IS NULL, featured_order ASC')
            ->orderByDesc('id');
    }
}
