<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use TCG\Voyager\Facades\Voyager;
use Illuminate\Support\Facades\Log;
use App\Models\User;
use App\Models\Rating;


use Exception;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Http\Controllers\Api\StripeController;
use Illuminate\Support\Facades\DB;
use TCG\Voyager\Database\Schema\SchemaManager;
use TCG\Voyager\Events\BreadDataAdded;
use TCG\Voyager\Events\BreadDataDeleted;
use TCG\Voyager\Events\BreadDataRestored;
use TCG\Voyager\Events\BreadDataUpdated;
use TCG\Voyager\Events\BreadImagesDeleted;
use TCG\Voyager\Http\Controllers\VoyagerBaseController;
use TCG\Voyager\Http\Controllers\Traits\BreadRelationshipParser;


class VoyagerUserController extends VoyagerBaseController
{
    public function profile(Request $request)
    {
        $route = '';
        $dataType = Voyager::model('DataType')->where('model_name', Auth::guard(app('VoyagerGuard'))->getProvider()->getModel())->first();
        if (!$dataType && app('VoyagerGuard') == 'web') {
            $route = route('voyager.users.edit', Auth::user()->getKey());
        } elseif ($dataType) {
            $route = route('voyager.'.$dataType->slug.'.edit', Auth::user()->getKey());
        }

        return Voyager::view('voyager::profile', compact('route'));
    }

    // POST BR(E)AD
    public function update(Request $request, $id)
    {
        if (Auth::user()->getKey() == $id) {
            $request->merge([
                'role_id'                              => Auth::user()->role_id,
                'user_belongstomany_role_relationship' => Auth::user()->roles->pluck('id')->toArray(),
            ]);
        }

        return parent::update($request, $id);
    }


    public function store(Request $request)
    {

        Log::info('my real store');
        $slug = $this->getSlug($request);
        Log::info($request->all());

        $dataType = Voyager::model('DataType')->where('slug', '=', $slug)->first();

        // Check permission
        $this->authorize('add', app($dataType->model_name));

        // Validate fields with ajax
        $val = $this->validateBread($request->all(), $dataType->addRows)->validate();
        $data = $this->insertUpdateData($request, $slug, $dataType->addRows, new $dataType->model_name());

        event(new BreadDataAdded($dataType, $data));

        if (!$request->has('_tagging')) {
            if (auth()->user()->can('browse', $data)) {
                //$data->sub_id=$request->sub_id;
                $data->save();
                 Log::info($data);
                $redirect = redirect()->route("voyager.{$dataType->slug}.index");
            } else {
                $redirect = redirect()->back();
            }

            return $redirect->with([
                'message'    => __('voyager::generic.successfully_added_new')." {$dataType->getTranslatedAttribute('display_name_singular')}",
                'alert-type' => 'success',
            ]);
        } else {
            return response()->json(['success' => true, 'data' => $data]);
        }
    }








/*

    public function destroy(Request $request, $id)
    {
        $slug = $this->getSlug($request);

        $dataType = Voyager::model('DataType')->where('slug', '=', $slug)->first();

        // Init array of IDs
        $ids = [];
        if (empty($id)) {
            // Bulk delete, get IDs from POST
            $ids = explode(',', $request->ids);
        } else {
            // Single item delete, get ID from URL
            $ids[] = $id;
        }
        foreach ($ids as $id) {
            $data = call_user_func([$dataType->model_name, 'findOrFail'], $id);

            // Check permission
            $this->authorize('delete', $data);

            $model = app($dataType->model_name);
            if (!($model && in_array(SoftDeletes::class, class_uses_recursive($model)))) {
                $this->cleanup($dataType, $data);
            }
        }

        $displayName = count($ids) > 1 ? $dataType->getTranslatedAttribute('display_name_plural') : $dataType->getTranslatedAttribute('display_name_singular');

        $res = $data->destroy($ids);
        $data = $res
            ? [
                'message'    => __('voyager::generic.successfully_deleted')." {$displayName}",
                'alert-type' => 'success',
            ]
            : [
                'message'    => __('voyager::generic.error_deleting')." {$displayName}",
                'alert-type' => 'error',
            ];

        if ($res) {
            event(new BreadDataDeleted($dataType, $data));
        }

        return redirect()->route("voyager.{$dataType->slug}.index")->with($data);
    }
        */


