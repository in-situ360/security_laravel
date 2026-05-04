<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Log;
use App\Models\TranslateProject;
use App\Models\TranslateFolder;
use App\Models\TranslateFolderArchive;
use App\Models\TranslateLocation;
use App\Models\TranslateLanguaje;
use App\Models\TranslateNotification;
use App\Models\TranslateChatUserRequest;
use App\Models\TranslateUserLabel;
use App\Models\TranslateMensajesChat;
use App\Models\TranslateMensajesPnChat;
use App\Models\TranslateUser;
use App\Models\TranslateMensajesPgChat;
use App\Models\TranslatePgChat;
use App\Models\TranslateQuestion;
use App\Models\FrequentlyQuestion;
use App\Models\TranslateSub;
use App\Models\TranslateRating;
use App\Models\TranslatePolicyText;
use App\Models\TermConditionText;
use App\Models\TranslateTermConditionText;
use App\Models\User;
use App\Models\TranslateWebLink;


class TranslationsController extends Controller
{


    private $apiUrl;
    private $apiKey;


    public function __construct()
    {
        $this->apiUrl = config('services.openai.url');
        $this->apiKey = config('services.openai.key');
    }


    


public function translateText($text,$originLanguage,$targetLanguage)
{
    $client = new Client();

    if (empty($text)) {
        return "";
    }

    try {
        // Preparar la solicitud con el prompt adecuado para la traducción
        $response = $client->post($this->apiUrl, [
            'headers' => [
                'Authorization' => 'Bearer ' . $this->apiKey,
                'Content-Type' => 'application/json',
            ],
            'json' => [
                'model' => 'gpt-4o',//'gpt-3.5-turbo', // Cambiado a gpt-3.5-turbo
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => 'You are a translator that translates text from ' . $originLanguage . ' to ' . $targetLanguage . 
                                     '. If you encounter any word that you do not understand or cannot translate, leave it as it is. ' . 
                                     'Do not provide any explanations or additional messages. ' .
                                     'Only return the translated sentence, which may be fully translated, partially translated, or unchanged if no words can be translated.',
                    ],
                    [
                        'role' => 'user',
                        'content' => $text,
                    ],
                ],
            ],
        ]);

        $body = json_decode($response->getBody(), true);
        
        // Log de la respuesta completa
        Log::info("Respuesta de la API: " . json_encode($body));

        // Verificar si la API devolvió un mensaje de error en la traducción
        if (isset($body['choices'][0]['message']['content'])) {
            $translatedText = $body['choices'][0]['message']['content'];
            // Comprobar si la respuesta contiene un mensaje de "no se puede traducir"
            if (strpos($translatedText, 'no se puede traducir') !== false) {
                Log::warning("La traducción no se pudo realizar, devolviendo texto original: " . $text);
                return $text; // Retornar el texto original
            }
            return $translatedText; // Retornar la traducción si no hay problemas
        } else {
            // Si no se puede acceder a la traducción
            Log::warning("No se obtuvo traducción válida, devolviendo texto original: " . $text);
            return $text; // Retornar el texto original
        }

    } catch (\Exception $e) {
        Log::error("Error al traducir el texto: {$e->getMessage()}");
        return $text; // Retornar el texto original en caso de excepción
    }
}




    //usleep(1000000); // 1 segundo = 1000000 microsegundos



    




    public function createFolderInstant($folder, $sourceLanguage)
    {
        
        $nuevaTraduccion=TranslateFolder::create([
            "name"=>$folder->name,
            "language_code"=>$sourceLanguage,
            "folder_id"=>$folder->id,
        ]);
        $nuevaTraduccion->save();   
        return null;      
    }


    public function createFolder($folder, $sourceLanguage)
    {
        // Idiomas estándar a los que siempre se va a traducir
        $languages = ['es'];
       

        // Si el idioma de origen no está en los idiomas estándar, se agrega a la lista
        /*if (!in_array($sourceLanguage, $languages)) {
            $languages[] = $sourceLanguage;
        }*/

        // Si el idioma de origen no está en los idiomas estándar, se agrega a la lista
        if (!in_array('en', $languages)) {
            $languages[] = 'en';
        }

        $translations = [];

        foreach ($languages as $language) {
            try {
                $translatedName =$folder->name;// $this->translateText($folder->name, $sourceLanguage, $language);
            } catch (\Exception $e) {
                Log::warning("Error al traducir el nombre al idioma {$language}. Usando el original: " . $folder->name);
                $translatedName = $folder->name; // Usar el original si hay error
            }
    
            

            

            // Registrar cada traducción
            Log::info("Traducción al idioma {$language}: Nombre - {$translatedName}");

           
            if($language!='en'){

                $traduccionExistente = TranslateFolder::where('folder_id', $folder->id)->where('language_code', $language)->first();

                if (!$traduccionExistente) {

                    $nuevaTraduccion=TranslateFolder::create([
                        "name"=>$translatedName,
                        "language_code"=>$language,
                        "folder_id"=>$folder->id,
                    ]);
                    $nuevaTraduccion->save();
                }
            }
            else{
                $folder->name=$translatedName;
                $folder->save();
            }

        }

        // Retornar solo las traducciones, incluyendo el idioma original si es necesario
        return $translations;
    }



    public function createProject0($name, $description, $sourceLanguage)
    {
        // Idiomas estándar a los que siempre se va a traducir
        $languages = ['es'/*, 'en'*/];
       

        // Si el idioma de origen no está en los idiomas estándar, se agrega a la lista
        /*if (!in_array($sourceLanguage, $languages)) {
            $languages[] = $sourceLanguage;
        }*/



        if ($sourceLanguage !== 'es' && $sourceLanguage !== 'en') {
            $languages[] = $sourceLanguage;
        }
        
        // Asegurar que 'en' siempre esté al final
        $languages[] = 'en';

        $translations = [];

        foreach ($languages as $language) {

            Log::info($sourceLanguage."---".$language);
            try {
                $translatedName = $this->translateText($name,$sourceLanguage, $language);
            } catch (\Exception $e) {
                Log::warning("Error al traducir el nombre al idioma {$language}. Usando el original: " . $name);
                $translatedName = $name; // Usar el original si hay error
            }
    
            // Intentar traducir la descripción del proyecto
            try {
                $translatedDescription = $this->translateText($description,$sourceLanguage, $language);
            } catch (\Exception $e) {
                Log::warning("Error al traducir la descripción al idioma {$language}. Usando el original: " . $description);
                $translatedDescription = $description; // Usar el original si hay error
            }

            // Agregar la traducción a la lista
            $translations[$language] = [
                'name' => $translatedName,
                'description' => $translatedDescription
            ];

            // Registrar cada traducción
            Log::info("Traducción al idioma {$language}: Nombre - {$translatedName}, Descripción - {$translatedDescription}");
            
            // Usleep para evitar sobrecargar la API
           // usleep(1000000); // 1 segundo
        }

        // Retornar solo las traducciones, incluyendo el idioma original si es necesario
        return $translations;
    }


    public function obtainTranslateProject($project, $sourceLanguage)
    {
        $transProject=TranslateProject::where('project_id',$project->id)->where('language_code',$sourceLanguage)->first();
        $translation = [];

        if($transProject==null){
     
            try {
                $translatedName = $this->translateText($project->name_project,'en', $sourceLanguage);
            } catch (\Exception $e) {
                // Si falla la traducción, usar el texto original
                Log::warning("No se pudo traducir el nombre del proyecto. Usando el nombre original: " . $project->name_project);
                $translatedName = $project->name_project;
            }
    
            try {
                $translatedDescription = $this->translateText($project->description,'en', $sourceLanguage);
            } catch (\Exception $e) {
                // Si falla la traducción, usar el texto original
                Log::warning("No se pudo traducir la descripción del proyecto. Usando la descripción original: " . $project->description);
                $translatedDescription = $project->description;
            }

            // Agregar la traducción a la lista
            $translation = [
                'name' => $translatedName,
                'description' => $translatedDescription
            ];

            // Registrar cada traducción
            Log::info("Traducción al idioma {$sourceLanguage}: Nombre - {$translatedName}, Descripción - {$translatedDescription}");
            
            $nuevaTraduccion=TranslateProject::create([
                "name_project"=>$translatedName,
                "description"=>$translatedDescription,
                "language_code"=>$sourceLanguage,
                "project_id"=>$project->id,


            ]);
            $nuevaTraduccion->save();
        }
        else{
            $translation = [
                'name' => $transProject->name_project,
                'description' => $transProject->description
            ];

        }

        // Retornar solo las traducciones, incluyendo el idioma original si es necesario
        return $translation;
    }





    public function obtainTranslateFolder($folder, $sourceLanguage)
    {
        $transFolder=TranslateFolder::where('folder_id',$folder->id)->where('language_code',$sourceLanguage)->first();
        $translation = [];

        if($transFolder==null){
     
            try {
                $translatedName =$folder->name;// $this->translateText($folder->name,'en', $sourceLanguage);
            } catch (\Exception $e) {
                // Si falla la traducción, usar el texto original
                Log::warning("No se pudo traducir el nombre de la carpeta. Usando el nombre original: " . $folder->name);
                $translatedName = $folder->name;
            }
    
            

            // Agregar la traducción a la lista
            $translation = [
                'name' => $translatedName
            ];

            // Registrar cada traducción
            Log::info("Traducción al idioma {$sourceLanguage}: Nombre - {$translatedName}");
            
            $nuevaTraduccion=TranslateFolder::create([
                "name"=>$translatedName,
                "language_code"=>$sourceLanguage,
                "folder_id"=>$folder->id,


            ]);
            $nuevaTraduccion->save();
        }
        else{
            $translation = [
                'name' => $transFolder->name  
            ];

        }

        // Retornar solo las traducciones, incluyendo el idioma original si es necesario
        return $translation;
    }





    public function obtainTranslateFolderArchive($folderArchive,$nombrepdf, $sourceLanguage)
    {
        $transFolderArchive=TranslateFolderArchive::where('folder_archive_id',$folderArchive->id)->where('language_code',$sourceLanguage)->first();
        $translation = [];

        if($transFolderArchive==null){
     
            try {
                $pdfName = $nombrepdf;
                $pdfName = pathinfo($pdfName, PATHINFO_FILENAME);
                Log::info('NOMBRE PDF A TRADUCIR:');
                Log::info($pdfName);
                $translatedName = $this->translateText($pdfName,'en', $sourceLanguage);
                $translatedName=$translatedName.'.pdf';
            } catch (\Exception $e) {
                // Si falla la traducción, usar el texto original
                Log::warning("No se pudo traducir el nombre del pdf. Usando el nombre original: ");
                $translatedName = $pdfName;
            }
    
            

            // Agregar la traducción a la lista
            $translation = [
                'name' => $translatedName
            ];

            // Registrar cada traducción
            Log::info("Traducción al idioma {$sourceLanguage}: Nombre - {$translatedName}");
            
            $nuevaTraduccion=TranslateFolderArchive::create([
                "name"=>$translatedName,
                "language_code"=>$sourceLanguage,
                "folder_archive_id"=>$folderArchive->id,


            ]);
            $nuevaTraduccion->save();
        }
        else{
            $translation = [
                'name' => $transFolderArchive->name  
            ];

        }

        // Retornar solo las traducciones, incluyendo el idioma original si es necesario
        return $translation;
    }



    public function createFolderArchive($folderArchive,$nombrepdf,$urlpdf, $sourceLanguage)
    {
        // Idiomas estándar a los que siempre se va a traducir
        $languages = ['es'];
       

        // Si el idioma de origen no está en los idiomas estándar, se agrega a la lista
        if (!in_array($sourceLanguage, $languages)) {
            $languages[] = $sourceLanguage;
        }
        if (!in_array('en', $languages)) {
            $languages[] = 'en';
        }

        $translations = [];

        foreach ($languages as $language) {
            try {
                $pdfName = $nombrepdf;
                $pdfName = pathinfo($pdfName, PATHINFO_FILENAME);
                Log::info('NOMBRE PDF A TRADUCIR:'.$language);
                Log::info($pdfName);
                $translatedName = $this->translateText($pdfName,$sourceLanguage, $language);


                // Registrar cada traducción
                Log::info("Traducción al idioma {$language}: Nombre - {$translatedName}");
                if($language!='en'){
                $nuevaTraduccion=TranslateFolderArchive::create([
                    "name"=>$translatedName.'.pdf',
                    "language_code"=>$language,
                    "folder_archive_id"=>$folderArchive->id,


                ]);
                $nuevaTraduccion->save();
                }
                else{
                   
                        $folderArchive->archive= json_encode([
                            [
                                "download_link" => $urlpdf, // Usar la URL del archivo en lugar del nombre de la ruta
                                "original_name" => $translatedName.'.pdf' // Usar el nombre original del archivo
                            ]
                            ]);
                        $folderArchive->save();
                    
                

                }




            } catch (\Exception $e) {
                Log::warning("Error al traducir el nombre al idioma {$language}. Usando el original: " .$pdfName);
              return $folderArchive;
                
            }
    
            

            

            
        }
        return $folderArchive;

        
    }







    //LOCALIZACIONES-------------------------------------------------------------



    public function createLocationInstant($newLoc, $sourceLanguage)
    {
        $nuevaTraduccion=TranslateLocation::create([
            "value"=>$newLoc->value,
            "language_code"=>$sourceLanguage,
            "location_id"=>$newLoc->id,
        ]);
        $nuevaTraduccion->save();        
    }




    public function createLocation($newLoc, $sourceLanguage)
    {
        // Idiomas estándar a los que siempre se va a traducir
        $languages = ['es','de','pt','it'];    
/*
        // Si el idioma de origen no está en los idiomas estándar, se agrega a la lista
        if (!in_array($sourceLanguage, $languages)) {
            $languages[] = $sourceLanguage;
        }*/
        if (!in_array('en', $languages)) {
            $languages[] = 'en';
        }

        $translations = [];

        foreach ($languages as $language) {
            try {
                
                $translatedName = $this->translateText($newLoc->value,$sourceLanguage, $language);


                // Registrar cada traducción
                Log::info("Traducción al idioma {$language}: Nombre - {$translatedName}");
                if($language!='en'){
                $nuevaTraduccion=TranslateLocation::create([
                    "value"=>$translatedName,
                    "language_code"=>$language,
                    "location_id"=>$newLoc->id,


                ]);
                $nuevaTraduccion->save();
                }
                else{
                    $newLoc->value=$translatedName;
                    $newLoc->save();

                }




            } catch (\Exception $e) {
                Log::warning("Error al traducir el nombre al idioma {$language}. Usando el original: ");
              return null;
                
            }
    
            

            

            
        }
        return null;

        
    }

