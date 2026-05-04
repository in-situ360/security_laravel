<?php

namespace App\Jobs;

use App\Models\Project;
use App\Http\Controllers\TranslationsController;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class TranslateUpdateProjectJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected Project $project;
    protected string  $languageCode;

    /**
     * Crea una nueva instancia del Job.
     */
    public function __construct(Project $project, string $languageCode)
    {
        $this->project      = $project;
        $this->languageCode = $languageCode;
    }

    /**
     * Ejecuta el Job.
     */
    public function handle(): void
    {
        $controller = new TranslationsController();
        $controller->updateProyect($this->project, $this->languageCode);
    }
}
