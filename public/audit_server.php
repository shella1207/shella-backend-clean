<?php
// public/audit_server.php
// Ultimate SMTP Infrastructure Audit Script
// Bypasses Laravel completely to diagnose server-level issues

header('Content-Type: text/html; charset=utf-8');

echo "<!DOCTYPE html><html><head><title>🕵️ SMTP Infrastructure Audit</title>";
echo "<style>body{font-family:monospace;padding:20px;background:#f5f5f5;} .success{color:green;font-weight:bold;} .error{color:red;font-weight:bold;} .warning{color:orange;font-weight:bold;} .info{color:blue;} h1{color:#333;} h3{background:#ddd;padding:10px;border-left:4px solid #666;} table{border-collapse:collapse;width:100%;margin:10px 0;} th,td{border:1px solid #ddd;padding:8px;text-align:left;} th{background:#333;color:white;}</style>";
echo "</head><body>";
echo "<h1>🕵️ SMTP Infrastructure Audit</h1>";
echo "<p><strong>Purpose:</strong> Diagnose server-level SMTP issues by bypassing Laravel completely</p>";
echo "<hr>";

// 1. IDENTIFY THE SERVER
echo "<h3>1. Who am I? (Server Identity)</h3>";
echo "<table>";
echo "<tr><th>Property</th><th>Value</th></tr>";
echo "<tr><td>PHP Version</td><td>" . phpversion() . "</td></tr>";
echo "<tr><td>PHP SAPI</td><td>" . php_sapi_name() . "</td></tr>";
echo "<tr><td>PHP User</td><td>" . get_current_user() . " (UID: " . getmyuid() . ", GID: " . getmygid() . ")</td></tr>";
echo "<tr><td>Server Hostname</td><td>" . gethostname() . "</td></tr>";
echo "<tr><td>Server IP (Internal)</td><td>" . ($_SERVER['SERVER_ADDR'] ?? 'N/A') . "</td></tr>";
echo "<tr><td>Public IP (Outbound)</td><td>";

try {
    $publicIp = @file_get_contents('https://api.ipify.org', false, stream_context_create(['http' => ['timeout' => 5]]));
    if ($publicIp) {
        echo $publicIp;
        echo " <span class='info'>(" . ($publicIp === $_SERVER['SERVER_ADDR'] ?? '' ? 'Matches internal' : 'Different from internal') . ")</span>";
    } else {
        echo "<span class='error'>Could not determine</span>";
    }
} catch (Exception $e) {
    echo "<span class='error'>Error: " . $e->getMessage() . "</span>";
}
echo "</td></tr>";

// Check if behind proxy
if (isset($_SERVER['HTTP_CF_CONNECTING_IP']) || isset($_SERVER['HTTP_X_FORWARDED_FOR'])) {
    echo "<tr><td>Proxy Detected</td><td><span class='warning'>⚠️ YES - Cloudflare/Proxy detected</span></td></tr>";
    echo "<tr><td>Real IP (from proxy)</td><td>" . ($_SERVER['HTTP_CF_CONNECTING_IP'] ?? $_SERVER['HTTP_X_FORWARDED_FOR'] ?? 'N/A') . "</td></tr>";
} else {
    echo "<tr><td>Proxy Detected</td><td><span class='success'>✅ NO</span></td></tr>";
}

echo "</table>";

// 2. CHECK DNS RESOLUTION
echo "<h3>2. DNS Resolution (GoDaddy/Cloudflare Check)</h3>";
$host = 'smtp.hostinger.com';
$ip4 = gethostbyname($host);
$allDnsRecords = @dns_get_record($host, DNS_A + DNS_AAAA + DNS_MX);

echo "<table>";
echo "<tr><th>Record Type</th><th>Value</th></tr>";
echo "<tr><td>Target Hostname</td><td>$host</td></tr>";
echo "<tr><td>IPv4 (gethostbyname)</td><td>$ip4 " . ($ip4 === $host ? "<span class='error'>❌ Failed to resolve</span>" : "<span class='success'>✅</span>") . "</td></tr>";

