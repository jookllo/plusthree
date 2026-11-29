<?php

namespace App\Mail;

use App\Models\Subscriber;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Double opt-in: the address is only added to the audience once this link is
 * opened. It is sent from the newsletter address so replies reach the team.
 */
class NewsletterConfirmationEmail extends Mailable
{
    use Queueable;

    public function __construct(public Subscriber $subscriber) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Confirm your Plusthree newsletter subscription',
            from: new Address(
                (string) config('newsletter.from'),
                (string) config('newsletter.from_name'),
            ),
            replyTo: filled(config('newsletter.reply_to'))
                ? [new Address((string) config('newsletter.reply_to'))]
                : [],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.newsletter-confirm',
            text: 'emails.newsletter-confirm-text',
            with: [
                'subscriber' => $this->subscriber,
                'confirmationUrl' => $this->subscriber->confirmationUrl(),
            ],
        );
    }
}
