<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class StaffAccountInvitationNotification extends Notification
{
    use Queueable;

    public function __construct(
        public string $staffName,
        public string $roleName,
        public string $invitationUrl,
    ) {}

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
            ->subject('Set up your KasiEV staff account')
            ->greeting('Hello '.$this->staffName.',')
            ->line('You have been invited to join KasiEV as '.$this->roleName.'.')
            ->line('Use the link below to choose a password. Your account will be created after you complete this step. The link is valid for seven days and can only be used once.')
            ->action('Set your password', $this->invitationUrl)
            ->line('If the button does not work, open this link: '.$this->invitationUrl);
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
