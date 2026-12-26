<?php

namespace App\Models;

use Database\Factories\DiscountCodeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * A code customers enter at checkout. With an artist it applies only to that artist's designs and is paid
 * for out of the artist's profit; without one it is a platform code paid for out of Quirka's cut. Either
 * way a discount never reaches into print cost or shipping (see DiscountCalculator).
 *
 * @property int $id
 * @property string $code
 * @property int|null $artist_id
 * @property string $type
 * @property string $value
 * @property string|null $max_discount
 * @property string|null $min_order_amount
 * @property Carbon|null $starts_at
 * @property Carbon|null $ends_at
 * @property int|null $max_redemptions
 * @property int $max_per_customer
 * @property bool $is_active
 */
class DiscountCode extends Model
{
    /** @use HasFactory<DiscountCodeFactory> */
    use HasFactory, SoftDeletes;

    public const TYPE_PERCENT = 'percent';

    public const TYPE_FIXED = 'fixed';

    /** Letters, digits and dashes, 3 to 32 characters, after normalizing. */
    public const FORMAT = '/^[A-Z0-9-]{3,32}$/';

    protected $fillable = [
        'code',
        'artist_id',
        'type',
        'value',
        'max_discount',
        'min_order_amount',
        'starts_at',
        'ends_at',
        'max_redemptions',
        'max_per_customer',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'decimal:2',
            'max_discount' => 'decimal:2',
            'min_order_amount' => 'decimal:2',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'max_redemptions' => 'integer',
            'max_per_customer' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Codes are stored and matched in upper case, without surrounding spaces.
     */
    public static function normalize(string $code): string
    {
        return strtoupper(trim($code));
    }

    public static function findByCode(string $code): ?self
    {
        $normalized = self::normalize($code);

        return $normalized === '' ? null : self::where('code', $normalized)->first();
    }

    public function isArtistCode(): bool
    {
        return $this->artist_id !== null;
    }

    /**
     * Short human description, e.g. "15% off" or "EGP 50.00 off".
     */
    public function label(): string
    {
        return $this->type === self::TYPE_PERCENT
            ? rtrim(rtrim(number_format((float) $this->value, 2), '0'), '.').'% off'
            : 'EGP '.number_format((float) $this->value, 2).' off';
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function artist(): BelongsTo
    {
        return $this->belongsTo(User::class, 'artist_id');
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
