<?php

namespace App\Notifications;

use App\Models\OfficeAttendance;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * An office session outside an approved location needs review, or its
 * review is done. The reviewer is told when the staff member clocks out of a
 * flagged session; the staff member is told the decision.
 */
class LocationReviewActivity extends Notification
{
    use Queueable;

    public const Needed = 'location_review_needed';

    public const Approved = 'location_approved';

    public const Declined = 'location_declined';

    /**
     * Create a new notification instance.
     *
     * @param  User  $actor  The staff member who clocked out, or the reviewer who decided
     */
    public function __construct(public string $kind, public OfficeAttendance $attendance, public User $actor) {}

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
            ->subject($this->subject())
            ->greeting('Hello '.$notifiable->name.',')
            ->line($this->message())
            ->action($this->kind === self::Needed ? 'Review the clock-in' : 'Open your attendance', $this->url())
            ->line('Sign in to the CHICD staff portal to see the details.');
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
            'kind' => $this->kind,
            'office_attendance_id' => $this->attendance->id,
            'message' => $this->message(),
            'url' => $this->url(),
        ];
    }

    /**
     * The email subject.
     */
    private function subject(): string
    {
        return match ($this->kind) {
            self::Needed => "{$this->actor->name} clocked in outside an approved location",
            self::Approved => 'Your clock-in outside the office was approved',
            default => 'Your clock-in outside the office was declined',
        };
    }

    /**
     * What happened, in one sentence.
     */
    private function message(): string
    {
        $date = $this->attendance->clocked_in_at->setTimezone(config('chicd.timezone'))->format('l j F');

        return match ($this->kind) {
            self::Needed => "{$this->actor->name} clocked in or out outside an approved location on {$date}. It counts towards their attendance once you approve it.",
            self::Approved => "{$this->actor->name} approved your clock-in outside the office on {$date}. It now counts towards your attendance.",
            default => "{$this->actor->name} declined your clock-in outside the office on {$date}, so it does not count towards your attendance.".($this->attendance->location_review_note ? " Reason: {$this->attendance->location_review_note}" : ''),
        };
    }

    /**
     * Where to go: the review page for the reviewer, the attendance page for
     * the staff member.
     */
    private function url(): string
    {
        return $this->kind === self::Needed ? route('location-reviews.index') : route('attendance.index');
    }
}
