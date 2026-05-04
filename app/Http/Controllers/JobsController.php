<?php

namespace App\Http\Controllers;


use App\Models\User;
use App\Models\Job;
use App\Models\PersonalArchive;
//use App\Models\JobImage;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use TCG\Voyager\Http\Controllers\VoyagerBaseController;
use Illuminate\Support\Facades\Log;

use Illuminate\Support\Facades\Response;

use Illuminate\Support\Facades\File;


use Carbon\Carbon;

use App\Http\Controllers\Controller;



use \Illuminate\Support\Str;
use App\Models\UserLabel;
use App\Models\TypeCategory;
use App\Models\UserTypeCategory;

class JobsController extends Controller
{



    

    public function obtainUserJobList(Request $request){
        Log::info($request);
        Log::info(Auth::id());
        $jobs=[];
        $jobs = Job::query();
        $jobs=$jobs->where('user_id', Auth::id());
            

        $jobsIds=$jobs->whereNotIn('id', $request->jobsIds)->limit(8)->pluck('id');
        $jobs=$jobs->whereNotIn('id', $request->jobsIds)->limit(8)->get();

        
        

        $resultado = array(
            'jobs' => $jobs,
            'jobsIds' => $jobsIds
        );

        return $resultado;
    }

    public function obtainOtherUserJobList(Request $request){
        Log::info($request);
        Log::info(Auth::id());
        $jobs=[];
        $jobs = Job::query();
        $jobs=$jobs->where('user_id', $request->userId);
            

        $jobsIds=$jobs->whereNotIn('id', $request->jobsIds)->limit(8)->pluck('id');
        $jobs=$jobs->whereNotIn('id', $request->jobsIds)->limit(8)->get();

        

        $resultado = array(
            'jobs' => $jobs,
            'jobsIds' => $jobsIds
        );

        return $resultado;
    }


    public function deleteJob(Request $request){
        Log::info($request);
      

        $job=Job::where('id',$request->jobId)->first();

        if (Storage::disk('public')->exists($job->image)) {
            Storage::disk('public')->delete($job->image);
            Log::info('Archivo borrado: ' . $job->image);
        } else {
            Log::warning('El archivo no existe: ' . $job->image);
        }

        $job->delete();

        return 1;
       

    }


    public function obtainPersonalArchiveImage(Request $request)
    {
        Log::info($request);
        $personalArchive = PersonalArchive::where('id', $request->multimediaId)->first();
        if (!$personalArchive) {
            Log::warning('Archivo no encontrado en base de datos.');
            return response()->json(['error' => 'No encontrado'], 404);
        }
        // Decodificamos el campo JSON 'archive'
        $archiveData = json_decode($personalArchive->archive, true);
        if (!empty($archiveData) && isset($archiveData[0]['download_link'])) {
            $path = $archiveData[0]['download_link'];
            

            // Verificar que el archivo esté en la ruta correcta
            $storagePath = str_replace('storage/', '', $path); // Quitar 'storage/' si está presente
            $fullPath = storage_path('app/public/' . $storagePath); // Obtener la ruta completa del archivo

            // Verificar que el archivo exista
            if (file_exists($fullPath)) {
                $fileContent = file_get_contents($fullPath);

                // Obtener el tipo MIME del archivo
                $mimeType = mime_content_type($fullPath);

                // Verificar que sea una imagen (puedes ajustar los tipos MIME según sea necesario)
                $imageMimeTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                if (in_array($mimeType, $imageMimeTypes)) {
                    // Codificar la imagen en base64
                    $base64 = base64_encode($fileContent);

                    // Retornar el string base64 con el tipo de contenido MIME
                    //return $base64;
                    return response()->json(['base64' => $base64]);
                } else {
                    return null; // No es un tipo de imagen soportado
                }
            } 
            else {
                return null; // Archivo no encontrado
            }
        }



    
    }

    public function deletePersonalArchive(Request $request)
    {
        Log::info($request);

        $job = PersonalArchive::where('id', $request->multimediaId)->first();

        if (!$job) {
            Log::warning('Archivo no encontrado en base de datos.');
            return response()->json(['error' => 'No encontrado'], 404);
        }

        // Decodificamos el campo JSON 'archive'
        $archiveData = json_decode($job->archive, true);

        if (!empty($archiveData) && isset($archiveData[0]['download_link'])) {
            $path = $archiveData[0]['download_link'];

            if (Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
                Log::info('Archivo borrado: ' . $path);
            } else {
                Log::warning('El archivo no existe en disco: ' . $path);
            }
        } else {
            Log::warning('Ruta de archivo no encontrada en el campo archive.');
        }

        // Eliminamos el registro de la base de datos
        $job->delete();

        return response()->json(['success' => true], 200);
    }



