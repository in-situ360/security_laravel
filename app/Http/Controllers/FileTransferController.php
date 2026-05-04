<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Project;
use App\Models\PersonalArchive;
use App\Models\FolderArchive;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use TCG\Voyager\Http\Controllers\VoyagerBaseController;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Response;


//quiza quitar esto
use TCG\Voyager\Events\BreadDataAdded;
use TCG\Voyager\Events\BreadDataDeleted;
use TCG\Voyager\Events\BreadDataRestored;
use TCG\Voyager\Events\BreadDataUpdated;
use TCG\Voyager\Events\BreadImagesDeleted;

class FileTransferController extends Controller
{
    





    public function multimediaWeb(Request $request){

        Log::info($request);
        $nuevo=null;
        Log::info("multimiediaweb");
        Log::info($request->all());
        Log::info($request->video);
        $resultado=array();


        if($request->borrador_contador==null){

            $project=Project::where('id',$request->project_id)->first();//
            $userCreator=User::where('id',$project->user_creator_id)->first();//

            $nArchives=0;
            if($request->folder_id){ 
                $nArchives=FolderArchive::where('folder_id',$request->folder_id)->count();//
            }
                
        /* Log::info($project);
            Log::info($userCreator);
            Log::info($nArchives);*/
            Log::info('Project:', ['project' => $project]);
            Log::info('User Creator:', ['userCreator' => $userCreator]);
            Log::info('Number of Archives:', ['nArchives' => $nArchives]);
            Log::info(">>>>>>>>>>>");

            if (($userCreator->sub_id == null || ($userCreator->sub_id != 3 && $userCreator->sub_id != 6)) && $nArchives >= 5) {
                if($project->from_project_credits!=1){
                    $resultado = array(
                        'state' => 'NOTALLOWED',
                        'nuevoContenido' => null,
                    );
                    return $resultado;
                }
            }

        }
        else{
            $project=Project::where('id',$request->project_id)->first();//
            $userCreator=User::where('id',$project->user_creator_id)->first();//
            Log::info('Project:', ['project' => $project]);
            Log::info('User Creator:', ['userCreator' => $userCreator]);

            if (($userCreator->sub_id == null || ($userCreator->sub_id != 3 && $userCreator->sub_id != 6)) && $request->borrador_contador >= 5) {
                if($project->from_project_credits!=1){
                    $resultado = array(
                        'state' => 'NOTALLOWED',
                        'nuevoContenido' => null,
                    );
                    return $resultado;
                }
            }

        }

        

        Log::info("CONTINUO>>>>>>>>>>>");


        // SUBIDA VIDEO WEB FUNCIONA CORRECTO

        $video = $request->file;
        $fileObject = $request->file("file");

        Log::info($video);
        Log::info($fileObject);
        if($request->has('video')){
            Log::info('hay un video');

        }
        else{
            Log::info('NO hay un video');
        }



        try {


            //$video = $request->file("video");
            Log::info($request);
            $file = $request->file('multimediaFile');
            Log::info($file);

            $originalName = $file->getClientOriginalName();

            //multimedia-vehicles
            $path = 'user-post-videos/' . date('mdYHis') . uniqid() . '.'.($file->getClientOriginalExtension());
            //Log::info('la puta ruta');
            Log::info($path);
            Log::info('<<<<<<<<<<');
            //Log::info($file->getClientOriginalExtension());

            //$fileName = date('mdYHis') . uniqid() . '.mp4';

            //$pathThumbnail = 'user-post-videos-images/' . $fileName;

            //$path = $videoName;
            //Storage::disk('public')->put($path, base64_decode(file_get_contents($file)));
            Storage::disk('public')->put($path, file_get_contents($file));


            //$videoUrl = 'storage/' . $path;
            //$storageUrl = 'storage/user-post-videos-images';


                
                //Creo el nuevo contenido multimedia 

                
                
                
                    $nuevo = FolderArchive::create([
                        "folder_id" => ($request->folder_id === 'null' || $request->folder_id === null) ? null : $request->folder_id,
                        'project_id' => ($request->project_id === 'null' || $request->project_id === null) ? null : $request->project_id,
                        "archive" => json_encode([
                            [
                                "download_link" => $path, // Usar la URL del archivo en lugar del nombre de la ruta
                                "original_name" => $originalName // Usar el nombre original del archivo
                                ]
                        ])
                    ]);
                
    

                
        
                
                
                $nuevo->save();

                Log::info($nuevo);

                $resultado = array(
                    'state' => 'UPLOADED',//
                    'nuevoContenido' => $nuevo,
                );

               
            

        } catch (Throwable $error) {
            Log::error("Error al subir video");
            Log::error($error);
            return response()->json([
                'message' => 'Vídeo no guardado,'

            ], 500);


        }

        if(strpos($originalName, '.pdf') !== false){
            $translationsController = new TranslationsController();
            $translation = $translationsController->createFolderArchive($nuevo,$originalName,$path, $request->language_code);
            //return $translation;
            $resultado = array(
                'state' => 'UPLOADED',//
                'nuevoContenido' => $translation,
            );

            return $resultado;
        }

        $resultado = array(
            'state' => 'UPLOADED',//
            'nuevoContenido' => $nuevo,
        );
        return $resultado;
        //return $nuevo;
    }









