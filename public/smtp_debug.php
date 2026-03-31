<?php
// public/smtp_debug.php
// Standalone SMTP Debug Script - Bypasses Laravel completely
// Access via: https://shellafood.com/smtp_debug.php

// 1. Load Composer Autoloader
require __DIR__ . '/../vendor/autoload.php';

use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Mailer\Transport\Smtp\Stream\SocketStream;
use Symfony\Component\Mime\Email;

// Enable error reporting to see issues on screen
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header('Content-Type: text/html; charset=utf-8');

echo "<!DOCTYPE html><html><head><title>SMTP Debug Protocol</title>";
echo "<style>body{font-family:monospace;padding:20px;} .success{color:green;} .error{color:red;} .warning{color:orange;} pre{background:#f5f5f5;padding:10px;overflow:auto;}</style>";
echo "</head><body>";
echo "<h1>🔍 SMTP Debug Protocol</h1>";
echo "<p><strong>Purpose:</strong> Isolate SMTP issue by bypassing Laravel completely</p>";
echo "<hr>";

// 2. CONFIGURATION
// Strategy: Use hostname but force IPv4 resolution via /etc/hosts override or DNS
// If direct IP doesn't work due to SSL CN verification, we'll use hostname with IPv4 preference
$hostIp = '172.65.255.143'; // Direct IPv4 address (bypasses DNS/IPv6)
$hostname = 'smtp.hostinger.com'; // Original hostname
$port = 465;

// Try using hostname first (with forced IPv4 via DNS override)
// If that fails, fall back to IP with error suppression
$host = $hostname; // Start with hostname (SSL CN will match)
$useDirectIp = false; // Flag to switch to IP if hostname fails
$user = 'info@portallogistice.com';
$pass = '5dA^j|;U'; // The exact password
$testRecipient = 'nwsir123@gmail.com';

// 3. ENVIRONMENT DIAGNOSTICS
echo "<h3>1. Environment Check</h3>";
echo "<strong>PHP Version:</strong> " . phpversion() . "<br>";
echo "<strong>PHP SAPI:</strong> " . php_sapi_name() . "<br>";
echo "<strong>Server IP:</strong> " . ($_SERVER['SERVER_ADDR'] ?? 'N/A') . "<br>";
echo "<strong>Hostname:</strong> " . gethostname() . "<br>";

// DNS Resolution Test (for reference)
echo "<strong>Using Direct IPv4:</strong> <code>$host</code> (bypassing DNS)<br>";
$ipv4 = gethostbyname($hostname);
echo "<strong>Original Hostname:</strong> $hostname<br>";
echo "<strong>Resolved IPv4:</strong> " . ($ipv4 === $hostname ? "❌ Could not resolve" : $ipv4) . "<br>";

// Check all IPs for original hostname (for diagnostic purposes)
$allIPs = dns_get_record($hostname, DNS_A + DNS_AAAA);
if ($allIPs) {
    echo "<strong>All DNS Records for $hostname:</strong><br>";
    foreach ($allIPs as $record) {
        if (isset($record['ip'])) {
            echo "&nbsp;&nbsp;- A Record (IPv4): " . $record['ip'] . "<br>";
        }
        if (isset($record['ipv6'])) {
            echo "&nbsp;&nbsp;- AAAA Record (IPv6): " . $record['ipv6'] . " <span class='warning'>⚠️ This is being bypassed</span><br>";
        }
    }
} else {
    echo "<strong>DNS Resolution:</strong> <span class='warning'>Could not query (but we're using IP directly anyway)</span><br>";
}

// Check Password Integrity (Hex Dump)
$hexPass = bin2hex($pass);
$expectedHex = '3564415e6a7c3b55';
echo "<strong>Password Hex (Web):</strong> <code>$hexPass</code><br>";
echo "<strong>Expected Hex (CLI):</strong> <code>$expectedHex</code><br>";
if ($hexPass === $expectedHex) {
    echo "<span class='success'>✅ Password integrity matches CLI.</span><br>";
} else {
    echo "<span class='error'>❌ Password CORRUPTED. Character encoding issue detected!</span><br>";
    echo "<strong>Difference:</strong> Web environment is mangling special characters (^ or |)<br>";
}

