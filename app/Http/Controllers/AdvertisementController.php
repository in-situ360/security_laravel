<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use Carbon\Carbon;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use App\Models\FollowedUser;
use App\Models\UserLabel;
use App\Models\TypeCategory;
use App\Models\UserTypeCategory;
use App\Models\Location;
use App\Models\NotificationPermission;
use App\Models\TranslateUserLabel;
use App\Models\UserPronoun;
use App\Models\Advertisement;
use App\Models\AdvertisementTypeCategory;
use App\Http\Controllers\TranslationsController; 

use \Illuminate\Support\Str;

class AdvertisementController extends Controller
{


    public function getAdvertisements(Request $request)
    {
        $advertisements = Advertisement::query();
        $advertisementsIds=$advertisements->whereNotIn('id', $request->advertisementsIds)->limit(8)->pluck('id');
        $advertisements=$advertisements->whereNotIn('id', $request->advertisementsIds)->limit(8)->get();

        $resultado = array(
            'advertisements' => $advertisements,
            'advertisementsIds' => $advertisementsIds
        );
        return $resultado;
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
    public function store2(Request $request)
    {

        Log::info("Store");
        Log::info($request->all());


        if ($request->get('avatar')) {
            
            Log::info('ENTRO EN AVATAR FUNCTION');

            $img = $request->get('avatar');
            $img = str_replace('data:image/jpeg;base64,', '', $img);
            $img = str_replace(' ', '+', $img);
            $img = base64_decode($img);
            $imageName = date('mdYHis') . uniqid() . '.jpeg';
            Storage::disk('public')->put('user-post-videos/' . $imageName, $img);
            $path = "user-post-videos/" . $imageName;

            Log::info($path);
           // $user->avatar=$path;
           // $newJob->save();
            $fullAvatarPath = Storage::url($path);

            if(file_exists($fullAvatarPath)) {
                $this->compressImage($fullAvatarPath, $fullAvatarPath, config('app.compressed_images_quality'));
            }


           /*
           "archive" => json_encode([
                        [
                            "download_link" => $path, // Usar la URL del archivo en lugar del nombre de la ruta
                            "original_name" => $originalName // Usar el nombre original del archivo
                        ]
                    ])
           */
          $originalName = basename($path);
          $response[] = [
            'download_link' => $path,
            'original_name' => $originalName
        ];
       
        return response()->json($response);


        }

        return true;
    }


    public function store(Request $request)
        {
            Log::info("Store request");
            Log::info($request->all());

            $archive = [];

            // 1. Procesar avatar si viene
            if ($request->get('avatar')) {
                Log::info('ENTRO EN AVATAR FUNCTION');

                $img = $request->get('avatar');
                $img = str_replace('data:image/jpeg;base64,', '', $img);
                $img = str_replace('data:image/png;base64,', '', $img);
                $img = str_replace(' ', '+', $img);
                $img = base64_decode($img);

                $imageName = date('mdYHis') . uniqid() . '.jpeg';
                $folder = 'user-post-videos';
                $path = "$folder/$imageName";

                Storage::disk('public')->put($path, $img);
                Log::info($path);

                $fullAvatarPath = storage_path("app/public/" . $path);
                /*if (file_exists($fullAvatarPath)) {
                    $this->compressImage($fullAvatarPath, $fullAvatarPath, config('app.compressed_images_quality'));
                }*/

                $originalName = basename($path);
                $archive[] = [
                    'download_link' => $path,
                    'original_name' => $originalName
                ];
            }

            // 2. Crear el Advertisement
            $advertisement = new Advertisement();
            $advertisement->user_id = Auth::id();
            $advertisement->archive = json_encode($archive);
            $advertisement->price = $request->get('price');
            $advertisement->finished = false;
            $advertisement->paid = false;
            $advertisement->duration = $request->get('days');
            $advertisement->location = $request->get('location');
            $advertisement->lat = $request->get('lat');
            $advertisement->lng = $request->get('lng');
            $advertisement->km = $request->get('kms');
            switch ($request->get('gender')) {
                case 'hombre':
                    $advertisement->gender = 1;
                    break;
                case 'mujer':
                    $advertisement->gender = 2;
                    break;
                case 'otro':
                    $advertisement->gender = 3;
                    break;
                default:
                    $advertisement->gender = null; // o puedes asignar un valor por defecto
            }

            // 3. Guardar edades desde rangeAgeValues
            if ($request->has('rangeAgeValues')) {
                $range = $request->get('rangeAgeValues');
                $advertisement->min_age = $range['lower'] ?? null;
                $advertisement->max_age = $range['upper'] ?? null;
            }

            $advertisement->featured=false;
            if ($request->has('featured')) {
                $advertisement->featured=$request->get('featured');
            }
            
            $advertisement->impressions=$request->get('impressions');
            


            $advertisement->save();

            // 4. Crear registros en advertisement_type_categories
            $categoryIds = $request->get('categoryIds', []);
            foreach ($categoryIds as $categoryId) {
                AdvertisementTypeCategory::create([
                    'advertisement_id' => $advertisement->id,
                    'type_category_id' => $categoryId
                ]);
            }

            return response()->json([
                'message' => 'Anuncio creado correctamente',
                'advertisement' => $advertisement
            ], 201);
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
        Log::info('LLEGO AL DESTROY');
        Log::info($id);
        $advertisement=Advertisement::find($id);
        if(!$advertisement){
            return response()->json(['message' => 'Advertisement ya no existe']);
        }
        
        $advertisement->delete();
        return response()->json(['message' => 'Advertisement borrado']);
        
        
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



}
