<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use App\Models\HistoricoPago;
use mysql_xdevapi\Exception;
use Stripe\Charge;
use Stripe\Customer;
use Stripe\Stripe;
use App\Models\LastSub;
use App\Models\Sub;
use Illuminate\Support\Facades\Log;
use App\Models\StripeCompraBorrador;
use App\Models\TrialSub;
use App\Models\CountrySub;
use App\Models\ProjectPrice;
use App\Models\UserBilling;
use App\Models\UserBillingData;
use Barryvdh\DomPDF\Facade as PDF;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

class StripeController extends Controller
{
    public function pago(Request $request)
    {

        //Cogemos la clave secreta de Stripe (definida en el .env)
        Stripe::setApiKey(env('STRIPE_SECRET'));

        //Obtenemos el usuario actual
        $user = Auth::user();

        if (!$user->customer_id) {
            try {
                //Creamos el usuario de Stripe
                $customer = Customer::create([
                    'email' => $user->email,
                    'source' => $request->stripeToken
                ]);


                //Actualizamos el customer_id del usuario con el id del cliente de Stripe
                $user->update(['customer_id' => $customer->id]);
            } catch (Exception $e) {
                return response()->json([
                    'status' => 'Error',
                    'response' => "No se ha podido crear el usuario de stripe, contacte con el administrador"
                ]);
            }
        }

        try {
            //Realización del pago
            $pago = Charge::create([
                "amount" => $request->precio * 100,
                "currency" => "eur",
                "customer" => $user->customer_id,
                "description" => "Pago productos Movil 360"
            ]);

            HistoricoPago::create([
                'user_id' => $user->id,
                'pago' => $pago->id,
                'cantidad' => $pago->amount / 100
            ]);
        } catch (Exception $e) {
            return response()->json([
                'status' => 'Error',
                'response' => "No se ha podido realizar el pago, contacte con el administrador"
            ]);
        }

        return response()->json([
            'status' => 'OK',
            'response' => "Todo se ha realizado correctamente",
            'resumen' => $pago
        ]);
    }





    public function buyPack(Request $request)
    {





        $stripe = new \Stripe\StripeClient(env('STRIPE_SECRET'));


        $user = \Auth::user();
        Log::info($user);
        if (!$user->customer_id) {

            // Log::info('Entro');
            $customer = $stripe->customers->create([
                'email' => $user->email,
                'name' => $user->name,
            ]);
            // Log::info($customer->id);

            $user->customer_id = $customer->id;
            $user->save();
        }



        // Crear una clave efÃ­mera en Stripe
        $ephemeralKey = $stripe->ephemeralKeys->create([
            'customer' => $user->customer_id,
        ], [
            'stripe_version' => '2022-08-01',
        ]);



        //obtengo el pack

        // $thePack=FeaturedPack::where('id',$request->packId)->first();

        //paymentMethod
        //CONFIGURO EL METODO DE PAGO
        $paymentMethod = 'card';

        if ($request->paymentMethod == 'paypal') {
            $paymentMethod = 'paypal';
        }


        Log::info("IMPORTANTE");
        Log::info($request->paymentMethod);
        Log::info($paymentMethod);
        Log::info(">>>>>>>>>>>>>>>>>>>>>>");

        $theProjectPrice = ProjectPrice::where('id', 1)->first();

        $thePrice = 12.99;
        if ($theProjectPrice != null) {
            if ($theProjectPrice->price > 1) {
                $thePrice = $theProjectPrice->price;
            }
        }


        $paymentIntent = $stripe->paymentIntents->create([
            'amount' => $thePrice/*12.99*/ * 100,
            'currency' => 'eur',
            'customer' => $user->customer_id,
            //'capture_method' => 'manual',
            'capture_method' => 'automatic',
            /*'automatic_payment_methods' => [
                'enabled' => 'true',
            ],*/
            //'payment_method_types' => ['paypal'],
            //'payment_method_types' => ['paypal','card'],
            'payment_method_types' => [$paymentMethod],
        ]);


        $user->save();

        $stripeCompraBorrador = StripeCompraBorrador::create([

            "type" => "PACK", //PACK
            "user_id" => $user->id
        ]);

        return [
            'paymentIntent' => $paymentIntent->client_secret,
            'ephemeralKey' => $ephemeralKey->secret,
            'customer' => $user->customer_id,
            'publishableKey' => 'pk_test_51QZVreAJPF0t9PwxhkBFGo6ZfilsynUAImsVZtTFsEe1VA5FDP7XgpW2DbTpMHiY7qathaxYVlWwEQGiCbNLF2qT00Sd9dxpAx',
            'paymentIntentId' => $paymentIntent->id,
        ];
    }








