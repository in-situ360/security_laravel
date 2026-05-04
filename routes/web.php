<?php

use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\TestController;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Brevo;
use App\Http\Controllers\AdvertisementParameterController;
use App\Http\Controllers\ProjectPriceController;

use App\Models\PushNotifications;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/', 'IndexController@index')->name('home');

Route::get('/policy', function () {
    return view('admin.policy');
});

Route::get('/policyes', function () {
    return view('admin.policyes');
});

Route::get('/download-app', function () {
    return view('download-app');
})->name('download.app');

Route::get('/verified-users', function () {
    return view('verified-users');
})->name('verified-users');

Route::post('/intranet/obtenerDatosSubs', 'SubsController@obtenerDatosSubs')->name('intranet.obtenerDatosSubs');
Route::post('/intranet/obtenerSubsParaVentanaEditar', 'SubsController@obtenerSubsParaVentanaEditar')->name('intranet.obtenerSubsParaVentanaEditar');


Route::get('/intranet/test-notification-delete', function () {
    $messaging = app('firebase.messaging'); // inyección del servicio
    $push = new PushNotifications($messaging);
    $push->sendNotificationsDeleteTester();
    return 'Notificación enviada';
});

Route::post('/intranet/obtenerDatosUsuarioParaCrear', 'UserBreadController@obtenerDatosUsuarioParaCrear')->name('intranet.obtenerDatosUsuarioParaCrear');
Route::post('/intranet/obtenerDatosUsuarioParaEditar', 'UserBreadController@obtenerDatosUsuarioParaEditar')->name('intranet.obtenerDatosUsuarioParaEditar');

Route::get('/admin/advertisement-settings', [AdvertisementParameterController::class, 'index'])->name('advertisement.settings');
Route::get('/admin/advertisement-settings/data', [AdvertisementParameterController::class, 'getData']);
Route::post('/admin/advertisement-settings/save', [AdvertisementParameterController::class, 'store']);

// Rutas para configuración de precio de proyecto
Route::get('/admin/project-price-settings', [ProjectPriceController::class, 'index'])->name('project.price.settings');
Route::get('/admin/project-price-settings/data', [ProjectPriceController::class, 'getData']);
Route::post('/admin/project-price-settings/save', [ProjectPriceController::class, 'store']);


Route::get('/contacto','ContactController@index')->name('contacto');
Route::post('/enviar-contacto','ContactController@sendContact')->name('contacto.send');

Route::post('listar-valoraciones', 'RatingFiltController@redirecciona');
Route::post('listar-carpetas', 'FolderFiltController@redirecciona');
Route::post('listar-contenido', 'FolderArchiveFiltController@redirecciona');//folder-archives

Route::group(['middleware' => 'auth'], function () {
    Route::get('/dashboard', function () {
        return view('dashboard');
    })->name('dashboard');
    Route::get('/ejemplo-slide', function () {
        return view('ejemplo_slide');
    })->name('ejemplo.slide');
    Route::get('/posts', 'PostController@index')->name('posts');
    Route::get('/post/{slug}', 'PostController@single')->name('post.single');
    // Route::get('/paginas','PageController@index')->name('paginas');
    // Route::get('/{slug}', 'PageController@showPage')->name('pagina');
    Route::get('/livewire', function () {
        return view('ejemplo_livewire');
    })->name('livewire');
    Route::get('/fancy-box', function () {
        return view('fancybox');
    })->name('fancybox');
    Route::get('/editar-perfil','UserController@showProfile')->name('edit.perfil.form');
    Route::post('/send-update-perfil','UserController@updateProfile')->name('update.profile');

    Route::get('/dompdf', function () {
        return view('dompdf');
    })->name('dompdf');
    Route::post('/download-dompdf', function () {
        $data['dato_1'] = 1;
        $data['dato_2'] = 2;
        $pdf = Pdf::loadView('pdf.invoice', array('data'=>$data));
        return $pdf->download('factura_123.pdf');
    })->name('download-dompdf');

});

require __DIR__ . '/auth.php';

##Stripe
Route::group(['middleware' => 'auth'], function () {
    Route::get('/subscription/create', [\App\Http\Controllers\StripeController::class, 'index'])->name('subscription.create');
    Route::post('order-post', [\App\Http\Controllers\StripeController::class, 'orderPost'])->name('order-post');
});

Route::group(['prefix' => 'intranet'], function () {
    Route::group(['middleware' => 'admin.user'], function () {
        Route::get('/users/suplantar/{id}', [\App\Http\Controllers\AdminExtraController::class, 'suplantar'])->name('suplantar');
        // Route::get('/users/suplantar/{id}', [UserController::class,'suplantar'])->name('suplantar');
        Route::any('/cms/imagesave', 'Admin\VoyagerController@saveImage')->name('intranet.contentbuilder.saveimage');
        Route::get('/ayuda', function () {
            return view('vendor.voyager.ayuda.index');
        })->name('ayuda');

        Route::post('eliminar-userlabel', 'UserLabelsController@eliminarUserlabel');
        Route::post('eliminarUserCategory', 'TypeCategoryController@eliminarUserCategory');

        // Mostrar el formulario para editar la política
        Route::get('/policy/edit', [\App\Http\Controllers\PolicyTextController::class, 'edit'])->name('policy.edit');
        Route::post('/policy/update', [\App\Http\Controllers\PolicyTextController::class, 'update'])->name('policy.update');

        Route::get('/tercon/edit', [\App\Http\Controllers\TermConditionTextController::class, 'edit'])->name('tercon.edit');
        Route::post('/tercon/update', [\App\Http\Controllers\TermConditionTextController::class, 'update'])->name('tercon.update');
    });
    Voyager::routes();


   

    Route::get('/intranet/multimediaArchives/{vehicleId}', 'UserLabelsController@getMultimediaArchives')->name('intranet.multimediaArchives');
    Route::get('/intranet/getUserCategories/{userId}', 'TypeCategoryController@getUserCategories')->name('intranet.userCategories');

    Route::get('/intranet/removeUserOfReport/{reportId}', 'BlockedUserController@geRemoveUserOfReport')->name('intranet.removeUserOfReport');
    Route::get('/intranet/temporalyDeleteUserOfReport/{reportId}', 'BlockedUserController@getTemporalyDeleteUserOfReport')->name('intranet.temporalyDeleteUserOfReport');

    Route::view('notificaciones','intranet.notificaciones')->name('notificaciones');
    Route::post('enviar-notificaciones','Api\NotificationController@sendNotificationAll');
});

Route::get('/join-the-movement', 'IndexController@brevo')->name('brevo');

Route::post('/send-message', 'BrevoController@submitForm')->name('send_form');

Route::get('/enviar_newsletter/{id}', 'BrevoController@sendNewsletter')->name('send_newsletter');

Route::get('/paginas','PageController@index')->name('paginas');
Route::get('/{slug}', 'PageController@showPage')->name('pagina');

Route::get('/keep_browsing', 'IndexController@popup')->name('popup');