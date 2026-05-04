<?php

namespace App\Http\Controllers;

use App\Models\UserBilling;
use App\Models\UserBillingData;
use App\Models\StripeCompraBorrador;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Barryvdh\DomPDF\Facade as PDF; 
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use \Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\File;


class UserBillingController extends Controller
{




    public function obtainUserBillings(){
        $userBillings=UserBilling::where('user_id',Auth::id())->orderBy('id', 'desc')->get();
        return $userBillings;
    }


    /**
     * Obtener información detallada de una suscripción desde Stripe
     * usando el ID de StripeCompraBorrador
     * 
     * @param int $stripeCompraBorradorId
     * @return array
     */
    public function getSubscriptionInfo($stripeCompraBorradorId)
    {
        try {
            // Buscar el registro de StripeCompraBorrador
            $stripeCompraBorrador = StripeCompraBorrador::find($stripeCompraBorradorId);
            
            if (!$stripeCompraBorrador) {
                return [
                    'success' => false,
                    'message' => 'StripeCompraBorrador no encontrado'
                ];
            }

            // Verificar que sea una suscripción
            if ($stripeCompraBorrador->type !== 'SUBSCRIPTION') {
                return [
                    'success' => false,
                    'message' => 'El registro no corresponde a una suscripción'
                ];
            }

            // Verificar que tenga stripe_code
            if (empty($stripeCompraBorrador->stripe_code)) {
                return [
                    'success' => false,
                    'message' => 'No se encontró el código de Stripe'
                ];
            }

            // Inicializar Stripe
            $stripe = new \Stripe\StripeClient(env('STRIPE_SECRET'));

            // Obtener información de la suscripción desde Stripe
            $subscription = $stripe->subscriptions->retrieve($stripeCompraBorrador->stripe_code, [
                'expand' => ['items.data.price', 'customer', 'default_payment_method']
            ]);

            // Formatear la información
            $subscriptionInfo = [
                'success' => true,
                'subscription_id' => $subscription->id,
                'status' => $subscription->status, // active, canceled, incomplete, past_due, etc.
                'current_period_start' => Carbon::createFromTimestamp($subscription->current_period_start)->format('Y-m-d H:i:s'),
                'current_period_end' => Carbon::createFromTimestamp($subscription->current_period_end)->format('Y-m-d H:i:s'),
                'created' => Carbon::createFromTimestamp($subscription->created)->format('Y-m-d H:i:s'),
                'cancel_at_period_end' => $subscription->cancel_at_period_end,
                'canceled_at' => $subscription->canceled_at ? Carbon::createFromTimestamp($subscription->canceled_at)->format('Y-m-d H:i:s') : null,
                'trial_start' => $subscription->trial_start ? Carbon::createFromTimestamp($subscription->trial_start)->format('Y-m-d H:i:s') : null,
                'trial_end' => $subscription->trial_end ? Carbon::createFromTimestamp($subscription->trial_end)->format('Y-m-d H:i:s') : null,
                'customer_id' => $subscription->customer->id,
                'customer_email' => $subscription->customer->email,
                'items' => [],
                'total_amount' => 0,
                'currency' => null
            ];

            // Obtener información de los items de la suscripción
            foreach ($subscription->items->data as $item) {
                $price = $item->price;
                $subscriptionInfo['items'][] = [
                    'price_id' => $price->id,
                    'amount' => $price->unit_amount / 100, // Convertir de centavos
                    'currency' => $price->currency,
                    'interval' => $price->recurring->interval, // month, year, etc.
                    'interval_count' => $price->recurring->interval_count,
                    'quantity' => $item->quantity
                ];
                
                $subscriptionInfo['total_amount'] += ($price->unit_amount / 100) * $item->quantity;
                $subscriptionInfo['currency'] = $price->currency;
            }

            // Información adicional del registro local
            $subscriptionInfo['local_info'] = [
                'stripe_compra_borrador_id' => $stripeCompraBorrador->id,
                'sub_id' => $stripeCompraBorrador->sub_id,
                'user_id' => $stripeCompraBorrador->user_id,
                'has_trial' => $stripeCompraBorrador->hasTrial ?? false,
                'created_at' => $stripeCompraBorrador->created_at->format('Y-m-d H:i:s')
            ];

            return $subscriptionInfo;

        } catch (\Stripe\Exception\ApiErrorException $e) {
            Log::error('Error de Stripe al obtener información de suscripción', [
                'message' => $e->getMessage(),
                'stripe_compra_borrador_id' => $stripeCompraBorradorId,
            ]);

            return [
                'success' => false,
                'message' => 'Error al obtener información de Stripe: ' . $e->getMessage()
            ];

        } catch (\Exception $e) {
            Log::error('Error inesperado al obtener información de suscripción', [
                'message' => $e->getMessage(),
                'stripe_compra_borrador_id' => $stripeCompraBorradorId,
            ]);

            return [
                'success' => false,
                'message' => 'Error inesperado: ' . $e->getMessage()
            ];
        }
    }