    public function createJob(Request $request){

        $newJob=null;

        if ($request->get('avatar')) {
            
            Log::info('ENTRO EN AVATAR FUNCTION');

            $img = $request->get('avatar');
            $img = str_replace('data:image/jpeg;base64,', '', $img);
            $img = str_replace(' ', '+', $img);
            $img = base64_decode($img);
            $imageName = date('mdYHis') . uniqid() . '.jpeg';
            Storage::disk('public')->put('userjobs/' . $imageName, $img);
            $path = "userjobs/" . $imageName;

            Log::info($path);
           // $user->avatar=$path;


            $newJob=Job::create([
                'user_id' => Auth::id(),
                'image' => $path,
               
            ]);

            $newJob->save();


            //$request->merge(['avatar' => $path]);

            // compress and optimize uploaded image
            // the compressed image overwrites automatically the original image path

            $fullAvatarPath = Storage::url($path);

            if(file_exists($fullAvatarPath)) {
                $this->compressImage($fullAvatarPath, $fullAvatarPath, config('app.compressed_images_quality'));
            }
        }


        return $newJob;

    }








    private function compressImage($source, $destination, $quality)
    {




        $info = getimagesize($source);
        $image = null;

        if ($info['mime'] == 'image/jpeg') {
            $image = imagecreatefromjpeg($source);
        }
        elseif ($info['mime'] == 'image/gif') {
            $image = imagecreatefromgif($source);
        }
        elseif ($info['mime'] == 'image/png') {
            $image = imagecreatefrompng($source);
        }

        if(!$image) {
            return null;
        }

        imagejpeg($image, $destination, $quality);

        return $destination;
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






    public function obtainPersonalArchives(Request $request){
        Log::info($request->all());
        $multimedias=[];
        $multimedias = PersonalArchive::query();
        //$multimedias=$multimedias->where('available',1);
        $multimedias=$multimedias->where('user_id', Auth::id());
        /*if($request->language_code!='en'){
            $translationsController = new TranslationsController();
            $translation = $translationsController->obtainTranslateFolder($folder, $request->language_code);
            if (!empty($translation)) {
                // Asignar la traducción de nombre si existe
                if (isset($translation['name'])) {
                    $folder->name = $translation['name'];
                }
            }
        }*/
        $multimediasIds=$multimedias->whereNotIn('id', $request->multimediasIds)->orderBy('id', 'desc')->limit(10)->pluck('id');
        $multimedias=$multimedias->whereNotIn('id', $request->multimediasIds)->orderBy('id', 'desc')->limit(10)->get();
        $resultado = array(
            'multimedias' => $multimedias,
            'multimediasIds' => $multimediasIds,
        );
        return $resultado;
    }


    public function obtainPersonalArchivesOtherUser(Request $request){
        Log::info($request->all());
        $multimedias=[];
        $multimedias = PersonalArchive::query();
        //$multimedias=$multimedias->where('available',1);
        $multimedias=$multimedias->where('user_id', $request->userId);
        /*if($request->language_code!='en'){
            $translationsController = new TranslationsController();
            $translation = $translationsController->obtainTranslateFolder($folder, $request->language_code);
            if (!empty($translation)) {
                // Asignar la traducción de nombre si existe
                if (isset($translation['name'])) {
                    $folder->name = $translation['name'];
                }
            }
        }*/
        $multimediasIds=$multimedias->whereNotIn('id', $request->multimediasIds)->orderBy('id', 'desc')->limit(10)->pluck('id');
        $multimedias=$multimedias->whereNotIn('id', $request->multimediasIds)->orderBy('id', 'desc')->limit(10)->get();
        $resultado = array(
            'multimedias' => $multimedias,
            'multimediasIds' => $multimediasIds,
        );
        return $resultado;
    }






    public function getPersonalArchivePDF($courseDayId)
{
    Log::info('el ID pasado: ' . $courseDayId);

    // Busca el archivo en base al ID
    $sesion = PersonalArchive::where('id', $courseDayId)->first();

    // Log de la ruta completa del archivo en la base de datos
    Log::info('ruta: ' . $sesion->archive);

    // Decodifica el JSON de la columna archive
    $dataArray = json_decode($sesion->archive, true);

    $result = [];

    // Recorre cada item en el array decodificado
    foreach ($dataArray as $item) {
        if (isset($item['download_link'])) {
            $downloadLink = $item['download_link'];

            // Reemplaza 'user-post-videos/' con una cadena vacía para obtener la ruta relativa correcta
            $correctedPath = str_replace('user-post-videos/', '', $downloadLink);

            // Agrega la ruta corregida al array
            $result[] = $correctedPath;

            // Log de la ruta corregida
            Log::info('Ruta corregida: ' . $correctedPath);
        }
    }

    // Asegúrate de que hay al menos un archivo en $result
    if (!empty($result)) {
        $filePath = storage_path("app/public/user-post-videos/" . $result[0]);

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
        Log::error('No se encontró ninguna ruta de archivo válida en el archivo JSON.');
        return response()->json(['error' => 'No se encontró el archivo PDF'], 404);
    }
}


}
