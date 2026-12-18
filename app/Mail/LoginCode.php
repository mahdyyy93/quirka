<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * The six-digit sign-in code. Sent immediately (not queued): the user is waiting on the code screen.
 */
class LoginCode extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly User $user, public readonly string $code) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "{$this->code} is your Quirka sign-in code");
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.login-code');
    }
}
