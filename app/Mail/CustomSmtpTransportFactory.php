<?php

namespace App\Mail;

use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Mailer\Transport\Smtp\Stream\SocketStream;
use Illuminate\Support\Facades\Log;

class CustomSmtpTransportFactory
{
    public static function create(array $config)
    {
        // ------------------------------------------------------------------
        // STRATEGY: Use external hostname (smtp.hostinger.com)
        // The "SuppressingSocketStream" error is fixed - now test if firewall still blocks
        // ------------------------------------------------------------------
        
        $host = $config['host'] ?? 'smtp.hostinger.com';
        $port = $config['port'] ?? 465;
        $encryption = ($config['encryption'] ?? 'ssl') === 'ssl' || $port === 465;

        Log::info("🔌 CustomFactory: Connecting to SMTP", [
            'host' => $host,
            'port' => $port,
            'encryption' => $encryption,
            'username' => $config['username'] ?? 'not set',
            'config_host' => $config['host'] ?? 'not set',
            'config_port' => $config['port'] ?? 'not set',
        ]);

        // 1. Create Transport
        $transport = new EsmtpTransport($host, $port, $encryption);

        // 2. Set Credentials
        $transport->setUsername($config['username']);
        $transport->setPassword($config['password']);

        // 3. FORCE HELO DOMAIN (Crucial for "Identity Mismatch" errors)
        $transport->setLocalDomain('portallogistice.com');

        // 4. CONFIGURE STREAM OPTIONS (Standard PHP Arrays - No Custom Classes)
        // We disable SSL checks because "127.0.0.1" won't match the cert.
        $streamOptions = [
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true,
            ],
        ];
        
        // Apply options directly using SocketStream's setStreamOptions method
        $stream = $transport->getStream();
        if ($stream instanceof SocketStream) {
            $stream->setStreamOptions($streamOptions);
        }

        // Also set global SSL context as fallback
        stream_context_set_default([
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true,
            ]
        ]);

        return $transport;
    }
}
