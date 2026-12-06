<?php

namespace App\Models;

use App\Enums\ArtistApplicationStatus;
use Database\Factories\ArtistApplicationFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ArtistApplication extends Model
{
    /** @use HasFactory<ArtistApplicationFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'active_user_id',
        'status',
        'artist_display_name',
        'short_bio',
        'artistic_styles',
        'portfolio_links',
        'why_join_quirka',
        'sold_online_before',
        'previous_sales_channels',
        'marketplace_expectations',
        'policy_version',
        'policy_accepted_at',
        'accuracy_confirmed_at',
        'reviewed_by',
        'reviewed_at',
        'review_notes',
        'rejection_reason',
        'reapply_eligible_at',
        'submitted_at',
    ];

    protected $casts = [
        'status' => ArtistApplicationStatus::class,
        'artistic_styles' => 'array',
        'portfolio_links' => 'array',
        'sold_online_before' => 'boolean',
        'policy_accepted_at' => 'immutable_datetime',
        'accuracy_confirmed_at' => 'immutable_datetime',
        'reviewed_at' => 'immutable_datetime',
        'reapply_eligible_at' => 'immutable_datetime',
        'submitted_at' => 'immutable_datetime',
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * @return HasMany<ArtistApplicationHistory, $this>
     */
    public function histories(): HasMany
    {
        return $this->hasMany(ArtistApplicationHistory::class)->orderBy('created_at')->orderBy('id');
    }

    /**
     * @param  Builder<ArtistApplication>  $query
     * @return Builder<ArtistApplication>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', [
            ArtistApplicationStatus::PENDING->value,
            ArtistApplicationStatus::UNDER_REVIEW->value,
        ]);
    }

    public function isActive(): bool
    {
        return $this->status->isActive();
    }

    public function canBeReapplied(): bool
    {
        if ($this->status !== ArtistApplicationStatus::REJECTED) {
            return false;
        }

        if ($this->reapply_eligible_at === null) {
            return true;
        }

        return now()->greaterThanOrEqualTo($this->reapply_eligible_at);
    }
}
