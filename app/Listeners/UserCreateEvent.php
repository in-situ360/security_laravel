<?php

namespace App\Listeners;

use App\Events\UserCreate as EventUserCreate;
use App\Group;
use App\User;
use App\UserGroup;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

class UserCreateEvent
{
    /**
     * Create the event listener.
     *
     * @return void
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     *
     * @param  object  $event
     * @return void
     */
    public function handle(EventUserCreate $event)
    {

        //$event->user['id']

        Log::info('Nuevo usuario creado (evento) ' . $event->user['id']);




    }
}
