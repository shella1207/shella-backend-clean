<?php

namespace App\WebSockets;

use Ratchet\ConnectionInterface;

class ClientInvestorConnections
{
    protected static $connections = [];

    public static function add($key, ConnectionInterface $connection)
    {
        self::$connections[$key] = $connection;
    }

    public static function remove($key)
    {
        unset(self::$connections[$key]);
    }

    public static function get($key)
    {
        return self::$connections[$key] ?? null;
    }

    public static function all()
    {
        return self::$connections;
    }
}
