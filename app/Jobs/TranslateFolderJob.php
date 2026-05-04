<?php

namespace App\Jobs;

use App\Models\Folder;
use App\Http\Controllers\TranslationsController;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

class TranslateFolderJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $folder;
    protected $language;

    /**
     * Create a new job instance.
     */
    public function __construct(Folder $folder, string $language)
    {
        $this->folder = $folder;
        $this->language = $language;
    }

    /**
     * Execute the job.
     */
    public function handle()
    {
        $translationsController = new TranslationsController();
        $translationsController->createFolder($this->folder, $this->language);
    }
}
