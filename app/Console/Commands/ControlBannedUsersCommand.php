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
use App\Models\BannedUser;

class ControlBannedUsersCommand extends Command
{

    private $filename;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'ControlBannedUsers';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Comprueba el tiempo que llevan los usuarios baneados(si llevan mas de x dias borra las tuplas de la tabla banned-users para que dejen de estarlo)';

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

       // Log::info("CRONE CONTROL BANNEOS");

      
        $hoy = Carbon::now();

        //Todas las solicitudes de chat
        $baneos = BannedUser::all();

        foreach ($baneos as $baneo) {

            
            
            // Calculo la diferencia en días entre la fecha de baneo y la fecha actual
            $bannedDate = Carbon::parse($baneo->banned_date);
        
            // Calcular la diferencia en días entre la fecha de baneo y hoy
            $diasDiferencia = $bannedDate->diffInDays($hoy, false);

            // Verificar si ya han pasado 10 días o más
            if ($diasDiferencia >= 10) {

               //--------------------------------------------------------------------------    
               $baneo->delete();
               
            } else {
                
                Log::info("No se quito el baneo para el usuario: {$baneo->user_id}.");
            }
            
        }



      

    }


    
}