    public function stripeData(Request $request)
    {
        Log::info("LLEGO A STRIPE DATA");
        Log::info($request->all());
        Log::info(">>>>>>>>>>>>>>>>>>>>>>");
        $customerInUse = "";
        $stripe = new \Stripe\StripeClient(env('STRIPE_SECRET'));

        $user = \Auth::user();
        $user->temporal_customer_id = null;
        Log::info($user);
        $customerInUse = "";
        if (!$user->customer_id) {

            $customer = $stripe->customers->create([
                'email' => $user->email,
                'name' => $user->name,
            ]);
            $user->customer_id = $customer->id;
            $user->temporal_customer_id = $customer->id;
            $user->save();
            $customerInUse = $user->customer_id;
        } else {
            if ($user->conuntryActualSub == $request->reg) {
                $user->temporal_customer_id = $user->customer_id;
                $user->save();
                $customerInUse = $user->customer_id;
            } else {
                $customer = $stripe->customers->create([
                    'email' => $user->email,
                    'name' => $user->name,
                ]);
                $user->temporal_customer_id = $customer->id;
                $user->save();
                $customerInUse = $user->temporal_customer_id;
            }
        }



        // Crear una clave efÃ­mera en Stripe
        $ephemeralKey = $stripe->ephemeralKeys->create([
            'customer' => $customerInUse,
        ], [
            'stripe_version' => '2022-08-01',
        ]);

        //obtengo suscripcion de la BDs 
        $stripeCodeSub = "";
        $subNueva = Sub::where('id', $request->subId)->first();
        $stripeCodeSub = $subNueva->stripe;
        if ($request->reg != 'ES') {
            $subNuevaRegion = CountrySub::where('sub_id', $request->subId)->where('country', $request->reg)->first();
            if ($subNuevaRegion) {
                $stripeCodeSub = $subNuevaRegion->stripe;
            }
        }

        $subscription = null; //paymentMethod


        //paymentMethod
        //CONFIGURO EL METODO DE PAGO
        $paymentMethod = 'card';
        if ($request->paymentMethod == 'paypal') {
            $paymentMethod = 'paypal';
        }



        //  $subscription=null;

        if ($user->hasTrialMonth) {
            Log::info("Tiene trial month, aplicando cupon");







            // Crear una suscripción en Stripe con cancelación automática después del período de prueba
            $subscription = $stripe->subscriptions->create([
                'customer' => $customerInUse, //$user->customer_id,
                //'currency' => 'EUR',
                'items' => [[
                    'price' => $stripeCodeSub, //$subNueva->stripe,
                ]],
                'payment_behavior' => 'allow_incomplete', // Permite crear la suscripción sin método de pago
                'payment_settings' => [
                    'save_default_payment_method' => 'on_subscription',
                    'payment_method_types' => ['card'],
                ],
                'trial_period_days' => 30, // Primer mes gratis
                'cancel_at' => strtotime('+30 days'), // Fecha de cancelación automática después del período de prueba
                'expand' => ['latest_invoice.payment_intent'],
            ]);

            // Guardar la suscripción en la base de datos
            $stripeCompraBorrador = StripeCompraBorrador::create([
                "stripe_code" => $subscription->id,
                "type" => "SUBSCRIPTION",
                "sub_id" => $subNueva->id,
                "user_id" => $user->id,
                "hasTrial" => true //AÑADIR BOOLEAN PARA INDICAR QUE ES DE PRUEBA

            ]);

            // Validar si hay un payment_intent
            $paymentIntentSecret = $subscription->latest_invoice->payment_intent->client_secret ?? null;


            //quitar del usuario la posibilidad de crear otra sub de prueba
            $user->hasTrialMonth = false;
            $user->save();

            // Si hay un período de prueba activo
            if (isset($subscription->trial_end)) {
                Log::info(' Suscripción creada con período de prueba activo', [
                    'subscription_id' => $subscription->id,
                    'trial_end' => $subscription->trial_end,
                ]);

                return [
                    'trial_end' => $subscription->trial_end,
                    'ephemeralKey' => $ephemeralKey->secret,
                    'customer' => $customerInUse, //$user->customer_id,
                    'publishableKey' => env('STRIPE_PUBLISHABLE_KEY'),
                    'paymentIntentId' => $subscription->id,
                    'isTrial' => true
                ];
            }

            // Si hay un payment_intent válido
            if ($paymentIntentSecret) {
                return [
                    'paymentIntent' => $paymentIntentSecret,
                    'ephemeralKey' => $ephemeralKey->secret,
                    'customer' => $customerInUse, //$user->customer_id,
                    'publishableKey' => env('STRIPE_PUBLISHABLE_KEY'),
                    'paymentIntentId' => $subscription->id,
                    'isTrial' => false
                ];
            }

            // Si no hay ni trial_end ni payment_intent
            Log::error(' Ni payment_intent ni trial_end encontrados', [
                'subscription_id' => $subscription->id,
                'latest_invoice' => $subscription->latest_invoice,
            ]);

            return response()->json([
                'error' => 'Failed to retrieve payment_intent or trial_end from subscription.',
            ], 500);
        } else {

            // Crear un suscripcion real



            //COMPRUEBO SI TIENE SUSCRIPCION ANTERIOR(PARA QUE LE CUESTE MAS BARATA O NO EN FUCION DE SI LA ANTERIOR ERA DE PRUEBA)

            $theUserTrialSub = TrialSub::where('user_id', $user->id)->first();

            if ($user->sub_id != null && $user->stripe != null && $theUserTrialSub == null) {

                $lastSub = Sub::where('id', $user->sub_id)->first();

                if ($subNueva->sub_type == $lastSub->sub_type) {

                    //compruebo si la region de la antigua y nueva suscripcion son distintas
                    if ($user->conuntryActualSub == $request->reg) {
                        //pillo el dinero equivalente de la suscripcion de stripe
                        $priceDifference = $this->getSubscriptionRemainPrice($user->stripe);

                        if ($priceDifference == -1) {
                            Log::error('Error al calcular el precio restante en processSubscription, SE COBRARÁ EL PRECIO DE LA NUEVA SUB AL COMPLETO', [
                                'subscription_id' => $subscriptionId,
                            ]);
                        } else {






                            Log::info(">>>>>>>>>>>>>>>>>>");
                            Log::info("PRECIO DE DIFERENCIA OBTENIDO:");
                            Log::info($priceDifference);
                            Log::info("PRECIO Sub:");
                            Log::info($subNueva->price);
                            Log::info(">>>>>>>>>>>>>>>>>>");



                            //compruebo el precio qpara el cupon de descuento no sea mayor o igual al precio de la nueva sub (si lo es que almenos pague un euro)
                            Log::info($subNueva->price * 100);
                            $newCoupon = null;

                            if ($subNueva->price > $priceDifference) {

                                $valorCupon = ($subNueva->price - $priceDifference);
                                Log::info("VALOR CUPON1:");
                                Log::info($valorCupon);


                                $newCoupon = $stripe->coupons->create([
                                    'amount_off' => /*$valorCupon*/ $priceDifference * 100, // Monto exacto de la suscripción (en centavos)
                                    'currency' => $this->getCurrencyForRegion($request->reg), //'EUR', // Moneda de la suscripción
                                    'duration' => 'once', // Se aplica solo una vez
                                    'name' => 'Descuento por tener suscripcion anterior',
                                ]);
                            } else {

                                Log::info("VALOR CUPON2:");
                                Log::info((($subNueva->price * 100) - 200));

                                $newCoupon = $stripe->coupons->create([
                                    'amount_off' => (($subNueva->price * 100) - 200), // Monto exacto de la suscripción (en centavos)
                                    'currency' => $this->getCurrencyForRegion($request->reg), //'EUR', // Moneda de la suscripción
                                    'duration' => 'once', // Se aplica solo una vez
                                    'name' => 'Descuento por tener suscripcion anterior',
                                ]);
                            }


                            Log::info("Antes de sub");
                            $subscription = $stripe->subscriptions->create([
                                'customer' => $customerInUse, //$user->customer_id,
                                //'currency' => 'EUR',
                                'items' => [[
                                    'price' => $stripeCodeSub, //$subNueva->stripe,
                                ]],
                                'payment_behavior' => 'default_incomplete',
                                'payment_settings' => ['save_default_payment_method' => 'on_subscription', 'payment_method_types' => [$paymentMethod]],
                                'coupon' => $newCoupon->id,
                                'expand' => ['latest_invoice.payment_intent'],
                            ]);


                            $stripeCompraBorrador = StripeCompraBorrador::create([
                                "stripe_code" => $subscription->id,
                                "type" => "SUBSCRIPTION",
                                "sub_id" => $subNueva->id,
                                "user_id" => $user->id
                            ]);




                            return [

                                'paymentIntent' => $subscription->latest_invoice->payment_intent->client_secret,
                                'ephemeralKey' => $ephemeralKey->secret,
                                'customer' => $customerInUse, //$user->customer_id,
                                'publishableKey' => 'pk_test_51QZVreAJPF0t9PwxhkBFGo6ZfilsynUAImsVZtTFsEe1VA5FDP7XgpW2DbTpMHiY7qathaxYVlWwEQGiCbNLF2qT00Sd9dxpAx',
                                'paymentIntentId' => $subscription->id,
                            ];
                        }
                    } //controlcambioregion
                }
            }




            $subscription = $stripe->subscriptions->create([
                'customer' => $customerInUse, //$user->customer_id,
                //'currency' => 'EUR',
                'items' => [[
                    'price' => $stripeCodeSub, //$subNueva->stripe,
                ]],
                'payment_behavior' => 'default_incomplete',
                'payment_settings' => ['save_default_payment_method' => 'on_subscription', 'payment_method_types' => [$paymentMethod]],
                'expand' => ['latest_invoice.payment_intent'],
            ]);


            $stripeCompraBorrador = StripeCompraBorrador::create([
                "stripe_code" => $subscription->id,
                "type" => "SUBSCRIPTION",
                "sub_id" => $subNueva->id,
                "user_id" => $user->id
            ]);




            return [

                'paymentIntent' => $subscription->latest_invoice->payment_intent->client_secret,
                'ephemeralKey' => $ephemeralKey->secret,
                'customer' => $customerInUse, //$user->customer_id,
                'publishableKey' => 'pk_test_51QZVreAJPF0t9PwxhkBFGo6ZfilsynUAImsVZtTFsEe1VA5FDP7XgpW2DbTpMHiY7qathaxYVlWwEQGiCbNLF2qT00Sd9dxpAx',
                'paymentIntentId' => $subscription->id,
            ];
        }
    }