$ipv6Found = false;
$ipv6Address = null;

if ($allDnsRecords) {
    foreach ($allDnsRecords as $record) {
        if (isset($record['ip'])) {
            echo "<tr><td>A Record (IPv4)</td><td>" . $record['ip'] . "</td></tr>";
        }
        if (isset($record['ipv6'])) {
            $ipv6Found = true;
            $ipv6Address = $record['ipv6'];
            echo "<tr><td>AAAA Record (IPv6)</td><td><span class='warning'>⚠️ " . $record['ipv6'] . "</span></td></tr>";
        }
        if (isset($record['target'])) {
            echo "<tr><td>MX Record</td><td>" . $record['target'] . " (Priority: " . ($record['pri'] ?? 'N/A') . ")</td></tr>";
        }
    }
}

if (!$ipv6Found) {
    echo "<tr><td>IPv6 Records</td><td><span class='success'>✅ None found</span></td></tr>";
} else {
    echo "<tr><td colspan='2'><span class='warning'>⚠️ WARNING: IPv6 detected. PHP may prefer this. Hostinger may block IPv6 connections.</span></td></tr>";
}

echo "</table>";

// 3. NETWORK & FIREWALL TEST
echo "<h3>3. Firewall Connectivity Test</h3>";
$ports = [465 => 'SSL', 587 => 'TLS'];
$connectivityResults = [];

foreach ($ports as $port => $type) {
    echo "<strong>Testing Port $port ($type)...</strong><br>";
    
    // Test IPv4
    echo "&nbsp;&nbsp;IPv4 ($ip4): ";
    $context = stream_context_create([
        'socket' => [
            'bindto' => '0.0.0.0:0', // Force IPv4
        ],
    ]);
    $socket = @stream_socket_client("ssl://$ip4:$port", $errno, $errstr, 5, STREAM_CLIENT_CONNECT, $context);
    if ($socket) {
        echo "<span class='success'>✅ OPEN</span><br>";
        fclose($socket);
        $connectivityResults["ipv4_$port"] = true;
    } else {
        echo "<span class='error'>❌ BLOCKED (Error $errno: $errstr)</span><br>";
        $connectivityResults["ipv4_$port"] = false;
    }
    
    // Test hostname (may resolve to IPv6)
    if ($port === 465) { // Only test SSL port
        echo "&nbsp;&nbsp;Hostname ($host): ";
        $socket = @stream_socket_client("ssl://$host:$port", $errno, $errstr, 5);
        if ($socket) {
            echo "<span class='success'>✅ OPEN</span><br>";
            fclose($socket);
            $connectivityResults["hostname_$port"] = true;
        } else {
            echo "<span class='error'>❌ BLOCKED (Error $errno: $errstr)</span><br>";
            echo "&nbsp;&nbsp;&nbsp;&nbsp;<em>Diagnosis: If hostname fails but IPv4 works, DNS is resolving to IPv6 which is blocked.</em><br>";
            $connectivityResults["hostname_$port"] = false;
        }
    }
    
    echo "<br>";
}

// 4. AUTHENTICATION SIMULATION
echo "<h3>4. Authentication Trace (Raw SMTP)</h3>";
$user = 'info@portallogistice.com';
$pass = '5dA^j|;U';

