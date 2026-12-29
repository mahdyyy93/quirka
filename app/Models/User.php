<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Services\Artists\FoundingArtists;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable, SoftDeletes;

    protected $fillable = [
        'name',
        'email',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'two_factor_confirmed_at',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'founding_artist_at' => 'datetime',
            'profile_photo_framing' => 'array',
            'password' => 'hashed',
        ];
    }

    /**
     * Give the user exactly one role. Spatie roles are the single source of truth for authorization.
     */
    public function assignSingleRole(Role|string|int $role): self
    {
        $roleModel = is_numeric($role)
            ? Role::findById((int) $role)
            : (is_string($role) ? Role::findOrCreate($role, 'web') : $role);

        $this->syncRoles([$roleModel]);

        return $this;
    }

    public function isAdmin(): bool
    {
        return $this->hasRole('admin');
    }

    /**
     * @return HasOne<Customer, $this>
     */
    public function customer(): HasOne
    {
        return $this->hasOne(Customer::class);
    }

    /**
     * @return HasOne<ArtistPricingProfile, $this>
     */
    public function artistPricingProfile(): HasOne
    {
        return $this->hasOne(ArtistPricingProfile::class);
    }

    /**
     * @return HasOne<Wallet, $this>
     */
    public function wallet(): HasOne
    {
        return $this->hasOne(Wallet::class);
    }

    /**
     * @return HasOne<Cart, $this>
     */
    public function cart(): HasOne
    {
        return $this->hasOne(Cart::class);
    }

    /**
     * @return HasOne<ArtistProfile, $this>
     */
    public function artistProfile(): HasOne
    {
        return $this->hasOne(ArtistProfile::class);
    }

    /**
     * The artist's public page: /artists/{handle}, or /artists/{id} before they have a profile.
     */
    public function publicProfileUrl(): string
    {
        return route('shop.artist', $this->artistProfile->handle ?? $this->id);
    }

    /**
     * @return HasMany<ArtistApplication, $this>
     */
    public function artistApplications(): HasMany
    {
        return $this->hasMany(ArtistApplication::class)->latest('submitted_at')->latest('id');
    }

    /**
     * @return HasOne<ArtistApplication, $this>
     */
    public function latestArtistApplication(): HasOne
    {
        return $this->hasOne(ArtistApplication::class)->latestOfMany('id');
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function referredOrders(): HasMany
    {
        return $this->hasMany(Order::class, 'referred_by_user_id');
    }

    /**
     * The code in this user's referral links (`?ref=<code>`), created on first use: a slug of the first
     * name plus four random characters.
     */
    public function referralCode(): string
    {
        if ($this->referral_code) {
            return $this->referral_code;
        }

        $base = Str::limit(Str::slug(Str::before(trim((string) $this->name), ' ')), 20, '') ?: 'artist';

        do {
            $code = $base.Str::lower(Str::random(4));
        } while (static::withTrashed()->where('referral_code', $code)->exists());

        $this->forceFill(['referral_code' => $code])->saveQuietly();

        return $code;
    }

    /**
     * @return HasMany<Design, $this>
     */
    public function designs(): HasMany
    {
        return $this->hasMany(Design::class);
    }

    /**
     * Why this account cannot be deleted yet, or null when it can: open orders still have to be fulfilled,
     * and money left in the wallet (earnings or clawback debt) has to be settled first.
     */
    public function accountDeletionBlocker(): ?string
    {
        $hasOpenOrders = $this->customer?->orders()
            ->whereNotIn('status', [OrderStatus::DELIVERED, OrderStatus::COMPLETED, OrderStatus::CANCELLED])
            ->exists();

        if ($hasOpenOrders) {
            return 'You still have an open order. You can delete your account once it is delivered or cancelled.';
        }

        $wallet = $this->wallet;

        if ($wallet && (round((float) $wallet->balance * 100) !== 0.0 || round((float) $wallet->pending_balance * 100) !== 0.0)) {
            return 'Your wallet still has a balance. Please contact support to settle it before deleting your account.';
        }

        return null;
    }

    /** Public disk holding profile pictures. */
    public static function profilePhotoDisk(): string
    {
        return config('filesystems.public_media');
    }

    public function hasProfilePhoto(): bool
    {
        return filled($this->profile_photo_path);
    }

    public function profilePhotoUrl(): ?string
    {
        return $this->hasProfilePhoto()
            ? Storage::disk(static::profilePhotoDisk())->url($this->profile_photo_path)
            : null;
    }

    public function isArtist(): bool
    {
        return $this->hasRole('artist');
    }

    /**
     * One of the first artists approved on Quirka (see {@see FoundingArtists}).
     */
    public function isFoundingArtist(): bool
    {
        return $this->founding_artist_at !== null;
    }

    public function isCustomer(): bool
    {
        return $this->hasRole('customer') && ! $this->isArtist();
    }
}
