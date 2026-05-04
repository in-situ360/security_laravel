<?php

namespace App\Http\Controllers\Api;

use App\Models\User;
use App\Models\UserBillingData;
use Carbon\Carbon;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use App\Models\FollowedUser;
use App\Models\UserLabel;
use App\Models\TypeCategory;
use App\Models\UserTypeCategory;
use App\Models\Location;
use App\Models\NotificationPermission;
use App\Models\TranslateUserLabel;
use App\Models\UserPronoun;
use App\Models\HomeListUser;
use App\Http\Controllers\TranslationsController; 

use \Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;


use Illuminate\Support\Facades\Mail;//-------------------
//use Illuminate\Support\Facades\Mail\GenericMail;
use App\Mail\GenericMail;
use App\Helpers\MailHelper;

use App\Jobs\TranslateUserLabelJob;
use App\Jobs\TranslateUserUpdateJob;


class UserController extends Controller
{

    public function updateUserBillingData(Request $request){
        Log::info($request->all());

         
        $usuario=UserBillingData::where('user_id',Auth::id())->first();
        if($usuario){
        Log::info('Existe');
            $usuario->email=$request->email;
            $usuario->name=$request->name;
            $usuario->address=$request->address;
            $usuario->entity_identification=$request->entity_identification;
            $usuario->city=$request->city;
            $usuario->province=$request->province;
            $usuario->zip_code=$request->zip_code;
            $usuario->save();
            Log::info($usuario);
        }
        else{
            Log::info('Crear');
            $usuario=UserBillingData::create([
                'user_id' => Auth::id(),
                'email' => $request->email,
                'name' => $request->name,
                'address' => $request->address,
                'entity_identification' => $request->entity_identification,
                'city' => $request->city,
                'province' => $request->province,
                'zip_code' => $request->zip_code,
            ]);
            $usuario->save();
            Log::info($usuario);
        }

        return $usuario;

    }


    public function updateCount(Request $request){

        $usuario=User::where('id',Auth::id())->first();

        


        $usuario->email=$request->email;
        $usuario->name=$request->name;

        if ($request->filled('password')) {
           
                $usuario->password = bcrypt($request->password);
           
        }

        $usuario->save();

        return $usuario;

    }


    public function sendCreateContactEmail(Request $request){


        $usuario=User::where('id',Auth::id())->first();
        $userSub=$usuario->sub_id;

        if($userSub==null){
            return response()->json(['status' => 'WITHOUTSUB']);
        }
        else if($userSub!=2 && $userSub!=3 && $userSub!=5 && $userSub!=6){
            return response()->json(['status' => 'SUBNOVALID']);
        }
        else{

//message:string, language_code:string
        $contenido=$request->message;


       /* if($request->language_code!='en'){
            $translationsController = new TranslationsController();
            $contenido=$translationsController->traduccionSimple($contenido,$request->language_code,'en');
            

        }*/

        $motiveValue='';

        if($request->motive=='soporte'){
            $motiveValue='Soporte';

        }
        else if($request->motive=='atencliente'){
            $motiveValue='Atencion al cliente';

        }
        else{
            $motiveValue='Sin motivo específico';
        }
//info@in-situ360.com
        $mail=Mail::to("info@in-situ360.com")->send(new GenericMail(
            "info@in-situ360.com", $request->name, 'Mensaje de contacto', 'mail.mail_contact_message', ['name' => $request->name,'surname' => $request->surname,'surname2' => $request->surname2,'userMessage' => $contenido,'motiveValue'=>$motiveValue,'email' => $request->email]
        ));

        
        return response()->json(['status' => 'MAILSENDED']);
        }

    }