    public function destroy(Request $request, $id)
{
    Log::info("VoyagerUserController::destroy iniciado para ID: {$id}");

    DB::beginTransaction();

    try {
        $user = \App\Models\User::findOrFail($id);
       // $this->authorize('delete', $user);

        $usesSoftDeletes = in_array(\Illuminate\Database\Eloquent\SoftDeletes::class, class_uses_recursive($user));

        // 1. Cancelar suscripción en Stripe
        try {
            $stripeController = new \App\Http\Controllers\Api\StripeController();
            Log::info("ANTES DE CANCELAR SUB");
            $stripeController->cancelSub($user);
        } catch (\Exception $e) {
            Log::error("Error al cancelar suscripción Stripe del usuario ID {$id}: " . $e->getMessage());
        }

        // 2. Decrementar countRatings en usuarios valorados por este usuario
        $userValoredIds = \App\Models\Rating::where('user_id', $id)
            ->distinct()
            ->pluck('user_valored_id');

            Log::info($userValoredIds);
             Log::info("listado de usuarios a decrementar");

        foreach ($userValoredIds as $valoredId) {
            \App\Models\User::where('id', $valoredId)->decrement('countRatings', 1);
        }

        // 3. Eliminar chats privados (usuarios_chats)

       // Obtener todos los IDs de los chats privados en los que participa el usuario
$chatIds = DB::table('usuarios_chats')->where('user_id', $id)->pluck('chat_id')->toArray();

// Eliminar notificaciones relacionadas con esos chats
DB::table('mensajes_nuevos')->whereIn('chat_id', $chatIds)->delete();

// Eliminar todos los mensajes relacionados con esos chats
DB::table('mensajes_chat')->whereIn('chat_id', $chatIds)->delete();

// Eliminar cualquier mensaje individual creado por el usuario (por si no tiene chat_id)
DB::table('mensajes_chat')->where('user_id', $id)->delete();

// ❗ Eliminar todas las relaciones de usuarios en esos chats (NO solo del usuario actual)
DB::table('usuarios_chats')->whereIn('chat_id', $chatIds)->delete();

// Eliminar los chats en sí mismos
DB::table('chats')->whereIn('id', $chatIds)->delete();

        // 4. Eliminar chats PN (orden correcto)

       // Obtener IDs de los chats PN relacionados con el usuario
$pnChatIds = DB::table('usuarios_pn_chats')->where('user_id', $id)->pluck('pn_chat_id')->toArray();

// Eliminar notificaciones de esos chats
DB::table('pn_mensajes_nuevos')->whereIn('pn_chat_id', $pnChatIds)->delete();

// Eliminar mensajes de esos chats
DB::table('mensajes_pn_chat')->whereIn('pn_chat_id', $pnChatIds)->delete();

// ❗ Eliminar TODAS las relaciones de usuarios en esos chats (no solo del usuario actual)
DB::table('usuarios_pn_chats')->whereIn('pn_chat_id', $pnChatIds)->delete();

// Eliminar los chats PN
DB::table('pn_chats')->whereIn('id', $pnChatIds)->delete();



        //Eliminar notificaciones
       // Eliminar notificaciones de PG
// 1. Obtener los mensajes del usuario en chats PG
$mensajeIdsDelUsuario = DB::table('mensajes_pg_chat')
    ->where('user_id', $id)
    ->pluck('id')
    ->toArray();

// 2. Eliminar notificaciones que apuntan a esos mensajes
if (!empty($mensajeIdsDelUsuario)) {
    DB::table('pg_mensajes_nuevos')
        ->whereIn('mensajes_pg_chat_id', $mensajeIdsDelUsuario)
        ->delete();
}

// 3. Eliminar notificaciones directamente asociadas al usuario (independientemente del mensaje)
DB::table('pg_mensajes_nuevos')
    ->where('user_id', $id)
    ->delete();

// 4. Eliminar los mensajes del usuario
if (!empty($mensajeIdsDelUsuario)) {
    DB::table('mensajes_pg_chat')
        ->whereIn('id', $mensajeIdsDelUsuario)
        ->delete();
}

// 5. Eliminar su relación con los chats (sin tocar los chats)
DB::table('usuarios_pg_chats')
    ->where('user_id', $id)
    ->delete();


        Log::info("antes de borrarlo");
        //Eliminar usuario
        if ($usesSoftDeletes) {
            $res = $user->delete();
        } else {
            $res = $user->forceDelete();
        }

        DB::commit();

        Log::info("Usuario ID {$id} eliminado correctamente.");

        return redirect()->route("voyager.users.index")->with([
            'message'    => __('voyager::generic.successfully_deleted') . ' usuario',
            'alert-type' => 'success',
        ]);
    } catch (\Exception $e) {
        DB::rollBack();
        Log::error("Error eliminando usuario ID {$id}: " . $e->getMessage());

        return redirect()->back()->with([
            'message'    => 'Error al eliminar usuario: ' . $e->getMessage(),
            'alert-type' => 'error',
        ]);
    }
}






}
