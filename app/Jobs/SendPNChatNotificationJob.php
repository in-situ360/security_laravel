<?php

namespace App\Jobs;

use App\Http\Controllers\Api\NotificationsNuevasController;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendPNChatNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $userId;
    protected $msgPayload;

    /**
     * Create a new job instance.
     */
    public function __construct($userId, $msgPayload)
    {
        $this->userId = $userId;
        $this->msgPayload = $msgPayload;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $nc = new NotificationsNuevasController();
        $nc->sendChatNotification($this->userId, $this->msgPayload);
    }
}
