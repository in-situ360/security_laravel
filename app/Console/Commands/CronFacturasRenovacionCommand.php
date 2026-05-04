<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\StripeCompraBorrador;
use App\Models\User;
use App\Models\UserBilling;
use App\Models\UserBillingData;
use Stripe\StripeClient;
use Barryvdh\DomPDF\Facade\Pdf as PDF;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class CronFacturasRenovacionCommand extends Command
{
    protected $signature = 'cron:facturas-renovacion {--test : Ejecutar en modo test}';
    protected $description = 'Cron para generar facturas automáticas de renovación de suscripciones Stripe';

    private $stripe;
    private $procesados = 0;
    private $errores = 0;
    private $facturasGeneradas = 0;

    public function handle()
    {
        $modoTest = $this->option('test');
        
        Log::info('=== CRON FACTURAS RENOVACIÓN INICIADO ===', [
            'timestamp' => now()->toDateTimeString(),
            'modo_test' => $modoTest
        ]);

        try {
            // Inicializar Stripe
            $this->stripe = new StripeClient(env('STRIPE_SECRET'));

            // Obtener usuarios únicos con registros de Stripe
            $usuarios = StripeCompraBorrador::distinct('user_id')
                ->whereNotNull('user_id')
                ->whereNotNull('stripe_code')
                ->pluck('user_id')
                ->toArray();

            Log::info("Usuarios encontrados: " . count($usuarios));

            foreach ($usuarios as $userId) {
                $this->procesarUsuario($userId, $modoTest);
                $this->procesados++;
            }

            Log::info('=== CRON FACTURAS RENOVACIÓN COMPLETADO ===', [
                'usuarios_procesados' => $this->procesados,
                'facturas_generadas' => $this->facturasGeneradas,
                'errores' => $this->errores,
                'modo_test' => $modoTest
            ]);

            return 0;

        } catch (\Exception $e) {
            Log::error('Error fatal en cron facturas renovación', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return 1;
        }
    }

    private function procesarUsuario($userId, $modoTest)
    {
        try {
            // Obtener el registro más reciente de StripeCompraBorrador
            $registroStripe = StripeCompraBorrador::where('user_id', $userId)
                ->whereNotNull('stripe_code')
                ->orderBy('created_at', 'desc')
                ->first();

            if (!$registroStripe) {
                return;
            }

            // Obtener información de la suscripción desde Stripe
            $infoSuscripcion = $this->obtenerInfoSuscripcionStripe($registroStripe->stripe_code);
            
            if (!$infoSuscripcion) {
                return;
            }

            // Verificar que la suscripción esté activa
            if ($infoSuscripcion['subscription']['status'] !== 'active') {
                Log::info("Suscripción no activa", [
                    'user_id' => $userId,
                    'status' => $infoSuscripcion['subscription']['status']
                ]);
                return;
            }

            // Verificar si debe generar factura de renovación
            if (!$this->debeGenerarFacturaRenovacion($infoSuscripcion, $registroStripe)) {
                return;
            }

            if ($modoTest) {
                Log::info("TEST: Se generaría factura", [
                    'user_id' => $userId,
                    'subscription_id' => $infoSuscripcion['subscription']['id']
                ]);
                $this->facturasGeneradas++;
            } else {
                // Generar factura real
                $factura = $this->generarFacturaRenovacion($infoSuscripcion, $registroStripe);
                if ($factura) {
                    $this->facturasGeneradas++;
                    Log::info("Factura de renovación generada", [
                        'user_id' => $userId,
                        'factura_id' => $factura->id,
                        'subscription_id' => $infoSuscripcion['subscription']['id']
                    ]);
                }
            }

        } catch (\Exception $e) {
            $this->errores++;
            Log::error("Error procesando usuario", [
                'user_id' => $userId,
                'error' => $e->getMessage()
            ]);
        }
    }

    private function obtenerInfoSuscripcionStripe($stripeCode)
    {
        try {
            // Intentar obtener como suscripción
            $subscription = $this->stripe->subscriptions->retrieve($stripeCode, [
                'expand' => ['customer', 'items.data.price.product']
            ]);
            
            $customer = $subscription->customer;
            $price = $subscription->items->data[0]->price;
            $product = $price->product;

            return [
                'subscription' => [
                    'id' => $subscription->id,
                    'status' => $subscription->status,
                    'current_period_start' => $subscription->current_period_start,
                    'current_period_end' => $subscription->current_period_end,
                    'cancel_at_period_end' => $subscription->cancel_at_period_end,
                    'created' => $subscription->created
                ],
                'customer' => [
                    'id' => $customer->id,
                    'name' => $customer->name,
                    'email' => $customer->email,
                    'phone' => $customer->phone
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
                    'recurring' => $price->recurring
                ]
            ];

        } catch (\Exception $e) {
            Log::warning("Error obteniendo suscripción de Stripe", [
                'stripe_code' => $stripeCode,
                'error' => $e->getMessage()
            ]);
            return null;
        }
    }

    private function debeGenerarFacturaRenovacion($infoSuscripcion, $registroStripe)
    {
        $subscription = $infoSuscripcion['subscription'];
        
        // Fechas del período actual
        $inicioPeriodo = Carbon::createFromTimestamp($subscription['current_period_start']);
        $finPeriodo = Carbon::createFromTimestamp($subscription['current_period_end']);
        $ahora = Carbon::now();

        // Verificar que estemos dentro del período actual
        if ($ahora->lt($inicioPeriodo) || $ahora->gt($finPeriodo)) {
            return false;
        }

        // Verificar que hayan pasado al menos 6 horas desde el inicio del período
        if ($ahora->diffInHours($inicioPeriodo) < 6) {
            return false;
        }

        // Verificar que no exista ya una factura para este período
        $facturaExistente = UserBilling::where('user_id', $registroStripe->user_id)
            ->where('title', 'LIKE', '%' . $subscription['id'] . '%')
            ->where('created_at', '>=', $inicioPeriodo)
            ->where('created_at', '<=', $finPeriodo)
            ->exists();

        if ($facturaExistente) {
            Log::info("Ya existe factura para este período", [
                'user_id' => $registroStripe->user_id,
                'subscription_id' => $subscription['id']
            ]);
            return false;
        }

        return true;
    }

    private function generarFacturaRenovacion($infoSuscripcion, $registroStripe)
    {
        try {
            $subscription = $infoSuscripcion['subscription'];
            $customer = $infoSuscripcion['customer'];
            $product = $infoSuscripcion['product'];
            $price = $infoSuscripcion['price'];

            // Obtener usuario
            $user = User::find($registroStripe->user_id);
            if (!$user) {
                Log::error("Usuario no encontrado", ['user_id' => $registroStripe->user_id]);
                return null;
            }

            // Obtener datos de facturación
            $userBillingData = UserBillingData::where('user_id', $registroStripe->user_id)->first();

            if (!$userBillingData) {
                $userBillingData = (object) [
                    'public_name' => $customer['name'] ?? ($user->name . ' ' . ($user->surname1 ?? '')),
                    'name' => $user->name,
                    'email' => $customer['email'] ?? $user->email,
                    'phone' => $customer['phone'] ?? null,
                    'role_id' => $user->role_id,
                    'CIF' => null,
                    'NIF' => null
                ];
            }

            // Calcular monto
            $monto = $price['unit_amount'] / 100;
            $moneda = strtoupper($price['currency']);
            $descripcion = $product['name'] ?? 'Suscripción mensual';

            // Crear registro de factura
            $factura = UserBilling::create([
                'user_id' => $registroStripe->user_id,
                'title' => 'Factura Renovación - ' . $subscription['id'],
                'subtitle' => 'Renovación automática - ' . $monto . ' ' . $moneda,
                'pdf_url' => null,
                'stripe_code' => $registroStripe->stripe_code
            ]);

            // Generar PDF
            $fechaActual = now()->format('Y-m-d');
            
            $datosStripe = [
                'subscription_id' => $subscription['id'],
                'status' => $subscription['status'],
                'current_period_start' => date('Y-m-d H:i:s', $subscription['current_period_start']),
                'current_period_end' => date('Y-m-d H:i:s', $subscription['current_period_end']),
                'customer' => $customer,
                'product' => $product,
                'price' => $price,
                'amount' => $monto,
                'description' => $descripcion,
                'payment_id' => $registroStripe->stripe_code,
                'type' => 'subscription_renewal'
            ];

            $data = [$factura, $userBillingData, $fechaActual, $datosStripe];
            $nombrePdf = 'cron_renewal_' . date('mdYHis') . '_' . $registroStripe->user_id . '.pdf';
            
            view()->share('factura', compact('data'));
            $pdf = PDF::loadview('factura', compact('data'));
            $contenido = $pdf->download()->getOriginalContent();
            Storage::put('public/billing-pdfs/' . $nombrePdf, $contenido);

            // Actualizar factura con URL del PDF
            $factura->pdf_url = 'billing-pdfs/' . $nombrePdf;
            $factura->save();


            // Crear factura en Holded
            $createdInvoice = $this->createBillHolded($userBillingData, $datosStripe, 'billing-pdfs/' . $nombrePdf);

            return $factura;

        } catch (\Exception $e) {
            Log::error('Error generando factura de renovación', [
                'user_id' => $registroStripe->user_id,
                'error' => $e->getMessage()
            ]);
            return null;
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
                        'name'  => $userBillingData->public_name,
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
}
