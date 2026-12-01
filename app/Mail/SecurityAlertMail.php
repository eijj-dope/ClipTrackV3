<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

// "Your account changed" email, sent to the recovery email so a stranger's change cannot go unnoticed.
class SecurityAlertMail extends Mailable
{
    public function __construct(public string $name, public string $what)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: config('clipshop.name') . ' account security alert');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.security-alert', with: [
            'shop' => config('clipshop.name'),
            'name' => $this->name,
            'what' => $this->what,
            'when' => now()->format('D, M j, Y g:i A'),
        ]);
    }
}
