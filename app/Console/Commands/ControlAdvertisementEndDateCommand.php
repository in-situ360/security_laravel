<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use App\Models\Advertisement;
use Illuminate\Http\Request;





class ControlAdvertisementEndDateCommand extends Command
{

    private $filename;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'ControlAdvertisementEndDate';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Comprueba si ya terminó la duración del anuncio';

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
        $anuncios = Advertisement::where('finished',0)->get();
        foreach ($anuncios as $anuncio) {
            //Log::info($pro->name_project);
            // Calculo la diferencia en días entre la fecha de fin y la fecha actual
            $startDate = Carbon::parse($anuncio->created_at);
            // Calcular la diferencia en días
            $endDate = $startDate->copy()->addDays($anuncio->duration);
            if ($hoy->greaterThan($endDate)) {
                //Log::info("entra");
                try {
                    $anuncio->finished = 1;
                    $anuncio->save();
                } catch (\Exception $e) {
                    // Registrar el error si la actualización falla
                    Log::error("Error al actualizar el anuncio con ID: {$anuncio->id}. Error: " . $e->getMessage());
                }
            } else {
                // Opcional: Log para indicar que no se hizo ninguna actualización
                //Log::info("anuncio: {$anuncio->id}. Tiene {$diasDiferencia} días restantes.");
            }
        }
    }

}
