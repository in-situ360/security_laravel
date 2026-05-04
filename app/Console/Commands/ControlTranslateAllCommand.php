<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use App\Models\Rating;
use App\Models\UserLabel;
use App\Models\ChatUserRequest;
use App\Models\Project;
use App\Models\Folder;
use App\Models\FolderArchive;
use App\Models\FrequentlyQuestion;
use App\Models\Notification;





use Illuminate\Http\Request;
use App\Http\Controllers\Api\NotificationsNuevasController;
use App\Models\NotificationPermission;
use App\Http\Controllers\TranslationsController; 
use App\Models\User;
use App\Models\BannedUser;

class ControlTranslateAllCommand extends Command
{

    private $filename;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'ControlTranslateAll';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Traducción a 36 idiomas';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     */
    public function handle()
    {

       $translationsController = new TranslationsController();

     //  Log::info("CRONE CONTROL TRADUCTION All");
       $allRatings = Rating::get();
       
        foreach ($allRatings as $rating) {
            $translationsController->checkAndTranslateAllLanguagesForRating($rating);

        }  
        // Log::info("FIN TRADUCCION RATINGS");
       

        $allUserLabels=UserLabel::get();
        foreach ($allUserLabels as $userLabel) {
            $translationsController->checkAndTranslateAllLanguagesForUserLabel($userLabel);

        }  
      //  Log::info("FIN TRADUCCION userLabels");


        $requests = ChatUserRequest::all();
        foreach ($requests as $request) {
            $translationsController->checkAndTranslateAllLanguagesForChatUserRequest($request);
        }

      //  Log::info("FIN TRADUCCION ChatUserRequest");
      
        $projects = Project::all();
        foreach ($projects as $project) {
            $translationsController->checkAndTranslateAllLanguagesForProject($project);
        }

     //   Log::info("FIN TRADUCCION Project");

        $folders = Folder::all();
        foreach ($folders as $folder) {
            $translationsController->checkAndTranslateAllLanguagesForFolder($folder);
        }

      //  Log::info("FIN TRADUCCION Folder");


        $archives = FolderArchive::all();
        foreach ($archives as $archive) {
            $translationsController->checkAndTranslateAllLanguagesForFolderArchive($archive, $archive->name); // O usa el campo correcto del nombre PDF si es otro
        }

      //  Log::info("FIN TRADUCCION FolderArchive");


        $questions = FrequentlyQuestion::all();
        foreach ($questions as $fq) {
            $translationsController->checkAndTranslateAllLanguagesForFrequentlyQuestion($fq);
        }

    //    Log::info("FIN TRADUCCION FrequentlyQuestion");

        $notifications = Notification::all();
        foreach ($notifications as $notification) {
            $translationsController->checkAndTranslateAllLanguagesForNotification($notification);
        }
     //   Log::info("FIN TRADUCCION Notification");

    }




    
}