    public function finishRegistrationUser(Request $request)
    {

        Log::info($request->all());  
        Log::info('>>>>>>>>>>>>>');  
        $user = User::where('id',$request->user_id)->first();
        
       // $user = $request->user();

        if ($request->get('avatar') && !Str::startsWith($request->get('avatar'), 'http')) {
            
            Log::info('ENTRO EN AVATAR FUNCTION');

            $img = $request->get('avatar');
            $img = str_replace('data:image/jpeg;base64,', '', $img);
            $img = str_replace(' ', '+', $img);
            $img = base64_decode($img);
            $imageName = date('mdYHis') . uniqid() . '.jpeg';
            Storage::disk('public')->put('users/' . $imageName, $img);
            $path = "users/" . $imageName;

            Log::info($path);
            $user->avatar=$path;
            //$request->merge(['avatar' => $path]);

            // compress and optimize uploaded image
            // the compressed image overwrites automatically the original image path

            $fullAvatarPath = Storage::url($path);

            if(file_exists($fullAvatarPath)) {
                $this->compressImage($fullAvatarPath, $fullAvatarPath, config('app.compressed_images_quality'));
            }
        }

        

        $user->save();

        //$user->update($request->all());

        $editeduser=User::where('id',$user->id)->first();

        

        if($request->get('gender')){
            $editeduser->gender=$request->get('gender');

            if($request->get('gender')=='4'){
                //AQUI UserPronouns

                // Obtener los pronombres del array `prons` del request
                $prons = $request->get('prons', []);

                // Obtener los pronombres actuales del usuario
                $currentProns = UserPronoun::where('user_id', $user->id)->pluck('value')->toArray();

                // Eliminar pronombres que no están en el nuevo array de pronombres
                $pronsToDelete = array_diff($currentProns, $prons);
                if (!empty($pronsToDelete)) {
                    UserPronoun::where('user_id', $user->id)
                        ->whereIn('value', $pronsToDelete)
                        ->delete();
                }

                // Crear nuevos pronombres que no existen en la base de datos
                $pronsToAdd = array_diff($prons, $currentProns);
                foreach ($pronsToAdd as $pron) {
                    $newUserPronoun = UserPronoun::create([
                        'value' => $pron,
                        'user_id' => $user->id
                    ]);

                    $newUserPronoun->save();
                }


            }
            else{
                UserPronoun::where('user_id', $user->id)->delete();
            }
        }


        $actual=Location::where('user_id', Auth::id())->where('actual',1)->first();

        if($request->actual && trim($request->actual) !== ''){

            if($actual!=null){
                $actual->value=$request->actual;
                $actual->lat = is_numeric($request->lat) ? floatval($request->lat) : null;
                $actual->lng = is_numeric($request->lng) ? floatval($request->lng) : null;
                $actual->save();
               /* $translationsController = new TranslationsController();
                $translations = $translationsController->updateLocation($actual,$request->language_code);*/
            }
            else{

                $actual=Location::create([
                    'user_id' => $user->id,
                    'value' => $request->actual,
                    'lat' => is_numeric($request->lat) ? floatval($request->lat) : null,
                    'lng' => is_numeric($request->lng) ? floatval($request->lng) : null,
                    'actual' => 1, 
                ]);

                $actual->save();

               /* $translationsController = new TranslationsController();
                $translations = $translationsController->createLocation($actual,$request->language_code);*/
                Log::info($actual);



            }

        }

        if($request->get('hide_my_user')){
            $editeduser->hide_my_user=1;
        }
        else{
            $editeduser->hide_my_user=0;

        }

        if($request->get('price')){
            $editeduser->price=$request->get('price');
        }

        if($request->get('proffesion')){
            $editeduser->proffesion=$request->get('proffesion');
        }
        else{

            $editeduser->proffesion="";
        }


        
        if($request->get('description')){
            $editeduser->description=$request->get('description');
        }
        else{

            $editeduser->description="";
        }

        

        if($request->get('birthdate')){
            $editeduser->birthdate=$request->get('birthdate');
        }
        else{

            $editeduser->birthdate=null;
        }

        





        
        




            // Obtener las etiquetas del array `tags` del request
                $tags = $request->get('tags', []);

                // Obtener las etiquetas actuales del usuario
                $currentLabels = UserLabel::where('user_id', $user->id)->pluck('value')->toArray();

                // Eliminar etiquetas que no están en el nuevo array de etiquetas
                $labelsToDelete = array_diff($currentLabels, $tags);
                if (!empty($labelsToDelete)) {
                    UserLabel::where('user_id', $user->id)
                        ->whereIn('value', $labelsToDelete)
                        ->delete();
                }

                // Crear nuevas etiquetas que no existen en la base de datos
                $labelsToAdd = array_diff($tags, $currentLabels);
                foreach ($labelsToAdd as $label) {
                    $newUserLabel=UserLabel::create([
                        'value' => $label,
                        'user_id' => $user->id
                    ]);

                    $newUserLabel->save();

                    //traducir 
                    $translationsController = new TranslationsController();
                    $translations = $translationsController->createUserLabelInstant($newUserLabel,$request->language_code);
                    //$translations = $translationsController->createUserLabel($newUserLabel,$request->language_code);
                    TranslateUserLabelJob::dispatch($newUserLabel, $request->language_code)->onQueue('translations');
                    
                }

                //return response()->json(['message' => 'User labels updated successfully.']);


            // Obtener los IDs de las categorías del array `categoryIds` del request
        $categoryIds = $request->get('categoryIds', []);

        // Obtener las asociaciones actuales del usuario
        $currentCategoryIds = UserTypeCategory::where('user_id', $user->id)
            ->pluck('type_category_id')
            ->toArray();

        // Eliminar asociaciones que no están en el nuevo array de IDs
        $idsToDelete = array_diff($currentCategoryIds, $categoryIds);
        if (!empty($idsToDelete)) {
            UserTypeCategory::where('user_id', $user->id)
                ->whereIn('type_category_id', $idsToDelete)
                ->delete();
        }

        // Crear nuevas asociaciones que no existen en la base de datos
        $idsToAdd = array_diff($categoryIds, $currentCategoryIds);
        foreach ($idsToAdd as $id) {
            // Verifica si el ID de la categoría es válido
            if (TypeCategory::where('id', $id)->exists()) {
                UserTypeCategory::create([
                    'type_category_id' => $id,
                    'user_id' => $user->id
                ]);
            }
        }
        

        $editeduser->save();

        Log::info("entro traducir usuario");
        $translationsController = new TranslationsController();
        //$translationsController->updateTranslateUser($editeduser,$request->language_code);
        $translationsController->updateTranslateUserInstant($editeduser,$request->language_code);

        TranslateUserUpdateJob::dispatch($editeduser, $request->language_code)->onQueue('translations');


        return $editeduser;
    }

