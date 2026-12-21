<?php

namespace App\Notifications;

use App\Mail\TemplatedEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use LogicException;
use NotificationChannels\WebPush\WebPushMessage;

/**
 * The one notification class the app sends (NTF-001…005). `NotificationService` decides the channels from the
 * recipient's preferences before queueing, so `via()` just returns them: `database` (in-app centre), the Web Push
 * channel and/or `mail` (a pre-rendered `TemplatedEmail`). Retried with back-off; failures land in `failed_jobs`.
 *
 * @phpstan-type MailPayload array{template: string, subject: string, html: string, locale: string}
 */
class AppNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @param  list<string>  $channels
     * @param  MailPayload|null  $mail
     */
    public function __construct(
        public string $notificationType,
        public string $title,
        public string $body,
        public string $url,
        public array $channels,
        public ?string $subjectKey = null,
        public ?array $mail = null,
    ) {
        $this->afterCommit();
    }

    /**
     * @return list<int>
     */
    public function backoff(): array
    {
        return [30, 120, 600];
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return $this->channels;
    }

    /** Stored in `notifications.type`, so the centre and reminder de-duplication can filter by notification type. */
    public function databaseType(object $notifiable): string
    {
        return $this->notificationType;
    }

    /**
     * @return array{title: string, body: string, url: string, subject_key: string|null}
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'body' => $this->body,
            'url' => $this->url,
            'subject_key' => $this->subjectKey,
        ];
    }

    public function toWebPush(object $notifiable, mixed $notification): WebPushMessage
    {
        return (new WebPushMessage)
            ->title($this->title)
            ->body($this->body)
            ->icon('/pwa/icon-192.png')
            ->badge('/pwa/badge-96.png')
            ->tag($this->subjectKey ?? $this->notificationType)
            ->data(['url' => $this->url])
            ->options(['TTL' => 86400, 'urgency' => 'normal']);
    }

    /** Only called when `mail` is among the channels, which `NotificationService` adds only with a rendered payload. */
    public function toMail(object $notifiable): TemplatedEmail
    {
        if ($this->mail === null) {
            throw new LogicException('AppNotification was routed to mail without a rendered email.');
        }

        return (new TemplatedEmail($this->mail['template'], $this->mail['subject'], $this->mail['html'], $this->mail['locale']))
            ->to((string) data_get($notifiable, 'email'));
    }
}
