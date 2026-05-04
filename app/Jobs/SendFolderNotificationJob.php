<?php

namespace App\Jobs;

use App\Models\Notification;
use App\Models\User;
use App\Models\NotificationPermission;
use App\Http\Controllers\TranslationsController;
use App\Http\Controllers\Api\NotificationsNuevasController;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

class SendFolderNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $notification;
    protected $userId;
    protected $folderId;

    /**
     * Create a new job instance.
     */
    public function __construct(Notification $notification, int $userId, int $folderId)
    {
        $this->notification = $notification;
        $this->userId = $userId;
        $this->folderId = $folderId;
    }

    /**
     * Execute the job.
     */
    public function handle()
    {
        $usuarioActual = User::find($this->userId);

        if (!$usuarioActual) {
            \Log::warning("Usuario no encontrado con ID: {$this->userId}");
            return;
        }

        $translationsController = new TranslationsController();
        $translation = $translationsController->createNotification($this->notification, 'en', $usuarioActual->languaje);

        $msg_payload = [
            'mtitle' => $translation['title'],
            'mdesc'  => $translation['description'],
            'data'   => [
                'id' => (string) $this->folderId,
                'tipoNotificacion' => 'FolderNewNotificacion',
            ]
        ];

        $permissions = NotificationPermission::where('user_id', $this->userId)->first();

        $nc = new NotificationsNuevasController();
        $nc->sendNewFolderNotification($this->userId, $msg_payload, $permissions);
    }
}
