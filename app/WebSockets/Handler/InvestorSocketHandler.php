<?php

namespace App\WebSockets\Handler;

use App\WebSockets\ClientInvestorConnections;
use App\Models\Order;
use Ratchet\ConnectionInterface;
use Ratchet\RFC6455\Messaging\MessageInterface;
use Ratchet\WebSocket\MessageComponentInterface;

class InvestorSocketHandler implements MessageComponentInterface
{
    public function onMessage(ConnectionInterface $from, MessageInterface $msg)
    {


    }

    public function onOpen(ConnectionInterface $conn)
    {
        $query = $conn->httpRequest->getUri()->getQuery();
        parse_str($query, $params);
        if (isset($params['national_id'])) {
            $key = $params['national_id'];
            ClientInvestorConnections::add($key, $conn);
        }
    }

    public function onClose(ConnectionInterface $conn)
    {
        foreach (ClientInvestorConnections::all() as $key => $connection) {
            if ($connection === $conn) {
                ClientInvestorConnections::remove($key);
                break;
            }
        }
    }

    public function onError(ConnectionInterface $conn, \Exception $e)
    {
        echo "Error: {$e->getMessage()}\n";
        $conn->close();
        foreach (ClientInvestorConnections::all() as $key => $connection) {
            if ($connection === $conn) {
                ClientInvestorConnections::remove($key);
                break;
            }
        }
    }

    public static function sendOrderUpdate($national_id, $code)
    {
        // Send to user by national_id if available
        if (isset($national_id) && isset($code)) {
            $userConn = ClientInvestorConnections::get($national_id);
            if ($userConn) {
                $payload = [
                    'national_id' => $national_id,
                    'code' => $code,
                    'type' => 'code_update',
                ];
                $userConn->send(json_encode($payload));
            }
        }
    }
}
