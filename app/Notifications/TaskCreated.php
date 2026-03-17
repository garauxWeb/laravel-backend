<?php
// app/Notifications/TaskCreated.php

namespace App\Notifications;

use App\Models\Task;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

class TaskCreated extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(protected Task $task) {}

    /**
     * Get the notification's delivery channels.
     * Saves to database and sends a WebPush notification.
     */
    public function via($notifiable): array
    {
        return ['database', WebPushChannel::class];
    }

    /**
     * Get the array representation of the notification.
     * This data is stored in the notifications table.
     */
    public function toArray($notifiable): array
    {
        return [
            'task_id'    => $this->task->id,
            'task_title' => $this->task->title,
            'message'    => 'New task created: ' . $this->task->title,
            'type'       => 'task_created',
            'url'        => '/tasks/' . $this->task->id,
            'priority'   => $this->task->priority,
            'deadline'   => $this->task->deadline,
        ];
    }

    /**
     * Build the WebPush notification message.
     * Sends a push notification to the user's browser/device.
     */
    public function toWebPush($notifiable): WebPushMessage
    {
        Log::info('Sending WebPush notification for task: ' . $this->task->title);

        try {
            $message = (new WebPushMessage)
                ->title('New Task Created!')
                ->body($this->task->title)
                ->icon('/pwa-192x192.png')
                ->badge('/pwa-192x192.png')
                ->data([
                    'url'     => '/tasks/' . $this->task->id,
                    'task_id' => $this->task->id,
                ])
                ->options(['TTL' => 3600]);

            Log::info('WebPush message built successfully for task ID: ' . $this->task->id);

            return $message;
        } catch (\Exception $e) {
            Log::error('Failed to build WebPush message: ' . $e->getMessage());
            throw $e;
        }
    }
}
