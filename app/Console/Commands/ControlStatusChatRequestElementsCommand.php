<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use App\Models\ChatUserRequest;
use Illuminate\Http\Request;



class ControlStatusChatRequestElementsCommand extends Command
{

    private $filename;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'ControlStatusChatRequestElements';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Comprueba el tiempo pasado de todas las solicitude, si llega a un 1 o mas las borra';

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


       


       // Log::info('FUNCION CRON SOLICITUDES INICIADA>>>>>>>>>>>>>>>>>>>>>>>>>>');

        // Obtengo la fecha y hora actuales
        $hoy = Carbon::now();

        //Todas las solicitudes de chat
        $solicitudes = ChatUserRequest::all();

        foreach ($solicitudes as $solicitud) {
            // Calculo la diferencia en días entre la fecha de creación y la fecha actual
            $diasDiferencia = $hoy->diffInDays($solicitud->created_at, false);

            // Si la diferencia es de 1 día o más se borra
            if ($diasDiferencia < 0) {
                try{
                  //  Log::info("Eliminando solicitud con ID: {$solicitud->id} ");
                    $solicitud->delete();
                } catch (\Exception $e) {
                    // Registrar el error si la eliminación falla
                    Log::error("Error al eliminar la solicitud con ID: {$solicitud->id}. Error: " . $e->getMessage());
                }
            }
            else{
               // Log::info("No se elimino solicitud con ID: {$solicitud->id} que tiene {$diasDiferencia} días de antigüedad.");
            }
        }

       // Log::info('FIN FUNCION CRON SOLICITUDES>>>>>>>>>>>>>>>>>>>>>>>>>>');

    }


    
}
