<?php

namespace App\Mail;

use App\Models\ContactMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Tells the support inbox about a new "Contact us" message. Replying to it writes to the customer when
 * they left an email.
 */
class ContactMessageReceived extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public readonly ContactMessage $contactMessage) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: $this->contactMessage->email !== null
                ? [new Address($this->contactMessage->email, $this->contactMessage->name)]
                : [],
            subject: "New message from {$this->contactMessage->name}",
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.contact-message-received');
    }
}