    public function updateUser(Request $request)
    {

        Log::info($request->all());  
        Log::info('>>>>>>>>>>>>>');  
        $user = $request->user();
        
       // $user = $request->user();

        if ($request->get('avatar') && !Str::startsWith($request->get('avatar'), 'http')) {
            
            Log::info('ENTRO EN AVATAR FUNCTION');

            $img = $request->get('avatar');
            $img = str_replace('data:image/jpeg;base64,', '', $img);
            $img = str_replace(' ', '+', $img);
            $img = base64_decode($img);
            $imageName = date('mdYHis') . uniqid() . '.jpeg';
            Storage::disk('public')->put('users/' . $imageName, $img);
            $path = "users/" . $imageName;

            Log::info($path);
            $user->avatar=$path;
            //$request->merge(['avatar' => $path]);

            // compress and optimize uploaded image
            // the compressed image overwrites automatically the original image path

            $fullAvatarPath = Storage::url($path);

            if(file_exists($fullAvatarPath)) {
                $this->compressImage($fullAvatarPath, $fullAvatarPath, config('app.compressed_images_quality'));
            }
        }

        if ($request->get('password')) {
            $request->merge([
                'password' => bcrypt($request->get('password'))
            ]);
        }

        $user->save();

        //$user->update($request->all());

        $editeduser=User::where('id',$user->id)->first();

        if($request->get('name')){
            $editeduser->name=$request->get('name');
        }
        if($request->get('surname1')){
            $editeduser->surname1=$request->get('surname1');
        }
        if($request->get('surname2')){
            $editeduser->surname2=$request->get('surname2');
        }

        if($request->get('representativeName')){
            $editeduser->representativeName=$request->get('representativeName');
        }

        if($request->get('gender')){
            $editeduser->gender=$request->get('gender');

            if($request->get('gender')=='4'){
                //AQUI UserPronouns

                // Obtener los pronombres del array `prons` del request
                $prons = $request->get('prons', []);

                // Obtener los pronombres actuales del usuario
                $currentProns = UserPronoun::where('user_id', $user->id)->pluck('value')->toArray();

                // Eliminar pronombres que no están en el nuevo array de pronombres
                $pronsToDelete = array_diff($currentProns, $prons);
                if (!empty($pronsToDelete)) {
                    UserPronoun::where('user_id', $user->id)
                        ->whereIn('value', $pronsToDelete)
                        ->delete();
                }

                // Crear nuevos pronombres que no existen en la base de datos
                $pronsToAdd = array_diff($prons, $currentProns);
                foreach ($pronsToAdd as $pron) {
                    $newUserPronoun = UserPronoun::create([
                        'value' => $pron,
                        'user_id' => $user->id
                    ]);

                    $newUserPronoun->save();
                }


            }
            else{
                UserPronoun::where('user_id', $user->id)->delete();
            }
        }


        $actual=Location::where('user_id', Auth::id())->where('actual',1)->first();

        if($request->actual && trim($request->actual) !== ''){

            if($actual!=null){
                $actual->value=$request->actual;
                $actual->lat = is_numeric($request->lat) ? floatval($request->lat) : null;
                $actual->lng = is_numeric($request->lng) ? floatval($request->lng) : null;
                $actual->save();
               /* $translationsController = new TranslationsController();
                $translations = $translationsController->updateLocation($actual,$request->language_code);*/
            }
            else{

                $actual=Location::create([
                    'user_id' => Auth::id(),
                    'value' => $request->actual,
                    'lat' => is_numeric($request->lat) ? floatval($request->lat) : null,
                    'lng' => is_numeric($request->lng) ? floatval($request->lng) : null,
                    'actual' => 1, 
                ]);

                $actual->save();

               /* $translationsController = new TranslationsController();
                $translations = $translationsController->createLocation($actual,$request->language_code);*/
                Log::info($actual);



            }

        }

        if($request->get('hide_my_user')){
            $editeduser->hide_my_user=1;
        }
        else{
            $editeduser->hide_my_user=0;

        }

        if($request->get('price')){
            $editeduser->price=$request->get('price');
        }

        if($request->get('proffesion')){
            $editeduser->proffesion=$request->get('proffesion');
        }
        else{

            $editeduser->proffesion="";
        }


        
        if($request->get('description')){
            $editeduser->description=$request->get('description');
        }
        else{

            $editeduser->description="";
        }

        

        if($request->get('birthdate')){
            $editeduser->birthdate=$request->get('birthdate');
        }
        else{

            $editeduser->birthdate=null;
        }

        





        
        




            // Obtener las etiquetas del array `tags` del request
                $tags = $request->get('tags', []);

                // Obtener las etiquetas actuales del usuario
                $currentLabels = UserLabel::where('user_id', $user->id)->pluck('value')->toArray();

                // Eliminar etiquetas que no están en el nuevo array de etiquetas
                $labelsToDelete = array_diff($currentLabels, $tags);
                if (!empty($labelsToDelete)) {
                    UserLabel::where('user_id', $user->id)
                        ->whereIn('value', $labelsToDelete)
                        ->delete();
                }

                // Crear nuevas etiquetas que no existen en la base de datos
                $labelsToAdd = array_diff($tags, $currentLabels);
                foreach ($labelsToAdd as $label) {
                    $newUserLabel=UserLabel::create([
                        'value' => $label,
                        'user_id' => $user->id
                    ]);

                    $newUserLabel->save();

                    //traducir 
                    $translationsController = new TranslationsController();
                    $translations = $translationsController->createUserLabelInstant($newUserLabel,$request->language_code);
                    //$translations = $translationsController->createUserLabel($newUserLabel,$request->language_code);
                    TranslateUserLabelJob::dispatch($newUserLabel, $request->language_code)->onQueue('translations');
                    
                }

                //return response()->json(['message' => 'User labels updated successfully.']);


            // Obtener los IDs de las categorías del array `categoryIds` del request
        $categoryIds = $request->get('categoryIds', []);

        // Obtener las asociaciones actuales del usuario
        $currentCategoryIds = UserTypeCategory::where('user_id', $user->id)
            ->pluck('type_category_id')
            ->toArray();

        // Eliminar asociaciones que no están en el nuevo array de IDs
        $idsToDelete = array_diff($currentCategoryIds, $categoryIds);
        if (!empty($idsToDelete)) {
            UserTypeCategory::where('user_id', $user->id)
                ->whereIn('type_category_id', $idsToDelete)
                ->delete();
        }

        // Crear nuevas asociaciones que no existen en la base de datos
        $idsToAdd = array_diff($categoryIds, $currentCategoryIds);
        foreach ($idsToAdd as $id) {
            // Verifica si el ID de la categoría es válido
            if (TypeCategory::where('id', $id)->exists()) {
                UserTypeCategory::create([
                    'type_category_id' => $id,
                    'user_id' => $user->id
                ]);
            }
        }
        

        $editeduser->save();

        Log::info("entro traducir usuario");
        $translationsController = new TranslationsController();
        //$translationsController->updateTranslateUser($editeduser,$request->language_code);
        $translationsController->updateTranslateUserInstant($editeduser,$request->language_code);

        TranslateUserUpdateJob::dispatch($editeduser, $request->language_code)->onQueue('translations');


        return $editeduser;
    }


