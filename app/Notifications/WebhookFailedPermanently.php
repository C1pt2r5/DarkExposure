<?php

namespace App\Notifications;

use App\Models\Webhook;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WebhookFailedPermanently extends Notification implements ShouldQueue
{
    use Queueable;

    protected Webhook $webhook;

    /**
     * Create a new notification instance.
     */
    public function __construct(Webhook $webhook)
    {
        $this->webhook = $webhook;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Webhook Failed Permanently - DarkExposure')
            ->greeting('Webhook Failed Permanently')
            ->line("The webhook for event '{$this->webhook->event}' has failed permanently after 6 retry attempts.")
            ->line('The webhook has been automatically disabled to prevent further failures.')
            ->line('Please check the webhook endpoint and configuration.')
            ->action('View Webhook Settings', route('webhooks.index'))
            ->line('If you need assistance, please contact our support team.');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'webhook_failed_permanently',
            'webhook_id' => $this->webhook->id,
            'event' => $this->webhook->event,
            'url' => $this->webhook->url,
            'message' => "Webhook for event '{$this->webhook->event}' failed permanently after 6 retries",
        ];
    }

    /**
     * Get the database representation of the notification.
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'webhook_failed_permanently',
            'webhook_id' => $this->webhook->id,
            'event' => $this->webhook->event,
            'url' => $this->webhook->url,
            'message' => "Webhook for event '{$this->webhook->event}' failed permanently after 6 retries",
            'severity' => 'error',
        ];
    }
}