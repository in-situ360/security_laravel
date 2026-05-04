<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use App\Models\Project;
use Illuminate\Http\Request;
use App\Http\Controllers\Api\NotificationsNuevasController;
use App\Models\NotificationPermission;
use App\Models\Notification;
use App\Http\Controllers\TranslationsController; 
use App\Models\User;



class ControlDateProjectEndDateCommand extends Command
{

    private $filename;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'ControlDateProjectEndDate';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Comprueba si ya paso la fecha del proyecto';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     */
    public function handle()
{

   // Log::info("CRON FIN PROYECTO");
    $hoy = Carbon::now()->startOfDay(); // Solo usamos la fecha, sin hora

    $proyectos = Project::all();
    $translationsController = new TranslationsController();
    // Log::info("PROYECTOs encontrados: " . $proyectos->count());

    foreach ($proyectos as $pro) {

      //  Log::info("PROYECTO actual: " . $pro->id . " - " . $pro->name_project);


        if ($pro->ending_notificable != 0) {

            $endDate = Carbon::parse($pro->end_date)->startOfDay(); // Solo la fecha
          //  Log::info("PROYECTO detectado: " . $pro->id . " - " . $pro->name_project);
           // Log::info("Fecha actual: " . $hoy->format('Y-m-d'));
            //Log::info("Fecha fin proyecto: " . $endDate->format('Y-m-d'));
            //Log::info("¿Hoy >= fecha fin?: " . ($hoy->greaterThanOrEqualTo($endDate) ? 'SI' : 'NO'));

            // El proyecto se finaliza cuando la fecha actual es mayor o igual a end_date
            // Esto significa que el proyecto está activo HASTA la fecha de fin (incluida)
            // y se finaliza AL LLEGAR a esa fecha
            if ($hoy->greaterThanOrEqualTo($endDate)) {
                try {

                    // Log::info("PROYECTO finalizado: " . $pro->id . " - " . $pro->name_project);
                    // Obtener IDs de usuarios asociados con tokens
                    $userIds = DB::table('app_tokens')
                        ->join('user_projects', 'app_tokens.id_usuario', '=', 'user_projects.user_id')
                        ->where('user_projects.project_id', '=', $pro->id)
                        ->select('app_tokens.id_usuario')
                        ->distinct()
                        ->pluck('id_usuario');

                    // Incluir al creador del proyecto también
                    $userIds->push($pro->user_creator_id);

                    foreach ($userIds as $userId) {
                        $nuevaNotificacion = Notification::create([
                            "title" => 'Project finished',
                            "user_id" => $userId,
                            "description" => 'The project: ' . $pro->name_project . ' reached the end date',
                            "data" => json_encode([
                                [
                                    "id" => (string) $pro->id,
                                    "tipoNotificacion" => 'ProjectEndDateNotificacion',
                                ]
                            ])
                        ]);

                        $usuarioActual = User::find($userId);
                        $translation = $translationsController->createNotification($nuevaNotificacion, 'en', $usuarioActual->languaje);

                        $msg_payload = [
                            'mtitle' => $translation['title'],
                            'mdesc' => $translation['description'],
                            'data' => [
                                'id' => (string) $pro->id,
                                'tipoNotificacion' => 'ProjectEndDateNotificacion',
                            ]
                        ];

                        $permissions = NotificationPermission::where('user_id', $userId)->first();
                        $nc = new NotificationsNuevasController();
                        $nc->sendProjectEndDateNotification($userId, $msg_payload, $permissions);
                    }

                    // Marcar el proyecto como finalizado
                    $pro->state = 2;
                    $pro->ending_notificable = 0;
                    $pro->save();

                } catch (\Exception $e) {
                    Log::error("Error al actualizar el proyecto con ID: {$pro->id}. Error: " . $e->getMessage());
                }
            }
        }
    }

   // Log::info("FIN de CRON FIN PROYECTO");
}



    
}