    public function deleteMultimedia($id){
        $media=FolderArchive::where('id',$id)->first();
        if ($media) {



            
            $value = json_decode($media->archive, true);
            $filePath = $value[0]['download_link'];
    
            // Borrar el archivo
            if (Storage::disk('public')->exists($filePath)) {
                Storage::disk('public')->delete($filePath);
                Log::info('Archivo borrado: ' . $filePath);
            } else {
                Log::warning('El archivo no existe: ' . $filePath);
            }



            $media->delete();
            
        }
        return 1;

    }


    public function deleteMultimediaArray(Request $request){
        \Log::info($request);
        
        // Primero obtenemos los archivos para poder eliminar los archivos físicos
        $mediaFiles = FolderArchive::whereIn('id', $request->input('files'))
            ->select('archive')
            ->get();

        // Recolectamos todas las rutas de archivos a eliminar
        $filesToDelete = [];
        foreach ($mediaFiles as $media) {
            $value = json_decode($media->archive, true);
            if (isset($value[0]['download_link'])) {
                $filesToDelete[] = $value[0]['download_link'];
            }
        }

        // Eliminamos los archivos físicos en lote
        if (!empty($filesToDelete)) {
            foreach ($filesToDelete as $filePath) {
                if (Storage::disk('public')->exists($filePath)) {
                    Storage::disk('public')->delete($filePath);
                }
            }
        }

        // Eliminamos los registros de la base de datos en una sola consulta
        $deleted = FolderArchive::whereIn('id', $request->input('files'))->delete();
        
        return response()->json([
            'success' => true,
            'deleted_count' => $deleted
        ]);
    }







