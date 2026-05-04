<?php

namespace App\Jobs;

use App\Http\Controllers\Api\NotificationsNuevasController;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;


class SendChatNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $userId;
    protected $msgPayload;
    protected $deviceId;

    /**
     * Create a new job instance.
     */
    public function __construct($userId, $msgPayload, $deviceId)
    {
        $this->userId = $userId;
        $this->msgPayload = $msgPayload;
        $this->deviceId = $deviceId;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $nc = new NotificationsNuevasController();
        $nc->sendChatNotification2($this->userId, $this->msgPayload, $this->deviceId);
    }
}