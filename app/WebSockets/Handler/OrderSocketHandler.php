<?php

namespace App\WebSockets\Handler;

use App\WebSockets\ClientConnections;
use App\Models\Order;
use Ratchet\ConnectionInterface;
use Ratchet\RFC6455\Messaging\MessageInterface;
use Ratchet\WebSocket\MessageComponentInterface;

class OrderSocketHandler implements MessageComponentInterface
{
    public function onMessage(ConnectionInterface $from, MessageInterface $msg)
    {
        $data = json_decode($msg->getPayload(), true);

        if (isset($data['order_id'])) {
            $order = Order::find($data['order_id']);
            if (!$order) return;

            $payload = [
                'order_id' => $order->id,
                'payload' => $data['payload'] ?? null,
            ];
            if ($order->user_id) {
                $userConn = ClientConnections::get('user_' . $order->user_id);
                if ($userConn) {
                    $userConn->send(json_encode($payload));
                }
            }
            if ($order->delivery_man_id) {
                $dmConn = ClientConnections::get('deliveryman_' . $order->delivery_man_id);
                if ($dmConn) {
                    $dmConn->send(json_encode($payload));
                }
            }
            if ($order->vendor_id) {
                $dmConn = ClientConnections::get('vendor_' . $order->vendor_id);
                if ($dmConn) {
                    $dmConn->send(json_encode($payload));
                }
            }
        }
    }

    public function onOpen(ConnectionInterface $conn)
    {
        $query = $conn->httpRequest->getUri()->getQuery();
        parse_str($query, $params);
        if (isset($params['type'], $params['id'])) {
            if ($params['type'] === 'user') {
                $key = 'user_' . $params['id'];
            } elseif ($params['type'] === 'deliveryman') {
                $key = 'deliveryman_' . $params['id'];
            } elseif ($params['type'] === 'vendor') {
                $key = 'vendor_' . $params['id'];
            } else {
                return;
            }
            ClientConnections::add($key, $conn);
        }
    }

    public function onClose(ConnectionInterface $conn)
    {
        foreach (ClientConnections::all() as $key => $connection) {
            if ($connection === $conn) {
                ClientConnections::remove($key);
                break;
            }
        }
    }

    public function onError(ConnectionInterface $conn, \Exception $e)
    {
        echo "Error: {$e->getMessage()}\n";
        $conn->close();
        foreach (ClientConnections::all() as $key => $connection) {
            if ($connection === $conn) {
                ClientConnections::remove($key);
                break;
            }
        }
    }

    public static function sendOrderUpdate($order)
    {
        if (isset($order['user_id'])) {
            $userConn = ClientConnections::get('user_' . $order['user_id']);
            if ($userConn) {
                $payload = [
                    'order_id' => $order['id'],
                    'order' => $order,
                    'type' => 'order_update',
                ];
                $userConn->send(json_encode($payload));
            }
        }
        if (isset($order['delivery_man_id'])) {
            $dmConn = ClientConnections::get('deliveryman_' . $order['delivery_man_id']);
            if ($dmConn) {
                $payload = [
                    'order_id' => $order['id'],
                    'order' => $order,
                    'type' => 'order_update',
                ];
                $dmConn->send(json_encode($payload));
            }
        }
        if (isset($order['vendor_id'])) {
            $vendorConn = ClientConnections::get('vendor_' . $order['vendor_id']);
            if ($vendorConn) {
                $payload = [
                    'order_id' => $order['id'],
                    'order' => $order,
                    'type' => 'order_update',
                ];
                $vendorConn->send(json_encode($payload));
            }
        }
    }
}
