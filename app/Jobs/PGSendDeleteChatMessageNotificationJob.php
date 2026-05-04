<?php

namespace App\Jobs;

use App\Http\Controllers\Api\NotificationsNuevasController;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class PGSendDeleteChatMessageNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected int $userId;
    protected int $chatId;
    protected int $messageId;
    protected string $notificationType;

    /**
     * Create a new job instance.
     */
    public function __construct(int $userId, int $chatId, int $messageId, string $notificationType = 'PGChatMessDeleteNotificacion')
    {
        $this->userId = $userId;
        $this->chatId = $chatId;
        $this->messageId = $messageId;
        $this->notificationType = $notificationType;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        app(NotificationsNuevasController::class)->sendDeleteChatMessageNotifications(
            $this->userId,
            $this->chatId,
            $this->messageId,
            $this->notificationType
        );
    }
}
