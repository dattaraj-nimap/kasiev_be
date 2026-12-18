<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class DynamicEventNotification extends Notification
{
    /**
     * @param list<string> $channels
     */
    public function __construct(
        private readonly array $channels,
        private readonly string $eventKey,
        private readonly string $title,
        private readonly string $body,
        private readonly string $emailSubject,
        private readonly string $emailBody,
        private readonly ?string $actionUrl = null,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return $this->channels;
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage())
            ->subject($this->emailSubject !== '' ? $this->emailSubject : $this->title)
            ->line($this->emailBody !== '' ? $this->emailBody : $this->body);

        if ($this->actionUrl) {
            $mail->action('Open KasiEV', $this->actionUrl);
        }

        return $mail;
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'event_key' => $this->eventKey,
            'title' => $this->title,
            'message' => $this->body,
            'action_url' => $this->actionUrl,
        ];
    }
}

