<?php

namespace App\Jobs;

use App\Http\Controllers\TranslationsController;
use App\Models\Rating;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class TranslateRatingJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $rating;
    protected $lang;

    /**
     * Create a new job instance.
     *
     * @param \App\Models\Rating $rating
     * @param string $lang
     * @return void
     */
    public function __construct(Rating $rating, $lang)
    {
        $this->rating = $rating;
        $this->lang = $lang;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $controller = new TranslationsController();
        $controller->createUserRating($this->rating, $this->lang);
    }
}
