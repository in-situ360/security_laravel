<?php

namespace App\Jobs;

use App\Http\Controllers\Api\NotificationsNuevasController;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendDeletePNChatMessageNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected int $userId;
    protected int $chatId;
    protected int $messageId;

    /**
     * @param int $userId      ID del destinatario.
     * @param int $chatId      ID del chat.
     * @param int $messageId   ID del mensaje borrado.
     */
    public function __construct(int $userId, int $chatId, int $messageId)
    {
        $this->userId    = $userId;
        $this->chatId    = $chatId;
        $this->messageId = $messageId;
    }

    /**
     * Ejecuta el Job.
     */
    public function handle(): void
    {
        app(NotificationsNuevasController::class)->sendDeleteChatMessageNotifications(
            $this->userId,
            $this->chatId,
            $this->messageId,
            'PNChatMessDeleteNotificacion'   // ← tipo de notificación específico
        );
    }
}
