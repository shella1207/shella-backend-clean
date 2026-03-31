<?php

use App\Models\Conversation;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Broadcast;

/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
|
| Here you may register all of the event broadcasting channels that your
| application supports. The given channel authorization callbacks are
| used to check if an authenticated user can listen to the channel.
|
*/

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});
Broadcast::channel('deliveryman.{deliveryManId}', function ($deliveryMan, $deliveryManId) {
    // Explicitly return boolean
     return $deliveryMan && (int)$deliveryMan->id === (int)$deliveryManId;
});

Broadcast::channel('zone.{zoneId}', function ($user, $zoneId) {
    return true;
});

Broadcast::channel('store.{storeId}', function ($user, $storeId) {
    return $user instanceof \App\Models\DeliveryMan && $user->store_id == $storeId;
});



Broadcast::channel('conversation.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id; // Simple 1:1 chat
});