function test_auth($ip, $port, $user, $pass) {
    $result = [];
    $result['ip'] = $ip;
    $result['port'] = $port;
    
    // Set SSL context to disable verification
    $context = stream_context_create([
        'ssl' => [
            'verify_peer' => false,
            'verify_peer_name' => false,
            'allow_self_signed' => true,
        ],
        'socket' => [
            'bindto' => '0.0.0.0:0', // Force IPv4
        ]
    ]);
    
    $socket = @stream_socket_client("ssl://$ip:$port", $errno, $errstr, 10, STREAM_CLIENT_CONNECT, $context);
    
    if (!$socket) {
        $result['status'] = 'connection_failed';
        $result['error'] = "Connection Failed: $errno - $errstr";
        return $result;
    }
    
    // Read Greeting
    $res = fgets($socket, 512);
    $result['greeting'] = trim($res);
    if (substr($res, 0, 3) != '220') {
        fclose($socket);
        $result['status'] = 'bad_greeting';
        return $result;
    }
    
    // Send EHLO
    fputs($socket, "EHLO portallogistice.com\r\n");
    $heloResponse = '';
    while ($line = fgets($socket, 512)) {
        $heloResponse .= trim($line) . "\n";
        if (substr($line, 3, 1) == ' ') break; // Last line of multi-line response
    }
    $result['ehlo_response'] = $heloResponse;
    
    // Auth Login
    fputs($socket, "AUTH LOGIN\r\n");
    $res = fgets($socket, 512);
    $result['auth_init'] = trim($res);
    if (substr($res, 0, 3) != '334') {
        fclose($socket);
        $result['status'] = 'auth_rejected';
        return $result;
    }
    
    // Send Username
    fputs($socket, base64_encode($user) . "\r\n");
    $res = fgets($socket, 512);
    $result['username_response'] = trim($res);
    if (substr($res, 0, 3) != '334') {
        fclose($socket);
        $result['status'] = 'username_rejected';
        return $result;
    }
    
    // Send Password
    fputs($socket, base64_encode($pass) . "\r\n");
    $res = fgets($socket, 512);
    $result['password_response'] = trim($res);
    
    fclose($socket);
    
    if (substr($res, 0, 3) == '235') {
        $result['status'] = 'success';
        return $result;
    } else {
        $result['status'] = 'auth_failed';
        return $result;
    }
}

// Test against IPv4
echo "<strong>Testing Authentication vs IPv4 ($ip4:465)</strong><br>";
$authResult = test_auth($ip4, 465, $user, $pass);

echo "<table>";
echo "<tr><th>Step</th><th>Result</th></tr>";
echo "<tr><td>Connection</td><td>" . ($authResult['status'] === 'connection_failed' ? "<span class='error'>❌ " . ($authResult['error'] ?? 'Failed') . "</span>" : "<span class='success'>✅ Connected</span>") . "</td></tr>";

if (isset($authResult['greeting'])) {
    echo "<tr><td>Server Greeting</td><td>" . htmlspecialchars($authResult['greeting']) . "</td></tr>";
}
if (isset($authResult['ehlo_response'])) {
    echo "<tr><td>EHLO Response</td><td><pre>" . htmlspecialchars($authResult['ehlo_response']) . "</pre></td></tr>";
}
if (isset($authResult['auth_init'])) {
    echo "<tr><td>AUTH LOGIN</td><td>" . htmlspecialchars($authResult['auth_init']) . "</td></tr>";
}
if (isset($authResult['username_response'])) {
    echo "<tr><td>Username</td><td>" . htmlspecialchars($authResult['username_response']) . "</td></tr>";
}
if (isset($authResult['password_response'])) {
    $passwordStatus = substr($authResult['password_response'], 0, 3);
    if ($passwordStatus == '235') {
        echo "<tr><td>Password</td><td><span class='success'>✅ " . htmlspecialchars($authResult['password_response']) . " (AUTH SUCCESS!)</span></td></tr>";
    } else {
        echo "<tr><td>Password</td><td><span class='error'>❌ " . htmlspecialchars($authResult['password_response']) . " (AUTH FAILED)</span></td></tr>";
    }
}

echo "</table>";

// 5. PHP CONFIGURATION
echo "<h3>5. PHP Configuration (SMTP Related)</h3>";
echo "<table>";
echo "<tr><th>Setting</th><th>Value</th></tr>";

$smtpSettings = [
    'sendmail_path',
    'SMTP',
    'smtp_port',
    'disable_functions',
    'allow_url_fopen',
    'default_socket_timeout',
];

