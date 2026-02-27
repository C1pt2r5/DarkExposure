<?php

namespace App\Notifications;

use App\Models\Export;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ExportCompleted extends Notification implements ShouldQueue
{
    use Queueable;

    protected Export $export;

    /**
     * Create a new notification instance.
     */
    public function __construct(Export $export)
    {
        $this->export = $export;
    }

    /**
     * Get the notification's delivery channels.
     */
    public function object($notifiable): array
    {
        return ['mail', 'database'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $downloadUrl = route('api.v1.exports.download', $this->export->id);

        return (new MailMessage)
            ->subject('Your Export is Ready - DarkExposure')
            ->greeting('Hello ' . $notifiable->name . ',')
            ->line('Your ' . $this->export->type . ' export has been completed successfully.')
            ->line('Format: ' . strtoupper($this->export->format))
            ->line('Records: ' . $this->export->records_count)
            ->action('Download Export', $downloadUrl)
            ->line('The download link will expire in 24 hours.')
            ->line('Thank you for using DarkExposure!');
    }

    /**
     * Get the array representation of the notification.
     */
    public function toArray(object $notifiable): array
    {
        return [
            'export_id' => $this->export->id,
            'type' => $this->export->type,
            'format' => $this->export->format,
            'records_count' => $this->export->records_count,
            'file_size' => $this->export->file_size,
            'completed_at' => $this->export->completed_at?->toISOString(),
        ];
    }
}