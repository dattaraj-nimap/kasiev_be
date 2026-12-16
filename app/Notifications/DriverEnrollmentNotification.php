<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class DriverEnrollmentNotification extends Notification
{
    use Queueable;

    public function __construct(public string $driverName, public string $enrollmentCode, public string $enrollmentUrl) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your KasiEV driver application is approved')
            ->greeting('Hello '.$this->driverName.',')
            ->line('Your driver application has been approved.')
            ->line('Use the button below to set your password and activate your KasiEV driver account. The link and code expire in 7 days and can only be used once.')
            ->action('Set your password', $this->enrollmentUrl)
            ->line('Enrollment code: '.$this->enrollmentCode)
            ->line('If the button does not work, open this link: '.$this->enrollmentUrl);
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [];
    }
}
