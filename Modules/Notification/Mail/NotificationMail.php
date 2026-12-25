<?php

namespace Modules\Notification\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** The plain email for any event that has no email of its own. */
class NotificationMail extends Mailable
{
    public function __construct(public string $title, public ?string $body = null, public ?string $url = null) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->title);
    }

    public function content(): Content
    {
        return new Content(text: 'notification::mail.generic', with: ['body' => $this->body, 'url' => $this->url]);
    }
}
