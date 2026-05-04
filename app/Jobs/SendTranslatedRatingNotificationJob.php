<?php

namespace App\Jobs;

use App\Models\User;
use App\Models\Notification;
use App\Http\Controllers\TranslationsController;
use App\Http\Controllers\Api\NotificationsNuevasController;
use Illuminate\Bus\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendTranslatedRatingNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $notification;
    protected $userValoredId;
    protected $userValoredName;
    protected $userValoringId;

    /**
     * Create a new job instance.
     */
    public function __construct(Notification $notification, $userValoredId, $userValoredName, $userValoringId)
    {
        $this->notification = $notification;
        $this->userValoredId = $userValoredId;
        $this->userValoredName = $userValoredName;
        $this->userValoringId = $userValoringId;
    }

    /**
     * Execute the job.
     */
    public function handle()
    {
        $user = User::find($this->userValoredId);

        if (!$user) {
            Log::warning("Usuario con ID {$this->userValoredId} no encontrado para notificación.");
            return;
        }

        Log::info($user->languaje);

        $translationsController = new TranslationsController();
        Log::info("Antes de crear notificacioens");
        $translation = $translationsController->createNotification(
            $this->notification,
            'en',
            $user->languaje
        );

        Log::info("Despues de crear notificacion");

        Log::info($translation);

        $msg_payload = [
            'mtitle' => $translation['title'],
            'mdesc' => $translation['description'],
            'user_valored_name' => (string) $this->userValoredName,
            'data' => [
                'user_valored_id' => (string) $this->userValoredId,
                'user_valoring_id' => (string) $this->userValoringId,
                'user_valored_name' => (string) $this->userValoredName,
                'tipoNotificacion' => 'RatingSentNotificacion',
            ]
        ];

        $usuarios = DB::table('app_tokens')
            ->where('id_usuario', '=', $this->userValoredId)
            ->get();

        if ($usuarios->isNotEmpty()) {
            $nc = new NotificationsNuevasController();
            $nc->sendRatingNotification($this->userValoredId, $msg_payload);
        } else {
            Log::info("No hay tokens para usuario {$this->userValoredId}, no se envió la notificación.");
        }
    }
}