    public function cancelSub($user)
    {

        Log::info('cancelSub STRIPE');
        $usuario = $user;
        Log::info($usuario);

        Stripe::setApiKey(env('STRIPE_SECRET'));

        //compruebo si existe una suscripcion de prueba activa asociada a ese usuario y si es asi la elimino
        $userTrialSub = TrialSub::where('user_id', $usuario->id)->first();
        if ($userTrialSub != null) {
            $userTrialSub->delete();
        }

        try {
            if ($user) {
                if ($usuario->sub_id) {
                    if ($usuario->sub_id != 4 && $usuario->sub_id != 1) {

                        if ($usuario->stripe) {
                            Log::info('Sub para cancelar');
                            $subscription = \Stripe\Subscription::retrieve($usuario->stripe);
                            $subscription->cancel();
                            Log::info($subscription);
                        }
                    }
                }
            }
            if ($user->temporal_customer_id != null) {
                $user->customer_id = $user->temporal_customer_id;
                $user->temporal_customer_id = null;
                $user->save();
            }
        } catch (\Exception $e) {
            Log::info($e->getMessage());
            return $e->getMessage();
        }
    }






    public function procesarPagoStripe(Request $request)
    {


        Log::info("ProcesarPagoStripe");
        Log::info($request);

        $user = \Auth::user();
        $subactual = Sub::where('id', $user->sub_id)->first();
        $borrador = StripeCompraBorrador::where('user_id', $user->id)->latest()->first();
        $packSelected = null;
        $subNueva = null;

        Log::info($borrador);
        Log::info('>>>>>>>>>>>>>>>>>>>>');

        //CANCELO LA ANTERIOR SUSCRIPCION 


        Log::info("procesar 1");
        if ($request->type == 'SUBSCRIPTION') {
            Log::info("procesar 2");
            $this->cancelSub($user);
        }





        Log::info("procesar 3");



        if ($borrador->type == 'SUBSCRIPTION') {
            Log::info("procesar 4");
            //ASOCIO LA NUEVA SUSCRIPCION AL USUARIO
            $user->sub_id = $borrador->sub_id;
            $user->stripe = $borrador->stripe_code;
            //ACTUALIZO LA REGION DEL PAGO ACTUAL
            $user->conuntryActualSub = $request->reg;

            //SI ES DE PRUEBA CREO UNA TUPLA PARA CONTROLARLA CON EL CRONE
            if ($borrador->hasTrial) {
                $newTrialSub = TrialSub::create([
                    "stripe_code" => $borrador->stripe_code,
                    "sub_id" => $borrador->sub_id,
                    "user_id" => $user->id
                ]);
                $newTrialSub->save();
            }

            //>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>
            $subNueva = Sub::where('id', $borrador->sub_id)->first();

            Log::info('INICIO ANTERIORES');

            if ($subactual != null) {

                //HACER SUSCRIPCION PREVIA
                // $subactual;
                $lastSub = LastSub::create([
                    'user_id' => $user->id,  // ID del usuario
                    'sub_id' => $subactual->id    // ID de la suscripción

                ]);
            }



            //>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>

        } else if ($borrador->type == 'PACK') {

            Log::info("procesar 5");
            //INGREMENTO EL CONTADOR DE CREADO DE PROTYECTOS
            $user->canCreateProjectCount = $user->canCreateProjectCount + 1;
        }


        $user->save();

        // Generar factura después de procesar el pago
        try {
            //$this->generarFacturaDesdeStripe($user->id, $borrador);
            $subscriptionInfo = $this->getSubscriptionInfo($borrador->id);

            // Ejecutar createBillHolded después de generar la factura
            if ($borrador->type == 'SUBSCRIPTION' && isset($subscriptionInfo['success']) && $subscriptionInfo['success']) {
                $this->ejecutarCreateBillHoldedFromProcesarPago($user->id, $subscriptionInfo, $borrador);
            }
        } catch (\Exception $e) {
            Log::error('Error al generar factura', [
                'user_id' => $user->id,
                'borrador_id' => $borrador->id,
                'error' => $e->getMessage()
            ]);
        }

        return 1;
    }








    public function cambioGratis(Request $request)
    {


        $request->nuevaSub;

        $user = Auth::user();
        $subactual = Sub::where('id', $user->sub_id)->first();




        Log::info('INICIO ANTERIORES');

        if ($subactual != null) {

            //HACER SUSCRIPCION PREVIA
            // $subactual;
            $lastSub = LastSub::create([
                'user_id' => $user->id,  // ID del usuario
                'sub_id' => $subactual->id    // ID de la suscripción

            ]);
        }









        //CANCELO LA ANTERIOR SUSCRIPCION

        $this->cancelSub($user);

        //pongo la nueva quitando la clave stripe antigua por null
        $user->stripe = null;
        $user->sub_id = $request->nuevaSub;

        $user->save();


        $resultado = [
            'estado' => 'Suscripción cambiada',

        ];


        return $resultado;
    }






