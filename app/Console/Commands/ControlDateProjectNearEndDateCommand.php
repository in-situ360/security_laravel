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

class ControlDateProjectNearEndDateCommand extends Command
{

    private $filename;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'ControlDateProjectNearEndDate';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Comprueba si quedan menos de 7 diaspara el fin del proyecto';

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


      
        $hoy = Carbon::now();

        //Todas las solicitudes de chat
        $proyectos = Project::all();

        foreach ($proyectos as $pro) {

            if($pro->near_ending_notificable != 0){
             //   Log::info("PROYECTO detectado near ending: " . $pro->id . " - " . $pro->name_project);
                
                // Calculo la diferencia en días entre la fecha de fin y la fecha actual
                $endDate = Carbon::parse($pro->end_date);
                $diasRestantes = $hoy->diffInDays($endDate);
                
             //   Log::info("Fecha actual: " . $hoy->format('Y-m-d H:i:s'));
              //  Log::info("Fecha fin proyecto: " . $endDate->format('Y-m-d H:i:s'));
              //  Log::info("¿Es fecha futura?: " . ($endDate->isFuture() ? 'SI' : 'NO'));
               // Log::info("Días restantes: " . $diasRestantes);
       //         Log::info("¿Días < 7?: " . ($diasRestantes < 7 ? 'SI' : 'NO'));
        
                // Comprobar si la fecha de finalización es en el futuro y faltan menos de 7 días
                if ($endDate->isFuture() && $diasRestantes < 7) {
                 //   Log::info("PROYECTO procesado near ending: " . $pro->id . " - " . $pro->name_project);
               // Log::info('La fecha de finalización es en el futuro y faltan menos de 7 días.');
                //Log::info($pro->name_project);
                //Log::info("ENTRAA");
                try {
                    // Actualizar el estado a '2' si el proyecto ha terminado
                    //Log::info("Actualizando el estado del proyecto con ID: {$pro->id} a 2.");
                    
                //------------------------------------------------------------------------------    
                    
                    
                


                //COMPRUEBO SI LOS USUARIOS ASOCIADOS AL PROYECTO TIENEN TOKENS

              //  Log::info('COMPRUEBO SI LOS USUARIOS ASOCIADOS AL PROYECTO TIENEN TOKENS');
                

                $userIds = DB::table('app_tokens')
                ->join('user_projects', 'app_tokens.id_usuario', '=', 'user_projects.user_id')
                ->where('user_projects.project_id', '=', $pro->id)
                ->select('app_tokens.id_usuario')
                ->distinct()
                ->pluck('id_usuario');


                $userIds->push($pro->user_creator_id);//añado tambien al creador del proyecto

               // Log::info($userIds);

               //traducir 
               $translationsController = new TranslationsController();
      
                foreach ($userIds as $userId) {

                    //creo notificacion
                    $nuevaNotificacion=Notification::create([
                        "title" => 'Project near to finish',
                        "user_id"=>$userId,
                        "description" => 'The project: '.$pro->name_project.' is less than 7 days away from the end date',
                        "data" => json_encode([
                            [
                            "id" => (string) $pro->id,
                            "tipoNotificacion" => 'ProjectNearEndDateNotificacion',
                            ]
                        ])
                    ]);

                    $usuarioActual=User::where('id',$userId)->first();

                    $translation = $translationsController->createNotification($nuevaNotificacion,'en',$usuarioActual->languaje);

                    //Aqui les envio notificaciones a cada uno
                    $msg_payload = array(
                        'mtitle' => $translation['title'],//'Proyecto cerca de finalizar',
                        'mdesc' => $translation['description'],//'El proyecto: '.$pro->name_project.' esta a menos de 7 días para alcanzar la fecha de finalización',
                        'data' => [
                            'id' => (string) $pro->id,
                            'tipoNotificacion' => 'ProjectNearEndDateNotificacion',
                        ]
                    );


                    $permissions=NotificationPermission::where('user_id',$userId)->first();
                    $nc=new NotificationsNuevasController();
                    $nc->sendProjectNearEndDateNotification($userId,$msg_payload,$permissions);
                }
                            
                    
                    
                    
                    
                    
                    
                    
                    
                    
                    
                //--------------------------------------------------------------------------    
                   
                    $pro->near_ending_notificable = 0;
                    $pro->save();
                } catch (\Exception $e) {
                    // Registrar el error si la actualización falla
                    Log::error("Error al actualizar el proyecto con ID: {$pro->id}. Error: " . $e->getMessage());
                }
                } else {
                    // Si el proyecto ya terminó (fecha no es futura), limpiar las flags
                    if (!$endDate->isFuture()) {
                     //   Log::info("PROYECTO ya terminado, limpiando flags: " . $pro->id . " - " . $pro->name_project);
                        $pro->near_ending_notificable = 0;
                        $pro->ending_notificable = 0;
                        $pro->state = 2; // Marcar como finalizado
                        $pro->save();
                    } else {
                        // Proyecto futuro pero no cerca de terminar, opcional log
                   //     Log::info("PROYECTO futuro pero no cerca de terminar: " . $pro->id . " - días restantes: " . $diasRestantes);
                    }
                }
            }
        }

      

    }


    
}
