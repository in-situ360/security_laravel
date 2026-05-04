<?php

namespace App\Jobs;

use App\Models\User;
use App\Models\Notification;
use App\Http\Controllers\TranslationsController;
use App\Http\Controllers\Api\NotificationsNuevasController;
use Illuminate\Bus\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendChatAcceptedNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $notificacion;
    protected $chat;
    protected $mensajeData;
    protected $receiverId;
    protected $senderAvatar;

    /**
     * Create a new job instance.
     */
    public function __construct(Notification $notificacion, $chat, $mensajeData, $receiverId, $senderAvatar)
    {
        $this->notificacion = $notificacion;
        $this->chat = $chat;
        $this->mensajeData = $mensajeData;
        $this->receiverId = $receiverId;
        $this->senderAvatar = $senderAvatar;
    }

    /**
     * Execute the job.
     */
    public function handle()
    {
        $receiver = User::find($this->receiverId);
        if (!$receiver) {
            \Log::warning("User not found for SendChatAcceptedNotificationJob: " . $this->receiverId);
            return;
        }

        $translationsController = new TranslationsController();
        $translation = $translationsController->createNotification($this->notificacion, 'en', $receiver->languaje);

        $msg_payload = [
            'mtitle' => $translation['title'],
            'mdesc' => $translation['description'],
            'data' => [
                'id' => (string) $this->chat->id,
                'nombre' => $this->chat->nombre,
                'mensaje_texto' => $this->mensajeData['texto'],
                'mensaje_avatar' => $this->mensajeData['avatar'],
                'mensaje_user_name' => $this->mensajeData['user_name'],
                'mensaje_user_id' => (string) $this->mensajeData['user_id'],
                'mensaje_chat_id' => (string) $this->mensajeData['chat_id'],
                'mensaje_created_at' => $this->mensajeData['created_at']->toDateTimeString(),
                'mensaje_updated_at' => $this->mensajeData['updated_at']->toDateTimeString(),
                'tipoNotificacion' => 'ChatAcceptedNotificacion',
                'avatar' => $this->senderAvatar,
            ]
        ];

        $usuarios = DB::table('app_tokens')->where('id_usuario', '=', $this->receiverId)->get();

        if (collect($usuarios)->isNotEmpty()) {
            $nc = new NotificationsNuevasController();
            $nc->sendChatRequestedAcceptedNotification($this->receiverId, $msg_payload, $this->receiverId);
        } else {
            \Log::info("No hay tokens para usuario {$this->receiverId}");
        }
    }
}
