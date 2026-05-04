<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use App\Models\TrialSub;
use Illuminate\Http\Request;
use Stripe\Charge;
use Stripe\Customer;
use Stripe\Stripe;
use App\Models\User;


class ControlTrialSubsCommand extends Command
{

    private $filename;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'ControlTrialSubs';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Controla las suscripciones de prueba';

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

        //COMPRUEBO SI HAY ALGUNA SUSCRIPCION ACTIVA QUE SUPERE LOS 30 DIAS DE PRUEBAS

       
        $stripeSecret = env('STRIPE_SECRET');
        if (!$stripeSecret) {
            Log::error('STRIPE_SECRET no se detecta en el archivo .env.');
            $this->error('STRIPE_SECRET no configurada.');
            return 1;
        }
        $stripe = new \Stripe\StripeClient($stripeSecret);

        try {
            // Obtener suscripciones en período de prueba
            $subscriptions = $stripe->subscriptions->all([
                'status' => 'trialing',
            ]);
    
            foreach ($subscriptions->data as $subscription) {
                $trialEnd = $subscription->trial_end;
                $status = $subscription->status; // Estado actual de la suscripción
    
             /*   Log::info('Revisando suscripción', [
                    'subscription_id' => $subscription->id,
                    'status' => $status,
                    'trial_end' => date('Y-m-d H:i:s', $trialEnd),
                ]);*/
    
                //Comprobar si la suscripción está activa y el período de prueba ha terminado
                if ($status === 'trialing' && $trialEnd && $trialEnd < time()) {
                    // Cancelar suscripción
                    $stripe->subscriptions->cancel($subscription->id);
                   /* Log::info('Suscripción cancelada por cron job', [
                        'subscription_id' => $subscription->id,
                        'status' => $status,
                    ]);*/
                } else {
                  /*  Log::info('Suscripción aún activa o período de prueba no finalizado', [
                        'subscription_id' => $subscription->id,
                        'status' => $status,
                    ]);*/
                }
            }
        } catch (\Stripe\Exception\ApiErrorException $e) {
            Log::error('Error al consultar suscripciones en Stripe', [
                'message' => $e->getMessage(),
            ]);
        } catch (\Exception $e) {
            Log::error('Error inesperado en el cron job de suscripciones', [
                'message' => $e->getMessage(),
            ]);

        }


        //CONTROLO SI EXISTEN SUSCRIPCIONES DE PRUEBAS Y SI HAN SUPERADO LOS 30 DIAS DE PRUEBAS SE BORREN Y DEJEN DE ESTAS ASOCIADAS AL USUARIO
        $trialSubs=TrialSub::get();
        foreach ($trialSubs as $trialSub) {

            $creationDate = Carbon::parse($trialSub->created_at);
            $currentDate = Carbon::now();

            if ($creationDate->diffInDays($currentDate) > 30) {
               // Log::info("Eliminando suscripción de prueba ID: {$trialSub->id}, Usuario ID: {$trialSub->user_id}");
                $usuario=User::where('id',$trialSub->user_id)->first();
                if($trialSub->sub_id==$usuario->sub_id){


                    $stripeSubscription = $stripe->subscriptions->retrieve($usuario->stripe);

                    if($stripeSubscription) {
                        // Verificar si la suscripción está en modo de prueba (trialing)
                        if ($stripeSubscription->status === 'trialing') {
                          // Log::info("La suscripción del usuario ID: {$usuario->id} está en periodo de prueba. Eliminando sub_id.");
                            $usuario->sub_id = 1;// Establecer sub_id a 1 la gratis//null; // Establecer sub_id como null
                            $usuario->stripe=null;
                            $usuario->save(); // Guardar cambios
                        } else {
                           // Log::info("La suscripción del usuario ID: {$usuario->id} NO está en periodo de prueba.");
                        }
                    } else {
                        Log::warning("No se pudo encontrar la suscripción Stripe para el usuario ID: {$usuario->id}");
                    }
                }
                $trialSub->delete();
            }
        }

     
    }


    
}
