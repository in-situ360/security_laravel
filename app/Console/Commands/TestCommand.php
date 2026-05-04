<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Intervention\Image\ImageServiceProviderLaravel5;
use TCG\Voyager\VoyagerServiceProvider;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Log;

class TestCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'test';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test para comprobar el comando de holded';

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
    $apiKey = '3d45f0809aa5c086d541414f3a9bd9b0';
    $baseUrl = 'https://api.holded.com/api/invoicing/v1/';

    $client = new Client([
        'base_uri' => $baseUrl,
        'headers'  => [
            'Accept' => 'application/json',
            'key'    => $apiKey,
        ],
]);


    try {
        // 🧩 1️⃣ — Probar conexión listando contactos
        $response = $client->get('contacts');
        $contacts = json_decode($response->getBody(), true);
        Log::info('Contactos Holded:', ['count' => count($contacts ?? []), 'data' => $contacts]);
        try {
        // 1️⃣ Revisar si el contacto ya existe
        $contactEmail = 'cliente@prueba.com';
        $contactsResponse = $client->get('contacts', [
            'query' => ['email' => $contactEmail]
        ]);
        $contactsData = json_decode($contactsResponse->getBody(), true);
        $contactId = $contactsData[0]['id'] ?? null;

        \Log::info('ID de contacto encontrado:', ['id' => $contactId]);

        // 2️⃣ Crear contacto si no existe
        if (!$contactId) {
            \Log::info('Contacto no encontrado, creando uno nuevo...');
            $createContactResponse = $client->post('contacts', [
                'json' => [
                    'name'  => 'Cliente de prueba desde API',
                    'email' => $contactEmail
                ]
            ]);
            $createdContact = json_decode($createContactResponse->getBody(), true);
            $contactId = $createdContact['id'] ?? null;
        }

        if (!$contactId) {
            Log::error('❌ No se pudo crear o recuperar el contacto.');
            return;
        }
    } catch (\Exception $e) {
        Log::error('❌ Error al gestionar el contacto', ['message' => $e->getMessage()]);
        return;
    }

        // 🧾 2️⃣ — Crear factura (document)
        Log::info('Creando factura en Holded...');

        $invoiceData = [
            "date" => now()->toDateString(),
            "contactId" => $contactId,
            "items" => [
                [
                    "name" => "Producto de prueba desde API",
                    "quantity" => 1,
                    "price" => 100,
                    "tax" => 21
                ]
            ],
            "currency" => "EUR",
            "language" => "es"
        ];

        $createResponse = $client->post('documents/invoice', [
            'json' => $invoiceData
        ]);

        $createdDoc = json_decode($createResponse->getBody(), true);
        Log::info('Factura creada en Holded:', $createdDoc);

        $documentId = $createdDoc['id'] ?? null;

        if (!$documentId) {
            Log::error('❌ No se recibió un ID de documento de Holded.');
            return;
        }

        // 📎 3️⃣ — Adjuntar el PDF
        $pdfPath = storage_path('app/public/billing-pdf/factura-' . $documentId . '.pdf');

        // 👇 ejemplo temporal si aún no tienes el PDF generado
        if (!file_exists($pdfPath)) {
            file_put_contents($pdfPath, 'PDF de prueba - ' . now());
        }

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
        Log::info("✅ PDF adjuntado correctamente", $attachResult);

        // ✅ 4️⃣ — Listar documentos (facturas)
        $listResponse = $client->get('documents/invoice');
        $listDocs = json_decode($listResponse->getBody(), true);
        Log::info('Listado de facturas Holded:', ['count' => count($listDocs ?? []), 'data' => $listDocs]);

    } catch (\GuzzleHttp\Exception\ClientException $e) {
        $errorBody = $e->getResponse()?->getBody()?->getContents();
        Log::error('❌ Error HTTP Holded', [
            'message' => $e->getMessage(),
            'body' => $errorBody,
        ]);
    } catch (\Exception $e) {
        Log::error('❌ Error general Holded', ['message' => $e->getMessage()]);
    }

    Log::info('🟢 Finalizado test de integración Holded.');
}



}