    public function multimediaWebEdit(Request $request){

        Log::info($request);
        $nuevo=null;
        Log::info("multimiediaweb");
        Log::info($request->all());
        Log::info($request->video);


       

        // SUBIDA VIDEO WEB FUNCIONA CORRECTO

        $video = $request->file;
        $fileObject = $request->file("file");

        Log::info($video);
        Log::info($fileObject);
        



        try {


            //$video = $request->file("video");
            Log::info($request);
            $file = $request->file('multimediaFile');
            Log::info($file);

            $originalName = $file->getClientOriginalName();

            //multimedia-vehicles
            $path = 'user-post-videos/' . date('mdYHis') . uniqid() . '.jpeg';
            //Log::info('la puta ruta');
            Log::info($path);
            Log::info('<<<<<<<<<<');
            
            Storage::disk('public')->put($path, file_get_contents($file));


            

                
                //Creo el nuevo contenido multimedia para ese vehiculo
                
                $nuevo = FolderArchive::where('id',$request->multimedia_id)->first();

                $value = json_decode($nuevo->archive, true);
                $filePath = $value[0]['download_link'];
        
                // Borrar el archivo
                if (Storage::disk('public')->exists($filePath)) {
                    Storage::disk('public')->delete($filePath);
                    Log::info('Archivo borrado: ' . $filePath);
                } else {
                    Log::warning('El archivo no existe: ' . $filePath);
                }


                //$nuevo = MultimediaVehicle::where('id',$request->multimedia_id)->first();

                $rutaArray = json_decode($nuevo->archive, true);
        
        
                    
                $nuevo->archive= json_encode([
                        [
                            "download_link" => $path, // Usar la URL del archivo en lugar del nombre de la ruta
                            "original_name" => $rutaArray[0]['original_name'] // Usar el nombre original del archivo
                        ]
                    ]);
    

                
        
                
                
                $nuevo->save();

                Log::info($nuevo);

                $resultado = array(
                    'nuevoContenido' => $nuevo,
                );

               // return $nuevo;




                /*return response()->json([
                    'message' => "Subido correctamente",
                    "url" => $url,
                ]);*/
            

        } catch (Throwable $error) {
            Log::error("Error al subir video");
            Log::error($error);
            return response()->json([
                'message' => 'Vídeo no guardado,'

            ], 500);


        }

        return $nuevo;
    }























    public function getMultimediaImageBase64(Request $request)
    {
        Log::info($request);

        Log::info('ªªªªªªª');

        // Decodificar el JSON del campo 'ruta'
        $rutaArray = json_decode($request->input('ruta'), true);
        Log::info($rutaArray);

        // Verificar que el JSON se haya decodificado correctamente y que la ruta exista
       /* if (json_last_error() !== JSON_ERROR_NONE || empty($rutaArray) || !isset($rutaArray[0]['download_link'])) {
            return response()->json(['error' => 'Invalid JSON or missing download_link'], 400);
        }*/

        // Obtener la ruta del archivo

       
        Log::info($rutaArray[0]['download_link']);
        $path =$rutaArray[0]['download_link'];

        $path = str_replace('\\', '/', $rutaArray[0]['download_link']); // Asegurarse de que los separadores de ruta sean correctos

       // $path=url('storage/' . $path);
        //$imagen=file_get_contents('http://192.168.1.43:8000/storage/multimedia-vehicles/February2024/Qldk74qqwOmhybHOoY8m.png');

        //Log::info($imagen);


    $valor=Storage::disk('public')->get($path/*'multimedia-vehicles/04172024124037661fa725986c8.JPG'*/);
        Log::info('>>>>>>>>>>>');
        Log::info($valor);
        $valor2=base64_encode($valor);
        Log::info($valor2);
        Log::info('>>>>>>>>>>>');
        //$imageContent = Storage::get($path);
        //$imageType = Storage::mimeType($valor);
        //$base64 = base64_encode($imageContent);


        

        return response()->json([
            'base64' => 'data:image/jpeg;base64,' . $valor2
        ]);
    }




