echo "<hr>";

// 4. SSL Context Setup
echo "<h3>2. SSL Context Configuration</h3>";
stream_context_set_default([
    'ssl' => [
        'verify_peer' => false,
        'verify_peer_name' => false,
        'allow_self_signed' => true,
    ],
    'socket' => [
        'bindto' => '0.0.0.0:0', // Force IPv4
    ]
]);
echo "<span class='success'>✅ SSL context configured (peer verification disabled, IPv4 forced)</span><br>";
echo "<hr>";

// 5. TRANSPORT CREATION & CONNECTION TEST
echo "<h3>3. Transport Creation & Authentication Test</h3>";

try {
    // CRITICAL: Set SSL context BEFORE creating transport
    // This must be done globally to ensure stream_socket_client() uses it
    // When connecting to IP directly, we must completely disable peer verification
    stream_context_set_default([
        'ssl' => [
            'verify_peer' => false,
            'verify_peer_name' => false,
            'allow_self_signed' => true,
            'peer_name' => $hostname, // SNI hostname for certificate
        ],
        'socket' => [
            'bindto' => '0.0.0.0:0', // Force IPv4
        ]
    ]);
    echo "<span class='success'>✅ Global SSL context set BEFORE transport creation</span><br>";
    
    // 🚨 CRITICAL: Use IP address DIRECTLY - Do NOT use hostname
    // Server resolves hostname to IPv6 first (dual stack), which fails
    // Must use IP directly to bypass DNS resolution entirely
    echo "<strong>Connection strategy:</strong> Using IP address DIRECTLY <code>$hostIp</code><br>";
    echo "<strong>Note:</strong> Using IP bypasses DNS resolution (prevents IPv6 connection)<br>";
    $transport = new EsmtpTransport($hostIp, $port, true); // true = TLS/SSL, use IP directly
    
    // Set credentials
    $transport->setUsername($user);
    $transport->setPassword($pass);
    
    // 🚀 CRITICAL: Force HELO/EHLO identity
    $transport->setLocalDomain('portallogistice.com');
    echo "<span class='success'>✅ Transport created</span><br>";
    echo "<span class='success'>✅ Credentials set (username: $user)</span><br>";
    echo "<span class='success'>✅ Local domain forced to: portallogistice.com (HELO/EHLO)</span><br>";
    
    // Apply stream options via reflection (same as factory)
    // This is CRITICAL - must be done before transport->start()
    try {
        $reflection = new ReflectionClass($transport);
        $stream = null;
        
        if ($reflection->hasProperty('stream')) {
            $streamProperty = $reflection->getProperty('stream');
            $streamProperty->setAccessible(true);
            $stream = $streamProperty->getValue($transport);
            
            if ($stream instanceof SocketStream) {
                $streamReflection = new ReflectionClass($stream);
                
                // Set streamContextOptions - this gets merged when initialize() is called
                if ($streamReflection->hasProperty('streamContextOptions')) {
                    $optionsProperty = $streamReflection->getProperty('streamContextOptions');
                    $optionsProperty->setAccessible(true);
                    
                    $existingOptions = $optionsProperty->getValue($stream) ?? [];
                    
                    // CRITICAL: These options override the default SSL verification
                    $existingOptions['socket'] = [
                        'bindto' => '0.0.0.0:0', // Force IPv4
                    ];
                    // CRITICAL: Completely disable SSL verification
                    // When connecting to IP directly, PHP may still try to verify CN
                    // Setting peer_name helps with SNI but we disable all verification
                    $existingOptions['ssl'] = [
                        'verify_peer' => false,
                        'verify_peer_name' => false,
                        'allow_self_signed' => true,
                        'peer_name' => $hostname, // SNI hostname for correct certificate lookup
                        // Note: PHP may still verify CN when connecting to IP
                        // If this fails, we may need error suppression or custom SocketStream
                    ];
                    
                    $optionsProperty->setValue($stream, $existingOptions);
                    echo "<span class='success'>✅ Stream context options applied via reflection (IPv4 + SSL disabled)</span><br>";
                }
                
                // Also try to set host for SNI if there's a method
                if (method_exists($stream, 'setHost')) {
                    // Don't call setHost - it might override our IP
                }
            }
        }
    } catch (Exception $e) {
        echo "<span class='error'>❌ Could not set stream options via reflection: " . $e->getMessage() . "</span><br>";
        echo "<span class='warning'>Will rely on global stream_context_set_default only</span><br>";
    }
    
    echo "<br><strong>Attempting SMTP connection and authentication...</strong><br>";
    
    // Test connection (this will trigger HELO/EHLO and AUTH)
    $transport->start();
    
    echo "<span class='success'>✅ Transport started successfully (HELO/EHLO + AUTH accepted!)</span><br>";
    echo "<hr>";

    // 6. EMAIL SENDING TEST
    echo "<h3>4. Email Sending Test</h3>";
    
    $email = (new Email())
        ->from(new \Symfony\Component\Mime\Address($user, 'Portal Logistics'))
        ->to($testRecipient)
        ->subject('SMTP Debug via Standalone Script - ' . date('Y-m-d H:i:s'))
        ->text('If you receive this email, the Web Environment is capable of sending emails successfully!')
        ->html('<p>If you receive this email, the <strong>Web Environment</strong> is capable of sending emails successfully!</p><p>This bypasses Laravel completely.</p>');

    $transport->send($email);
    
    echo "<span class='success'>✅ Email sent successfully!</span><br>";
    echo "<strong>Recipient:</strong> $testRecipient<br>";
    echo "<strong>Time:</strong> " . date('Y-m-d H:i:s') . "<br>";
    echo "<hr>";
    echo "<h2 class='success'>🎉 SUCCESS: Web environment CAN send emails!</h2>";
    echo "<p>If this works but Laravel API doesn't, the issue is in Laravel configuration/caching.</p>";

} catch (\Exception $e) {
    echo "<hr>";
    echo "<h2 class='error'>❌ FATAL ERROR</h2>";
    echo "<table border='1' cellpadding='10' style='border-collapse:collapse;'>";
    echo "<tr><td><strong>Exception Type:</strong></td><td>" . get_class($e) . "</td></tr>";
    echo "<tr><td><strong>Error Message:</strong></td><td><span class='error'>" . htmlspecialchars($e->getMessage()) . "</span></td></tr>";
    echo "<tr><td><strong>Error Code:</strong></td><td>" . ($e->getCode() ?: 'N/A') . "</td></tr>";
    echo "<tr><td><strong>File:</strong></td><td>" . $e->getFile() . ":" . $e->getLine() . "</td></tr>";
    echo "</table>";
    
    echo "<h3>Full Stack Trace:</h3>";
    echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
    
    // Check for specific error patterns
    if (strpos($e->getMessage(), '535') !== false) {
        echo "<div style='background:#ffe6e6;padding:15px;margin:10px 0;border-left:4px solid red;'>";
        echo "<h3>🔍 Error 535 Analysis:</h3>";
        echo "<p><strong>This is an authentication failure.</strong></p>";
        echo "<ul>";
        echo "<li>If password hex matched: Issue is likely HELO/EHLO identity mismatch (fixed above)</li>";
        echo "<li>If password hex didn't match: Password encoding corruption in web environment</li>";
        echo "<li>Could also be: Hostinger firewall blocking web server IP</li>";
        echo "</ul>";
        echo "</div>";
    }
    
    if (strpos($e->getMessage(), 'certificate') !== false || strpos($e->getMessage(), 'SSL') !== false) {
        echo "<div style='background:#fff3cd;padding:15px;margin:10px 0;border-left:4px solid orange;'>";
        echo "<h3>🔍 SSL Certificate Issue:</h3>";
        echo "<p>SSL connection problem detected. This should be handled by the context options above.</p>";
        echo "</div>";
    }
}

echo "<hr>";
echo "<p><small>Debug script executed at: " . date('Y-m-d H:i:s') . "</small></p>";
echo "</body></html>";