//updateLocation($actual,$request->language_code);
    public function updateLocation($actual,$sourceLanguage){
        
        $localizaciones=TranslateLocation::where('location_id',$actual->id)->where('language_code','!=',$sourceLanguage)->get();
        foreach ($localizaciones as $localizacion) {
           
            $localizacion->value=$this->translateText($actual->value,$sourceLanguage, $localizacion->language_code);
            $localizacion->save();
            
        }
        $actual->value=$this->translateText($actual->value,$sourceLanguage, 'en');
        $actual->save();
       
        
    }


    public function updateLocationInstant($actual,$sourceLanguage){
        $localizacion=TranslateLocation::where('location_id',$actual->id)->where('language_code',$sourceLanguage)->first();
        $localizacion->value=$actual->value;
        $localizacion->save();
    }




    public function obtainTranslateLocation($location, $sourceLanguage)
    {
        $transLocation=TranslateLocation::where('location_id',$location->id)->where('language_code',$sourceLanguage)->first();
        $translation = [];

        if($transLocation==null){
     
            try {
                $translatedName = $this->translateText($location->value,'en', $sourceLanguage);
            } catch (\Exception $e) {
                // Si falla la traducción, usar el texto original
                Log::warning("No se pudo traducir. Usando el valor original: " . $location->value);
                $translatedName = $location->value;
            }
    
            

            // Agregar la traducción a la lista
            $translation = [
                'value' => $translatedName
            ];

            
            
            $nuevaTraduccion=TranslateLocation::create([
                "value"=>$translatedName,
                "language_code"=>$sourceLanguage,
                "location_id"=>$location->id,


            ]);
            $nuevaTraduccion->save();
        }
        else{
            $translation = [
                'value' => $transLocation->value  
            ];

        }

        // Retornar solo las traducciones, incluyendo el idioma original si es necesario
        return $translation;
    }

    public function obtainTranslateWebLink($webLink, $sourceLanguage)
    {
        $transWebLink=TranslateWebLink::where('webLink_id',$webLink->id)->where('language_code',$sourceLanguage)->first();
        $translation = [];

        if($transWebLink==null){
     
            try {
                $translatedName = $this->translateText($webLink->value,'en', $sourceLanguage);
            } catch (\Exception $e) {
                // Si falla la traducción, usar el texto original
                Log::warning("No se pudo traducir. Usando el valor original: " . $webLink->value);
                $translatedName = $webLink->value;
            }
    
            

            // Agregar la traducción a la lista
            $translation = [
                'value' => $translatedName
            ];

            
            
            $nuevaTraduccion=TranslateWebLink::create([
                "value"=>$translatedName,
                "language_code"=>$sourceLanguage,
                "webLink_id"=>$webLink->id,


            ]);
            $nuevaTraduccion->save();
        }
        else{
            $translation = [
                'value' => $transWebLink->value  
            ];

        }

        // Retornar solo las traducciones, incluyendo el idioma original si es necesario
        return $translation;
    }




    public function obtainTranslateLocationToUser($location, $sourceLanguage)
    {
        $transLocation=TranslateLocation::where('location_id',$location->id)->where('language_code',$sourceLanguage)->first();
        $translation = [];
        if($transLocation==null){
           // Log::info("LOCATION SIN TRADUCCION");
        }
        else{
            $translation = [
                'value' => $transLocation->value  
            ];
        }
        // Retornar solo las traducciones, incluyendo el idioma original si es necesario
        return $translation;
    }



    public function obtainTranslatePendingLocation($location, $sourceLanguage)
    {
        $transLocation=TranslateLocation::where('location_id',$location->id)->where('language_code',$sourceLanguage)->first();
        $translation = [];
        if($transLocation==null){
            try {
                $translatedName = $this->translateText($location->value,'en', $sourceLanguage);
            } catch (\Exception $e) {
                // Si falla la traducción, usar el texto original
                Log::warning("No se pudo traducir. Usando el valor original: " . $location->value);
                $translatedName = $location->value;
            }
            // Agregar la traducción a la lista
            $translation = [
                'value' => $translatedName
            ];
            $nuevaTraduccion=TranslateLocation::create([
                "value"=>$translatedName,
                "language_code"=>$sourceLanguage,
                "location_id"=>$location->id,
            ]);
            $nuevaTraduccion->save();
        }
        else{
            $translation = [
                'value' => $transLocation->value  
            ];
        }
        // Retornar solo las traducciones, incluyendo el idioma original si es necesario
        return $translation;
    }




    //LENGUAJES-------------------------------------------------------------



    public function createLanguajeInstant($nuevoLenguaje, $sourceLanguage)
    { 
        $nuevaTraduccion=TranslateLanguaje::create([
            "value"=>$nuevoLenguaje->value,
            "language_code"=>$sourceLanguage,
            "languaje_id"=>$nuevoLenguaje->id,
        ]);
        $nuevaTraduccion->save();        
        
        return null;      
    }
    




    public function createLanguaje($nuevoLenguaje, $sourceLanguage)
    {
        // Idiomas estándar a los que siempre se va a traducir
        $languages = ['es','de','pt','it'];
        // Si el idioma de origen no está en los idiomas estándar, se agrega a la lista
        /*if (!in_array($sourceLanguage, $languages)) {
            $languages[] = $sourceLanguage;
        }*/

        if (!in_array('en', $languages)) {
            $languages[] = 'en';
        }
        $translations = [];

        foreach ($languages as $language) {
            try {
                $translatedName = $this->translateText($nuevoLenguaje->value,$sourceLanguage, $language);
                // Registrar cada traducción
                Log::info("Traducción al idioma {$language}: valor - {$translatedName}");
                if($language!='en'){
                    $nuevaTraduccion=TranslateLanguaje::create([
                        "value"=>$translatedName,
                        "language_code"=>$language,
                        "languaje_id"=>$nuevoLenguaje->id,
                    ]);
                    $nuevaTraduccion->save();
                }
                else{
                    Log::info("Español: ".$translatedName);
                    $nuevoLenguaje->value=$translatedName;
                    $nuevoLenguaje->save();
                    Log::info($nuevoLenguaje);
                    Log::info(">>>>>>>>>>>>>>>>>>>>>>>");
                }
            } catch (\Exception $e) {
                Log::warning("Error al traducir el nombre al idioma {$language}. Usando el original: ");
              return null;                
            }
  
        }
        return null;      
    }


    
    public function obtainTranslateLanguaje($languaje, $sourceLanguage) {
        $transLanguaje=TranslateLanguaje::where('languaje_id',$languaje->id)->where('language_code',$sourceLanguage)->first();
        $translation = [];

        if($transLanguaje==null){
     
            try {
                $translatedName = $this->translateText($languaje->value,'en', $sourceLanguage);
            } catch (\Exception $e) {
                // Si falla la traducción, usar el texto original
                Log::warning("No se pudo traducir. Usando el valor original: " . $languaje->value);
                $translatedName = $languaje->value;
            }
    
            

            // Agregar la traducción a la lista
            $translation = [
                'value' => $translatedName
            ];

            
            
            $nuevaTraduccion=TranslateLanguaje::create([
                "value"=>$translatedName,
                "language_code"=>$sourceLanguage,
                "languaje_id"=>$languaje->id,


            ]);
            $nuevaTraduccion->save();
        }
        else{
            $translation = [
                'value' => $transLanguaje->value  
            ];

        }

        // Retornar solo las traducciones, incluyendo el idioma original si es necesario
        return $translation;
    }




    //NOTIFICATIONS>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>

    public function createNotification($notificacion, $sourceLanguage,$prefijoLenguaje)
    {

        Log::info("entro en createNotification");
        $devolver=$notificacion;

        // Idiomas estándar a los que siempre se va a traducir
        $languages = ['es'];
        // Si el idioma de origen no está en los idiomas estándar, se agrega a la lista
        if (!in_array($sourceLanguage, $languages)) {
            $languages[] = $sourceLanguage;
        }
        if (!in_array($prefijoLenguaje, $languages)) {
            $languages[] = $prefijoLenguaje;
        }
        if (!in_array('en', $languages)) {
            $languages[] = 'en';
        }
        $translations = [];

        foreach ($languages as $language) {
            try {
                $translatedName = $this->translateText($notificacion->title,$sourceLanguage, $language);
                $translatedDesc = $this->translateText($notificacion->description,$sourceLanguage, $language);

                // Registrar cada traducción
                Log::info("Traducción al idioma {$language}: valor - {$translatedName}");
                if($language!='en'){
                    $nuevaTraduccion=TranslateNotification::create([
                        "title"=>$translatedName,
                        "description"=>$translatedDesc,
                        "language_code"=>$language,
                        "notification_id"=>$notificacion->id,
                    ]);
                    $nuevaTraduccion->save();
                    if($language==$prefijoLenguaje){
                        $devolver=$nuevaTraduccion;
                    }
                }
                else{
                    Log::info("Español: ".$translatedName);
                    $notificacion->title=$translatedName;
                    $notificacion->description=$translatedDesc;
                    $notificacion->save();
                    Log::info($notificacion);
                    Log::info(">>>>>>>>>>>>>>>>>>>>>>>");
                    if($language==$prefijoLenguaje){
                        $devolver=$notificacion;
                    }
                }
            } catch (\Exception $e) {
                Log::warning("Error al traducir el nombre al idioma {$language}. Usando el original: ");
              return $devolver;                
            }
  
        }

        Log::info("CUAL DEVUELVO:");
        Log::info($devolver);

        return $devolver;      
    }

    public function obtainTranslateNotification($notification, $sourceLanguage) {
        $transNotification=TranslateNotification::where('notification_id',$notification->id)->where('language_code',$sourceLanguage)->first();
        $translation = [];

        if($transNotification==null){
     
            try {
                $translatedName = $this->translateText($notification->title,'en', $sourceLanguage);
            } catch (\Exception $e) {
                // Si falla la traducción, usar el texto original
                Log::warning("No se pudo traducir. Usando el valor original: " . $notification->title);
                $translatedName = $notification->title;
            }

            try {
                $translatedDescription = $this->translateText($notification->description,'en', $sourceLanguage);
            } catch (\Exception $e) {
                // Si falla la traducción, usar el texto original
                Log::warning("No se pudo traducir. Usando el valor original: " . $notification->description);
                $translatedDescription = $notification->description;
            }
    
            

            // Agregar la traducción a la lista
            $translation = [
                'title' => $translatedName,
                'description' => $translatedDescription
            ];

            
            
            $nuevaTraduccion=TranslateNotification::create([
                "title"=>$translatedName,
                "description"=>$translatedDescription,
                "language_code"=>$sourceLanguage,
                "notification_id"=>$notification->id,


            ]);
            $nuevaTraduccion->save();
        }
        else{
            Log::info("notificacion existente traducida: ".$transNotification);
            $translation = [
                'title' => $transNotification->title,
                'description' => $transNotification->description  
            ];

        }

        // Retornar solo las traducciones, incluyendo el idioma original si es necesario
        return $translation;
    }



    public function obtainTranslatePendingNotifications($notification, $sourceLanguage) {

        Log::info("obtainTranslatePendingNotifications");
        $transNotification=TranslateNotification::where('notification_id',$notification->id)->where('language_code',$sourceLanguage)->first();
        $translation = [];

        if($transNotification==null){
     
            try {
                $translatedName = $this->translateText($notification->title,'en', $sourceLanguage);
            } catch (\Exception $e) {
                // Si falla la traducción, usar el texto original
                Log::warning("No se pudo traducir. Usando el valor original: " . $notification->title);
                $translatedName = $notification->title;
            }

            try {
                $translatedDescription = $this->translateText($notification->description,'en', $sourceLanguage);
            } catch (\Exception $e) {
                // Si falla la traducción, usar el texto original
                Log::warning("No se pudo traducir. Usando el valor original: " . $notification->description);
                $translatedDescription = $notification->description;
            }
    
            

            // Agregar la traducción a la lista
            $translation = [
                'title' => $translatedName,
                'description' => $translatedDescription
            ];

            
            
            $nuevaTraduccion=TranslateNotification::create([
                "title"=>$translatedName,
                "description"=>$translatedDescription,
                "language_code"=>$sourceLanguage,
                "notification_id"=>$notification->id,


            ]);
            $nuevaTraduccion->save();
        }
        else{
            Log::info("notificacion existente traducida: ".$transNotification);
            $translation = [
                'title' => $transNotification->title,
                'description' => $transNotification->description  
            ];

        }

        // Retornar solo las traducciones, incluyendo el idioma original si es necesario
        return $translation;
    }
    




    //solicitudes de chat>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>


    public function obtainTranslateChatUserRequest($chatUserRequest, $sourceLanguage) {

        Log::info("ENTRO EN obtainTranslateChatUserRequest DE CHAT REQUEST");
        $transChatRequest=TranslateChatUserRequest::where('chat_user_request_id',$chatUserRequest->id)->where('language_code',$sourceLanguage)->first();
        $translation = [];

        if($transChatRequest==null){
            Log::info("NO HAY TRADUCCION DE CHAT REQUEST");
     
            try {
                $translatedName = $this->translateText($chatUserRequest->message,'en', $sourceLanguage);
            } catch (\Exception $e) {
                // Si falla la traducción, usar el texto original
                Log::warning("No se pudo traducir. Usando el valor original: " . $chatUserRequest->message);
                $translatedName = $chatUserRequest->message;
            }
    
            

            // Agregar la traducción a la lista
            $translation = [
                'message' => $translatedName
            ];

            
            
            $nuevaTraduccion=TranslateChatUserRequest::create([
                "message"=>$translatedName,
                "language_code"=>$sourceLanguage,
                "chat_user_request_id"=>$chatUserRequest->id,


            ]);
            $nuevaTraduccion->save();

            Log::info("TRADUCCION DE CHAT REQUEST CREADA: ".$nuevaTraduccion);
        }
        else{
            $translation = [
                'message' => $transChatRequest->message  
            ];

        }

        // Retornar solo las traducciones, incluyendo el idioma original si es necesario
        return $translation;
    }






    public function createChatUserRequestInstant($nuevoChatRequest, $sourceLanguage)
    {
        
        $nuevaTraduccion=TranslateChatUserRequest::create([
            "message"=>$nuevoChatRequest->message,
            "language_code"=>$sourceLanguage,
            "chat_user_request_id"=>$nuevoChatRequest->id,
        ]);
        $nuevaTraduccion->save();   
        return null;      
    }



    public function createChatUserRequest($nuevoChatRequest, $sourceLanguage)
    {
        // Idiomas estándar a los que siempre se va a traducir
        $languages = ['es','de','pt','it'];
        // Si el idioma de origen no está en los idiomas estándar, se agrega a la lista
        /*if (!in_array($sourceLanguage, $languages)) {
            $languages[] = $sourceLanguage;
        }*/
        if (!in_array('en', $languages)) {
            $languages[] = 'en';
        }
        $translations = [];

        foreach ($languages as $language) {
            try {
                $translatedName = $this->translateText($nuevoChatRequest->message,$sourceLanguage, $language);
                // Registrar cada traducción
                Log::info("Traducción al idioma {$language}: valor - {$translatedName}");
                if($language!='en'){
                    $nuevaTraduccion=TranslateChatUserRequest::create([
                        "message"=>$translatedName,
                        "language_code"=>$language,
                        "chat_user_request_id"=>$nuevoChatRequest->id,
                    ]);
                    $nuevaTraduccion->save();
                }
                else{
                    Log::info("Español: ".$translatedName);
                    $nuevoChatRequest->message=$translatedName;
                    $nuevoChatRequest->save();
                    Log::info($nuevoChatRequest);
                    Log::info(">>>>>>>>>>>>>>>>>>>>>>>");
                }
            } catch (\Exception $e) {
                Log::warning("Error al traducir el nombre al idioma {$language}. Usando el original: ");
              return null;                
            }
  
        }
        return null;      
    }



    //USERLABEL>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>><<


    public function obtainTranslateUserLabel($userLabel, $sourceLanguage) {


        $transUserLabel=TranslateUserLabel::where('user_label_id',$userLabel->id)->where('language_code',$sourceLanguage)->first();
        $translation = [];

        if($transUserLabel==null){
            Log::info("obtainTranslateUserLabel: NO HAY TRADUCCION");
     
            try {
                $translatedName = $this->translateText($userLabel->value,'en', $sourceLanguage);
            } catch (\Exception $e) {
                // Si falla la traducción, usar el texto original
                Log::warning("No se pudo traducir. Usando el valor original: " . $userLabel->value);
                $translatedName = $userLabel->value;
            }
    
            

            // Agregar la traducción a la lista
            $translation = [
                'value' => $translatedName
            ];

            
            
            $nuevaTraduccion=TranslateUserLabel::create([
                "value"=>$translatedName,
                "language_code"=>$sourceLanguage,
                "user_label_id"=>$userLabel->id,


            ]);
            $nuevaTraduccion->save();

            Log::info("TRADUCCION DE CHAT REQUEST CREADA: ".$nuevaTraduccion);
        }
        else{

            Log::info("obtainTranslateUserLabel:  HAY TRADUCCION");

            $translation = [
                'value' => $transUserLabel->value  
            ];

        }

        // Retornar solo las traducciones, incluyendo el idioma original si es necesario
        return $translation;
    }


    public function obtainTranslateUserLabelToUser($userLabel, $sourceLanguage) {
        $transUserLabel=TranslateUserLabel::where('user_label_id',$userLabel->id)->where('language_code',$sourceLanguage)->first();
        $translation = [];
        if($transUserLabel==null){
           // Log::info("NO TIENE USERLABEL TRADUCCION");       
        }
        else{
            Log::info("obtainTranslateUserLabel:  HAY TRADUCCION");
            $translation = [
                'value' => $transUserLabel->value  
            ];
        }
        // Retornar solo las traducciones, incluyendo el idioma original si es necesario
        return $translation;
    }



    public function obtainTranslatePendingUserLabel($userLabel, $sourceLanguage) {
        $transUserLabel=TranslateUserLabel::where('user_label_id',$userLabel->id)->where('language_code',$sourceLanguage)->first();
        $translation = [];
        if($transUserLabel==null){
            //Log::info("obtainTranslateUserLabel: NO HAY TRADUCCION");
            try {
                $translatedName = $this->translateText($userLabel->value,'en', $sourceLanguage);
            } catch (\Exception $e) {
                // Si falla la traducción, usar el texto original
                Log::warning("No se pudo traducir. Usando el valor original: " . $userLabel->value);
                $translatedName = $userLabel->value;
            }
            // Agregar la traducción a la lista
            $translation = [
                'value' => $translatedName
            ];
            $nuevaTraduccion=TranslateUserLabel::create([
                "value"=>$translatedName,
                "language_code"=>$sourceLanguage,
                "user_label_id"=>$userLabel->id,
            ]);
            $nuevaTraduccion->save();
            //Log::info("TRADUCCION DE CHAT REQUEST CREADA: ".$nuevaTraduccion);
        }
        else{
           // Log::info("obtainTranslateUserLabel:  HAY TRADUCCION");
            $translation = [
                'value' => $transUserLabel->value  
            ];
        }
        // Retornar solo las traducciones, incluyendo el idioma original si es necesario
        return $translation;
    }





    public function createUserLabelInstant($nuevoUserLabel, $sourceLanguage)
    {

        Log::info('createUserLabel');
        Log::info($nuevoUserLabel);
        Log::info($sourceLanguage);
        if($sourceLanguage!='en'){
            $nuevaTraduccion=TranslateUserLabel::create([
                "value"=>$nuevoUserLabel->value,
                "language_code"=>$sourceLanguage,
                "user_label_id"=>$nuevoUserLabel->id,
            ]);
            $nuevaTraduccion->save();
        }
                
            
  
        
        return null;      
    }


    public function createUserLabel($nuevoUserLabel, $sourceLanguage)
    {

        Log::info('createUserLabel');
        Log::info($nuevoUserLabel);
        Log::info($sourceLanguage);

        $languages = ['es','de','pt','it'];
        // Idiomas estándar a los que siempre se va a traducir
        if (!in_array($sourceLanguage, $languages)) {
            $languages[] = $sourceLanguage;
        }
        
        // Idiomas estándar a los que siempre se va a traducir
        /*$languages = [
            'en', // Español
            'es', // Inglés
            'de', // Alemán
            'fr', // Francés
            'zh-CN', // Chino (Simplificado)
            'ja', // Japonés
            'it', // Italiano
            'ca', // Catalán
            'pt', // Portugués
            'ru', // Ruso
            'ko', // Coreano
            'hi', // Hindi
            'ar', // Árabe
            'bn', // Bengalí
            'tr', // Turco
            'nl', // Holandés
            'vi', // Vietnamita
            'id', // Indonesio
            'pl', // Polaco
            'uk', // Ucraniano
            'ro', // Romanés
            'sv', // Sueco
            'no', // Noruego
            'fi', // Finlandés
            'da', // Danés
            'cs', // Checo
            'el', // Griego
            'hu', // Húngaro
            'he', // Hebreo
            'th', // Tailandés
            'sr', // Serbio
            'hr', // Croata
            'sk', // Eslovaco
            'lv', // Letón
            'et', // Estonio
            'zh-TW' // Chino (Tradicional)
        ];
        // Si el idioma de origen  está en los idiomas estándar, se quita de la lista
        if ((($key = array_search($sourceLanguage, $languages)) !== false) && $sourceLanguage!='en') {
            unset($languages[$key]);
        }*/

        if (!in_array('en', $languages)) {
            $languages[] = 'en';
        }

        $translations = [];

        foreach ($languages as $language) {
            try {
                $translatedName = $this->translateText($nuevoUserLabel->value,$sourceLanguage, $language);
                // Registrar cada traducción
                Log::info("Traducción al idioma {$language}: valor - {$translatedName}");
                if($language!='en'){
                    $nuevaTraduccion=TranslateUserLabel::create([
                        "value"=>$translatedName,
                        "language_code"=>$language,
                        "user_label_id"=>$nuevoUserLabel->id,
                    ]);
                    $nuevaTraduccion->save();
                }
                else{
                    Log::info("Inglés: ".$translatedName);
                    $nuevoUserLabel->value=$translatedName;
                    $nuevoUserLabel->save();
                    Log::info($nuevoUserLabel);
                    Log::info(">>>>>>>>>>>>>>>>>>>>>>>");
                }
            } catch (\Exception $e) {
                Log::warning("Error al traducir el nombre al idioma {$language}. Usando el original: ");
              return null;                
            }
  
        }
        return null;      
    }



    public function obtainTranslateChat($mensajeChat, $sourceLanguage) {

        Log::info('ENTRO EN obtainTranslateChat');
        Log::info('ENTRO EN obtainTranslateChat2: '.$sourceLanguage);
        Log::info('ENTRO EN obtainTranslateChat3: '.$mensajeChat);


        $transMensajeChat=TranslateMensajesChat::where('mensaje_chat_id',$mensajeChat->id)->where('language_code',$sourceLanguage)->first();
        $translation = [];

        if($transMensajeChat==null){
            Log::info("NO HAY TRADUCCION");
     
            try {
                $translatedName = $this->translateText($mensajeChat->texto,'en', $sourceLanguage);
            } catch (\Exception $e) {
                // Si falla la traducción, usar el texto original
                Log::warning("No se pudo traducir. Usando el valor original: " . $mensajeChat->texto);
                $translatedName = $mensajeChat->texto;
            }
    
            

            // Agregar la traducción a la lista
            $translation = [
                'texto' => $translatedName
            ];

            
            
            $nuevaTraduccion=TranslateMensajesChat::create([
                "texto"=>$translatedName,
                "language_code"=>$sourceLanguage,
                "mensaje_chat_id"=>$mensajeChat->id,


            ]);
            $nuevaTraduccion->save();

            Log::info("TRADUCCION DE MENSAJE DE CHAT: ".$nuevaTraduccion);
        }
        else{
            $translation = [
                'texto' => $transMensajeChat->texto  
            ];

        }

        // Retornar solo las traducciones, incluyendo el idioma original si es necesario
        return $translation;
    }




    public function createMessage($nuevoMensaje, $sourceLanguage)
    {

        Log::info('createMessage');
        Log::info($nuevoMensaje);
        Log::info($sourceLanguage);

        // Idiomas estándar a los que siempre se va a traducir
        $languages = ['es', 'fr', 'de', 'en'];
        // Si el idioma de origen no está en los idiomas estándar, se agrega a la lista
        if (!in_array($sourceLanguage, $languages)) {
            $languages[] = $sourceLanguage;
        }
        $translations = [];

        foreach ($languages as $language) {
            try {
                $translatedName = $this->translateText($nuevoMensaje->texto,$sourceLanguage, $language);
                // Registrar cada traducción
                Log::info("Traducción al idioma {$language}: valor - {$translatedName}");
                if($language!='en'){
                    $nuevaTraduccion=TranslateMensajesChat::create([
                        "texto"=>$translatedName,
                        "language_code"=>$language,
                        "mensaje_chat_id"=>$nuevoMensaje->id,
                        
                    ]);
                    $nuevaTraduccion->save();
                }
                else{
                    Log::info("Español: ".$translatedName);
                    $nuevoMensaje->texto=$translatedName;
                    $nuevoMensaje->save();
                    Log::info($nuevoMensaje);
                    Log::info(">>>>>>>>>>>>>>>>>>>>>>>");
                }
            } catch (\Exception $e) {
                Log::warning("Error al traducir el nombre al idioma {$language}. Usando el original: ");
              return null;                
            }
  
        }
        return null;      
    }

    public function createPnMessage($nuevoMensaje, $sourceLanguage)
    {

        Log::info('createMessage');
        Log::info($nuevoMensaje);
        Log::info($sourceLanguage);

        // Idiomas estándar a los que siempre se va a traducir
        $languages = ['es', 'fr', 'de', 'en'];
        // Si el idioma de origen no está en los idiomas estándar, se agrega a la lista
        if (!in_array($sourceLanguage, $languages)) {
            $languages[] = $sourceLanguage;
        }
        $translations = [];

        foreach ($languages as $language) {
            try {
                $translatedName = $this->translateText($nuevoMensaje->texto,$sourceLanguage, $language);
                // Registrar cada traducción
                Log::info("Traducción al idioma {$language}: valor - {$translatedName}");
                if($language!='en'){
                    $nuevaTraduccion=TranslateMensajesPnChat::create([
                        "texto"=>$translatedName,
                        "language_code"=>$language,
                        "mensaje_pnchat_id"=>$nuevoMensaje->id,
                        
                    ]);
                    $nuevaTraduccion->save();
                }
                else{
                    Log::info("Español: ".$translatedName);
                    $nuevoMensaje->texto=$translatedName;
                    $nuevoMensaje->save();
                    Log::info($nuevoMensaje);
                    Log::info(">>>>>>>>>>>>>>>>>>>>>>>");
                }
            } catch (\Exception $e) {
                Log::warning("Error al traducir el nombre al idioma {$language}. Usando el original: ");
              return null;                
            }
  
        }
        return null;      
    }



    public function obtainTranslatePnChat($mensajeChat, $sourceLanguage) {



        Log::info("LLEGO A TRANSLATE PN CHAT ");
        Log::info($mensajeChat);
        Log::info($sourceLanguage);
        Log::info(">>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>");
        $transMensajeChat=TranslateMensajesPnChat::where('mensaje_pnchat_id',$mensajeChat->id)->where('language_code',$sourceLanguage)->first();
        $translation = [];

        if($transMensajeChat==null){
            Log::info("NO HAY TRADUCCION");
     
            try {
                $translatedName = $this->translateText($mensajeChat->texto,'en', $sourceLanguage);
            } catch (\Exception $e) {
                // Si falla la traducción, usar el texto original
                Log::warning("No se pudo traducir. Usando el valor original: " . $mensajeChat->texto);
                $translatedName = $mensajeChat->texto;
            }
    
            

            // Agregar la traducción a la lista
            $translation = [
                'texto' => $translatedName
            ];

            
            
            $nuevaTraduccion=TranslateMensajesPnChat::create([
                "texto"=>$translatedName,
                "language_code"=>$sourceLanguage,
                "mensaje_pnchat_id"=>$mensajeChat->id,


            ]);
            $nuevaTraduccion->save();

            Log::info("TRADUCCION DE MENSAJE DE CHAT: ".$nuevaTraduccion);
        }
        else{
            $translation = [
                'texto' => $transMensajeChat->texto  
            ];

        }

        // Retornar solo las traducciones, incluyendo el idioma original si es necesario
        return $translation;
    }


    public function traduccionSimple($texto, $originLanguaje, $sourceLanguage)
    {
        Log::info('traduccionSimple');
        try {
            $translatedName = $this->translateText($texto,$originLanguaje, $sourceLanguage);
            // Registrar cada traducción
            Log::info("Traducción al idioma {$sourceLanguage}: valor - {$translatedName}");              
            return $translatedName;         
        } catch (\Exception $e) {
            Log::warning("Error al traducir el nombre al idioma {$sourceLanguage}. Usando el original: ");
            return $texto;          
        }        
    }




    public function traduccionProffesion($userId, $sourceLanguage)
    {

        $user=User::where('id',$userId)->first();
        $transUser=TranslateUser::where('user_id',$user->id)->where('language_code',$sourceLanguage)->first();
        $translation = [];
        if($transUser==null){
            Log::info("obtainTranslateDescription:NO HAY TRADUCCION");
            $translatedName=null;
            try {
                if($user->description==null || $user->description==''){
                    $translatedName='';
                }
                else{
                    $translatedName = $this->translateText($user->description,'en', $sourceLanguage);
                }
            } catch (\Exception $e) {
                // Si falla la traducción, usar el texto original
                Log::warning("No se pudo traducir. Usando el valor original: ");
                $translatedName = $user->description;
            }

            try {

                $translatedprof=null;
                if($user->proffesion==null || $user->proffesion==''){
                    $translatedprof='';
                }
                else{
                    $translatedprof = $this->translateText($user->proffesion,'en', $sourceLanguage);
                }
            } catch (\Exception $e) {
                // Si falla la traducción, usar el texto original
                Log::warning("No se pudo traducir. Usando el valor original: ");
                $translatedprof = $user->proffesion;
            }
    
            

            // Agregar la traducción a la lista
            $translation = [
                'description' => $translatedName,
                'proffesion' => $translatedprof,
            ];

            
            
            $nuevaTraduccion=TranslateUser::create([
                "description"=>$translatedName,
                "proffesion"=>$translatedprof,
                "language_code"=>$sourceLanguage,
                "user_id"=>$user->id,


            ]);
            $nuevaTraduccion->save();

            Log::info("obtainTranslateDescription:TRADUCCION DE CHAT REQUEST CREADA: ".$nuevaTraduccion);
        }
        else{

            Log::info("obtainTranslateDescription:SI HAY TRADUCCION");


            if($transUser->description==null){
                try {
                    $translatedName = $this->translateText($user->description,'en', $sourceLanguage);
                    $transUser->description=$translatedName;
                } catch (\Exception $e) {
                    // Si falla la traducción, usar el texto original
                    Log::warning("No se pudo traducir. Usando el valor original: ");
                    $transUser->description = $user->description;
                }

                $transUser->save();

            }

            if($transUser->proffesion==null){
                try {
                    $translatedprof = $this->translateText($user->proffesion,'en', $sourceLanguage);
                    $transUser->proffesion=$translatedprof;
                } catch (\Exception $e) {
                    // Si falla la traducción, usar el texto original
                    Log::warning("No se pudo traducir. Usando el valor original: ");
                    $transUser->proffesion = $user->proffesion;
                }

                $transUser->save();

            }


            $translation = [
                'description' => $transUser->description,
                'proffesion' => $transUser->proffesion,  
            ];

        }

        // Retornar solo las traducciones, incluyendo el idioma original si es necesario
        return $translation;
    
    }

    //USER DESCRIPTION>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>

    public function obtainTranslateDescription($user, $sourceLanguage) {

        Log::info("obtainTranslateDescription-------");
        Log::info($user);

        $transUser=TranslateUser::where('user_id',$user->id)->where('language_code',$sourceLanguage)->first();
        $translation = [];

        if($transUser==null){
            Log::info("obtainTranslateDescription:NO HAY TRADUCCION");
            $translatedName=null;
            try {
                if($user->description==null || $user->description==''){
                    $translatedName='';
                }
                else{
                    //Log::info("lo que le paso");
                    //Log::info($user->description);
                    $translatedName = $this->translateText($user->description,'en', $sourceLanguage);
                    //Log::info("lo que le me da");
                    //Log::info($translatedName);
                }
            } catch (\Exception $e) {
                // Si falla la traducción, usar el texto original
                Log::warning("No se pudo traducir. Usando el valor original: ");
                $translatedName = $user->description;
            }

            try {

                $translatedprof=null;
                if($user->proffesion==null || $user->proffesion==''){
                    $translatedprof='';
                }
                else{
                    $translatedprof = $this->translateText($user->proffesion,'en', $sourceLanguage);
                }
            } catch (\Exception $e) {
                // Si falla la traducción, usar el texto original
                Log::warning("No se pudo traducir. Usando el valor original: ");
                $translatedprof = $user->proffesion;
            }
    
            

            // Agregar la traducción a la lista
            $translation = [
                'description' => $translatedName,
                'proffesion' => $translatedprof,
            ];

            
            
            $nuevaTraduccion=TranslateUser::create([
                "description"=>$translatedName,
                "proffesion"=>$translatedprof,
                "language_code"=>$sourceLanguage,
                "user_id"=>$user->id,


            ]);
            $nuevaTraduccion->save();

            Log::info("obtainTranslateDescription:TRADUCCION DE CHAT REQUEST CREADA: ".$nuevaTraduccion);
        }
        else{

            Log::info("obtainTranslateDescription:SI HAY TRADUCCION");


            if($transUser->description==null){
                try {
                    $translatedName = $this->translateText($user->description,'en', $sourceLanguage);
                    $transUser->description=$translatedName;
                } catch (\Exception $e) {
                    // Si falla la traducción, usar el texto original
                    Log::warning("No se pudo traducir. Usando el valor original: ");
                    $transUser->description = $user->description;
                }

                $transUser->save();

            }

            if($transUser->proffesion==null){
                try {
                    $translatedprof = $this->translateText($user->proffesion,'en', $sourceLanguage);
                    $transUser->proffesion=$translatedprof;
                } catch (\Exception $e) {
                    // Si falla la traducción, usar el texto original
                    Log::warning("No se pudo traducir. Usando el valor original: ");
                    $transUser->proffesion = $user->proffesion;
                }

                $transUser->save();

            }


            $translation = [
                'description' => $transUser->description,
                'proffesion' => $transUser->proffesion,  
            ];

        }

        // Retornar solo las traducciones, incluyendo el idioma original si es necesario
        return $translation;
    }





    public function obtainTranslateDescriptionToUser($user, $sourceLanguage) {
        $transUser=TranslateUser::where('user_id',$user->id)->where('language_code',$sourceLanguage)->first();
        $translation = [];

        if($transUser==null){
            $translatedName=null;
            
                if($user->description==null || $user->description==''){
                    $translatedName='';
                }
                else{
                   $translatedName='PENDINGTRANSLATE';
                }
                $translatedprof=null;
                if($user->proffesion==null || $user->proffesion==''){
                    $translatedprof='';
                }
                else{
                    $translatedprof = 'PENDINGTRANSLATE';
                }
            // Agregar la traducción a la lista
            $translation = [
                'description' => $translatedName,
                'proffesion' => $translatedprof,
            ];
        }
        else{
            //Log::info("obtainTranslateDescription:SI HAY TRADUCCION");
            if($transUser->description==null){
                try {
                    $translatedName = $this->translateText($user->description,'en', $sourceLanguage);
                    $transUser->description=$translatedName;
                } catch (\Exception $e) {
                    // Si falla la traducción, usar el texto original
                    Log::warning("No se pudo traducir. Usando el valor original: ");
                    $transUser->description = $user->description;
                }
                $transUser->save();
            }
            if($transUser->proffesion==null){
                try {
                    $translatedprof = $this->translateText($user->proffesion,'en', $sourceLanguage);
                    $transUser->proffesion=$translatedprof;
                } catch (\Exception $e) {
                    // Si falla la traducción, usar el texto original
                    Log::warning("No se pudo traducir. Usando el valor original: ");
                    $transUser->proffesion = $user->proffesion;
                }
                $transUser->save();
            }
            $translation = [
                'description' => $transUser->description,
                'proffesion' => $transUser->proffesion,  
            ];
        }
        // Retornar solo las traducciones, incluyendo el idioma original si es necesario
        return $translation;
    }




    public function obtainTranslatePendingDescription($user, $sourceLanguage) {


        $transUser=TranslateUser::where('user_id',$user->id)->where('language_code',$sourceLanguage)->first();
        $translation = [];

        if($transUser==null){
            //Log::info("obtainTranslateDescription:NO HAY TRADUCCION");
            $translatedName=null;
            try {
                if($user->description==null || $user->description==''){
                    $translatedName='';
                }
                else{
                    //Log::info("lo que le paso");
                    //Log::info($user->description);
                    $translatedName = $this->translateText($user->description,'en', $sourceLanguage);
                    //Log::info("lo que le me da");
                    //Log::info($translatedName);
                }
            } catch (\Exception $e) {
                // Si falla la traducción, usar el texto original
                Log::warning("No se pudo traducir. Usando el valor original: ");
                $translatedName = $user->description;
            }

            try {

                $translatedprof=null;
                if($user->proffesion==null || $user->proffesion==''){
                    $translatedprof='';
                }
                else{
                    $translatedprof = $this->translateText($user->proffesion,'en', $sourceLanguage);
                }
            } catch (\Exception $e) {
                // Si falla la traducción, usar el texto original
                Log::warning("No se pudo traducir. Usando el valor original: ");
                $translatedprof = $user->proffesion;
            }
    
            

            // Agregar la traducción a la lista
            $translation = [
                'description' => $translatedName,
                'proffesion' => $translatedprof,
            ];

            
            
            $nuevaTraduccion=TranslateUser::create([
                "description"=>$translatedName,
                "proffesion"=>$translatedprof,
                "language_code"=>$sourceLanguage,
                "user_id"=>$user->id,


            ]);
            $nuevaTraduccion->save();

        }
        else{



            if($transUser->description==null){
                try {
                    $translatedName = $this->translateText($user->description,'en', $sourceLanguage);
                    $transUser->description=$translatedName;
                } catch (\Exception $e) {
                    // Si falla la traducción, usar el texto original
                    Log::warning("No se pudo traducir. Usando el valor original: ");
                    $transUser->description = $user->description;
                }

                $transUser->save();

            }

            if($transUser->proffesion==null){
                try {
                    $translatedprof = $this->translateText($user->proffesion,'en', $sourceLanguage);
                    $transUser->proffesion=$translatedprof;
                } catch (\Exception $e) {
                    // Si falla la traducción, usar el texto original
                    Log::warning("No se pudo traducir. Usando el valor original: ");
                    $transUser->proffesion = $user->proffesion;
                }

                $transUser->save();

            }


            $translation = [
                'description' => $transUser->description,
                'proffesion' => $transUser->proffesion,  
            ];

        }

        // Retornar solo las traducciones, incluyendo el idioma original si es necesario
        return $translation;
    }





    //pgmensajeschat>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>

    public function obtainTranslatePgChat($mensajeChat, $sourceLanguage) {



        Log::info("LLEGO A TRANSLATE PN CHAT ");
        Log::info($mensajeChat);
        Log::info($sourceLanguage);
        Log::info(">>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>");
        $transMensajeChat=TranslateMensajesPgChat::where('mensaje_pgchat_id',$mensajeChat->id)->where('language_code',$sourceLanguage)->first();
        $translation = [];

        if($transMensajeChat==null){
            Log::info("NO HAY TRADUCCION");
     
            try {
                $translatedName = $this->translateText($mensajeChat->texto,'en', $sourceLanguage);
            } catch (\Exception $e) {
                // Si falla la traducción, usar el texto original
                Log::warning("No se pudo traducir. Usando el valor original: " . $mensajeChat->texto);
                $translatedName = $mensajeChat->texto;
            }
    
            

            // Agregar la traducción a la lista
            $translation = [
                'texto' => $translatedName
            ];

            
            
            $nuevaTraduccion=TranslateMensajesPgChat::create([
                "texto"=>$translatedName,
                "language_code"=>$sourceLanguage,
                "mensaje_pgchat_id"=>$mensajeChat->id,


            ]);
            $nuevaTraduccion->save();

            Log::info("TRADUCCION DE MENSAJE DE CHAT: ".$nuevaTraduccion);
        }
        else{
            $translation = [
                'texto' => $transMensajeChat->texto  
            ];

        }

        // Retornar solo las traducciones, incluyendo el idioma original si es necesario
        return $translation;
    }



    public function createPgMessage($nuevoMensaje, $sourceLanguage)
    {

        Log::info('createMessage');
        Log::info($nuevoMensaje);
        Log::info($sourceLanguage);

        // Idiomas estándar a los que siempre se va a traducir
        $languages = ['es', 'fr', 'de', 'en'];
        // Si el idioma de origen no está en los idiomas estándar, se agrega a la lista
        if (!in_array($sourceLanguage, $languages)) {
            $languages[] = $sourceLanguage;
        }
        $translations = [];

        foreach ($languages as $language) {
            try {
                $translatedName = $this->translateText($nuevoMensaje->texto,$sourceLanguage, $language);
                // Registrar cada traducción
                Log::info("Traducción al idioma {$language}: valor - {$translatedName}");
                if($language!='en'){
                    $nuevaTraduccion=TranslateMensajesPgChat::create([
                        "texto"=>$translatedName,
                        "language_code"=>$language,
                        "mensaje_pgchat_id"=>$nuevoMensaje->id,
                        
                    ]);
                    $nuevaTraduccion->save();
                }
                else{
                    Log::info("Español: ".$translatedName);
                    $nuevoMensaje->texto=$translatedName;
                    $nuevoMensaje->save();
                    Log::info($nuevoMensaje);
                    Log::info(">>>>>>>>>>>>>>>>>>>>>>>");
                }
            } catch (\Exception $e) {
                Log::warning("Error al traducir el nombre al idioma {$language}. Usando el original: ");
              return null;                
            }
  
        }
        return null;      
    }





    //PGCHAT>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>


    public function obtainTranslateNamePgChat($PgChat, $sourceLanguage)
    {
        $transPgChat=TranslatePgChat::where('pg_chat_id',$PgChat->id)->where('language_code',$sourceLanguage)->first();
        $translation = [];

        if($transPgChat==null){
     
            try {
                $translatedName = $this->translateText($PgChat->nombre,'en', $sourceLanguage);
            } catch (\Exception $e) {
                // Si falla la traducción, usar el texto original
                Log::warning("No se pudo traducir el nombre de la carpeta. Usando el nombre original: " . $folder->name);
                $translatedName = $PgChat->nombre;
            }
    
            

            // Agregar la traducción a la lista
            $translation = [
                'nombre' => $translatedName
            ];

            // Registrar cada traducción
            Log::info("Traducción al idioma {$sourceLanguage}: Nombre - {$translatedName}");
            
            $nuevaTraduccion=TranslatePgChat::create([
                "nombre"=>$translatedName,
                "language_code"=>$sourceLanguage,
                "pg_chat_id"=>$PgChat->id,


            ]);
            $nuevaTraduccion->save();
        }
        else{
            $translation = [
                'nombre' => $transPgChat->nombre  
            ];

        }

        // Retornar solo las traducciones, incluyendo el idioma original si es necesario
        return $translation;
    }





    public function createNamePgChat($PgChat, $sourceLanguage)
    {

        Log::info('createNamePgChat');
       

        // Idiomas estándar a los que siempre se va a traducir
        $languages = ['es', 'fr', 'de', 'en'];
        // Si el idioma de origen no está en los idiomas estándar, se agrega a la lista
        if (!in_array($sourceLanguage, $languages)) {
            $languages[] = $sourceLanguage;
        }
        $translations = [];

        foreach ($languages as $language) {
            try {
                $translatedName = $this->translateText($PgChat->nombre,$sourceLanguage, $language);
                // Registrar cada traducción
                Log::info("Traducción al idioma {$language}: valor - {$translatedName}");
                if($language!='en'){
                    $nuevaTraduccion=TranslatePgChat::create([
                        "nombre"=>$translatedName,
                        "language_code"=>$language,
                        "pg_chat_id"=>$PgChat->id,
                        
                    ]);
                    $nuevaTraduccion->save();
                }
                else{
                    Log::info("Español: ".$translatedName);
                    $PgChat->nombre=$translatedName;
                    $PgChat->save();
                    Log::info($PgChat);
                    Log::info(">>>>>>>>>>>>>>>>>>>>>>>");
                }
            } catch (\Exception $e) {
                Log::warning("Error al traducir el nombre al idioma {$language}. Usando el original: ");
              return null;                
            }
  
        }
        return null;      
    }



    public function translateQuestion($frequentlyQuestionId, $question, $answer, $sourceLanguage)
    {
        Log::info('Creando traducciones para la pregunta frecuente');

        // Idiomas estándar a los que se va a traducir
        $languages = ['es', 'fr', 'de'];

        // Si el idioma de origen no está en los idiomas estándar, se agrega a la lista
       /* if (!in_array($sourceLanguage, $languages)) {
            $languages[] = $sourceLanguage;
        }*/

        foreach ($languages as $language) {
            try {
                // Traducir la pregunta y respuesta a cada idioma
                $translatedQuestion = $this->translateText($question, $sourceLanguage, $language);
                $translatedAnswer = $this->translateText($answer, $sourceLanguage, $language);

                Log::info("Traducción al idioma {$language}: pregunta - {$translatedQuestion}, respuesta - {$translatedAnswer}");

               
                    TranslateQuestion::create([
                        "question" => $translatedQuestion,
                        "answer" => $translatedAnswer,
                        "frequently_question_id" => $frequentlyQuestionId,
                        "language_code" => $language,
                    ]);
                

            } catch (\Exception $e) {
                Log::warning("Error al traducir al idioma {$language}. Usando el original.");
            }
        }
    }

    public function translateQuestionUpdated($id,$question,$answer,$sourceLanguage){

        Log::info('translateQuestionUpdated');
        


        $preguntaActual=FrequentlyQuestion::where('id',$id)->first();
        Log::info($question);
        Log::info($preguntaActual->question);
        if($preguntaActual->question!=$question || $preguntaActual->answer!=$answer ){

            $languages = ['es', 'fr', 'de'];
            foreach ($languages as $language) {
                try {
                    $trasn=TranslateQuestion::where('frequently_question_id',$id)->where('language_code',$language)->first();
                    if($trasn!=null){

                    


                        if($preguntaActual->question!=$question){
                            $translatedQuestion = $this->translateText($question, $sourceLanguage, $language);
                            $trasn->question=$translatedQuestion;
                        }

                        if($preguntaActual->answer!=$answer){
                            $translatedAnswer = $this->translateText($answer, $sourceLanguage, $language);
                            $trasn->answer=$translatedAnswer;
                        }

                        $trasn->save();
                    }
                    else{
                        $translatedQuestion = $this->translateText($question, $sourceLanguage, $language);
                        $translatedAnswer = $this->translateText($answer, $sourceLanguage, $language);

                        $newq=TranslateQuestion::create([
                            "question" => $translatedQuestion,
                            "answer" => $translatedAnswer,
                            "frequently_question_id" => $id,
                            "language_code" => $language,
                        ]);
                        $newq->save();

                    }


                } catch (\Exception $e) {
                    Log::warning("Error al traducir al idioma {$language}. Usando el original.");
                    Log::warning($e);
                }
            }
        }
    }



    public function obtainTranslateQuestion($frequentlyQuestion, $sourceLanguage){
        
        Log::info($sourceLanguage);
        Log::info(">>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>");
        $trans=TranslateQuestion::where('frequently_question_id',$frequentlyQuestion->id)->where('language_code',$sourceLanguage)->first();

        $translation = [];

        if($trans==null){

            try {
                // Traducir la pregunta y respuesta a cada idioma
                $translatedQuestion = $this->translateText($frequentlyQuestion->question, 'en', $sourceLanguage);
                $translatedAnswer = $this->translateText($frequentlyQuestion->answer, 'en', $sourceLanguage);

                Log::info("Traducción al idioma {$sourceLanguage}: pregunta - {$translatedQuestion}, respuesta - {$translatedAnswer}");

            
                    TranslateQuestion::create([
                        "question" => $translatedQuestion,
                        "answer" => $translatedAnswer,
                        "frequently_question_id" => $frequentlyQuestion->id,
                        "language_code" => $sourceLanguage,
                    ]);

                    $translation = [
                        'question' => $translatedQuestion,  
                        'answer' => $translatedAnswer, 
                    ];

                    return $translation;

            } catch (\Exception $e) {
                Log::warning("Error al traducir al idioma {$sourceLanguage}. Usando el original.");

                $translation = [
                    'question' => $frequentlyQuestion->question,  
                    'answer' => $frequentlyQuestion->answer, 
                ];

                return $translation;
            }

        }

        $translation = [
            'question' => $trans->question,  
            'answer' => $trans->answer, 
        ];

        return $translation;

    }


    public function obtainTranslateRating($rating, $sourceLanguage){
        
        Log::info($sourceLanguage);
        Log::info(">>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>");
        $trans=TranslateRating::where('rating_id',$rating->id)->where('language_code',$sourceLanguage)->first();

        $translation = [];

        if($trans==null){

            try {
                // Traducir la pregunta y respuesta a cada idioma
                $translatedRating = $this->translateText($rating->comment, 'en', $sourceLanguage);

                Log::info("Traducción al idioma {$sourceLanguage}: rating - {$translatedRating}");

            
                    TranslateRating::create([
                        "comment" => $translatedRating,
                        "rating_id" => $rating->id,
                        "language_code" => $sourceLanguage,
                    ]);

                    


                    $translation = [
                        'comment' => $translatedRating,  
                        
                    ];

                    Log::info("traduccion a enviar:");
                    Log::info($translation);

                    return $translation;

            } catch (\Exception $e) {
                Log::warning($e);
                Log::warning("Error al traducir al idioma {$sourceLanguage}. Usando el original.");

                $translation = [
                    'comment' => $rating->comment,  
                   
                ];

                Log::info("traduccion a enviar:");
                Log::info($translation);

                return $translation;
            }

        }

        $translation = [
            'comment' => $trans->comment,  
            
        ];

        Log::info("traduccion a enviar:");
        Log::info($translation);

        return $translation;

    }










    public function obtainTranslateSub($sub, $sourceLanguage){
        
        Log::info($sourceLanguage);
        Log::info(">>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>");
        $trans=TranslateSub::where('sub_id',$sub->id)->where('language_code',$sourceLanguage)->first();

        $translation = [];

        if($trans==null){

            try {
                // Traducir la pregunta y respuesta a cada idioma
                $translatedName = $this->translateText($sub->name, 'en', $sourceLanguage);
                $translatedtText1 = $this->translateText($sub->text1, 'en', $sourceLanguage);
                $translatedtText2=null;
                $translatedtText3=null;
                $translatedtText4=null;
                $translatedtText5=null;
                $translatedtText6=null;
                $translatedtText7=null;
                if($sub->text2!=null && $sub->text2!=''){
                    $translatedtText2 = $this->translateText($sub->text2, 'en', $sourceLanguage);
                }
                if($sub->text3!=null && $sub->text3!=''){
                    $translatedtText3 = $this->translateText($sub->text3, 'en', $sourceLanguage);
                }
                if($sub->text4!=null && $sub->text4!=''){
                    $translatedtText4 = $this->translateText($sub->text4, 'en', $sourceLanguage);
                }
                if($sub->text5!=null && $sub->text5!=''){
                    $translatedtText5 = $this->translateText($sub->text5, 'en', $sourceLanguage);
                }
                if($sub->text6!=null && $sub->text6!=''){
                    $translatedtText6 = $this->translateText($sub->text6, 'en', $sourceLanguage);
                }
                if($sub->text7!=null && $sub->text7!=''){
                    $translatedtText7 = $this->translateText($sub->text7, 'en', $sourceLanguage);
                }

                //protected $fillable=["language_code","name","sub_id","text1","text2","text3","text4","text5","text6","text7"];



                

                

            
                    TranslateSub::create([
                        "name" => $translatedName,
                        "text1" => $translatedtText1,
                        "text2" => $translatedtText2,
                        "text3" => $translatedtText3,
                        "text4" => $translatedtText4,
                        "text5" => $translatedtText5,
                        "text6" => $translatedtText6,
                        "text7" => $translatedtText7,
                        "sub_id" => $sub->id,
                        "language_code" => $sourceLanguage,
                    ]);

                    $translation = [
                        "name" => $translatedName,
                        "text1" => $translatedtText1,
                        "text2" => $translatedtText2,
                        "text3" => $translatedtText3,
                        "text4" => $translatedtText4,
                        "text5" => $translatedtText5,
                        "text6" => $translatedtText6,
                        "text7" => $translatedtText7,
                    ];

                    return $translation;

            } catch (\Exception $e) {
                Log::warning("Error al traducir al idioma {$sourceLanguage}. Usando el original.");

                $translation = [
                    "name" => $sub->name,
                    "text1" => $sub->text1,
                    "text2" => $sub->text2,
                    "text3" => $sub->text3,
                    "text4" => $sub->text4,
                    "text5" => $sub->text5,
                    "text6" => $sub->text6,
                    "text7" => $sub->text7,
                ];

                return $translation;
            }

        }

        $translation = [
            "name" => $trans->name,
            "text1" => $trans->text1,
            "text2" => $trans->text2,
            "text3" => $trans->text3,
            "text4" => $trans->text4,
            "text5" => $trans->text5,
            "text6" => $trans->text6,
            "text7" => $trans->text7,
        ];

        return $translation;

    }





    public function createUserRatingInstant($nuevoRating, $sourceLanguage)
    {

        /*Log::info('createUserRatingInstant');
        Log::info($nuevoRating);
        Log::info($sourceLanguage);
        Log::info('sourceLanguage:');
        Log::info($sourceLanguage);*/
        
        $nuevaTraduccion=TranslateRating::create([
            "comment"=>$nuevoRating->comment,
            "language_code"=>$sourceLanguage,
            "rating_id"=>$nuevoRating->id,
        ]);
        $nuevaTraduccion->save();

    }



    public function createUserRating($nuevoRating, $sourceLanguage)
    {

        Log::info('CreateUserRating');
        Log::info($nuevoRating);
        Log::info($sourceLanguage);
        $sourceCommentRating=$nuevoRating->comment;
        Log::info('sourceLanguage:');
        Log::info($sourceLanguage);

        // Idiomas estándar a los que siempre se va a traducir

        $languages = ['es','de','pt','it'];
        // Si el idioma de origen no está en los idiomas estándar, se agrega a la lista
        if (!in_array($sourceLanguage, $languages)) {
            $languages[] = $sourceLanguage;
        }

        /*$languages = [
            'en', // Español
            'es', // Inglés
            'de', // Alemán
            'fr', // Francés
            'zh-CN', // Chino (Simplificado)
            'ja', // Japonés
            'it', // Italiano
            'ca', // Catalán
            'pt', // Portugués
            'ru', // Ruso
            'ko', // Coreano
            'hi', // Hindi
            'ar', // Árabe
            'bn', // Bengalí
            'tr', // Turco
            'nl', // Holandés
            'vi', // Vietnamita
            'id', // Indonesio
            'pl', // Polaco
            'uk', // Ucraniano
            'ro', // Romanés
            'sv', // Sueco
            'no', // Noruego
            'fi', // Finlandés
            'da', // Danés
            'cs', // Checo
            'el', // Griego
            'hu', // Húngaro
            'he', // Hebreo
            'th', // Tailandés
            'sr', // Serbio
            'hr', // Croata
            'sk', // Eslovaco
            'lv', // Letón
            'et', // Estonio
            'zh-TW' // Chino (Tradicional)
        ];
        // Si el idioma de origen  está en los idiomas estándar, se quita de la lista
        if ((($key = array_search($sourceLanguage, $languages)) !== false) && $sourceLanguage!='en') {
            unset($languages[$key]);
        }
        */
        if (!in_array('en', $languages)) {
            $languages[] = 'en';
        }

        $translations = [];

        foreach ($languages as $language) {
            try {


                /*Log::info("Antes de coincidencia");
                if($language==$sourceLanguage){
                    Log::info("DENTRO de coincidencia");
                    $nuevaTraduccion=TranslateRating::create([
                        "comment"=>$sourceCommentRating,
                        "language_code"=>$language,
                        "rating_id"=>$nuevoRating->id,
                    ]);
                    $nuevaTraduccion->save();
                    Log::info($nuevaTraduccion);
                    Log::info('--------------');
                    continue;
                }*/


                $translatedComment = $this->translateText($nuevoRating->comment,$sourceLanguage, $language);
                // Registrar cada traducción
                //Log::info("Traducción al idioma {$language}: valor - {$translatedComment}");
                
                if($language!='en'){
                    $nuevaTraduccion=TranslateRating::create([
                        "comment"=>$translatedComment,
                        "language_code"=>$language,
                        "rating_id"=>$nuevoRating->id,
                    ]);
                    $nuevaTraduccion->save();
                }
                else{
                    Log::info("Español: ".$translatedComment);
                    $nuevoRating->comment=$translatedComment;
                    $nuevoRating->save();
                    Log::info($nuevoRating);
                    Log::info(">>>>>>>>>>>>>>>>>>>>>>>");
                }
            } catch (\Exception $e) {
                Log::warning("Error al traducir el nombre al idioma {$language}. Usando el original: ");
              return null;                
            }
  
        }
        return null;      
    }






    public function createProjectInstant($nuevo, $sourceLanguage)
    {
        $nuevaTraduccion=TranslateProject::create([
            "name_project"=>$nuevo->name_project,
            "description"=>$nuevo->description,
            "language_code"=>$sourceLanguage,
            "project_id"=>$nuevo->id,
        ]);
        $nuevaTraduccion->save();

        return $nuevaTraduccion;
    }



    public function createProject($nuevo, $sourceLanguage)
    {
        // Idiomas estándar a los que siempre se va a traducir
        $languages = ['es','de','pt','it'];
        if (!in_array('en', $languages)) {
            $languages[] = 'en';
        }
        $translations = [];
        foreach ($languages as $language) {
            Log::info($sourceLanguage."---".$language);
            try {
               // $translatedName = $this->translateText($nuevo->name_project,$sourceLanguage, $language);
                $translatedDescription = $this->translateText($nuevo->description,$sourceLanguage, $language);

                if($language!='en'){

                    $traduccionExistente = TranslateProject::where('project_id', $nuevo->id)->where('language_code', $language)->first();

                    if (!$traduccionExistente) {
                        $nuevaTraduccion=TranslateProject::create([
                            "name_project"=>$nuevo->name_project,//$translatedName,
                            "description"=>$translatedDescription,
                            "language_code"=>$language,
                            "project_id"=>$nuevo->id,
                            ]);
                            $nuevaTraduccion->save();
                    }
                }
                else{
                    $nuevo->name_project=$translatedName;
                    $nuevo->description=$translatedDescription;
                    $nuevo->save();
                        
                }

            } catch (\Exception $e) {
                Log::warning("Error al traducir el nombre al idioma {$language}. Usando el original: ");
              return null;                
            }
            
        }

        // Retornar solo las traducciones, incluyendo el idioma original si es necesario
        return $translations;
    }


















    public function updateProjectInstant($nuevo, $sourceLanguage)
    {
        $nuevaTraduccion=TranslateProject::where('project_id',$nuevo->id)->where('language_code',$sourceLanguage)->first();

        if(!$nuevaTraduccion){
            $nuevaTraduccion=TranslateProject::create([
                "name_project"=>$nuevo->name_project,
                "description"=>$nuevo->description,
                "language_code"=>$sourceLanguage,
                "project_id"=>$nuevo->id,
            ]);
            $nuevaTraduccion->save();
        }
        else{
            $nuevaTraduccion->name_project=$nuevo->name_project;
            $nuevaTraduccion->description=$nuevo->description;
            $nuevaTraduccion->save();
        }
        return $nuevaTraduccion;
    }






    public function updateProyect($actual,$sourceLanguage){
       // Log::info("translate proyect>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>");
       // Log::info($actual);
       // Log::info(">>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>");
        if($sourceLanguage!='en'){
            $actual->name_project=$actual->name_project;//$this->translateText($actual->name_project,$sourceLanguage, 'en');
            $actual->description=$this->translateText($actual->description,$sourceLanguage, 'en');
            $actual->save();
        }
        $proyectos=TranslateProject::where('project_id',$actual->id)->where('language_code','!=',$sourceLanguage)->get();
        foreach ($proyectos as $proyecto) { 
            $proyecto->name_project=$actual->name_project;//$this->translateText($actual->name_project,$sourceLanguage, $proyecto->language_code);
            $proyecto->description=$this->translateText($actual->description,$sourceLanguage, $proyecto->language_code);
            $proyecto->save();
        }
    }





    //--------------------------------------------------------

    




    public function updateTranslateUser($actual,$sourceLanguage){
        Log::info("translate proyect>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>");
        Log::info($actual);
        Log::info(">>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>");
        //$transUsers=TranslateUser::where('user_id',$actual->id)->get();//language_code
        


         // Idiomas estándar a los que siempre se va a traducir
        /*$languages = [
            'en', // Español
            'es', // Inglés
            'de', // Alemán
            'fr', // Francés
            'zh-CN', // Chino (Simplificado)
            'ja', // Japonés
            'it', // Italiano
            'ca', // Catalán
            'pt', // Portugués
            'ru', // Ruso
            'ko', // Coreano
            'hi', // Hindi
            'ar', // Árabe
            'bn', // Bengalí
            'tr', // Turco
            'nl', // Holandés
            'vi', // Vietnamita
            'id', // Indonesio
            'pl', // Polaco
            'uk', // Ucraniano
            'ro', // Romanés
            'sv', // Sueco
            'no', // Noruego
            'fi', // Finlandés
            'da', // Danés
            'cs', // Checo
            'el', // Griego
            'hu', // Húngaro
            'he', // Hebreo
            'th', // Tailandés
            'sr', // Serbio
            'hr', // Croata
            'sk', // Eslovaco
            'lv', // Letón
            'et', // Estonio
            'zh-TW' // Chino (Tradicional)
            
        ];
        // Si el idioma de origen  está en los idiomas estándar, se quita de la lista
        if ((($key = array_search($sourceLanguage, $languages)) !== false) && $sourceLanguage!='en') {
            unset($languages[$key]);
        }*/

        $languages = TranslateUser::where('user_id', $actual->id)->distinct()->pluck('language_code')->toArray();

        if (!in_array('en', $languages)) {
            $languages[] = 'en';
        }


        $actuProf=$actual->proffesion;
        $actuDesc=$actual->description;

        foreach ($languages as $language) {

            

            if($language=='en'){
                $actual->proffesion=$this->translateText($actual->proffesion,$sourceLanguage, 'en');
                $actual->description=$this->translateText($actual->description,$sourceLanguage, 'en');
                $actual->save();
                
            }
            else{
                $tUser=TranslateUser::where('user_id',$actual->id)->where('language_code',$language)->first();
                if($tUser){
                
                    $tUser->proffesion=$this->translateText($actuProf,$sourceLanguage, $tUser->language_code);
                    $tUser->description=$this->translateText($actuDesc,$sourceLanguage, $tUser->language_code);
                    $tUser->save();
                }
                else{

                    $nuevaTraduccion=TranslateUser::create([
                        "proffesion"=>$this->translateText($actuProf,$sourceLanguage, $language),
                        "description"=>$this->translateText($actuDesc,$sourceLanguage, $language),
                        "language_code"=>$language,
                        "user_id"=>$actual->id,
                    ]);
                    $nuevaTraduccion->save();


                }

            }

            
            
        }
        
        
    }


    public function updateTranslateUserInstant($actual,$sourceLanguage){
        Log::info("translate proyect>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>");
        Log::info($actual);
        Log::info(">>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>");
        $tUser=TranslateUser::where('user_id',$actual->id)->where('language_code',$sourceLanguage)->first();
        if ($tUser) {
            Log::info("ANTES: ".$tUser);
            $tUser->proffesion=/*$this->translateText(*/$actual->proffesion/*,$sourceLanguage, $tUser->language_code)*/;
            $tUser->description=/*$this->translateText(*/$actual->description/*,$sourceLanguage, $tUser->language_code)*/;
            $tUser->save();
            Log::info("DESPUES: ".$tUser);
        }
        else{
            $nuevaTraduccion=TranslateUser::create([
                "proffesion"=>$actual->proffesion,
                "description"=>$actual->description,
                "language_code"=>$sourceLanguage,
                "user_id"=>$actual->id,
            ]);
            $nuevaTraduccion->save();
        }
        
        
    }








    public function translatePolicy($value)
{
    $languages = [
    'es', 'fr', 'de', 'ja', 'ko', 'it', 'pt', 'ru',
    'zh-CN', 'zh-TW', 'ar', 'hi', 'bn', 'nl', 'sv',
    'no', 'fi', 'da', 'pl', 'tr', 'el', 'cs', 'he',
    'hu', 'vi', 'id', 'th', 'ca', 'ro', 'uk', 'sr',
    'hr', 'sk', 'lv', 'et'
];

    // 🔴 Elimina todas las traducciones existentes antes de guardar nuevas
    TranslatePolicyText::whereIn('language_code', $languages)->delete();

    foreach ($languages as $language) {
        try {
            $translatedValue = $this->translateText($value, 'en', $language);

            TranslatePolicyText::create([
                'language_code' => $language,
                'value' => $translatedValue
            ]);

            Log::info("Traducción al idioma {$language} guardada con éxito.");
        } catch (\Exception $e) {
            Log::warning("Error al traducir al idioma {$language}: " . $e->getMessage());
        }
    }

    return true;
}