    public function getSubscriptionRemainPrice($subscriptionId)
    {


        $stripe = new \Stripe\StripeClient(env('STRIPE_SECRET'));

        try {
            // Obtener la suscripción desde Stripe
            $subscription = $stripe->subscriptions->retrieve($subscriptionId, [
                'expand' => ['items.data.price']
            ]);

            // Obtener fechas del período de facturación
            $currentPeriodStart = $subscription->current_period_start;
            $currentPeriodEnd = $subscription->current_period_end;

            $startDate = new \DateTime("@$currentPeriodStart");
            $endDate = new \DateTime("@$currentPeriodEnd");
            $today = new \DateTime();

            // Calcular días totales y días restantes
            $totalDays = $startDate->diff($endDate)->days;
            $remainingDays = $today->diff($endDate)->days;

            // Obtener el precio total de la suscripción
            $priceTotal = $subscription->items->data[0]->price->unit_amount / 100; // Convertir de centavos a EUR

            // Calcular el precio proporcional
            $proportionalPrice = ($remainingDays / $totalDays) * $priceTotal;

            // Calcular la diferencia
            $priceDifference = $priceTotal - $proportionalPrice;

            Log::info('Diferencia de precio calculada correctamente', [
                'subscription_id' => $subscriptionId,
                'price_total' => $priceTotal,
                'proportional_price' => $proportionalPrice,
                'price_paid' => $priceDifference,
            ]);

            // Devolver solo el valor de lo que queda
            return number_format($proportionalPrice, 2);
        } catch (\Stripe\Exception\ApiErrorException $e) {
            Log::error('Error en Stripe al obtener detalles de suscripción', [
                'message' => $e->getMessage(),
                'subscription_id' => $subscriptionId,
            ]);

            return -1;
        } catch (\Exception $e) {
            Log::error('Error inesperado al obtener detalles de suscripción', [
                'message' => $e->getMessage(),
                'subscription_id' => $subscriptionId,
            ]);

            return -1;
        }
    }





    function getCurrencyForRegion($region = null)
    {
        $regionToCurrencyMap = [
            "ES" => "EUR",
            "AF" => "AFN",
            "AL" => "ALL",
            "DZ" => "DZD",
            "AS" => "USD",
            "AD" => "EUR",
            "AO" => "AOA",
            "AI" => "XCD",
            "AG" => "XCD",
            "AR" => "ARS",
            "AM" => "AMD",
            "AW" => "AWG",
            "AU" => "AUD",
            "AT" => "EUR",
            "AZ" => "AZN",
            "BS" => "BSD",
            "BH" => "BHD",
            "BD" => "BDT",
            "BB" => "BBD",
            "BY" => "BYN",
            "BE" => "EUR",
            "BZ" => "BZD",
            "BJ" => "XOF",
            "BM" => "BMD",
            "BT" => "BTN",
            "BO" => "BOB",
            "BA" => "BAM",
            "BW" => "BWP",
            "BR" => "BRL",
            "BN" => "BND",
            "BG" => "BGN",
            "BF" => "XOF",
            "BI" => "BIF",
            "KH" => "KHR",
            "CM" => "XAF",
            "CA" => "CAD",
            "CV" => "CVE",
            "KY" => "KYD",
            "CF" => "XAF",
            "TD" => "XAF",
            "CL" => "CLP",
            "CN" => "CNY",
            "CO" => "COP",
            "KM" => "KMF",
            "CG" => "XAF",
            "CR" => "CRC",
            "HR" => "HRK",
            "CU" => "CUP",
            "CY" => "EUR",
            "CZ" => "CZK",
            "DK" => "DKK",
            "DJ" => "DJF",
            "DM" => "XCD",
            "DO" => "DOP",
            "EC" => "USD",
            "EG" => "EGP",
            "SV" => "USD",
            "GQ" => "XAF",
            "ER" => "ERN",
            "EE" => "EUR",
            "ET" => "ETB",
            "FJ" => "FJD",
            "FI" => "EUR",
            "FR" => "EUR",
            "GA" => "XAF",
            "GM" => "GMD",
            "GE" => "GEL",
            "DE" => "EUR",
            "GH" => "GHS",
            "GR" => "EUR",
            "GD" => "XCD",
            "GT" => "GTQ",
            "GN" => "GNF",
            "GY" => "GYD",
            "HT" => "HTG",
            "HN" => "HNL",
            "HK" => "HKD",
            "HU" => "HUF",
            "IS" => "ISK",
            "IN" => "INR",
            "ID" => "IDR",
            "IR" => "IRR",
            "IQ" => "IQD",
            "IE" => "EUR",
            "IL" => "ILS",
            "IT" => "EUR",
            "CI" => "XOF",
            "JM" => "JMD",
            "JP" => "JPY",
            "JO" => "JOD",
            "KZ" => "KZT",
            "KE" => "KES",
            "KW" => "KWD",
            "KG" => "KGS",
            "LA" => "LAK",
            "LV" => "EUR",
            "LB" => "LBP",
            "LS" => "LSL",
            "LR" => "LRD",
            "LY" => "LYD",
            "LI" => "CHF",
            "LT" => "EUR",
            "LU" => "EUR",
            "MO" => "MOP",
            "MG" => "MGA",
            "MW" => "MWK",
            "MY" => "MYR",
            "MV" => "MVR",
            "ML" => "XOF",
            "MT" => "EUR",
            "MH" => "USD",
            "MR" => "MRU",
            "MU" => "MUR",
            "MX" => "MXN",
            "FM" => "USD",
            "MD" => "MDL",
            "MC" => "EUR",
            "MN" => "MNT",
            "ME" => "EUR",
            "MA" => "MAD",
            "MZ" => "MZN",
            "MM" => "MMK",
            "NA" => "NAD",
            "NP" => "NPR",
            "NL" => "EUR",
            "NZ" => "NZD",
            "NI" => "NIO",
            "NE" => "XOF",
            "NG" => "NGN",
            "KP" => "KPW",
            "MK" => "MKD",
            "NO" => "NOK",
            "OM" => "OMR",
            "PK" => "PKR",
            "PW" => "USD",
            "PA" => "PAB",
            "PG" => "PGK",
            "PY" => "PYG",
            "PE" => "PEN",
            "PH" => "PHP",
            "PL" => "PLN",
            "PT" => "EUR",
            "QA" => "QAR",
            "RO" => "RON",
            "RU" => "RUB",
            "RW" => "RWF",
            "WS" => "WST",
            "SA" => "SAR",
            "SN" => "XOF",
            "RS" => "RSD",
            "SC" => "SCR",
            "SG" => "SGD",
            "SK" => "EUR",
            "SI" => "EUR",
            "SB" => "SBD",
            "SO" => "SOS",
            "ZA" => "ZAR",
            "KR" => "KRW",
            "LK" => "LKR",
            "SD" => "SDG",
            "SR" => "SRD",
            "SE" => "SEK",
            "CH" => "CHF",
            "SY" => "SYP",
            "TW" => "TWD",
            "TJ" => "TJS",
            "TZ" => "TZS",
            "TH" => "THB",
            "TL" => "USD",
            "TG" => "XOF",
            "TO" => "TOP",
            "TN" => "TND",
            "TR" => "TRY",
            "TM" => "TMT",
            "UG" => "UGX",
            "UA" => "UAH",
            "AE" => "AED",
            "GB" => "GBP",
            "US" => "USD",
            "UY" => "UYU",
            "UZ" => "UZS",
            "VU" => "VUV",
            "VE" => "VES",
            "VN" => "VND",
            "YE" => "YER",
            "ZM" => "ZMW",
            "ZW" => "ZWL"
        ];

        $region = strtoupper($region); // Asegurar que el código esté en mayúsculas
        return $regionToCurrencyMap[$region] ?? "EUR"; // Si no existe, retorna EUR
    }




