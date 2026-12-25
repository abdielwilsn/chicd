<?php

namespace App\Mail;

use App\Models\Newsletter;
use App\Models\NewsletterSubscriber;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;

/**
 * A newsletter for one subscriber, with their own unsubscribe link. Without
 * a subscriber it is a test copy.
 */
class NewsletterMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     */
    public function __construct(public Newsletter $newsletter, public ?NewsletterSubscriber $subscriber = null) {}

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(config('chicd.newsletter.from'), config('chicd.short_name')),
            replyTo: [new Address(config('chicd.support_email'), config('chicd.short_name'))],
            subject: ($this->subscriber ? '' : 'Test: ').$this->newsletter->subject,
        );
    }

    /**
     * Let mail apps show their own unsubscribe button (RFC 8058).
     */
    public function headers(): Headers
    {
        return new Headers(text: $this->subscriber ? [
            'List-Unsubscribe' => '<'.$this->subscriber->unsubscribeUrl().'>',
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
        ] : []);
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            text: 'mail.newsletter-text',
            markdown: 'mail.newsletter',
            with: ['unsubscribeUrl' => $this->subscriber?->unsubscribeUrl()],
        );
    }
}
