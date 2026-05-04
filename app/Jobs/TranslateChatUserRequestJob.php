<?php

namespace App\Jobs;

use App\Http\Controllers\TranslationsController;
use App\Models\ChatUserRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class TranslateChatUserRequestJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $chatUserRequest;
    protected $languageCode;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(ChatUserRequest $chatUserRequest, string $languageCode)
    {
        $this->chatUserRequest = $chatUserRequest;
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
        $translationsController->createChatUserRequest($this->chatUserRequest, $this->languageCode);
    }
}
