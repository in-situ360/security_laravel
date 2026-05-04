<?php

namespace App\Jobs;

use App\Models\Location;
use App\Http\Controllers\TranslationsController;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class TranslateLocationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected Location $location;
    protected string   $languageCode;

    /**
     * Crea una nueva instancia del Job.
     *
     * @param Location $location
     * @param string   $languageCode
     */
    public function __construct(Location $location, string $languageCode)
    {
        $this->location     = $location;
        $this->languageCode = $languageCode;
    }

    /**
     * Ejecuta el Job.
     */
    public function handle(): void
    {
        $controller = new TranslationsController();
        $controller->createLocation($this->location, $this->languageCode);
    }
}
