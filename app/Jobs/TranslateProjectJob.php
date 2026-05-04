<?php

namespace App\Jobs;

use App\Models\Project;
use App\Http\Controllers\TranslationsController;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class TranslateProjectJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $project;
    protected $languageCode;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(Project $project, string $languageCode)
    {
        $this->project = $project;
        $this->languageCode = $languageCode;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $translationsController = new TranslationsController();
        $translationsController->createProject($this->project, $this->languageCode);
    }
}