    public function RegistroLoginFacebook(Request $request)
    {
        $email = User::where('email', $request->email)->first();
        if ($email) {
            return $this->loginFacebook($request);

        } else {
            return $this->signupFacebook($request);
        }
    }

    public function signupFacebook(Request $request)
    {
        $request->validate([
            'name' => 'required|string',
            'email' => 'required|string|email|unique:users'
        ]);
        $user = new User([
            'name' => $request->name,
            'email' => $request->email,
            'password' => bcrypt(''),
        ]);
        $user->save();
        return $this->loginFacebook($request);
    }

    public function loginFacebook(Request $request)
    {
        $request->validate([
            'email' => 'required|string|email',
        ]);

        $user = User::where('email', $request->email)->first();
        if (!$user) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        if (Auth::loginUsingId($user->id)) {
            $user = $request->user();

            $tokenResult = $user->createToken('Personal Access Token');

            $token = $tokenResult->token;

            if ($request->remember_me) {
                $token->expires_at = Carbon::now()->addWeeks(1);
            }

            $token->save();

            $user->api_token = $tokenResult->accessToken;

            return response()->json($user);
        } else {
            return response()->json(['message' => 'Error login'], 500);
        }
    }

    public function RegistroLoginGoogle(Request $request)
    {
        $email = User::where('email', $request->email)->first();
        if ($email) {
            return $this->loginGoogle($request);
        } else {
            return $this->signupGoogle($request);
        }
    }

