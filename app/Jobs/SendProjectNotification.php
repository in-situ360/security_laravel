<?php

namespace App\Jobs;

use App\Models\Notification;
use App\Models\User;
use App\Http\Controllers\TranslationsController;
use App\Http\Controllers\Api\NotificationsNuevasController;
use Illuminate\Support\Facades\DB;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendProjectNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     *
     * @return void
     */

    protected $userId;
    protected $projectId;

    public function __construct($userId, $projectId)
    {
        $this->userId = $userId;
        $this->projectId = $projectId;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $nuevaNotificacion = Notification::create([
            "title" => 'New project assigned',
            "user_id" => $this->userId,
            "description" => 'You have been added to a new project',
            "data" => json_encode([
                [
                    "id" => (string) $this->projectId,
                    "tipoNotificacion" => 'ProjectNewNotificacion',
                ]
            ])
        ]);

        $usuarioActual = User::find($this->userId);

        $translationsController = new TranslationsController();
        $translation = $translationsController->createNotification($nuevaNotificacion, 'en', $usuarioActual->languaje);

        $msg_payload = [
            'mtitle' => $translation['title'],
            'mdesc' => $translation['description'],
            'data' => [
                'id' => (string) $this->projectId,
                'tipoNotificacion' => 'ProjectNewNotificacion',
            ]
        ];

        $usuarios = DB::table('app_tokens')
            ->where('id_usuario', '=', $this->userId)
            ->get();

        if ($usuarios->isNotEmpty()) {
            $nc = new NotificationsNuevasController();
            $nc->sendNewProjectNotification($this->userId, $msg_payload, $this->userId);
        } else {
            \Log::info("No hay tokens para usuario {$this->userId}");
        }
    }
}
