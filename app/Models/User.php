<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasFactory, HasRoles, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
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

    public function customer(): HasOne
    {
        return $this->hasOne(Customer::class);
    }

    public function artistPricingProfile(): HasOne
    {
        return $this->hasOne(ArtistPricingProfile::class);
    }

    public function wallet(): HasOne
    {
        return $this->hasOne(Wallet::class);
    }

    public function cart(): HasOne
    {
        return $this->hasOne(Cart::class);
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

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function isArtist(): bool
    {
        return $this->hasRole('artist');
    }

    public function isCustomer(): bool
    {
        return $this->hasRole('customer') && ! $this->isArtist();
    }
}