foreach ($smtpSettings as $setting) {
    $value = ini_get($setting);
    if ($value === false) {
        $value = '<em>Not set</em>';
    }
    echo "<tr><td>$setting</td><td>" . htmlspecialchars($value) . "</td></tr>";
}

// Check for disabled functions
$disabled = ini_get('disable_functions');
if ($disabled) {
    $disabledArray = explode(',', $disabled);
    $criticalFunctions = ['fsockopen', 'pfsockopen', 'stream_socket_client', 'socket_create'];
    foreach ($criticalFunctions as $func) {
        if (in_array(trim($func), $disabledArray)) {
            echo "<tr><td>Critical Function</td><td><span class='error'>❌ $func is DISABLED!</span></td></tr>";
        }
    }
}

echo "</table>";

// 6. DIAGNOSIS & RECOMMENDATIONS
echo "<h3>6. Diagnosis & Recommendations</h3>";

$diagnosis = [];

// Check proxy
if (isset($_SERVER['HTTP_CF_CONNECTING_IP']) || isset($_SERVER['HTTP_X_FORWARDED_FOR'])) {
    $diagnosis[] = [
        'issue' => 'Cloudflare/Proxy Detected',
        'impact' => 'Hostinger sees Cloudflare IP, not your server IP. May block based on Cloudflare IP.',
        'fix' => 'Disable "Orange Cloud" (Proxy) for mail subdomain in Cloudflare, or whitelist Cloudflare IPs in Hostinger'
    ];
}

// Check IPv6
if ($ipv6Found) {
    if (!$connectivityResults['ipv4_465'] && !$connectivityResults['hostname_465']) {
        $diagnosis[] = [
            'issue' => 'IPv6 Preferred but Blocked',
            'impact' => 'PHP resolves to IPv6 which Hostinger blocks. IPv4 works but PHP prefers IPv6.',
            'fix' => 'Force IPv4 connection by using IP address directly (172.65.255.143) instead of hostname'
        ];
    }
}

// Check firewall
if (!$connectivityResults['ipv4_465']) {
    $diagnosis[] = [
        'issue' => 'Firewall Blocking Port 465',
        'impact' => 'Cannot connect to SMTP server. PHP-FPM processes may be restricted.',
        'fix' => 'Contact Hostinger support to allow outbound SMTP from your server IP (178.16.137.215)'
    ];
}

// Check authentication
if ($authResult['status'] === 'auth_failed') {
    $diagnosis[] = [
        'issue' => 'Authentication Failure (535)',
        'impact' => 'Connection succeeds but authentication fails. Password may be wrong or IP not whitelisted.',
        'fix' => 'Verify credentials and contact Hostinger to whitelist your server IP for SMTP authentication'
    ];
}

if ($authResult['status'] === 'success') {
    echo "<p><span class='success'>✅ AUTHENTICATION WORKS IN THIS CONTEXT!</span></p>";
    echo "<p>This means the server CAN authenticate. The issue is Laravel-specific or PHP-FPM configuration.</p>";
}

if (empty($diagnosis)) {
    echo "<p><span class='success'>✅ No obvious server-level issues detected. Check Laravel configuration.</span></p>";
} else {
    echo "<table>";
    echo "<tr><th>Issue</th><th>Impact</th><th>Recommended Fix</th></tr>";
    foreach ($diagnosis as $item) {
        echo "<tr>";
        echo "<td><span class='warning'>⚠️ " . htmlspecialchars($item['issue']) . "</span></td>";
        echo "<td>" . htmlspecialchars($item['impact']) . "</td>";
        echo "<td>" . htmlspecialchars($item['fix']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
}

echo "<hr>";
echo "<p><small>Audit executed at: " . date('Y-m-d H:i:s') . " | PHP SAPI: " . php_sapi_name() . "</small></p>";
echo "</body></html>";
