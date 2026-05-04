<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Project;
use App\Models\UserProject;
use App\Models\Folder;
use App\Models\PNChats;
use App\Models\UsuariosPNChat;

use App\Models\FolderPermission;
use App\Models\PGChats;
use App\Models\UsuariosPGChat;

use App\Models\FollowedUser;
use Illuminate\Support\Facades\Storage;
use App\Models\Notification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use App\Models\Location;
use App\Models\UserRegisterLocation;
use Illuminate\Support\Facades\Log;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Http\Controllers\Api\NotificationsNuevasController;

use App\Http\Controllers\TranslationsController; 


use Carbon\Carbon;

use App\Http\Controllers\Controller;

use App\Models\BlockedUser;


use App\Models\UserLabel;
use App\Models\TypeCategory;
use App\Models\UserTypeCategory;

use App\Models\TranslateProject;

class ProgressPdfController extends Controller
{
    public function uploadPdf(Request $request)
    {
        if ($request->hasFile('archivo')) {
            $file = $request->file('archivo');
            $filename = time() . '_' . $file->getClientOriginalName();
            $path = $file->storeAs('user-post-chats', $filename, 'public');

            return response()->json([
                'message' => 'PDF guardado correctamente',
                'path' => $path, // Ruta relativa
                'original_name' => $request->nombre,
                'file_size' => $request->tamano
            ]);
        }

        return response()->json(['error' => 'No se recibió archivo'], 400);
    }

}
