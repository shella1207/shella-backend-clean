<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Security Alert - {{ $severity }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
        }
        .header {
            background-color: {{ $severity === 'HIGH' ? '#dc3545' : ($severity === 'MEDIUM' ? '#ffc107' : '#28a745') }};
            color: white;
            padding: 20px;
            text-align: center;
            border-radius: 5px 5px 0 0;
        }
        .content {
            background-color: #f8f9fa;
            padding: 20px;
            border: 1px solid #dee2e6;
            border-radius: 0 0 5px 5px;
        }
        .alert-box {
            background-color: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 4px;
            padding: 15px;
            margin: 15px 0;
        }
        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
        }
        .info-table th, .info-table td {
            border: 1px solid #dee2e6;
            padding: 8px;
            text-align: left;
        }
        .info-table th {
            background-color: #e9ecef;
            font-weight: bold;
        }
        .footer {
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #dee2e6;
            font-size: 12px;
            color: #6c757d;
        }
        .severity-high { color: #dc3545; font-weight: bold; }
        .severity-medium { color: #ffc107; font-weight: bold; }
        .severity-low { color: #28a745; font-weight: bold; }
    </style>
</head>
<body>
    <div class="header">
        <h1>🚨 SECURITY ALERT</h1>
        <h2>Severity: <span class="severity-{{ strtolower($severity) }}">{{ $severity }}</span></h2>
    </div>

    <div class="content">
        <div class="alert-box">
            <strong>⚠️ IMPORTANT:</strong> A security event has been detected on your Laravel dashboard. 
            Please review the details below and take appropriate action.
        </div>

        <h3>Event Details</h3>
        <table class="info-table">
            <tr>
                <th>Event Type</th>
                <td>{{ ucwords(str_replace('_', ' ', $event)) }}</td>
            </tr>
            <tr>
                <th>Severity Level</th>
                <td class="severity-{{ strtolower($severity) }}">{{ $severity }}</td>
            </tr>
            <tr>
                <th>Timestamp</th>
                <td>{{ $timestamp }}</td>
            </tr>
            <tr>
                <th>IP Address</th>
                <td>{{ $ip_address }}</td>
            </tr>
            <tr>
                <th>Request URL</th>
                <td>{{ $request_url }}</td>
            </tr>
            <tr>
                <th>User Agent</th>
                <td>{{ $user_agent }}</td>
            </tr>
        </table>

        @if(!empty($data))
        <h3>Additional Data</h3>
        <div style="background-color: #f8f9fa; padding: 10px; border-radius: 4px; font-family: monospace; font-size: 12px;">
            <pre>{{ json_encode($data, JSON_PRETTY_PRINT) }}</pre>
        </div>
        @endif

        <h3>Recommended Actions</h3>
        <ul>
            @if($severity === 'HIGH')
                <li>🔴 <strong>IMMEDIATE ACTION REQUIRED</strong> - Review and block suspicious IP addresses</li>
                <li>🔴 Check for unauthorized access or data breaches</li>
                <li>🔴 Review server logs for additional suspicious activity</li>
                <li>🔴 Consider implementing additional security measures</li>
            @elseif($severity === 'MEDIUM')
                <li>🟡 Monitor the situation closely</li>
                <li>🟡 Review security logs for patterns</li>
                <li>🟡 Consider implementing rate limiting if not already in place</li>
                <li>🟡 Update security policies if necessary</li>
            @else
                <li>🟢 Monitor for any escalation</li>
                <li>🟢 Review security logs periodically</li>
                <li>🟢 Ensure security measures are properly configured</li>
            @endif
        </ul>

        <div class="footer">
            <p><strong>This is an automated security alert from your Laravel dashboard.</strong></p>
            <p>If you have any questions or need assistance, please contact your system administrator.</p>
            <p>Generated at: {{ $timestamp }}</p>
        </div>
    </div>
</body>
</html>
