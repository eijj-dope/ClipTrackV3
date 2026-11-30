<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

// The "Forgot password?" email with a one-time link.
class PasswordResetMail extends Mailable
{
    public function __construct(public string $name, public string $url, public int $minutes)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: config('clipshop.name') . ' password reset');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.password-reset', with: [
            'shop' => config('clipshop.name'),
            'name' => $this->name,
            'url' => $this->url,
            'minutes' => $this->minutes,
        ]);
    }
}
