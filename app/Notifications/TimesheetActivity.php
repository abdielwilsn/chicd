<?php

namespace App\Notifications;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Something happened to a monthly timesheet that someone has to act on: it
 * was returned for correction, sent back for review, submitted for
 * finalising, or timesheets are waiting for review as the deadline nears or
 * passes.
 */
class TimesheetActivity extends Notification
{
    use Queueable;

    public const Returned = 'timesheet_returned';

    public const Resubmitted = 'timesheet_resubmitted';

    public const Submitted = 'timesheets_submitted';

    public const Reminder = 'timesheets_reminder';

    public const Due = 'timesheets_due';

    public const Overdue = 'timesheets_overdue';

    /**
     * Create a new notification instance.
     *
     * @param  User|null  $actor  Who acted; null for the automatic reminders
     * @param  User|null  $member  Whose timesheet, when it is about one
     * @param  int  $count  How many timesheets, when it is about several
     */
    public function __construct(
        public string $kind,
        public CarbonImmutable $month,
        public ?User $actor = null,
        public ?User $member = null,
        public int $count = 1,
        public ?CarbonImmutable $deadline = null,
    ) {}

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
            ->line($this->message($notifiable))
            ->action($this->kind === self::Returned ? 'Open your timesheet' : 'Open the timesheets', $this->url())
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
            'month' => $this->month->format('Y-m'),
            'message' => $this->message($notifiable),
            'url' => $this->url(),
        ];
    }

    /**
     * The email subject.
     */
    private function subject(): string
    {
        $month = $this->month->format('F Y');

        return match ($this->kind) {
            self::Returned => "Your timesheet for {$month} was returned for correction",
            self::Resubmitted => "A timesheet for {$month} is back for your review",
            self::Submitted => "Timesheets for {$month} are ready to finalise",
            self::Due => "Timesheets for {$month} are due today",
            self::Overdue => "Timesheets for {$month} are overdue",
            default => "Timesheets for {$month} are due soon",
        };
    }

    /**
     * What happened, in one sentence. The return note is not included: the
     * staff member reads it in the portal.
     */
    private function message(User $notifiable): string
    {
        $month = $this->month->format('F Y');
        $deadline = $this->deadline?->format('j F');
        $timesheets = trans_choice('{1} one timesheet|[2,*] :count timesheets', $this->count);

        return match ($this->kind) {
            self::Returned => "{$this->actor?->name} returned your timesheet for {$month} for correction.",
            self::Resubmitted => "{$this->member?->name} sent their timesheet for {$month} back for your review.",
            self::Submitted => "{$this->actor?->name} submitted {$timesheets} for {$month} for finalising.",
            self::Due => "You have {$timesheets} for {$month} still to review, approve and submit. They are due today.",
            self::Overdue => "You have {$timesheets} for {$month} still to review, approve and submit. They were due on {$deadline}.",
            default => "You have {$timesheets} for {$month} to review, approve and submit by {$deadline}.",
        };
    }

    /**
     * Where the recipient acts: their own attendance page for a returned
     * timesheet, the finalising list for administrators, otherwise the
     * reviewing officer's list.
     */
    private function url(): string
    {
        $month = $this->month->format('Y-m');

        return match ($this->kind) {
            self::Returned => route('attendance.index', ['month' => $month]),
            self::Resubmitted => route('timesheet-reviews.show', ['user' => $this->member, 'month' => $month]),
            self::Submitted => route('admin.attendance.index', ['month' => $month]),
            default => route('timesheet-reviews.index', ['month' => $month]),
        };
    }
}