//TermConditionText
    public function translateTermsAndConditions($value)
    {
        $languages = [
    'es', 'fr', 'de', 'ja', 'ko', 'it', 'pt', 'ru',
    'zh-CN', 'zh-TW', 'ar', 'hi', 'bn', 'nl', 'sv',
    'no', 'fi', 'da', 'pl', 'tr', 'el', 'cs', 'he',
    'hu', 'vi', 'id', 'th', 'ca', 'ro', 'uk', 'sr',
    'hr', 'sk', 'lv', 'et'
];

        // 🔴 Elimina todas las traducciones existentes antes de guardar nuevas
        TranslateTermConditionText::whereIn('language_code', $languages)->delete();

        foreach ($languages as $language) {
            try {
                $translatedValue = $this->translateText($value, 'en', $language);

                TranslateTermConditionText::create([
                    'language_code' => $language,
                    'value' => $translatedValue
                ]);

                Log::info("Traducción al idioma {$language} guardada con éxito.");
            } catch (\Exception $e) {
                Log::warning("Error al traducir al idioma {$language}: " . $e->getMessage());
            }
        }

        return true;
    }






    //cron>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>


    public function checkAndTranslateAllLanguagesForRating($rating)
    {
        $idiomas = [
            'es', 'fr', 'de', 'ja', 'ko', 'it', 'pt', 'ru', 'zh-CN', 'zh-TW',
            'ar', 'hi', 'bn', 'nl', 'sv', 'no', 'fi', 'da', 'pl', 'tr', 'el',
            'cs', 'he', 'hu', 'vi', 'id', 'th', 'ca', 'ro', 'uk', 'sr', 'hr',
            'sk', 'lv', 'et'
        ];

        foreach ($idiomas as $lang) {
            $existing = TranslateRating::where('rating_id', $rating->id)->where('language_code', $lang)->first();
            if (!$existing) {  
                try {
                    $translated = $this->translateText($rating->comment, 'en', $lang);
                    TranslateRating::create([
                        'rating_id' => $rating->id,
                        'language_code' => $lang,
                        'comment' => $translated,
                    ]);
                } catch (\Exception $e) {
                    Log::warning("Error traduciendo rating ID {$rating->id} a {$lang}: " . $e->getMessage());
                }
            }
        }
    }


    public function checkAndTranslateAllLanguagesForUserLabel($userLabel)
    {
        $idiomas = [
            'es', 'fr', 'de', 'ja', 'ko', 'it', 'pt', 'ru', 'zh-CN', 'zh-TW',
            'ar', 'hi', 'bn', 'nl', 'sv', 'no', 'fi', 'da', 'pl', 'tr', 'el',
            'cs', 'he', 'hu', 'vi', 'id', 'th', 'ca', 'ro', 'uk', 'sr', 'hr',
            'sk', 'lv', 'et'
        ];

        foreach ($idiomas as $lang) {
            $exists = TranslateUserLabel::where('user_label_id', $userLabel->id)->where('language_code', $lang)->first();
            if (!$exists) {
                try {
                    $translated = $this->translateText($userLabel->value, 'en', $lang);
                    TranslateUserLabel::create([
                        'user_label_id' => $userLabel->id,
                        'language_code' => $lang,
                        'value' => $translated,
                    ]);

                } catch (\Exception $e) {
                    Log::warning("Fallo traducción UserLabel ID {$userLabel->id} a {$lang}: " . $e->getMessage());
                }
            }
        }
    }



    public function checkAndTranslateAllLanguagesForChatUserRequest($chatUserRequest)
    {
        $idiomas = [
            'es', 'fr', 'de', 'ja', 'ko', 'it', 'pt', 'ru', 'zh-CN', 'zh-TW',
            'ar', 'hi', 'bn', 'nl', 'sv', 'no', 'fi', 'da', 'pl', 'tr', 'el',
            'cs', 'he', 'hu', 'vi', 'id', 'th', 'ca', 'ro', 'uk', 'sr', 'hr',
            'sk', 'lv', 'et'
        ];

        foreach ($idiomas as $lang) {
            $exists = TranslateChatUserRequest::where('chat_user_request_id', $chatUserRequest->id)->where('language_code', $lang)->first();
            if (!$exists) {
                try {
                    $translated = $this->translateText($chatUserRequest->message, 'en', $lang);
                    TranslateChatUserRequest::create([
                        'chat_user_request_id' => $chatUserRequest->id,
                        'language_code' => $lang,
                        'message' => $translated,
                    ]);

                } catch (\Exception $e) {
                    Log::warning("Fallo traducción ChatUserRequest ID {$chatUserRequest->id} a {$lang}: " . $e->getMessage());
                }
            }
        }
    }



    public function checkAndTranslateAllLanguagesForProject($project)
    {
        $idiomas = [
            'es', 'fr', 'de', 'ja', 'ko', 'it', 'pt', 'ru', 'zh-CN', 'zh-TW',
            'ar', 'hi', 'bn', 'nl', 'sv', 'no', 'fi', 'da', 'pl', 'tr', 'el',
            'cs', 'he', 'hu', 'vi', 'id', 'th', 'ca', 'ro', 'uk', 'sr', 'hr',
            'sk', 'lv', 'et'
        ];

        foreach ($idiomas as $lang) {
            $existingTranslation = TranslateProject::where('project_id', $project->id)->where('language_code', $lang)->first();
            if (!$existingTranslation) {
                try {
                    $translatedName = $this->translateText($project->name_project, 'en', $lang);
                } catch (\Exception $e) {
                    Log::warning("Fallo traducción nombre del proyecto a {$lang}: {$e->getMessage()}");
                    $translatedName = $project->name_project;
                }

                try {
                    $translatedDescription = $this->translateText($project->description, 'en', $lang);
                } catch (\Exception $e) {
                    Log::warning("Fallo traducción descripción del proyecto a {$lang}: {$e->getMessage()}");
                    $translatedDescription = $project->description;
                }

                TranslateProject::create([
                    "name_project"   => $translatedName,
                    "description"    => $translatedDescription,
                    "language_code"  => $lang,
                    "project_id"     => $project->id,
                ]);

                
            }
        }
    }


    public function checkAndTranslateAllLanguagesForFolder($folder)
    {
        $idiomas = [
            'es', 'fr', 'de', 'ja', 'ko', 'it', 'pt', 'ru', 'zh-CN', 'zh-TW',
            'ar', 'hi', 'bn', 'nl', 'sv', 'no', 'fi', 'da', 'pl', 'tr', 'el',
            'cs', 'he', 'hu', 'vi', 'id', 'th', 'ca', 'ro', 'uk', 'sr', 'hr',
            'sk', 'lv', 'et'
        ];

        foreach ($idiomas as $lang) {
            $existingTranslation = TranslateFolder::where('folder_id', $folder->id)->where('language_code', $lang)->first();

            if (!$existingTranslation) {
                try {
                    $translatedName = $this->translateText($folder->name, 'en', $lang);
                } catch (\Exception $e) {
                    Log::warning("Fallo al traducir carpeta a {$lang}: {$e->getMessage()}");
                    $translatedName = $folder->name;
                }

                TranslateFolder::create([
                    "name"          => $translatedName,
                    "language_code" => $lang,
                    "folder_id"     => $folder->id,
                ]);

                
            }
        }
    }



    public function checkAndTranslateAllLanguagesForFolderArchive($folderArchive, $nombrepdf)
    {
        $idiomas = [
            'es', 'fr', 'de', 'ja', 'ko', 'it', 'pt', 'ru', 'zh-CN', 'zh-TW',
            'ar', 'hi', 'bn', 'nl', 'sv', 'no', 'fi', 'da', 'pl', 'tr', 'el',
            'cs', 'he', 'hu', 'vi', 'id', 'th', 'ca', 'ro', 'uk', 'sr', 'hr',
            'sk', 'lv', 'et'
        ];

        foreach ($idiomas as $lang) {
            $existingTranslation = TranslateFolderArchive::where('folder_archive_id', $folderArchive->id)->where('language_code', $lang)->first();

            if (!$existingTranslation) {
                
                try {
                    $pdfName = pathinfo($nombrepdf, PATHINFO_FILENAME);
                   
                    $translatedName = $this->translateText($pdfName, 'en', $lang);
                    $translatedName .= '.pdf';
                } catch (\Exception $e) {
                    Log::warning("Fallo al traducir nombre del PDF a {$lang}: {$e->getMessage()}");
                    $translatedName = $nombrepdf;
                }

                TranslateFolderArchive::create([
                    "name" => $translatedName,
                    "language_code" => $lang,
                    "folder_archive_id" => $folderArchive->id,
                ]);

            }
        }
    }





    public function checkAndTranslateAllLanguagesForFrequentlyQuestion($frequentlyQuestion)
    {
        $idiomas = [
            'es', 'fr', 'de', 'ja', 'ko', 'it', 'pt', 'ru', 'zh-CN', 'zh-TW',
            'ar', 'hi', 'bn', 'nl', 'sv', 'no', 'fi', 'da', 'pl', 'tr', 'el',
            'cs', 'he', 'hu', 'vi', 'id', 'th', 'ca', 'ro', 'uk', 'sr', 'hr',
            'sk', 'lv', 'et'
        ];

        foreach ($idiomas as $lang) {
            $existingTranslation = TranslateQuestion::where('frequently_question_id', $frequentlyQuestion->id)->where('language_code', $lang)->first();
            if (!$existingTranslation) {
                try {
                    $translatedQuestion = $this->translateText($frequentlyQuestion->question, 'en', $lang);
                    $translatedAnswer = $this->translateText($frequentlyQuestion->answer, 'en', $lang);

                    TranslateQuestion::create([
                        "question" => $translatedQuestion,
                        "answer" => $translatedAnswer,
                        "frequently_question_id" => $frequentlyQuestion->id,
                        "language_code" => $lang,
                    ]);

                } catch (\Exception $e) {
                    Log::warning("Fallo al traducir FrequentlyQuestion ID {$frequentlyQuestion->id} a {$lang}: " . $e->getMessage());
                }
            }
        }
    }


    public function checkAndTranslateAllLanguagesForNotification($notification)
    {
        $idiomas = [
            'es', 'fr', 'de', 'ja', 'ko', 'it', 'pt', 'ru', 'zh-CN', 'zh-TW',
            'ar', 'hi', 'bn', 'nl', 'sv', 'no', 'fi', 'da', 'pl', 'tr', 'el',
            'cs', 'he', 'hu', 'vi', 'id', 'th', 'ca', 'ro', 'uk', 'sr', 'hr',
            'sk', 'lv', 'et'
        ];

        foreach ($idiomas as $lang) {
            $existingTranslation = TranslateNotification::where('notification_id', $notification->id)->where('language_code', $lang)->first();

            if (!$existingTranslation) {

                try {
                    $translatedTitle = $this->translateText($notification->title, 'en', $lang);
                } catch (\Exception $e) {
                    Log::warning("Fallo al traducir título: {$e->getMessage()}");
                    $translatedTitle = $notification->title;
                }

                try {
                    $translatedDescription = $this->translateText($notification->description, 'en', $lang);
                } catch (\Exception $e) {
                    Log::warning("Fallo al traducir descripción: {$e->getMessage()}");
                    $translatedDescription = $notification->description;
                }

                TranslateNotification::create([
                    'title' => $translatedTitle,
                    'description' => $translatedDescription,
                    'language_code' => $lang,
                    'notification_id' => $notification->id,
                ]);

            }
        }
    }


}
