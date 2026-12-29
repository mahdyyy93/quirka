<?php

namespace App\Models;

use App\Enums\ContactChannel;
use App\Support\WhatsAppContact;
use Database\Factories\ContactMessageFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A message from the public "Contact us" page. Open until a staff member marks it handled.
 *
 * @property int $id
 * @property int|null $user_id
 * @property string $name
 * @property string|null $email always set unless the customer prefers WhatsApp
 * @property string|null $phone E.164, only when the customer prefers WhatsApp
 * @property ContactChannel $preferred_channel
 * @property string $message
 * @property Carbon|null $handled_at
 * @property int|null $handled_by
 * @property Carbon|null $created_at
 */
class ContactMessage extends Model
{
    /** @use HasFactory<ContactMessageFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'email',
        'phone',
        'preferred_channel',
        'message',
        'handled_at',
        'handled_by',
    ];

    protected function casts(): array
    {
        return [
            'preferred_channel' => ContactChannel::class,
            'handled_at' => 'datetime',
        ];
    }

    /**
     * @param  Builder<ContactMessage>  $query
     */
    public function scopeOpen(Builder $query): void
    {
        $query->whereNull('handled_at');
    }

    public function isHandled(): bool
    {
        return $this->handled_at !== null;
    }

    /**
     * Opens a reply on the customer's preferred channel: a WhatsApp chat or a new email.
     */
    public function replyUrl(): string
    {
        $greeting = "Hi {$this->name}, thanks for contacting Quirka.";

        if ($this->preferred_channel === ContactChannel::WHATSAPP && $this->phone !== null) {
            return WhatsAppContact::chatWith($this->phone, $greeting);
        }

        return 'mailto:'.str_replace('%40', '@', rawurlencode((string) $this->email))
            .'?subject='.rawurlencode('Your message to Quirka')
            .'&body='.rawurlencode($greeting."\r\n\r\n");
    }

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
    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }
}