    public function getBillingPDF($billingId){
        Log::info('el ID pasado: ' . $billingId);
        // Busca el archivo en base al ID
        $userBilling = UserBilling::where('id', $billingId)->first();
        // Log de la ruta completa del archivo en la base de datos
        Log::info('ruta: ' . $userBilling->pdf_url);
        // Decodifica el JSON de la columna archive
        //$dataArray = json_decode($sesion->archive, true);

        //$result = [];

        // Recorre cada item en el array decodificado
        /*foreach ($dataArray as $item) {
            if (isset($item['download_link'])) {
                $downloadLink = $item['download_link'];

                // Reemplaza 'user-post-videos/' con una cadena vacía para obtener la ruta relativa correcta
                $correctedPath = str_replace('user-post-videos/', '', $downloadLink);

                // Agrega la ruta corregida al array
                $result[] = $correctedPath;

                // Log de la ruta corregida
                Log::info('Ruta corregida: ' . $correctedPath);
            }
        }*/

        // Asegúrate de que hay al menos un archivo en $result
        if (!empty($userBilling)) {
            $filePath = storage_path("app/public/" . $userBilling->pdf_url);
            // Log de la ruta completa del archivo que intentas cargar
            Log::info("Ruta completa: " . $filePath);
            // Verifica si el archivo existe antes de intentar leerlo
            if (File::exists($filePath)) {
                $file = File::get($filePath);
                // Crea la respuesta para enviar el archivo PDF al navegador
                $response = Response::make($file, 200);
                $response->header('Content-Type', 'application/pdf');
                return $response;
            } else {
                // Log de error si el archivo no existe
                Log::error('El archivo no existe en la ruta: ' . $filePath);
                return response()->json(['error' => 'Archivo no encontrado'], 404);
            }
        } else {
            // Log de error si no se encontraron rutas en el array
            Log::error('No se encontró ninguna ruta en el campo de pdf_url.');
            return response()->json(['error' => 'No se encontró el archivo PDF'], 404);
        }
    }









    public function generatePDF($userId, $userBillingId){
       
        $userBillingData = UserBillingData::where('user_id', $userId)->first();
        $factura=UserBilling::find($userBillingId);
        // Obtener la fecha actual
        $fecha_actual = now()->format('Y-m-d');
        //Log::info($fecha_actual);
        $data = [$factura,$userBillingData,$fecha_actual];
        $pdfName = date('mdYHis') . uniqid() . '.pdf';
        view()->share('factura', compact('data'));
        $pdf = PDF::loadview('factura', compact('data'));
        $content = $pdf->download()->getOriginalContent();
        Storage::put('public/billing-pdfs/' . $pdfName, $content);

            /*$arrayPdf = [
                [
                    "download_link" => 'pdfs/' . $pdfName,
                    "original_name" => 'Training-Chtteam.pdf'
                ]
            ];*/
        $url = url('storage/' . ('pdfs/' . $pdfName));
        $factura->pdf_url='pdfs/' . $pdfName;
        $factura->save();
        return $url;

    }


    /**
     * Generar PDF de facturación desde API
     * 
     * @param int $userId
     * @param int $userBillingId
     * @return \Illuminate\Http\JsonResponse
     */
    public function generatePDFFromAPI($userId, $userBillingId)
    {
        try {
            // Verificar que el usuario autenticado tenga permisos para generar este PDF
           

            // Verificar que existan los datos necesarios
            $userBillingData = UserBillingData::where('user_id', $userId)->first();
            $factura = UserBilling::find($userBillingId);

            if (!$factura) {
                return response()->json([
                    'success' => false,
                    'message' => 'Factura no encontrada'
                ], 404);
            }

            if (!$userBillingData) {
                return response()->json([
                    'success' => false,
                    'message' => 'Datos de facturación del usuario no encontrados'
                ], 404);
            }

            // Verificar que la factura pertenezca al usuario
            if ($factura->user_id != $userId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Esta factura no pertenece al usuario'
                ], 403);
            }

            // Generar el PDF
            $url = $this->generatePDF($userId, $userBillingId);

            return response()->json([
                'success' => true,
                'message' => 'PDF generado correctamente',
                'pdf_url' => $url,
                'factura_id' => $factura->id
            ]);

        } catch (\Exception $e) {
            Log::error('Error al generar PDF desde API', [
                'message' => $e->getMessage(),
                'user_id' => $userId,
                'user_billing_id' => $userBillingId,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Error al generar el PDF: ' . $e->getMessage()
            ], 500);
        }
    }




    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        //
    }
}
