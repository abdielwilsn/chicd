<?php

namespace App\Notifications;

use App\Models\PayrollRecord;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * A staff member's pay for a month has been paid and their payslip is ready.
 * The amount is not included: they sign in to see it.
 */
class PayslipReady extends Notification
{
    use Queueable;

    public const Kind = 'payslip_ready';

    /**
     * Create a new notification instance.
     */
    public function __construct(public PayrollRecord $record) {}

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
            ->subject("Your payslip for {$this->monthLabel()} is ready")
            ->greeting('Hello '.$notifiable->name.',')
            ->line($this->message())
            ->action('View your payslip', $this->url())
            ->line('Sign in to the CHICD staff portal to view or download it.');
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
            'kind' => self::Kind,
            'month' => $this->record->month->format('Y-m'),
            'message' => $this->message(),
            'url' => $this->url(),
        ];
    }

    /**
     * What happened, in one sentence.
     */
    private function message(): string
    {
        return "Your pay for {$this->monthLabel()} has been paid. Your payslip is ready to view and download.";
    }

    /**
     * The payslip page.
     */
    private function url(): string
    {
        return route('payslips.show', $this->record->month->format('Y-m'));
    }

    /**
     * The month, such as "November 2026".
     */
    private function monthLabel(): string
    {
        return $this->record->month->format('F Y');
    }
}
