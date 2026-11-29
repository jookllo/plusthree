<?php

namespace App\Mail;

use App\Models\Newsletter;
use App\Models\Subscriber;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;

/**
 * A newsletter issue for one subscriber.
 *
 * Rendered per recipient because the unsubscribe link carries that
 * subscriber's token. The editor body is sanitised by the model first.
 */
class NewsletterEmail extends Mailable
{
    use Queueable;

    public function __construct(
        public Newsletter $newsletter,
        public Subscriber $subscriber,
        public bool $isTest = false,
    ) {}

    public function envelope(): Envelope
    {
        $prefix = $this->isTest || app()->environment('staging') ? '[Test] ' : '';

        return new Envelope(
            subject: $prefix.$this->newsletter->subject,
            from: new Address(
                $this->newsletter->senderAddress(),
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
            view: 'emails.newsletter',
            text: 'emails.newsletter-text',
            with: [
                'newsletter' => $this->newsletter,
                'subscriber' => $this->subscriber,
                'sections' => $this->newsletter->sections(),
                'isTest' => $this->isTest,
            ],
        );
    }

    public function headers(): Headers
    {
        return new Headers(text: [
            'List-Unsubscribe' => '<'.route('newsletter.unsubscribe.one-click', ['token' => $this->subscriber->token]).'>',
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
        ]);
    }
}
