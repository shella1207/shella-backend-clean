<?php

namespace App\Providers;

use Pusher\Pusher;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Broadcasting\BroadcastManager;
use Illuminate\Broadcasting\Broadcasters\PusherBroadcaster;
use Illuminate\Contracts\Broadcasting\Factory as BroadcastFactory;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class BroadcastServiceProvider extends ServiceProvider
{
  public function boot()
    {
        Broadcast::routes();

        require base_path('routes/channels.php');
    }
}