<?php

namespace App\Jobs;

use App\Models\Notification;
use App\Models\User;
use App\Http\Controllers\TranslationsController;
use App\Http\Controllers\Api\NotificationsNuevasController;
use Illuminate\Support\Facades\DB;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendChatRequestNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $senderId;
    protected $receiverId;
    protected $chatRequest;
    protected $languageCode;
    protected $prefijoLenguaje;

    public function __construct($senderId, $receiverId, $chatRequest, $languageCode, $prefijoLenguaje)
    {
        $this->senderId = $senderId;
        $this->receiverId = $receiverId;
        $this->chatRequest = $chatRequest;
        $this->languageCode = $languageCode;
        $this->prefijoLenguaje = $prefijoLenguaje;
    }

    public function handle()
    {
        $user = User::find($this->senderId);
        if (!$user) return;

        $notificacion = Notification::create([
            "title" => 'New chat request',
            "user_id" => $this->receiverId,
            "description" => $user->name . ' has requested to chat with you',
            "data" => json_encode([
                [
                    "id" => (string) $this->chatRequest->id,
                    "tipoNotificacion" => 'ChatNewRequestNotificacion',
                ]
            ])
        ]);

        $translationsController = new TranslationsController();
        $translation = $translationsController->createNotification(
            $notificacion,
            $this->languageCode,
            $this->prefijoLenguaje
        );

        $msg_payload = [
            'mtitle' => $translation['title'],
            'mdesc' => $translation['description'],
            'data' => [
                'id' => (string) $this->chatRequest->id,
                'tipoNotificacion' => 'ChatNewRequestNotificacion',
            ]
        ];

        $usuarios = DB::table('app_tokens')
            ->where('id_usuario', '=', $this->receiverId)
            ->get();

        if ($usuarios->isNotEmpty()) {
            $nc = new NotificationsNuevasController();
            $nc->sendNewChatRequesNotification(
                $usuarios[0]->id_usuario,
                $msg_payload,
                $this->receiverId
            );
        } else {
            \Log::info("No hay tokens para el usuario receptor {$this->receiverId}");
        }
    }
}
