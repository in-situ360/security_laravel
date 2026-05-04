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

class GenerateSubscriptionRenewalInvoicesCommand extends Command
{
    protected $signature = 'cron:generate-renewal-invoices {--dry-run : Ejecutar en modo prueba sin generar facturas reales}';
    protected $description = 'Genera facturas automáticamente cuando las suscripciones de Stripe se renuevan';

    private $stripe;
    private $processedCount = 0;
    private $errorCount = 0;
    private $invoicesGenerated = 0;

    public function __construct()
    {
        parent::__construct();
        // Inicializar Stripe solo cuando se necesite, no en el constructor
    }

    public function handle()
    {
        $isDryRun = $this->option('dry-run');
        
        // Inicializar Stripe aquí cuando tenemos acceso a las configuraciones
        $stripeSecret = env('STRIPE_SECRET');
        if (!$stripeSecret) {
            $this->error('STRIPE_SECRET no configurada.');
            Log::error('STRIPE_SECRET no se detecta en el archivo .env.');
            return 1;
        }
        $this->stripe = new StripeClient($stripeSecret);
        
        $this->info("=== INICIANDO PROCESO DE GENERACIÓN DE FACTURAS DE RENOVACIÓN ===");
        $this->info("Modo: " . ($isDryRun ? "DRY RUN (Prueba)" : "PRODUCCIÓN"));
        $this->info("Fecha de ejecución: " . now()->format('Y-m-d H:i:s'));
        
        Log::info('=== CRON FACTURAS RENOVACIÓN INICIADO ===', [
            'timestamp' => now()->toDateTimeString(),
            'dry_run' => $isDryRun
        ]);

        try {
            // Obtener usuarios únicos con StripeCompraBorrador
            $uniqueUserIds = StripeCompraBorrador::distinct('user_id')
                ->whereNotNull('user_id')
                ->pluck('user_id')
                ->toArray();

            $this->info("Usuarios encontrados con registros Stripe: " . count($uniqueUserIds));

            $bar = $this->output->createProgressBar(count($uniqueUserIds));
            $bar->start();

            foreach ($uniqueUserIds as $userId) {
                $this->processUserRenewalInvoices($userId, $isDryRun);
                $this->processedCount++;
                $bar->advance();
            }

            $bar->finish();
            $this->newLine(2);

            $this->info("=== RESUMEN DE EJECUCIÓN ===");
            $this->info("Usuarios procesados: {$this->processedCount}");
            $this->info("Facturas generadas: {$this->invoicesGenerated}");
            $this->info("Errores encontrados: {$this->errorCount}");

            Log::info('=== CRON FACTURAS RENOVACIÓN COMPLETADO ===', [
                'usuarios_procesados' => $this->processedCount,
                'facturas_generadas' => $this->invoicesGenerated,
                'errores' => $this->errorCount,
                'dry_run' => $isDryRun
            ]);

            return 0;

        } catch (\Exception $e) {
            $this->error("Error fatal en el proceso: " . $e->getMessage());
            Log::error('Error fatal en cron facturas renovación', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return 1;
        }
    }

    private function processUserRenewalInvoices($userId, $isDryRun)
    {
        try {
            // Obtener el registro más reciente de StripeCompraBorrador para este usuario
            $latestStripeRecord = StripeCompraBorrador::where('user_id', $userId)
                ->orderBy('created_at', 'desc')
                ->first();

            if (!$latestStripeRecord) {
                Log::warning("No se encontró registro StripeCompraBorrador para usuario", ['user_id' => $userId]);
                return;
            }

            if (!$latestStripeRecord->stripe_code) {
                Log::warning("Registro StripeCompraBorrador sin stripe_code", [
                    'user_id' => $userId,
                    'record_id' => $latestStripeRecord->id
                ]);
                return;
            }

            // Obtener información de la suscripción desde Stripe
            $subscriptionInfo = $this->getStripeSubscriptionInfoForCron($latestStripeRecord->stripe_code);
            
            if (!$subscriptionInfo) {
                Log::warning("No se pudo obtener información de suscripción", [
                    'user_id' => $userId,
                    'stripe_code' => $latestStripeRecord->stripe_code
                ]);
                return;
            }

            // Verificar que la suscripción esté activa
            if ($subscriptionInfo['subscription']['status'] !== 'active') {
                Log::info("Suscripción no activa, saltando usuario", [
                    'user_id' => $userId,
                    'subscription_status' => $subscriptionInfo['subscription']['status']
                ]);
                return;
            }

            // Verificar si es momento de generar factura de renovación
            if (!$this->shouldGenerateRenewalInvoice($subscriptionInfo, $latestStripeRecord)) {
                return;
            }

            if ($isDryRun) {
                $this->info("DRY RUN: Se generaría factura para usuario {$userId}");
                Log::info("DRY RUN: Factura sería generada", [
                    'user_id' => $userId,
                    'subscription_id' => $subscriptionInfo['subscription']['id']
                ]);
                $this->invoicesGenerated++;
            } else {
                // Generar la factura real
                $invoice = $this->generateRenewalInvoiceForCron($subscriptionInfo, $latestStripeRecord);
                if ($invoice) {
                    $this->invoicesGenerated++;
                    Log::info("Factura de renovación generada exitosamente", [
                        'user_id' => $userId,
                        'invoice_id' => $invoice->id,
                        'subscription_id' => $subscriptionInfo['subscription']['id']
                    ]);
                }
            }

        } catch (\Exception $e) {
            $this->errorCount++;
            Log::error("Error procesando usuario para facturas de renovación", [
                'user_id' => $userId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }

    private function getStripeSubscriptionInfoForCron($stripeCode)
    {
        try {
            // Intentar obtener como suscripción primero
            try {
                $subscription = $this->stripe->subscriptions->retrieve($stripeCode, [
                    'expand' => ['customer', 'items.data.price.product', 'latest_invoice']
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
                        'created' => $subscription->created,
                        'trial_end' => $subscription->trial_end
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
            } catch (\Exception $e) {
                // Si no es suscripción, intentar como payment intent
                $paymentIntent = $this->stripe->paymentIntents->retrieve($stripeCode);
                Log::warning("Stripe code es PaymentIntent, no suscripción", [
                    'stripe_code' => $stripeCode,
                    'payment_intent_status' => $paymentIntent->status
                ]);
                return null;
            }

        } catch (\Exception $e) {
            Log::error("Error obteniendo información de Stripe para cron", [
                'stripe_code' => $stripeCode,
                'error' => $e->getMessage()
            ]);
            return null;
        }
    }

    private function shouldGenerateRenewalInvoice($subscriptionInfo, $stripeRecord)
    {
        $subscription = $subscriptionInfo['subscription'];
        
        // Obtener fechas importantes
        $currentPeriodStart = Carbon::createFromTimestamp($subscription['current_period_start']);
        $currentPeriodEnd = Carbon::createFromTimestamp($subscription['current_period_end']);
        $now = Carbon::now();

        // Verificar si estamos dentro del período actual
        if ($now->lt($currentPeriodStart) || $now->gt($currentPeriodEnd)) {
            Log::info("Fuera del período actual de suscripción", [
                'subscription_id' => $subscription['id'],
                'current_period_start' => $currentPeriodStart->toDateTimeString(),
                'current_period_end' => $currentPeriodEnd->toDateTimeString(),
                'now' => $now->toDateTimeString()
            ]);
            return false;
        }

        // Verificar si ya existe una factura para este período
        $existingInvoice = UserBilling::where('user_id', $stripeRecord->user_id)
            ->where('title', 'LIKE', '%' . $subscription['id'] . '%')
            ->where('created_at', '>=', $currentPeriodStart)
            ->where('created_at', '<=', $currentPeriodEnd)
            ->first();

        if ($existingInvoice) {
            Log::info("Ya existe factura para este período", [
                'subscription_id' => $subscription['id'],
                'existing_invoice_id' => $existingInvoice->id,
                'user_id' => $stripeRecord->user_id
            ]);
            return false;
        }

        // Verificar que hayan pasado al menos unas horas desde el inicio del período
        // (para evitar generar facturas inmediatamente)
        $hoursFromPeriodStart = $now->diffInHours($currentPeriodStart);
        if ($hoursFromPeriodStart < 6) {
            Log::info("Muy poco tiempo desde inicio del período", [
                'subscription_id' => $subscription['id'],
                'hours_from_start' => $hoursFromPeriodStart
            ]);
            return false;
        }

        Log::info("Condiciones cumplidas para generar factura de renovación", [
            'subscription_id' => $subscription['id'],
            'user_id' => $stripeRecord->user_id,
            'period_start' => $currentPeriodStart->toDateTimeString(),
            'period_end' => $currentPeriodEnd->toDateTimeString()
        ]);

        return true;
    }

    private function generateRenewalInvoiceForCron($subscriptionInfo, $stripeRecord)
    {
        try {
            $subscription = $subscriptionInfo['subscription'];
            $customer = $subscriptionInfo['customer'];
            $product = $subscriptionInfo['product'];
            $price = $subscriptionInfo['price'];

            // Obtener información del usuario
            $user = User::find($stripeRecord->user_id);
            if (!$user) {
                Log::error("Usuario no encontrado", ['user_id' => $stripeRecord->user_id]);
                return null;
            }

            $userBillingData = UserBillingData::where('user_id', $stripeRecord->user_id)->first();

            // Si no existen datos de facturación, usar datos del usuario y Stripe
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

            // Calcular precio y detalles
            $amount = $price['unit_amount'] / 100;
            $currency = strtoupper($price['currency']);
            $description = $product['name'] ?? 'Suscripción mensual';

            // Crear registro de factura
            $factura = UserBilling::create([
                'user_id' => $stripeRecord->user_id,
                'title' => 'Factura Renovación - ' . $subscription['id'],
                'subtitle' => 'Renovación automática - ' . $amount . ' ' . $currency,
                'pdf_url' => null,
                'stripe_code' => $stripeRecord->stripe_code
            ]);

            // Preparar datos para PDF
            $fecha_actual = now()->format('Y-m-d');
            
            $stripeData = [
                'subscription_id' => $subscription['id'],
                'status' => $subscription['status'],
                'current_period_start' => date('Y-m-d H:i:s', $subscription['current_period_start']),
                'current_period_end' => date('Y-m-d H:i:s', $subscription['current_period_end']),
                'cancel_at_period_end' => $subscription['cancel_at_period_end'],
                'created' => date('Y-m-d H:i:s', $subscription['created']),
                'customer' => $customer,
                'product' => $product,
                'price' => $price,
                'amount' => $amount,
                'description' => $description,
                'payment_id' => $stripeRecord->stripe_code,
                'type' => $stripeRecord->type ?? 'subscription_renewal'
            ];

            // Generar PDF
            $data = [$factura, $userBillingData, $fecha_actual, $stripeData];
            $pdfName = 'renewal_' . date('mdYHis') . '_' . $stripeRecord->user_id . '.pdf';
            
            view()->share('factura', compact('data'));
            $pdf = PDF::loadview('factura', compact('data'));
            $content = $pdf->download()->getOriginalContent();
            Storage::put('public/billing-pdfs/' . $pdfName, $content);

            // Actualizar factura con URL del PDF
            $factura->pdf_url = 'billing-pdfs/' . $pdfName;
            $factura->save();

            Log::info('Factura de renovación generada por cron', [
                'factura_id' => $factura->id,
                'user_id' => $stripeRecord->user_id,
                'pdf_path' => $pdfName,
                'subscription_id' => $subscription['id'],
                'amount' => $amount,
                'currency' => $currency
            ]);

            return $factura;

        } catch (\Exception $e) {
            Log::error('Error generando factura de renovación en cron', [
                'user_id' => $stripeRecord->user_id,
                'subscription_id' => $subscriptionInfo['subscription']['id'] ?? 'unknown',
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return null;
        }
    }
}
