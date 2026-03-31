<?php

namespace App\Events;

use App\Models\Order;
use Illuminate\Broadcasting\Channel;
use Illuminate\Queue\SerializesModels;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use App\CentralLogics\Helpers;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

class OrderStatusUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;
    public $deliveryManId;
    public $order;
    /**
     * Create a new event instance.
     */
    public function __construct(Order $order, $deliveryManId)
    {

        $this->order = $order;
        $this->deliveryManId = $deliveryManId;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {
        $channels = [
            new Channel('order.updated'), // General channel for all order updates
        ];

        // Only add the deliveryman channel if deliveryManId exists
        if (isset($this->deliveryManId)) {
            $channels[] = new Channel('deliveryman.' . $this->deliveryManId);
        }

        return $channels;
    }
    public function broadcastAs()
    {
        return 'order.updated'; // Custom event name
    }

    public function broadcastWith()
    {
        return [
            'order' => Helpers::order_data_formatting($this->order),
        ];
    }
}