    public function multimediaCroppedEdit(Request $request)
{
    Log::info($request);
    $nuevo = null;
    Log::info("multimediaCroppedEdit");
    Log::info($request->all());
    Log::info($request->video);

    // Obtenemos el archivo cargado en el request
    $fileObject = $request->file("multimediaFile");

    // Si el archivo existe, lo procesamos
    if ($fileObject) {
        try {
            // Obtener el nombre original del archivo
            $originalName = $fileObject->getClientOriginalName();
            Log::info("Nombre original del archivo: " . $originalName);

            // Definir la ruta donde se guardará el archivo
            $path = 'user-post-videos/' . date('mdYHis') . uniqid() . '.jpeg';
            Log::info('Ruta generada para guardar el archivo: ' . $path);
            Log::info('<<<<<<<<<<');

            // Guardar el archivo en el sistema de almacenamiento
            Storage::disk('public')->put($path, file_get_contents($fileObject));

            // Obtener el contenido del archivo y convertirlo a base64
            $fileContent = file_get_contents($fileObject);
            $fileBase64 = base64_encode($fileContent);

            // Log para mostrar el base64
            Log::info("Contenido del archivo en Base64: " . substr($fileBase64, 0, 50) . "...");

            // Retornar el base64 como respuesta (opcional)
            return response()->json([
                'status' => 'success',
                'message' => 'Archivo procesado y guardado correctamente',
                'base64' => $fileBase64,
            ]);

        } catch (\Exception $e) {
            Log::error('Error al procesar el archivo: ' . $e->getMessage());

            return response()->json([
                'status' => 'error',
                'message' => 'Error al procesar el archivo',
            ], 500);
        }
    } else {
        return response()->json([
            'status' => 'error',
            'message' => 'Archivo no encontrado en la solicitud',
        ], 400);
    }
}



public function multimediaCroppedEditPD0(Request $request)
{
    Log::info($request);
    $nuevo = null;
    Log::info("multimediaCroppedEditPD");
    Log::info($request->all());

    
    $personalArchive = PersonalArchive::where('id', $request->personalDataId)->first();
   

    // Obtenemos el archivo cargado en el request
    $fileObject = $request->file("multimediaFile");

    // Si el archivo existe, lo procesamos
    if ($fileObject && $personalArchive) {
        try {
            // Obtener el nombre original del archivo
            $originalName = $fileObject->getClientOriginalName();
            Log::info("Nombre original del archivo: " . $originalName);

            // Definir la ruta donde se guardará el archivo
            $path = 'user-post-videos/' . date('mdYHis') . uniqid() . '.jpeg';
            Log::info('Ruta generada para guardar el archivo: ' . $path);
            Log::info('<<<<<<<<<<');

            // Guardar el archivo en el sistema de almacenamiento
            Storage::disk('public')->put($path, file_get_contents($fileObject));

            // Obtener el contenido del archivo y convertirlo a base64
            $fileContent = file_get_contents($fileObject);
            $fileBase64 = base64_encode($fileContent);

            // Log para mostrar el base64
            Log::info("Contenido del archivo en Base64: " . substr($fileBase64, 0, 50) . "...");

            // Retornar el base64 como respuesta (opcional)
            return response()->json([
                'status' => 'success',
                'message' => 'Archivo procesado y guardado correctamente',
                'base64' => $fileBase64,
            ]);

        } catch (\Exception $e) {
            Log::error('Error al procesar el archivo: ' . $e->getMessage());

            return response()->json([
                'status' => 'error',
                'message' => 'Error al procesar el archivo',
            ], 500);
        }
    } else {
        return response()->json([
            'status' => 'error',
            'message' => 'Archivo o personal_archive no encontrado en la solicitud',
        ], 400);
    }
}






public function multimediaCroppedEditPD(Request $request)
{
    Log::info("multimediaCroppedEditPD");
    Log::info($request->all());

    $personalArchive = PersonalArchive::find($request->personalDataId);

    // Verificar que el archivo y el registro existen
    $fileObject = $request->file("multimediaFile");
    if (!$fileObject || !$personalArchive) {
        return response()->json([
            'status' => 'error',
            'message' => 'Archivo o personal_archive no encontrado',
        ], 400);
    }

    try {
        // Nombre original y ruta de almacenamiento
        $originalName = $fileObject->getClientOriginalName();
        $path = 'user-post-videos/' . now()->format('mdYHis') . uniqid() . '.jpeg';
        Log::info("Guardando archivo en: $path");

        // Guardar el archivo
        Storage::disk('public')->put($path, file_get_contents($fileObject));

        // Crear el nuevo JSON para el campo 'archive'
        $newArchive = [
            [
                'download_link' => $path,
                'original_name' => $originalName
            ]
        ];

        // Actualizar el campo archive
        $personalArchive->archive = json_encode($newArchive);
        $personalArchive->save();

        // Crear un Request simulado para pasar el multimediaId
        $imageRequest = new Request(['multimediaId' => $personalArchive->id]);

        //$jobsController = new JobsController();
        // Llamar internamente a obtainPersonalArchiveImage
        //$base64Response = $jobsController->obtainPersonalArchiveImage($imageRequest);
        //$base64Data = json_decode($base64Response->getContent(), true);




        return response()->json([
            'status' => 'success',
            'message' => 'Archivo actualizado correctamente',
            'archive' => $newArchive,
            'pa'=>$personalArchive,
           // 'base64Data'=>$base64Data,
        ]);
    } catch (\Exception $e) {
        Log::error("Error al guardar el archivo: " . $e->getMessage());
        return response()->json([
            'status' => 'error',
            'message' => 'Error al guardar el archivo'
        ], 500);
    }
}





















public function multimediaWebPersonalArchive(Request $request){

        Log::info($request);
        $nuevo=null;
        Log::info("multimediaWebPersonalArchive");
        Log::info($request->all());
        Log::info($request->video);
        $resultado=array();
        Log::info("CONTINUO>>>>>>>>>>>");


        // SUBIDA VIDEO WEB FUNCIONA CORRECTO

        $video = $request->file;
        $fileObject = $request->file("file");

        Log::info($video);
        Log::info($fileObject);
        if($request->has('video')){
            Log::info('hay un video');

        }
        else{
            Log::info('NO hay un video');
        }



        try {


            //$video = $request->file("video");
            Log::info($request);
            $file = $request->file('multimediaFile');
            Log::info($file);

            $originalName = $file->getClientOriginalName();

            //multimedia-vehicles
            $path = 'user-post-videos/' . date('mdYHis') . uniqid() . '.'.($file->getClientOriginalExtension());
            //Log::info('la puta ruta');
            Log::info($path);
            Log::info('<<<<<<<<<<');
            //Log::info($file->getClientOriginalExtension());

            //$fileName = date('mdYHis') . uniqid() . '.mp4';

            //$pathThumbnail = 'user-post-videos-images/' . $fileName;

            //$path = $videoName;
            //Storage::disk('public')->put($path, base64_decode(file_get_contents($file)));
            Storage::disk('public')->put($path, file_get_contents($file));


            //$videoUrl = 'storage/' . $path;
            //$storageUrl = 'storage/user-post-videos-images';


                
                //Creo el nuevo contenido multimedia 

                
                
                $nuevo = PersonalArchive::create([
                    "user_id" => Auth::id(),
                    "archive" => json_encode([
                        [
                            "download_link" => $path, // Usar la URL del archivo en lugar del nombre de la ruta
                            "original_name" => $originalName // Usar el nombre original del archivo
                        ]
                    ])
                ]);
    

                
        
                
                
                $nuevo->save();

                Log::info($nuevo);

                $resultado = array(
                    'state' => 'UPLOADED',//
                    'nuevoContenido' => $nuevo,
                );

               
            

        } catch (Throwable $error) {
            Log::error("Error al subir video");
            Log::error($error);
            return response()->json([
                'message' => 'Vídeo no guardado,'

            ], 500);


        }

        if(strpos($originalName, '.pdf') !== false){
            $translationsController = new TranslationsController();
            //$translation = $translationsController->createPersonalArchive($nuevo,$originalName,$path, $request->language_code);
            
            $resultado = array(
                'state' => 'UPLOADED',//
                'nuevoContenido' => $nuevo,//$translation,
            );

            return $resultado;
        }

        $resultado = array(
            'state' => 'UPLOADED',//
            'nuevoContenido' => $nuevo,
        );
        return $resultado;
        //return $nuevo;
    }









}
