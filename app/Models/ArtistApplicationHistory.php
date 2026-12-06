<?php

namespace App\Models;

use App\Enums\ArtistApplicationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ArtistApplicationHistory extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'artist_application_id',
        'actor_id',
        'from_status',
        'to_status',
        'notes',
        'created_at',
    ];

    protected $casts = [
        'from_status' => ArtistApplicationStatus::class,
        'to_status' => ArtistApplicationStatus::class,
        'created_at' => 'immutable_datetime',
    ];

    /**
     * @return BelongsTo<ArtistApplication, $this>
     */
    public function application(): BelongsTo
    {
        return $this->belongsTo(ArtistApplication::class, 'artist_application_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
