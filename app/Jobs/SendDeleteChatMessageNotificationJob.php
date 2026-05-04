<?php

namespace App\Jobs;

use App\Http\Controllers\Api\NotificationsNuevasController;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendDeleteChatMessageNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $userId;
    protected $chatId;
    protected $messageId;
    protected $notificationType;

    public function __construct($userId, $chatId, $messageId, $notificationType)
    {
        $this->userId = $userId;
        $this->chatId = $chatId;
        $this->messageId = $messageId;
        $this->notificationType = $notificationType;
    }

    public function handle()
    {
        app(NotificationsNuevasController::class)->sendDeleteChatMessageNotifications(
            $this->userId,
            $this->chatId,
            $this->messageId,
            $this->notificationType
        );
    }
}
