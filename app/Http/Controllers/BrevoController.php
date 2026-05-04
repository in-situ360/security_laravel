<?php

namespace App\Http\Controllers;
use App\Models\NewsleterUser;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Request;
use App\Models\NewsletterContent;
use App\Models\NewsletterUser;
use SendinBlue\Client\Api\TransactionalEmailsApi;
use SendinBlue\Client\Api\ContactsApi;
use SendinBlue\Client\Configuration;
use SendinBlue\Client\Model\CreateContact;
use GuzzleHttp\Client;

class BrevoController extends Controller
{
    public function submitForm(Request $request)
    {

        $validatedData = $request->validate([
            'name' => 'required|string|max:255',
            'surname' => 'required|string|max:255',
            'email' => 'required|email|unique:newsleter_users,email',
            'country' => 'required|string',
        ]);
        
        $user = NewsleterUser::create($validatedData);
        
        $this->addContactToBrevo($user->name, $user->email, $user->surname, $user->country);
        
        return view('pop-up');
    }

     public function addContactToBrevo($name, $email, $surname, $country)
    {
        try {
            $apiKey = env('BREVO_API_KEY');
            if (!$apiKey) {
                Log::error('BREVO_API_KEY no se detecta en el archivo .env.');
                return response()->json(['error' => 'BREVO_API_KEY no configurada.'], 500);
            }
    
    
            $config = Configuration::getDefaultConfiguration()->setApiKey('api-key', $apiKey);
            $apiInstance = new ContactsApi(new Client(), $config);
    
            try {
                // Verificar si el usuario ya existe en Brevo
                $existingContact = $apiInstance->getContactInfo($email);
                
                // Si existe, actualizamos los datos y lo añadimos a la lista #10
                $updateContact = [
                    'attributes' => [
                        'NOMBRE' => $name,
                        'APELLIDOS' => $surname,
                        'COUNTRY' => $country
                    ],
                    'listIds' => array_merge($existingContact['listIds'], [10]) // Agregar lista #10 sin eliminar otras
                ];
    
                $apiInstance->updateContact($email, $updateContact);
                Log::info('Usuario actualizado en Brevo.', ['email' => $email]);
                return response()->json(['message' => 'Usuario actualizado correctamente.'], 200);
                
            } catch (\SendinBlue\Client\ApiException $e) {
                if ($e->getCode() !== 404) {
                    Log::error('Error al verificar contacto en Brevo:', ['error' => $e->getMessage()]);
                    return response()->json(['error' => 'Error al verificar el contacto en Brevo.'], 500);
                }
            }
    
            // Si no existe, lo creamos y lo añadimos a la lista #10
            $createContact = new CreateContact();
            $createContact['email'] = $email;
            $createContact['attributes'] = [
                'NOMBRE' => $name,
                'APELLIDOS' => $surname,
                'COUNTRY' => $country
            ];
            $createContact['listIds'] = [10];
            $createContact['emailBlacklisted'] = false;
            $createContact['smsBlacklisted'] = false;
            $createContact['updateEnabled'] = false;
    
            $apiInstance->createContact($createContact);
            Log::info('Usuario creado en Brevo y añadido a la lista #10.', ['email' => $email]);
    
            return response()->json(['message' => 'Usuario registrado exitosamente.'], 201);
    
        } catch (\Exception $e) {
            Log::error('Error inesperado en Brevo:', ['error' => $e->getMessage()]);
            return response()->json(['error' => 'Ocurrió un error inesperado. Inténtalo más tarde.'], 500);
        }
    }



    public function addContactToBrevoByApp($name, $email, $surname, $country)
    {
        try {
            $apiKey = env('BREVO_API_KEY');
            if (!$apiKey) {
                Log::error('BREVO_API_KEY no se detecta en el archivo .env.');
                return response()->json(['error' => 'BREVO_API_KEY no configurada.'], 500);
            }
    
    
            $config = Configuration::getDefaultConfiguration()->setApiKey('api-key', $apiKey);
            $apiInstance = new ContactsApi(new Client(), $config);
    
            try {
                // Verificar si el usuario ya existe en Brevo
                $existingContact = $apiInstance->getContactInfo($email);
                
                // Si existe, actualizamos los datos y lo añadimos a la lista #10
                $updateContact = [
                    'attributes' => [
                        'NOMBRE' => $name,
                        'APELLIDOS' => $surname,
                        'COUNTRY' => $country
                    ],
                    'listIds' => array_merge($existingContact['listIds'], [29]) // Agregar lista #29 sin eliminar otras
                ];
    
                $apiInstance->updateContact($email, $updateContact);
                Log::info('Usuario actualizado en Brevo.', ['email' => $email]);
                return response()->json(['message' => 'Usuario actualizado correctamente.'], 200);
                
            } catch (\SendinBlue\Client\ApiException $e) {
                if ($e->getCode() !== 404) {
                    Log::error('Error al verificar contacto en Brevo:', ['error' => $e->getMessage()]);
                    return response()->json(['error' => 'Error al verificar el contacto en Brevo.'], 500);
                }
            }
    
            // Si no existe, lo creamos y lo añadimos a la lista #10
            $createContact = new CreateContact();
            $createContact['email'] = $email;
            $createContact['attributes'] = [
                'NOMBRE' => $name,
                'APELLIDOS' => $surname,
                'COUNTRY' => $country
            ];
            $createContact['listIds'] = [29];
            $createContact['emailBlacklisted'] = false;
            $createContact['smsBlacklisted'] = false;
            $createContact['updateEnabled'] = false;
    
            $apiInstance->createContact($createContact);
            Log::info('Usuario creado en Brevo y añadido a la lista #29.', ['email' => $email]);
    
            return response()->json(['message' => 'Usuario registrado exitosamente.'], 201);
    
        } catch (\Exception $e) {
            Log::error('Error inesperado en Brevo:', ['error' => $e->getMessage()]);
            return response()->json(['error' => 'Ocurrió un error inesperado. Inténtalo más tarde.'], 500);
        }
    }






    // public function sendNewsletter($id)
    // {
    //     $newsletter = NewsletterContent::where('id', $id)->first();

    //     $config = Configuration::getDefaultConfiguration()->setApiKey('api-key', env('BREVO_API_KEY'));
    //     $apiInstance = new TransactionalEmailsApi(new Client(), $config);

    //     $users = NewsleterUser::all();

    //     foreach ($users as $user) {
    //         $emailData = [
    //             'sender' => ['name' => 'In Situ 360', 'email' => 'noreply@in-situ360.com'],
    //             'to' => [['email' => $user->email, 'name' => $user->name]],
    //             'subject' => $newsletter->about,
    //             'htmlContent' => $newsletter->body,
    //         ];

    //         try {
    //             $apiInstance->sendTransacEmail($emailData);
    //         } catch (\Exception $e) {
    //             \Log::error('Brevo API error: ' . $e->getMessage());
    //         }
    //     }

    //     return redirect()->back();
    // }
}