    public function loginGoogle(Request $request)
    {
        $request->validate([
            'email' => 'required|string|email'
        ]);

        $credentials = [];
        $credentials['email'] = request()->email;
        $credentials['password'] = '';

        if (!Auth::attempt($credentials)) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $user = $request->user();

        $tokenResult = $user->createToken('Personal Access Token');

        $token = $tokenResult->token;

        if ($request->remember_me) {
            $token->expires_at = Carbon::now()->addWeeks(1);
        }

        $token->save();

        $user->api_token = $tokenResult->accessToken;

        return response()->json($user);
    }

    public function signupGoogle(Request $request)
    {

        $request->validate([
            'givenName' => 'required|string',
            'email' => 'required|string|email|unique:users'
        ]);

        $user = new User([
            'name' => $request->givenName,
            'email' => $request->email,
            'password' => bcrypt(''),
        ]);

        $user->save();
        return $this->loginGoogle($request);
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


    
    public function getCategoryListUsers(Request $request){
        $homeListUserIds = HomeListUser::where('type_category_id',$request->selectedCategory)->pluck('user_id');
        $users = User::query();
        $users=$users->where('role_id',2)->where('id','!=',3)->whereIn('id', $homeListUserIds); 
        //$usersIds=$users->whereNotIn('id', $request->usersIds)->limit(58)->pluck('id');
        $users=$users->inRandomOrder()->get();

        $usuarioBuscador=User::where('id',Auth::id())->first();

        if($usuarioBuscador->languaje!='en'){ 
            $translationsController = new TranslationsController();
            foreach ($users as $user) {
                if($user->description!=null && $user->description!=''){
                    
                    $translation = $translationsController->obtainTranslateDescription($user,$usuarioBuscador->languaje);
                    if (!empty($translation)) {
                        $user->proffesion=$translation['proffesion'];
                    }
                }
            }
        }
        $resultado = [
            'users' => $users,
            
        ];
        return $resultado;
    }

    public function getListUsers(Request $request){
        $homeListUserIds = HomeListUser::whereNull('type_category_id')->pluck('user_id');        
        $users = User::query();
        $users=$users->where('role_id',2)->where('id','!=',3)->whereIn('id', $homeListUserIds); 
        //$usersIds=$users->whereNotIn('id', $request->usersIds)->limit(58)->pluck('id');
        $users=$users->whereNotIn('id', $request->usersIds)->inRandomOrder()->get();

        $usuarioBuscador=User::where('id',Auth::id())->first();

        if($usuarioBuscador->languaje!='en'){ 
            $translationsController = new TranslationsController();
            foreach ($users as $user) {
                if($user->description!=null && $user->description!=''){
                    
                    $translation = $translationsController->obtainTranslateDescription($user,$usuarioBuscador->languaje);
                    if (!empty($translation)) {
                        $user->proffesion=$translation['proffesion'];
                    }
                }
            }
        }
        $resultado = [
            'users' => $users,
           // 'usersIds'=>$usersIds,
        ];
        return $resultado;
    }
    



    public function getUsers(Request $request)
    {
        Log::info("ENTRO EN getUsers>>>>>>>>>>");
        Log::info($request);

        $usuarioBuscador=User::where('id',Auth::id())->first();
        $valorTraducido="";
       
    
        if ($usuarioBuscador->languaje != 'en' && isset($request->name) && trim($request->name) !== '') {
            Log::info("ENTRO, VALOR TRADUCIDO");
            $translationsController = new TranslationsController();
            $valorTraducido = $translationsController->translateText($request->name, $usuarioBuscador->languaje, 'en');
            Log::info($valorTraducido);
            Log::info(">>>>>>>>>>>>>>>>>>>>>");
        }

        if (empty($valorTraducido)) {
            Log::info("1");
            if ($request->has('name')) {
                $valorTraducido = $request->name;
                Log::info("2");
                Log::info($valorTraducido);
            }
            else{
                $valorTraducido ="";
                Log::info("3");
                Log::info($valorTraducido);
            }
            
        }

        Log::info($valorTraducido);
        Log::info("5>>>>>>>>>>>>>>>>");
    
        // Crear consulta base
        $usuarios = User::query();
        
        // Filtro inicial por rol (usuarios con role_id = 2)
        $usuarios = $usuarios->where('role_id', 2)->where('hide_my_user',0);
        
        // 🔹 Filtrar por múltiples categorías si se proporcionan
        /*if ($request->has('categoryIds') && !empty($request->categoryIds)) {
            $categoryIds = $request->categoryIds;
        
            // Obtener IDs de usuarios asociados con los categoryIds especificados
            $userIds = UserTypeCategory::whereIn('type_category_id', $categoryIds)
                ->pluck('user_id')
                ->toArray();
        
            Log::info('Usuarios por categoryIds:', $userIds);
        
            if (!empty($userIds)) {
                $usuarios = $usuarios->whereIn('id', $userIds);
            }
        } */
        $categoryIds = [];

        // Mapear las categorías con sus respectivos IDs
        $types = [
            'isFotografiaSelected' => 1,
            'isFilmVideoSelected' => 2,
            'isTvSelected' => 3,
            'isMusicaSelected' => 4,
            'isEventoSelected' => 5,
            'isTeatroSelected' => 6,
            'isOtrosSelected' => 7
        ];
        
        // Agregar los IDs de categorías activas al array
        foreach ($types as $key => $id) {
            if (!empty($request->$key)) {
                $categoryIds[] = $id;
            }
        }


        /*
         $userIdsWithoutCategory = User::leftJoin('user_type_categories', 'users.id', '=', 'user_type_categories.user_id')
    ->whereNull('user_type_categories.user_id')
    ->pluck('users.id')
    ->toArray(); 


    $userIdsWithCategory = UserTypeCategory::distinct()
                ->pluck('user_id')
                ->toArray();      
         $usuarios = $usuarios->whereIn('id', $userIdsWithoutCategory)
                     ->whereNotIn('id', $userIdsWithCategory);
         
         */



        
        // Si hay categorías seleccionadas, filtrar usuarios
        if (!empty($categoryIds)) {
            // Obtener IDs de usuarios asociados con los categoryIds especificados
            $userIds = UserTypeCategory::whereIn('type_category_id', $categoryIds)
                ->pluck('user_id')
                ->toArray();
        
            Log::info('Usuarios por categoryIds:', $userIds);
        
            if (!empty($userIds)) {
                $usuarios = $usuarios->whereIn('id', $userIds);
            }
        }
        // 🔹 Filtrar por una única categoría si se proporciona y no es -1
        /*else*/ if ($request->has('categoryId') && $request->categoryId != -1) {
            $categoryId = $request->categoryId;
        
            // Obtener IDs de usuarios asociados con el categoryId especificado
            $userIds = UserTypeCategory::where('type_category_id', $categoryId)
                ->pluck('user_id')
                ->toArray();
        
            Log::info('Usuarios por categoryId:', $userIds);
        
            if (!empty($userIds)) {
                $usuarios = $usuarios->whereIn('id', $userIds);
            }
        }
        
        // 🔹 Filtrar por ubicación si se proporciona
        if ($request->has('locationValue') && !empty($request->locationValue)) {
            $locationValue = $request->locationValue;
        
            // Obtener IDs de usuarios asociados con la ubicación
            $userIdsByLocation = Location::where('value', 'like', '%' . $locationValue . '%')
                ->pluck('user_id')
                ->toArray();
        
            Log::info('Usuarios por ubicación:', $userIdsByLocation);
        
            if (!empty($userIdsByLocation)) {
                $usuarios = $usuarios->whereIn('id', $userIdsByLocation);
            }
        }
        
        // 🔹 Filtrar por nombre o categorías si se proporciona
        if ($request->has('name')) {
            Log::info("Filtrando por nombre");

             
        
            // Obtener IDs de categorías que coincidan con el nombre
            $typeCategoryIds = TypeCategory::where('value', 'like', '%' . $valorTraducido/*$request->name*/ . '%')
                ->pluck('id')
                ->toArray();
        
            Log::info('Categorías encontradas:', $typeCategoryIds);
        
            // Obtener IDs de usuarios asociados con esas categorías
            $userIds2 = !empty($typeCategoryIds)
                ? UserTypeCategory::whereIn('type_category_id', $typeCategoryIds)->pluck('user_id')->toArray()
                : [];
        
            Log::info('Usuarios por categorías encontradas:', $userIds2);
        
            // Obtener IDs de usuarios con etiquetas (`UserLabel`)
            $usersOfLabelIds = UserLabel::where('value', 'like', '%' . $valorTraducido/*$request->name*/ . '%')
                ->pluck('user_id')
                ->unique()
                ->values()
                ->toArray();
        
            Log::info('Usuarios por etiquetas encontradas:', $usersOfLabelIds);
        
            // Fusionar todos los IDs en un solo array
            $userIdsFilter = array_merge($userIds2, $usersOfLabelIds);
        
            // Aplicar el filtro solo si hay usuarios en la lista
            $usuarios = $usuarios->where(function ($query) use ($request, $valorTraducido, $userIdsFilter) {
                $query->where('name', 'like', '%' . $request->name . '%')
                      ->orWhere('surname1', 'like', '%' . $request->name . '%')
                      ->orWhere('surname2', 'like', '%' . $request->name . '%')
                      ->orWhere('proffesion', 'like', '%' . $valorTraducido . '%')
                      ->orWhere('representativeName', 'like', '%' . $valorTraducido . '%')
                      ->orWhere(DB::raw("CONCAT(name, ' ', surname1, ' ', surname2)"), 'like', '%' . $valorTraducido . '%')
                      ->orWhere(DB::raw("CONCAT(name, ' ', surname1)"), 'like', '%' . $valorTraducido . '%')
                      ->orWhere(DB::raw("CONCAT(name, ' ', representativeName)"), 'like', '%' . $valorTraducido . '%');
                if (!empty($userIdsFilter)) {
                    $query->orWhereIn('id', $userIdsFilter);
                }
            });
        }
    
        // Filtro por etiquetas de usuario (UserLabel) si se proporcionan en el array de tags
        if ($request->has('tags') && !empty($request->tags)) {
            $tags = $request->tags;
    
            // Obtener IDs de usuarios asociados con al menos uno de los tags especificados
            $userIdsByTags = UserLabel::whereIn('value', $tags)
                ->pluck('user_id')
                ->toArray();
    
            // Filtrar usuarios por estos IDs
            $usuarios = $usuarios->whereIn('id', $userIdsByTags);
        }
    
    
        //---------------------------------------------------------
    
    
       
    
        if ($request->has('rangePriceValues')) {
            
            $lower = $request->input('rangePriceValues.lower');
            Log::info("minimo precio:".$lower);
            $upper = $request->input('rangePriceValues.upper');
    
            // Filtrar usuarios por precio
            $usuarios = $usuarios->where('price','>=',$lower);
            $usuarios = $usuarios->where('price','<=',$upper);
        }
    
        //---------------------------------------------------------
    
        // Ordenar por price si isOrdened es true
        if ($request->has('cheapFirst') && $request->cheapFirst === true) {
            $usuarios = $usuarios->orderBy('price', 'asc');
        }
    
        if ($request->has('expensiveFirst') && $request->expensiveFirst === true) {
            $usuarios = $usuarios->orderBy('price', 'desc');
        }
    
        if ($request->has('mostValued') && $request->mostValued === true) {
            $usuarios = $usuarios->orderBy('countRatings', 'desc');
        }
    
        if ($request->has('bestValued') && $request->bestValued === true) {
            $usuarios = $usuarios->orderBy('averageRating', 'desc');
        }
    
        Log::info("Array de ids>>>");
        Log::info($request->usersIds);
        //$idsUsers=$request->usersIds->toArray();

        // Obtener el total de usuarios disponibles (sin límite) para contar
       
        $allAvailableUsers =  $usuarios->get();
        
        // Aplicar el filtro de políticas (usuarios bloqueados) para obtener el conteo real
        $filteredAllUsers = $allAvailableUsers->filter(function ($user) {
            return auth()->user()->can('view', $user);
        });
        
        // Obtener el número total de usuarios disponibles (excluyendo bloqueados)
        $totalUsuariosDisponibles = $filteredAllUsers->count();

        $usuariosIds=$usuarios->whereNotIn('id', $request->usersIds)->limit(10)->pluck('id');
        $usuarios=$usuarios->whereNotIn('id', $request->usersIds)->limit(10)->get();

        

       
    
        //$usuarios=$usuarios->get();
    
        $usuarioBuscador=User::where('id',Auth::id())->first();
        $pendingUsers=[];
    
        if($usuarioBuscador->languaje!='en'){
    
            
            $translationsController = new TranslationsController();
            foreach ($usuarios as $usuario) {
                $someEmpty=false;
    
                $uls=UserLabel::where('user_id', $usuario->id)->take(4)->get();
                foreach ($uls as $ul) {
                    $translation = $translationsController->obtainTranslatePendingUserLabel/*obtainTranslateUserLabelToUser*/($ul, $usuarioBuscador->languaje);
                        if (!empty($translation)) {
                            // Asignar la traducción de nombre si existe
                            $ul->value = $translation['value'];
                        }
                        else{
                            $someEmpty=true;
                        }
                    }
                $usuario->translateUserLabels=$uls;

                $actuloc=Location::where('user_id',$usuario->id)->where('actual',1)->first();
                if($actuloc!=null){
                    $translation = $translationsController->obtainTranslatePendingLocation/*obtainTranslateLocationToUser*/($actuloc, $usuarioBuscador->languaje);
                        if(!empty($translation)) {
                            // Asignar la traducción de nombre si existe
                            $actuloc->value = $translation['value'];
                        }
                        else{
                            $someEmpty=true;
                        }
                    
                }
                $usuario->transActualLoc=$actuloc;
    
                
                    $translationsController = new TranslationsController();
                    $translation = $translationsController->obtainTranslatePendingDescription/*obtainTranslateDescriptionToUser*/($usuario,$usuarioBuscador->languaje);
                    if (!empty($translation)) {
                       //Log::info('$translation');
                       // Log::info($translation);
                       // Log::info(' fin translation');
                        // Asignar la traducción de nombre si existe

                        if($translation['description'] !== 'PENDINGTRANSLATE' ){
                            $usuario->description = $translation['description'];
                        }
                        else{
                            $someEmpty=true;
                        }

                        if($translation['proffesion'] !== 'PENDINGTRANSLATE' ){
                            $usuario->proffesion=$translation['proffesion'];
                        }
                        else{
                            $someEmpty=true;
                        }
                    }
                    else{
                        $someEmpty=true;
                    }
                
                if($someEmpty){
                    $pendingUsers[] = $usuario->id;
                }
    
            }
    
        }
    
    
        
        $filteredUsers = $usuarios->filter(function ($user) {
            // Usar la política 'view' para verificar si el usuario autenticado puede ver a cada usuario en la colección
            return auth()->user()->can('view', $user);
        })->values();
    
    
        foreach($filteredUsers as $filteredUser){
            $filteredUser->hasFollow = FollowedUser::where('user_id',\Auth::id())->where('user_followed_id',$filteredUser->id)->first();
           
        }
    
       /*DESCOMENTAR LUEGO if($usuarioBuscador->sub_id==null){
            return $filteredUsers->take(10);
        }*/
    
        $resultado = array(
            'users' => $filteredUsers,
            'usersIds' => $usuariosIds,
            'pendingUsers' => $pendingUsers,
            'totalUsers' => $totalUsuariosDisponibles,
        );
    
        
    
        return $resultado;//$filteredUsers;
        //return $usuarios;
        //return $usuarios->get();
    }


    public function getUsersPending(Request $request){
        Log::info("ENTRO EN getUsersPending>>>>>>>>>>");
        Log::info($request);
        $usuarioBuscador=User::where('id',Auth::id())->first();
        $usuarios=User::whereIn('id', $request->pendingUsers)->get();


        if($usuarioBuscador->languaje!='en'){
            $translationsController = new TranslationsController();
            foreach ($usuarios as $usuario) {
                $uls=UserLabel::where('user_id', $usuario->id)->take(4)->get();
                foreach ($uls as $ul) {
                    $translation = $translationsController->obtainTranslatePendingUserLabel($ul, $usuarioBuscador->languaje);
                        if (!empty($translation)) {
                            // Asignar la traducción de nombre si existe
                            $ul->value = $translation['value'];
                        }
                        
                    }
                $usuario->translateUserLabels=$uls;

                $actuloc=Location::where('user_id',$usuario->id)->where('actual',1)->first();
                if($actuloc!=null){
                    $translation = $translationsController->obtainTranslatePendingLocation($actuloc, $usuarioBuscador->languaje);
                        if(!empty($translation)) {
                            // Asignar la traducción de nombre si existe
                            $actuloc->value = $translation['value'];
                        }
                        
                    
                }
                $usuario->transActualLoc=$actuloc;
    
                
                $translationsController = new TranslationsController();
                $translation = $translationsController->obtainTranslatePendingDescription($usuario,$usuarioBuscador->languaje);
                if (!empty($translation)) {
                    $usuario->description = $translation['description'];
                    $usuario->proffesion=$translation['proffesion'];
                }

            }
    
        }

        $resultado = array(
            'users' => $usuarios,   
        );

        return $resultado;
    }
    


    public function getNotificationPermissions(Request $request){
        $permisos=NotificationPermission::where('user_id',Auth::id())->first();
        


        return $permisos;
    }

    public function setNotificationPermissions(Request $request){

        Log::info($request->all());
        $permisos=NotificationPermission::where('user_id',Auth::id())->first();


        if ($permisos) {
            $permisos->has_ratings = $request->has_ratings;
            $permisos->has_chat_requests = $request->has_chat_requests;
            $permisos->has_chat_requests_accepted = $request->has_chat_requests_accepted;
            $permisos->has_project_requests = $request->has_project_requests;
            $permisos->has_new_folders = $request->has_new_folders;
            $permisos->has_normal_chats = $request->has_normal_chats;
            $permisos->has_project_chats = $request->has_project_chats;
            $permisos->has_project_end_date = $request->has_project_end_date;
            $permisos->has_previous_project_end_date = $request->has_previous_project_end_date;
            
            // Guardar los cambios en la base de datos
            $permisos->save();
    
        }

        return $permisos;
    }

}
