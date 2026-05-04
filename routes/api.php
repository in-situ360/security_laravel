<?php

use Illuminate\Http\Request;
use App\Http\Controllers\ProgressPdfController;



/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

//Autentificar usuarios usando Sistema de token

Route::group(['prefix' => 'auth'], function () {
    Route::post('login', 'AuthController@login');
    Route::post('signup', 'AuthController@signup');
    Route::post('/upload-pdf', [ProgressPdfController::class, 'uploadPdf']);
    // Login redes sociales
    Route::post('login-google','Api\UserController@RegistroLoginGoogle');
    Route::post('login-facebook','Api\UserController@RegistrologinFacebook');


    Route::group(['middleware' => 'auth:api'], function() {
       // Route::get('logout', 'AuthController@logout');
        Route::post('logout', 'AuthController@logout');
        Route::get('user', 'AuthController@user');
        Route::get('UserBillingData', 'AuthController@userBillingData');
        
        
        Route::post('update-user', 'Api\UserController@updateUser');
        Route::post('updateCount','Api\UserController@updateCount');
        Route::post('updateUserBillingData','Api\UserController@updateUserBillingData');

        Route::post('stripe', 'Api\StripeController@stripeData');
        Route::post('pack', 'Api\StripeController@buyPack');
        Route::post('procesarPagoStripe', 'Api\StripeController@procesarPagoStripe');

        //Notificaciones
        Route::post('guardar-token','Api\NotificationController@storeToken');
        Route::post('enviar-notificaciones','Api\NotificationController@sendNotificationAll');


       
        
        Route::resources([
            'chats' => 'ChatsController',
            'chats.mensajes' => 'Chats\MensajesChatController',
            'pnchats' => 'ProjectNormalChatsController',
            'pnchats.mensajes' => 'ProjectNormalChatsController',

            'pgchats' => 'ProjectGroupChatsController',
            'pgchats.mensajes' => 'ProjectGroupChatsController',
            
            'mensajesNuevos'=> 'MensajesNuevosController',
            'mensajesPNNuevos'=> 'MensajesPNNuevosController',
            'mensajesPGNuevos'=> 'MensajesPGNuevosController',
            'notificacion' => 'Api\NotificationController',
            'home-advertised-users' => 'AdvertisedUserController',
            'advertisements' => 'AdvertisementController',
            'advertisement_parameters' => 'AdvertisementParameterController',
            'project_prices' => 'ProjectPriceController',
            
        ]);

        //Stripe
        Route::post('pago','Api\StripeController@pago');


        Route::post('obtainUserJobList','JobsController@obtainUserJobList');
        Route::post('obtainOtherUserJobList','JobsController@obtainOtherUserJobList');
        Route::post('obtainUserLocations','LocationsController@obtainUserLocations');
        Route::post('obtainOtherUserLocations','LocationsController@obtainOtherUserLocations');
        Route::post('obtainAllUserLocations','LocationsController@obtainAllUserLocations');
        Route::post('obtainAllUserLanguajes','LanguajesController@obtainAllUserLanguajes');
        Route::post('updateLocations','LocationsController@updateLocations');
        Route::post('updateLanguajes','LanguajesController@updateLanguajes');
        Route::post('obtainUserLanguajes','LanguajesController@obtainUserLanguajes');
        Route::post('obtainOtherUserLanguajes','LanguajesController@obtainOtherUserLanguajes');
        Route::post('obtainUserLabels','UserLabelsController@obtainUserLabels');
        Route::post('obtainCreatorUserLabels','UserLabelsController@obtainCreatorUserLabels');
        Route::post('deleteUser', 'AuthController@deleteUser');
        Route::post('deleteJob','JobsController@deleteJob');
        Route::post('deletePersonalArchive','JobsController@deletePersonalArchive');
        Route::post('obtainPersonalArchiveImage','JobsController@obtainPersonalArchiveImage');
        Route::post('createJob','JobsController@createJob');

        Route::post('obtainUserNetworks','SocialNetworksController@obtainUserNetworks');
        Route::post('obtainOtherUserNetworks','SocialNetworksController@obtainOtherUserNetworks');
        Route::post('updateNetworks','SocialNetworksController@updateNetworks');

        Route::post('obtainUserWebLinks','WebLinkController@obtainUserWebLinks');
        Route::post('obtainOtherUserWebLinks','WebLinkController@obtainOtherUserWebLinks');

       
        Route::post('getUsers', 'Api\UserController@getUsers');
        Route::post('getUsersPending', 'Api\UserController@getUsersPending');

        Route::post('getListUsers', 'Api\UserController@getListUsers');
        Route::post('getCategoryListUsers', 'Api\UserController@getCategoryListUsers');


        Route::post('getPolicyTextValue', 'PolicyTextController@getPolicyTextValue');
        Route::post('getTerConTextValue', 'TermConditionTextController@getTerConTextValue');

        
        Route::post('getCategoryCounter', 'TypeCategoryController@getCategoryCounter');
        Route::post('obtainUserCreateProjects','ProjectController@obtainUserCreateProjects');
        Route::post('obtainProjectsAddedToUser','ProjectController@obtainProjectsAddedToUser');
        Route::post('obtainFoldersPermissions','ProjectController@obtainFoldersPermissions');
        Route::post('obtainProjectFoldersWithPermissions','ProjectController@obtainProjectFoldersWithPermissions');
        Route::post('updateFolderParticipantPermission','ProjectController@updateFolderParticipantPermission');
        Route::post('updateMultipleFolderPermissions','ProjectController@updateMultipleFolderPermissions');
        Route::post('obtainFolderHierarchyForPermissions','ProjectController@obtainFolderHierarchyForPermissions');
        Route::post('obtainProjects','ProjectController@obtainProjects');
        Route::post('declineUserProject','ProjectController@declineUserProject');
        Route::post('acceptProject','ProjectController@acceptProject');

        Route::post('createProject','ProjectController@createProject');
        Route::post('updateProject','ProjectController@updateProject');
        Route::post('updateFolder','ProjectController@updateFolder');
        Route::post('deleteFolder','ProjectController@deleteFolder');
        Route::post('deleteProject','ProjectController@deleteProject');
        

        Route::post('obtainParticipants','ProjectController@obtainParticipants');
        Route::post('obtainParticipantsOfFollowAndChat','ProjectController@obtainParticipantsOfFollowAndChat');
        Route::post('obtainParticipantsOfChat','ProjectController@obtainParticipantsOfChat');
        

        Route::post('addParticipants','ProjectController@addParticipants');
        Route::post('addParticipantsOfFollows','ProjectController@addParticipantsOfFollows');

       Route::post('updateParticipants','ProjectController@updateParticipants');

        Route::post('obtainProjectParticipants','ProjectController@obtainProjectParticipants');

        Route::post('obtainAllProjectParticipants','ProjectController@obtainAllProjectParticipants');
        Route::post('obtainProjectParticipantToChats','ProjectController@obtainProjectParticipantToChats');

        Route::post('removeUsersOfChat','ProjectGroupChatsController@removeUsersOfChat');
        Route::post('addUsersToChat','ProjectGroupChatsController@addUsersToChat');

        Route::post('addPermissionsToParticipants','ProjectController@addPermissionsToParticipants');

        Route::post('obtainProjectFolders','FolderController@obtainProjectFolders');
        Route::post('obtainProjectFoldersAndFiles','FolderController@obtainProjectFoldersAndFiles');

        //ELIMINAR MEDIA
        Route::get('deleteMultimedia/{id}', 'FileTransferController@deleteMultimedia');
        Route::post('deleteMultimediaArray', 'FileTransferController@deleteMultimediaArray');

        //multimedia web
        Route::post('multimediaWeb', 'FileTransferController@multimediaWeb');
        Route::post('multimediaWebPersonalArchive', 'FileTransferController@multimediaWebPersonalArchive');

        Route::post('createFolder', 'FolderController@createFolder');
        Route::post('createNewFolder', 'FolderController@createNewFolder');
        Route::post('createNewFirstLevelFolder', 'FolderController@createNewFirstLevelFolder');
        Route::post('createNewFolderLink', 'FolderController@createNewFolderLink');
        Route::post('createNewProjectLink', 'FolderController@createNewProjectLink');

        Route::post('obtainFolderData', 'FolderController@obtainFolderData');
        Route::post('obtainPersonalArchives', 'JobsController@obtainPersonalArchives');
        Route::post('obtainPersonalArchivesOtherUser', 'JobsController@obtainPersonalArchivesOtherUser');


        //getMultimediaImageBase64
        Route::post('getMultimediaImageBase64','FileTransferController@getMultimediaImageBase64');


        Route::post('multimediaWebEdit', 'FileTransferController@multimediaWebEdit');

      //  Route::post('multimediaCroppedEdit', 'FileTransferController@multimediaCroppedEdit');
        Route::post('multimediaCroppedEditPD', 'FileTransferController@multimediaCroppedEditPD');

        Route::post('obtenerMensajesNuevos','MensajesNuevosController@obtenerMensajesNuevos');

        Route::post('obtainOtherUser', 'AuthController@obtainOtherUser');
        Route::post('sendRequest', 'ChatUserRequestController@sendRequest');
        Route::post('sendCreateContactEmail', 'Api\UserController@sendCreateContactEmail');

        Route::post('controlRequest', 'ChatUserRequestController@controlRequest');

        Route::post('followUnfollow', 'AuthController@followUnfollow');

        Route::post('changeUserLanguaje', 'AuthController@changeUserLanguaje');

        

        Route::post('obtainUserRequests', 'ChatUserRequestController@obtainUserRequests');


        Route::post('deleteUserRequests', 'ChatUserRequestController@deleteUserRequests');

        Route::post('acceptUserRequests', 'ChatUserRequestController@acceptUserRequests');

        Route::post('getNotificationPermissions', 'Api\UserController@getNotificationPermissions');

        Route::post('setNotificationPermissions', 'Api\UserController@setNotificationPermissions');

        Route::post('getComentarios','Chats\MensajesChatController@getComentarios');

        Route::post('obtainProject','ProjectController@obtainProject');

        Route::post('obtainFirstsProjectChats','ProjectNormalChatsController@obtainFirstsProjectChats');


        Route::post('getPNComentarios','Chats\MensajesChatController@getPNComentarios');

        Route::post('obtenerPNMensajesNuevos','MensajesPNNuevosController@obtenerPNMensajesNuevos');


        //PG:

        //'pgchats' => 'ProjectGroupChatsController',
        Route::post('pnchats','ProjectNormalChatsController@listado');
        Route::post('pgchats','ProjectGroupChatsController@listado');
        Route::post('getPGComentarios','Chats\MensajesChatController@getPGComentarios');

        Route::post('obtenerPGMensajesNuevos','MensajesPGNuevosController@obtenerPGMensajesNuevos');


        Route::post('createChatGroup','ProjectGroupChatsController@createChatGroup');

        Route::post('getFirstsProjectsAndUsersPay','ProjectController@getFirstsProjectsAndUsersPay');
        Route::post('obtainBannerByCategory', 'AdversitingBannerController@obtainBannerByCategory');
        Route::post('obtainAdvertisedUserByCategory', 'AdvertisedUserController@obtainAdvertisedUserByCategory');

        Route::post('obtainAudioMenssage','Chats\MensajesChatController@obtainAudioMenssage');

        Route::post('obtainMessage','Chats\MensajesChatController@obtainMessage');

        Route::post('obtainPNMessage','Chats\MensajesChatController@obtainPNMessage');

        Route::post('obtainPGMessage','Chats\MensajesChatController@obtainPGMessage');

        Route::post('obtainUserNotifications','Api\NotificationsNuevasController@obtainUserNotifications');
        Route::post('getNewUserNoifications','Api\NotificationsNuevasController@getNewUserNoifications');
        Route::post('obtainAllUserNotifications','Api\NotificationsNuevasController@obtainAllUserNotifications');
        Route::post('translateAllUserNotifications','Api\NotificationsNuevasController@translateAllUserNotifications');
        Route::post('obtainPendingNotifications','Api\NotificationsNuevasController@obtainPendingNotifications');
        Route::post('markNotificationRead','Api\NotificationsNuevasController@markNotificationRead');
        
        Route::post('deleteNotification','Api\NotificationsNuevasController@deleteNotification');

        Route::post('ejemploTraduccion','TranslationsController@ejemploTraduccion');

        Route::post('blockUser', 'AuthController@blockUser');

        Route::post('unlockedUser', 'AuthController@unlockedUser');

        Route::post('sendUserReport','AuthController@sendUserReport');

        Route::post('obtainBlockedUsers','BlockedUserController@obtainBlockedUsers');

       /* public obtainAudioBase64(params: { audioURL: string }): any {
  
            return this.http.post(environment.apiUrl + 'obtainAudioBase64',params, this.httpOptions);
          }*/
        Route::post('obtainFrequentlyQuestions', 'FrequentlyQuestionsController@obtainFrequentlyQuestions');
        Route::post('obtainUserRatings', 'RatingsController@obtainUserRatings');
        Route::post('sendRating', 'RatingsController@sendRating');
        Route::post('incrementProjectCount', 'ProjectController@incrementProjectCount');
        
       // Route::post('registerTimeScreen','TimeScreenController@registerTimeScreen');

       //SUSCRIPCIONES (ACTUAL Y OTRAS)
       Route::post('getDataToChangeSuscriptions','SubsController@getDataToChangeSuscriptions');

       Route::post('cambioGratis','Api\StripeController@cambioGratis');

       Route::post('obtainUserFollows','UserFollowController@obtainUserFollows');
       Route::post('obtainUserFollowsFilteredByChat','UserFollowController@obtainUserFollowsFilteredByChat');

       Route::post('obtainAdvertisedUsers','AdversiterUserController@obtainAdvertisedUsers');

       //BANNER
       Route::get('obtainBanner', 'AdversitingBannerController@obtainBanner');

       Route::post('disableFolderArchives','FolderController@disableFolderArchives');
       Route::post('obtainParticipantList','ProjectController@obtainParticipantList');

       Route::post('getAdvertisements','AdvertisementController@getAdvertisements');
       Route::post('createNewPnChat','ProjectController@createNewPnChat');

        Route::post('hasProjectPendingMessages', 'MensajesPGNuevosController@hasProjectPendingMessages');

        Route::get('obtainUserSub', 'SubsController@obtainUserSub');

        Route::post('createFolderContentImage','FolderController@createFolderContentImage');

        Route::get('obtainUserBillings', 'UserBillingController@obtainUserBillings');
        Route::get('getSubscriptionInfo/{stripeCompraBorradorId}', 'UserBillingController@getSubscriptionInfo');
        Route::get('generatePDF/{userId}/{userBillingId}', 'UserBillingController@generatePDF');


        
        Route::post('markAllNotificationRead','Api\NotificationsNuevasController@markAllNotificationRead');

       
      

    });
    //Recuperar contraseña
    Route::post('forgot-password','Api\NotificationController@sendEmail');
    Route::post('registerTimeScreen','TimeScreenController@registerTimeScreen');
    Route::post('chatUserStatus','ChatsController@chatUserStatus');


    Route::post('deleteChat','Chats\MensajesChatController@deleteChat');
    Route::post('deleteChatMessage','Chats\MensajesChatController@deleteChatMessage');
    Route::post('deletePNChatMessage','ProjectNormalChatsController@deletePNChatMessage');
    Route::post('deletePGChatMessage','ProjectGroupChatsController@deletePGChatMessage');
    Route::post('deletePGChat','ProjectGroupChatsController@deletePGChat');
    Route::post('updatePGChatImage','ProjectGroupChatsController@updatePGChatImage');
    Route::post('deletePNChat','ProjectNormalChatsController@deletePNChat');

    

    //PDF

   // Route::get('getPDF/{userCourseId}/{selectedVideo}','CoursesController@getPDF');

Route::post('multimediaCroppedEdit', 'FileTransferController@multimediaCroppedEdit');
    Route::get('getPDF/{multimediaId}','FolderController@getPDF');
    Route::get('getBillingPDF/{billingId}','UserBillingController@getBillingPDF');
    Route::get('getPersonalArchivePDF/{multimediaId}','JobsController@getPersonalArchivePDF');
    
    // Ruta para ejecutar manualmente el cron de facturas de renovación (opcional)
    Route::post('execute-renewal-invoices-cron','Api\StripeController@executeRenewalInvoicesCron');
});
