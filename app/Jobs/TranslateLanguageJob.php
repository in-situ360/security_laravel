<?php

namespace App\Jobs;

use App\Models\Languaje;          
use App\Http\Controllers\TranslationsController;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class TranslateLanguageJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected Languaje $language;      // Ajusta el tipo si tu modelo se llama distinto
    protected string   $languageCode;

    /**
     * Crea una nueva instancia del job.
     *
     * @param Languaje $language
     * @param string   $languageCode
     */
    public function __construct(Languaje $language, string $languageCode)
    {
        $this->language     = $language;
        $this->languageCode = $languageCode;
    }

    /**
     * Ejecuta el job.
     */
    public function handle(): void
    {
        $controller = new TranslationsController();
        // Llama a tu método createLanguaje (tal cual lo tienes)
        $controller->createLanguaje($this->language, $this->languageCode);
    }
}
