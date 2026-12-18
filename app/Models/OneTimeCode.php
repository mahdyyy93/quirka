<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A hashed, short-lived, single-use code sent to an email address or phone (see Services\Auth\OneTimeCodes).
 *
 * @property string $purpose
 * @property string $channel
 * @property string $destination
 * @property string $code_hash
 * @property int $attempts
 * @property Carbon $expires_at
 * @property Carbon|null $consumed_at
 */
class OneTimeCode extends Model
{
    public const PURPOSE_LOGIN = 'login';

    public const PURPOSE_PHONE = 'phone_verification';

    public const CHANNEL_EMAIL = 'email';

    public const CHANNEL_WHATSAPP = 'whatsapp';

    protected $fillable = ['purpose', 'channel', 'destination', 'code_hash', 'attempts', 'expires_at', 'consumed_at'];

    protected $hidden = ['code_hash'];

    protected function casts(): array
    {
        return [
            'attempts' => 'integer',
            'expires_at' => 'datetime',
            'consumed_at' => 'datetime',
        ];
    }
}
