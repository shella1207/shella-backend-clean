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

class NewOrderAvailable implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $order;
    public $channelType;
    public $channelId;

    public function __construct(Order $order, $channelType, $channelId)
    {
        // Convert order to array format
        $this->order = $this->prepareOrderData($order);
        $this->channelType = $channelType;
        $this->channelId = $channelId;
    }

    protected function prepareOrderData($order)
    {
        if ($order instanceof Order) {
            return $order->toArray();
        } elseif (is_array($order)) {
            return $order;
        } elseif (is_scalar($order)) {
            return ['original' => $order];
        }
        
        return [];
    }

    public function broadcastOn()
    {
        return new Channel("{$this->channelType}.{$this->channelId}");
    }

    public function broadcastAs()
{
    return 'order.created'; // Custom event name
}
    public function broadcastWith()
    {
        return [
            'order' => Helpers::order_data_formatting($this->order),
            'type' => $this->channelType,
            'id' => $this->channelId,
        ];
    }
}