    public function getSubscriptionInfo($stripeCompraBorradorId)
    {


        Log::info("ESTOY DENTRO DE : getSubscriptionInfo");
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

            // Obtener información de la suscripción desde Stripe con factura más reciente
            $subscription = $stripe->subscriptions->retrieve($stripeCompraBorrador->stripe_code, [
                'expand' => ['items.data.price', 'customer', 'default_payment_method', 'latest_invoice', 'latest_invoice.lines']
            ]);

            // Formatear la información
            $latestInvoice = $subscription->latest_invoice;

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
                'currency' => null,
                // Información real de la factura (incluye descuentos/proration)
                'invoice_info' => $latestInvoice ? [
                    'id' => $latestInvoice->id,
                    'amount_due' => $latestInvoice->amount_due / 100,
                    'amount_paid' => $latestInvoice->amount_paid / 100,
                    'subtotal' => $latestInvoice->subtotal / 100,
                    'total' => $latestInvoice->total / 100,
                    'currency' => $latestInvoice->currency,
                    'status' => $latestInvoice->status,
                    'lines' => collect($latestInvoice->lines->data)->map(function ($line) {
                        return [
                            'amount' => $line->amount / 100,
                            'description' => $line->description,
                            'quantity' => $line->quantity,
                            'proration' => $line->proration ?? false,
                        ];
                    })->toArray()
                ] : null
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

            Log::info('return', $subscriptionInfo);

            // Generar factura automáticamente
            $this->generarFacturaConSubscriptionInfo($subscriptionInfo, $stripeCompraBorrador);

            return $subscriptionInfo;
        } catch (\Stripe\Exception\ApiErrorException $e) {
            Log::error('Error de Stripe al obtener información de suscripción', [
                'message' => $e->getMessage(),
                'stripe_compra_borrador_id' => $stripeCompraBorradorId,
            ]);

            return [
                'success' => false,
                'message' => 'Error de Stripe: ' . $e->getMessage()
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

    /**
     * Generar factura usando datos de getSubscriptionInfo
     */
    private function generarFacturaConSubscriptionInfo($subscriptionInfo, $stripeCompraBorrador)
    {
        try {
            if (!$subscriptionInfo['success']) {
                throw new \Exception('No se puede generar factura sin información válida de suscripción');
            }

            // Configurar Stripe para obtener información adicional del producto
            $stripe = new \Stripe\StripeClient(env('STRIPE_SECRET'));

            // Obtener información adicional del producto
            $subscription = $stripe->subscriptions->retrieve($stripeCompraBorrador->stripe_code, [
                'expand' => ['customer', 'items.data.price.product']
            ]);

            $customer = $subscription->customer;
            $product = $subscription->items->data[0]->price->product;

            // Obtener información del usuario
            $userId = $subscriptionInfo['local_info']['user_id'];
            $user = \App\Models\User::find($userId);

            // Obtener datos de facturación del usuario desde UserBillingData
            $userBillingData = UserBillingData::where('user_id', $userId)->first();

            Log::info('UserBillingData encontrado:', [
                'user_id' => $userId,
                'userBillingData' => $userBillingData ? $userBillingData->toArray() : 'No encontrado'
            ]);

            // Si no existen datos de facturación, crear objeto con datos básicos del usuario y Stripe
            if (!$userBillingData) {
                $userBillingData = (object) [
                    'name' => $customer->name ?? ($user->name . ' ' . ($user->surname1 ?? '')),
                    'address' => null,
                    'email' => $customer->email ?? $user->email,
                    'entity_identification' => null,
                    'city' => null,
                    'province' => null,
                    'zip_code' => null,
                    'user_id' => $userId
                ];

                Log::info('UserBillingData creado como fallback:', [
                    'userBillingData' => (array) $userBillingData
                ]);
            }

            // Usar datos reales de la factura de Stripe (incluye descuentos/proration)
            $invoiceInfo = $subscriptionInfo['invoice_info'] ?? null;

            if ($invoiceInfo && $invoiceInfo['total'] > 0) {
                // Usar el monto real facturado por Stripe
                $amount = $invoiceInfo['total'];
                $subtotal = $invoiceInfo['subtotal'];
                $currency = strtoupper($invoiceInfo['currency']);

                Log::info('Usando información real de factura Stripe', [
                    'total_facturado' => $amount,
                    'subtotal' => $subtotal,
                    'currency' => $currency,
                    'invoice_id' => $invoiceInfo['id']
                ]);

                // Verificar si hay descuentos/proration
                $hasDiscount = $subtotal > $amount;
                $discountAmount = $hasDiscount ? ($subtotal - $amount) : 0;

                $description = $product->name ?? 'Suscripción mensual';
                if ($hasDiscount) {
                    $description .= ' (con descuento aplicado)';
                }
            } else {
                // Fallback al precio base si no hay información de factura
                $amount = $subscriptionInfo['total_amount'];
                $subtotal = $amount;
                $currency = strtoupper($subscriptionInfo['currency']);
                $hasDiscount = false;
                $discountAmount = 0;
                $description = $product->name ?? 'Suscripción mensual';

                Log::info('Usando precio base como fallback', [
                    'amount' => $amount,
                    'currency' => $currency
                ]);
            }

            // Generar nombre del PDF primero
            $pdfName = date('mdYHis') . uniqid() . '.pdf';

            // Crear registro de factura con información real
            $tituloFactura = $hasDiscount ?
                'Factura con Descuento - ' . $description :
                'Factura - ' . $description;

            $subtituloFactura = $hasDiscount ?
                'Pago con descuento via Stripe - ' . $amount . ' ' . $currency . ' (Descuento: ' . number_format($discountAmount, 2) . ' ' . $currency . ')' :
                'Pago procesado via Stripe - ' . $amount . ' ' . $currency;

            //obtenemos del usuario el campo stripe
            $strip_code_sub = $user->stripe;

            $factura = UserBilling::create([
                'user_id' => $userId,
                'title' => $tituloFactura,
                'subtitle' => $subtituloFactura,
                'pdf_url' => 'billing-pdfs/' . $pdfName,
                'stripe_code' => $strip_code_sub
            ]);

            // Generar PDF con información completa
            $fecha_actual = now()->format('Y-m-d');

            // Combinar datos de subscriptionInfo con información adicional del producto y facturación real
            $stripeData = array_merge($subscriptionInfo, [
                'customer' => [
                    'id' => $customer->id,
                    'name' => $customer->name,
                    'email' => $customer->email,
                    'phone' => $customer->phone,
                    'created' => date('Y-m-d H:i:s', $customer->created)
                ],
                'product' => [
                    'id' => $product->id,
                    'name' => $product->name,
                    'description' => $product->description
                ],
                'amount' => $amount,  // Monto real facturado
                'subtotal' => $subtotal,  // Subtotal antes de descuentos
                'discount_amount' => $discountAmount,  // Cantidad descontada
                'has_discount' => $hasDiscount,  // Si tiene descuento
                'description' => $description,
                'payment_id' => $stripeCompraBorrador->stripe_code,
                'type' => $stripeCompraBorrador->type,
                // Información detallada de la factura de Stripe para el template
                'stripe_invoice' => $invoiceInfo
            ]);

            $data = [$factura, $userBillingData, $fecha_actual, $stripeData];

            Log::info('Datos que se envían al template:', [
                'factura' => $factura->toArray(),
                'userBillingData' => $userBillingData instanceof \App\Models\UserBillingData ? $userBillingData->toArray() : (array) $userBillingData,
                'fecha_actual' => $fecha_actual,
                'stripeData_keys' => array_keys($stripeData)
            ]);

            view()->share('factura', compact('data'));
            $pdf = PDF::loadview('factura', compact('data'));
            $content = $pdf->download()->getOriginalContent();
            Storage::put('public/billing-pdfs/' . $pdfName, $content);

            // Integrar con Holded
            $holdedResponse = $this->createBillHolded($userBillingData, $stripeData, 'billing-pdfs/' . $pdfName);

            Log::info('Factura generada correctamente usando getSubscriptionInfo', [
                'factura_id' => $factura->id,
                'user_id' => $userId,
                'pdf_path' => $pdfName,
                'stripe_code' => $stripeCompraBorrador->stripe_code,
                'amount' => $amount,
                'currency' => $currency,
                'subscription_status' => $subscriptionInfo['status']
            ]);

            return $factura;
        } catch (\Exception $e) {
            Log::error('Error al generar factura con getSubscriptionInfo', [
                'stripe_compra_borrador_id' => $stripeCompraBorrador->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }


    private function createBillHolded($userBillingData, $datosStripe, $urlData)
    {
        $holdedApiKey = '3d45f0809aa5c086d541414f3a9bd9b0';
        $client = new \GuzzleHttp\Client([
            'base_uri' => 'https://api.holded.com/api/',
            'headers' => [
                'Accept' => 'application/json',
                'key' => $holdedApiKey,
            ],
        ]);

        try {
            // 1️⃣ Revisar si el contacto ya existe
            $contactEmail = $userBillingData->email;
            $contactsResponse = $client->get('invoicing/v1/contacts', [
                'query' => ['email' => $contactEmail]
            ]);
            $contactsData = json_decode($contactsResponse->getBody(), true);
            $contactId = $contactsData[0]['id'] ?? null;

            \Log::info('ID de contacto encontrado en Holded:', ['id' => $contactId]);

            // 2️⃣ Crear contacto si no existe
            if (!$contactId) {
                \Log::info('Contacto no encontrado en Holded, creando uno nuevo...');
                $createContactResponse = $client->post('invoicing/v1/contacts', [
                    'json' => [
                        'name'  => $userBillingData->name,
                        'email' => $userBillingData->email,
                        'phone' => $userBillingData->phone
                    ]
                ]);
                $createdContact = json_decode($createContactResponse->getBody(), true);
                $contactId = $createdContact['id'] ?? null;
            }

            if (!$contactId) {
                Log::error('❌ No se pudo crear o recuperar el contacto en Holded.');
                return null;
            }

            // 🧾 2️⃣ — Crear factura (document)
            Log::info('Creando factura en Holded...');

            $invoiceData = [
                "date" => now()->toDateString(),
                "contactId" => $contactId,
                "items" => [
                    [
                        "name" => $datosStripe['description'],
                        "quantity" => 1,
                        "unitPrice" => $datosStripe['amount'],
                        "tax" => 21
                    ]
                ],
                "notes" => "Factura generada automáticamente por renovación de suscripción Stripe.\n\nDetalles de la suscripción:\n- ID: " . $datosStripe['subscription_id'] . "\n- Estado: " . $datosStripe['status'] . "\n- Período: " . $datosStripe['current_period_start'] . " a " . $datosStripe['current_period_end'] . "\n- Producto: " . ($datosStripe['product']['name'] ?? '') . "\n- Precio: " . ($datosStripe['price']['unit_amount'] / 100) . ' ' . strtoupper($datosStripe['price']['currency']) . "\n- Pago ID: " . $datosStripe['payment_id']
            ];
            $createInvoiceResponse = $client->post('invoicing/v1/documents/invoice', [
                'json' => $invoiceData
            ]);
            $createdInvoice = json_decode($createInvoiceResponse->getBody(), true);
            \Log::info('Factura creada en Holded:', ['invoice' => $createdInvoice]);

            $documentId = $createdInvoice['id'] ?? null;

            if (!$documentId) {
                \Log::error('❌ No se recibió un ID de documento de Holded.');
                return;
            }

            // 📎 3️⃣ — Adjuntar el PDF
            $pdfPath = storage_path('app/public/' . $urlData);

            Log::info("Adjuntando PDF a factura #{$documentId}...");

            $attachResponse = $client->post("documents/invoice/{$documentId}/attach", [
                'multipart' => [
                    [
                        'name'     => 'file',
                        'contents' => fopen($pdfPath, 'r'),
                        'filename' => basename($pdfPath),
                        'headers'  => ['Content-Type' => 'application/pdf'],
                    ],
                ],
            ]);

            $attachResult = json_decode($attachResponse->getBody()->getContents(), true);

            Log::info("Resultado de la adjunción del PDF:", ['result' => $attachResult]);
            return $createdInvoice;
        } catch (\Exception $e) {
            Log::error('❌ Error al crear la factura en Holded', ['message' => $e->getMessage()]);
            return null;
        }
    }




    /**
     * Generar factura desde información de Stripe
     */
    private function generarFacturaDesdeStripe($userId, $borrador)
    {

        Log::info("ENTRO EN GENERAR LA FACTURA");
        try {
            // Configurar Stripe
            $stripe = new \Stripe\StripeClient(env('STRIPE_SECRET'));

            // Obtener la suscripción
            $subscription = $stripe->subscriptions->retrieve($borrador->stripe_code, [
                'expand' => ['customer', 'items.data.price.product', 'latest_invoice']
            ]);

            // Obtener información del cliente
            $customer = $subscription->customer;

            // Obtener información del producto
            $product = $subscription->items->data[0]->price->product;

            // Obtener próxima factura para ver el monto exacto
            $upcoming_invoice = null;
            try {
                $upcoming_invoice = $stripe->invoices->upcoming([
                    'subscription' => $borrador->stripe_code
                ]);
            } catch (\Exception $e) {
                // Si no hay próxima factura, usar la información del precio
            }

            // Obtener información del usuario
            $user = \App\Models\User::find($userId);
            $userBillingData = UserBillingData::where('user_id', $userId)->first();

            // Si no existen datos de facturación, usar datos del usuario y Stripe
            if (!$userBillingData) {
                $userBillingData = (object) [
                    'public_name' => $customer->name ?? ($user->name . ' ' . ($user->surname1 ?? '')),
                    'name' => $user->name,
                    'email' => $customer->email ?? $user->email,
                    'phone' => $customer->phone ?? null,
                    'role_id' => $user->role_id,
                    'CIF' => null,
                    'NIF' => null
                ];
            }

            // Calcular precio y detalles de la suscripción
            $price = $subscription->items->data[0]->price;
            $amount = $price->unit_amount / 100; // Convertir de centavos
            $currency = strtoupper($price->currency);
            $description = $product->name ?? 'Suscripción mensual';

            // Crear registro de factura usando solo campos existentes
            $factura = UserBilling::create([
                'user_id' => $userId,
                'title' => 'Factura - ' . $description,
                'subtitle' => 'Pago procesado via Stripe - ' . $amount . ' ' . $currency,
                'pdf_url' => null, // Se generará después
                'stripe_code' => $borrador->stripe_code
            ]);

            // Generar PDF con información completa de Stripe
            $fecha_actual = now()->format('Y-m-d');

            // Preparar datos completos de Stripe para la vista (igual que en getSubscriptionInfo)
            $stripeData = [
                'subscription_id' => $subscription->id,
                'status' => $subscription->status,
                'current_period_start' => date('Y-m-d H:i:s', $subscription->current_period_start),
                'current_period_end' => date('Y-m-d H:i:s', $subscription->current_period_end),
                'cancel_at_period_end' => $subscription->cancel_at_period_end,
                'created' => date('Y-m-d H:i:s', $subscription->created),
                'customer' => [
                    'id' => $customer->id,
                    'name' => $customer->name,
                    'email' => $customer->email,
                    'phone' => $customer->phone,
                    'created' => date('Y-m-d H:i:s', $customer->created)
                ],
                'product' => [
                    'id' => $product->id,
                    'name' => $product->name,
                    'description' => $product->description
                ],
                'price' => [
                    'id' => $price->id,
                    'unit_amount' => $price->unit_amount,
                    'currency' => $price->currency,
                    'recurring' => $price->recurring,
                    'nickname' => $price->nickname
                ],
                'upcoming_invoice' => $upcoming_invoice ? [
                    'amount_due' => $upcoming_invoice->amount_due,
                    'currency' => $upcoming_invoice->currency,
                    'period_start' => date('Y-m-d H:i:s', $upcoming_invoice->period_start),
                    'period_end' => date('Y-m-d H:i:s', $upcoming_invoice->period_end)
                ] : null,
                // Información adicional para la factura
                'amount' => $amount,
                'description' => $description,
                'payment_id' => $borrador->stripe_code,
                'type' => $borrador->type
            ];

            $data = [$factura, $userBillingData, $fecha_actual, $stripeData];
            $pdfName = date('mdYHis') . uniqid() . '.pdf';

            view()->share('factura', compact('data'));
            $pdf = PDF::loadview('factura', compact('data'));
            $content = $pdf->download()->getOriginalContent();
            Storage::put('public/billing-pdfs/' . $pdfName, $content);

            // Actualizar factura con URL del PDF
            $factura->pdf_url = 'billing-pdfs/' . $pdfName;
            $factura->save();

            Log::info('Factura generada correctamente desde Stripe', [
                'factura_id' => $factura->id,
                'user_id' => $userId,
                'pdf_path' => $pdfName,
                'stripe_code' => $borrador->stripe_code,
                'amount' => $amount,
                'currency' => $currency,
                'subscription_status' => $subscription->status
            ]);

            return $factura;
        } catch (\Exception $e) {
            Log::error('Error al generar factura desde Stripe >>>>>>>>>>>', [
                'user_id' => $userId,
                'borrador_id' => $borrador->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }

    /**
     * Función específica para el cron de generación de facturas de renovación
     * Esta función es exclusiva para el sistema de cron y no modifica las funciones existentes
     */
    public function executeRenewalInvoicesCron(Request $request)
    {
        try {
            // Verificar autorización (opcional para cron)
            $user = auth()->user();

            // Log del inicio
            Log::info('=== EJECUTANDO CRON DE FACTURAS DE RENOVACIÓN VIA API ===', [
                'timestamp' => now()->toDateTimeString(),
                'user_id' => $user ? $user->id : 'sistema'
            ]);

            // Ejecutar el comando Artisan
            $exitCode = \Artisan::call('cron:generate-renewal-invoices', [
                '--dry-run' => $request->get('dry_run', false)
            ]);

            $output = \Artisan::output();

            Log::info('Cron de facturas de renovación completado via API', [
                'exit_code' => $exitCode,
                'output_length' => strlen($output)
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Cron de facturas de renovación ejecutado correctamente',
                'exit_code' => $exitCode,
                'output' => $output,
                'timestamp' => now()->toDateTimeString()
            ]);
        } catch (\Exception $e) {
            Log::error('Error ejecutando cron de facturas de renovación via API', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Error interno del servidor',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Función exclusiva para obtener información de suscripción para el cron
     * No modifica la función getSubscriptionInfo existente
     */
    public function getCronSubscriptionInfo($stripeCode)
    {
        try {
            $stripe = new \Stripe\StripeClient(env('STRIPE_SECRET'));

            Log::info('Obteniendo información de suscripción para cron', [
                'stripe_code' => $stripeCode
            ]);

            // Intentar obtener como suscripción
            try {
                $subscription = $stripe->subscriptions->retrieve($stripeCode, [
                    'expand' => ['customer', 'items.data.price.product', 'latest_invoice']
                ]);

                $customer = $subscription->customer;
                $price = $subscription->items->data[0]->price;
                $product = $price->product;

                $result = [
                    'type' => 'subscription',
                    'subscription' => [
                        'id' => $subscription->id,
                        'status' => $subscription->status,
                        'current_period_start' => $subscription->current_period_start,
                        'current_period_end' => $subscription->current_period_end,
                        'cancel_at_period_end' => $subscription->cancel_at_period_end,
                        'created' => $subscription->created,
                        'trial_end' => $subscription->trial_end,
                        'trial_start' => $subscription->trial_start ?? null
                    ],
                    'customer' => [
                        'id' => $customer->id,
                        'name' => $customer->name,
                        'email' => $customer->email,
                        'phone' => $customer->phone,
                        'created' => $customer->created
                    ],
                    'product' => [
                        'id' => $product->id,
                        'name' => $product->name,
                        'description' => $product->description
                    ],
                    'price' => [
                        'id' => $price->id,
                        'unit_amount' => $price->unit_amount,
                        'currency' => $price->currency,
                        'recurring' => $price->recurring,
                        'nickname' => $price->nickname
                    ]
                ];

                Log::info('Información de suscripción obtenida exitosamente para cron', [
                    'subscription_id' => $subscription->id,
                    'status' => $subscription->status,
                    'stripe_code' => $stripeCode
                ]);

                return $result;
            } catch (\Exception $e) {
                Log::warning('Stripe code no es suscripción, verificando como payment intent', [
                    'stripe_code' => $stripeCode,
                    'error' => $e->getMessage()
                ]);
                return null;
            }
        } catch (\Exception $e) {
            Log::error('Error obteniendo información de Stripe para cron', [
                'stripe_code' => $stripeCode,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return null;
        }
    }

    /**
     * Ejecuta createBillHolded adaptando los datos desde procesarPagoStripe
     */
    private function ejecutarCreateBillHoldedFromProcesarPago($userId, $subscriptionInfo, $stripeCompraBorrador)
    {
        try {
            Log::info('Iniciando creación de factura en Holded desde procesarPagoStripe', [
                'user_id' => $userId,
                'subscription_id' => $subscriptionInfo['subscription_id'] ?? null
            ]);

            // Obtener datos de facturación del usuario
            $userBillingData = UserBillingData::where('user_id', $userId)->first();

            // Si no existen datos de facturación, obtener datos básicos del usuario
            if (!$userBillingData) {
                $user = \App\Models\User::find($userId);

                // Crear objeto con datos mínimos para Holded
                $userBillingData = (object) [
                    'public_name' => $user->name . ' ' . ($user->surname1 ?? ''),
                    'email' => $user->email,
                    'phone' => $user->phone ?? '',
                    'user_id' => $userId
                ];

                Log::info('UserBillingData creado como fallback para Holded:', [
                    'user_id' => $userId,
                    'email' => $userBillingData->email
                ]);
            }

            // Preparar datos de Stripe para Holded (adaptados desde subscriptionInfo)
            $invoiceInfo = $subscriptionInfo['invoice_info'] ?? null;
            $amount = $invoiceInfo ? $invoiceInfo['total'] : ($subscriptionInfo['total_amount'] ?? 0);
            $currency = strtoupper($subscriptionInfo['currency'] ?? 'EUR');

            // Obtener información del producto
            $productName = 'Suscripción InSitu360';
            if (isset($subscriptionInfo['items'][0])) {
                $interval = $subscriptionInfo['items'][0]['interval'] ?? 'month';
                $intervalCount = $subscriptionInfo['items'][0]['interval_count'] ?? 1;
                $productName = "Suscripción InSitu360 - {$intervalCount} {$interval}(s)";
            }

            $datosStripe = [
                'description' => $productName,
                'amount' => $amount,
                'subscription_id' => $subscriptionInfo['subscription_id'],
                'status' => $subscriptionInfo['status'],
                'current_period_start' => $subscriptionInfo['current_period_start'],
                'current_period_end' => $subscriptionInfo['current_period_end'],
                'product' => [
                    'name' => $productName
                ],
                'price' => [
                    'unit_amount' => $amount * 100, // Convertir a centavos
                    'currency' => strtolower($currency)
                ],
                'payment_id' => $invoiceInfo['id'] ?? 'N/A'
            ];

            // Buscar el archivo PDF generado
            $pdfPath = null;
            $userBilling = UserBilling::where('user_id', $userId)
                ->where('stripe_code', $stripeCompraBorrador->stripe_code)
                ->orderBy('created_at', 'desc')
                ->first();

            if ($userBilling && $userBilling->urlData) {
                $pdfPath = $userBilling->urlData;
                Log::info('PDF encontrado para adjuntar a Holded:', ['pdf_path' => $pdfPath]);
            } else {
                Log::warning('No se encontró PDF para adjuntar a Holded', [
                    'user_id' => $userId,
                    'stripe_code' => $stripeCompraBorrador->stripe_code
                ]);
                // Si no hay PDF, usar un nombre genérico - createBillHolded puede manejar esto
                $pdfPath = 'billing-pdfs/factura_' . $userId . '_' . time() . '.pdf';
            }

            // Ejecutar createBillHolded
            $holdedResponse = $this->createBillHolded($userBillingData, $datosStripe, $pdfPath);

            if ($holdedResponse) {
                Log::info('Factura creada exitosamente en Holded desde procesarPagoStripe', [
                    'user_id' => $userId,
                    'subscription_id' => $subscriptionInfo['subscription_id'],
                    'holded_invoice_id' => $holdedResponse['id'] ?? null
                ]);
            } else {
                Log::warning('No se pudo crear la factura en Holded desde procesarPagoStripe', [
                    'user_id' => $userId,
                    'subscription_id' => $subscriptionInfo['subscription_id']
                ]);
            }

            return $holdedResponse;
        } catch (\Exception $e) {
            Log::error('Error al ejecutar createBillHolded desde procesarPagoStripe', [
                'user_id' => $userId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return null;
        }
    }
}
