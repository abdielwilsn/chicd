<?php

namespace App\Notifications;

use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Something happened on a request that someone should know about: it was
 * sent to them for review, decided, commented on, or they were asked to
 * respond.
 *
 * The notification never contains what was written. Comments can be
 * confidential, so the recipient signs in to read them, where visibility is
 * checked again.
 */
class RequestActivity extends Notification
{
    use Queueable;

    public const Assigned = 'assigned';

    public const Decided = 'decided';

    public const Commented = 'commented';

    public const ResponseRequested = 'response_requested';

    public const Replied = 'replied';

    /**
     * Create a new notification instance.
     */
    public function __construct(public LeaveRequest $leaveRequest, public string $kind, public User $actor) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(User $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->subject($notifiable))
            ->greeting('Hello '.$notifiable->name.',')
            ->line($this->message($notifiable))
            ->action($this->kind === self::Assigned ? 'Review the request' : 'Open the request', $this->url($notifiable))
            ->line('Sign in to the CHICD staff portal to read the details.');
    }

    /**
     * Get the array representation of the notification, shown in the staff
     * portal.
     *
     * @return array<string, mixed>
     */
    public function toArray(User $notifiable): array
    {
        return [
            'leave_request_id' => $this->leaveRequest->id,
            'kind' => $this->kind,
            'message' => $this->message($notifiable),
            'url' => $this->url($notifiable),
        ];
    }

    /**
     * The email subject.
     */
    private function subject(User $notifiable): string
    {
        $what = $this->leaveRequest->category->requestLabel();

        return match ($this->kind) {
            self::Assigned => "{$what} waiting for your review",
            self::Decided => "Your {$this->lowerFirst($what)} was {$this->leaveRequest->status->label()}",
            self::ResponseRequested => 'Your response is needed',
            default => "New activity on a {$this->lowerFirst($what)}",
        };
    }

    /**
     * What happened, in one sentence, without anything that was written.
     */
    private function message(User $notifiable): string
    {
        $request = $this->leaveRequest;
        $isApplicant = $notifiable->id === $request->user_id;
        $whose = $isApplicant ? 'your' : $request->user->name."'s";
        $what = "{$whose} {$this->lowerFirst($request->typeLabel())} request ({$request->reference()})";

        return match ($this->kind) {
            self::Assigned => "{$this->actor->name} sent {$what} to you for review.",
            self::Decided => "{$this->actor->name} {$this->lowerFirst($request->status->label())} {$what}.",
            self::ResponseRequested => "{$this->actor->name} asked for your response on {$what}.",
            self::Replied => "{$this->actor->name} replied on {$what}.",
            default => "{$this->actor->name} commented on {$what}.",
        };
    }

    /**
     * Where the recipient reads the request: their own requests page for the
     * applicant, the review page for officers.
     */
    private function url(User $notifiable): string
    {
        return $notifiable->id === $this->leaveRequest->user_id
            ? route('leave.show', $this->leaveRequest)
            : route('reviews.show', $this->leaveRequest);
    }

    /**
     * Lowercase the first letter, for use mid-sentence.
     */
    private function lowerFirst(string $text): string
    {
        return lcfirst($text);
    }
}
