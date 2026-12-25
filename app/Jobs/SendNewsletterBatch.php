<?php

namespace App\Jobs;

use App\Mail\NewsletterMail;
use App\Models\Newsletter;
use App\Models\NewsletterDelivery;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Emails a newsletter to the next few subscribers waiting for it, then
 * queues itself for the rest. Sending slowly keeps within the mail
 * service's hourly limit.
 */
class SendNewsletterBatch implements ShouldQueue
{
    use Queueable;

    /**
     * Small enough to finish within a queue worker's 60 seconds even when
     * the mail service is slow to answer.
     */
    private const int BatchSize = 5;

    public int $tries = 3;

    /**
     * Create a new job instance.
     */
    public function __construct(public Newsletter $newsletter) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $deliveries = $this->newsletter->deliveries()->pending()->with('subscriber')->orderBy('id')->limit(self::BatchSize)->get();

        foreach ($deliveries as $delivery) {
            $this->deliver($delivery);
        }

        if ($this->newsletter->deliveries()->pending()->exists()) {
            self::dispatch($this->newsletter)
                ->delay(now()->addSeconds((int) ceil(3600 * self::BatchSize / max(1, (int) config('chicd.newsletter.per_hour')))));
        }
    }

    /**
     * When the job itself gives up, list the rest as failed so that an
     * administrator can send to them again.
     */
    public function failed(?Throwable $exception): void
    {
        $this->newsletter->deliveries()->pending()->update(['failed_at' => now()]);
    }

    /**
     * Send one copy. Someone who has unsubscribed since is left out, and one
     * failure does not stop the others.
     */
    private function deliver(NewsletterDelivery $delivery): void
    {
        $subscriber = $delivery->subscriber;

        if ($subscriber === null || $subscriber->unsubscribed_at !== null) {
            $delivery->delete();

            return;
        }

        try {
            Mail::mailer('newsletter')->to($subscriber->email)->send(new NewsletterMail($this->newsletter, $subscriber));
            $delivery->update(['sent_at' => now()]);
        } catch (Throwable $exception) {
            report($exception);
            $delivery->update(['failed_at' => now()]);
        }
    }
}
