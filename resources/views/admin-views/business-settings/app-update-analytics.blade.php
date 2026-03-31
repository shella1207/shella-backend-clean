@extends('layouts.admin.app')

@section('title', 'App Update Analytics')

@push('css_or_js')
<style>
    .analytics-card {
        background: #fff;
        border-radius: 10px;
        padding: 20px;
        margin-bottom: 20px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }
    .version-badge {
        display: inline-block;
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: bold;
    }
    .version-latest { background: #28a745; color: white; }
    .version-old { background: #ffc107; color: black; }
    .version-very-old { background: #dc3545; color: white; }
    .stat-number {
        font-size: 2rem;
        font-weight: bold;
        color: #007bff;
    }
</style>
@endpush

@section('content')
<div class="content container-fluid">
    <!-- Page Header -->
    <div class="page-header d-flex flex-wrap align-items-center justify-content-between">
        <h1 class="page-header-title">
            <span class="page-header-icon">
                <i class="tio-chart-pie" style="font-size: 26px;"></i>
            </span>
            <span>App Update Analytics</span>
        </h1>
    </div>


    <!-- Overall Statistics -->
    <div class="row mb-4">
        <div class="col-md-2">
            <div class="analytics-card text-center">
                <div class="stat-number">{{ $userVersionStats['total_users'] ?? 0 }}</div>
                <small class="text-muted">Total Users</small>
            </div>
        </div>
        <div class="col-md-2">
            <div class="analytics-card text-center">
                <div class="stat-number">{{ $userVersionStats['users_with_fcm'] ?? 0 }}</div>
                <small class="text-muted">Users with FCM</small>
            </div>
        </div>
        <div class="col-md-2">
            <div class="analytics-card text-center">
                <div class="stat-number text-success">{{ $userVersionStats['android_users'] ?? 0 }}</div>
                <small class="text-muted">Android Users</small>
            </div>
        </div>
        <div class="col-md-2">
            <div class="analytics-card text-center">
                <div class="stat-number text-info">{{ $userVersionStats['ios_users'] ?? 0 }}</div>
                <small class="text-muted">iOS Users</small>
            </div>
        </div>
        <div class="col-md-2">
            <div class="analytics-card text-center">
                <div class="stat-number">{{ $totalNotificationsSent ?? $notificationLogs->count() }}</div>
                <small class="text-muted">Notifications Sent</small>
            </div>
        </div>
        <div class="col-md-2">
            <div class="analytics-card text-center">
                <div class="stat-number">{{ $recentVersionChanges->count() ?? 0 }}</div>
                <small class="text-muted">Version Updates</small>
            </div>
        </div>
    </div>

    <!-- Version Overview Cards -->
    <div class="row">
        <div class="col-md-6">
            <div class="analytics-card">
                <h5 class="mb-3">
                    <img src="{{asset('/public/assets/admin/img/andriod.png')}}" class="mr-2" alt="">
                    Android Version Status
                </h5>
                <div class="row">
                    <div class="col-6">
                        <div class="stat-number">{{ $userVersionStats['android']['total_users'] ?? 0 }}</div>
                        <small class="text-muted">Users with FCM</small>
                    </div>
                    <div class="col-6">
                        <div class="text-right">
                            <span class="version-badge version-latest">{{ $userVersionStats['android']['latest_version'] ?? 'N/A' }}</span>
                            <br><small class="text-muted">Latest Version</small>
                        </div>
                    </div>
                </div>
                <hr>
                <div class="row">
                    <div class="col-6">
                        <small class="text-muted">Min Supported:</small><br>
                        <span class="version-badge version-old">{{ $userVersionStats['android']['min_supported'] ?? 'N/A' }}</span>
                    </div>
                    <div class="col-6 text-right">
                        <a href="{{ route('admin.business-settings.app-settings') }}" class="btn btn-sm btn-primary">Manage Versions</a>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-6">
            <div class="analytics-card">
                <h5 class="mb-3">
                    <img src="{{asset('/public/assets/admin/img/ios.png')}}" class="mr-2" alt="">
                    iOS Version Status
                </h5>
                <div class="row">
                    <div class="col-6">
                        <div class="stat-number">{{ $userVersionStats['ios']['total_users'] ?? 0 }}</div>
                        <small class="text-muted">Users with FCM</small>
                    </div>
                    <div class="col-6">
                        <div class="text-right">
                            <span class="version-badge version-latest">{{ $userVersionStats['ios']['latest_version'] ?? 'N/A' }}</span>
                            <br><small class="text-muted">Latest Version</small>
                        </div>
                    </div>
                </div>
                <hr>
                <div class="row">
                    <div class="col-6">
                        <small class="text-muted">Min Supported:</small><br>
                        <span class="version-badge version-old">{{ $userVersionStats['ios']['min_supported'] ?? 'N/A' }}</span>
                    </div>
                    <div class="col-6 text-right">
                        <a href="{{ route('admin.business-settings.app-settings') }}" class="btn btn-sm btn-primary">Manage Versions</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Comprehensive Update Analytics -->
    <div class="analytics-card">
        <h5 class="mb-3">📊 Comprehensive Update Analytics</h5>
        
        <!-- Section 1: User Version Distribution -->
        <div class="mb-4">
            <h6 class="text-primary">📱 User Version Distribution</h6>
            <div class="row">
                <div class="col-md-6">
                    <div class="card border">
                        <div class="card-header bg-primary text-white">
                            <h6 class="mb-0">Android Users</h6>
                        </div>
                        <div class="card-body">
                            <div class="d-flex justify-content-between mb-2">
                                <span>Total Users:</span>
                                <strong>{{ $userVersionStats['android']['total_users'] ?? 0 }}</strong>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span>Latest Version:</span>
                                <span class="badge badge-success">{{ $userVersionStats['android']['latest_version'] ?? 'N/A' }}</span>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span>Min Supported:</span>
                                <span class="badge badge-warning">{{ $userVersionStats['android']['min_supported'] ?? 'N/A' }}</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card border">
                        <div class="card-header bg-info text-white">
                            <h6 class="mb-0">iOS Users</h6>
                        </div>
                        <div class="card-body">
                            <div class="d-flex justify-content-between mb-2">
                                <span>Total Users:</span>
                                <strong>{{ $userVersionStats['ios']['total_users'] ?? 0 }}</strong>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span>Latest Version:</span>
                                <span class="badge badge-success">{{ $userVersionStats['ios']['latest_version'] ?? 'N/A' }}</span>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span>Min Supported:</span>
                                <span class="badge badge-warning">{{ $userVersionStats['ios']['min_supported'] ?? 'N/A' }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Section 2: Update Strategy Status -->
        <div class="mb-4">
            <h6 class="text-primary">🎯 Update Strategy Status</h6>
            <div class="row">
                <div class="col-md-4">
                    <div class="text-center p-3 border rounded bg-success text-white">
                        <h6>✅ Up to Date</h6>
                        <small>Users with latest version</small>
                        <br><span class="version-badge version-latest">{{ $androidVersion->latest_version ?? 'N/A' }}</span>
                        <br><small>No action needed</small>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="text-center p-3 border rounded bg-warning text-white">
                        <h6>⚠️ Suggest Update</h6>
                        <small>1-2 versions behind</small>
                        <br><span class="version-badge version-old">Older versions</span>
                        <br><small>Optional popup</small>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="text-center p-3 border rounded bg-danger text-white">
                        <h6>🚨 Force Update</h6>
                        <small>All old versions</small>
                        <br><span class="version-badge version-very-old">ACTIVE</span>
                        <br><small>Must update to continue</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Section 3: Notification Statistics -->
        <div class="mb-4">
            <h6 class="text-primary">📢 Notification Statistics</h6>
            <div class="row">
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <h4 class="text-primary">{{ $totalNotificationsSent ?? $notificationLogs->count() }}</h4>
                            <small>Total Notifications Sent</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <h4 class="text-success">{{ $userVersionStats['users_with_fcm'] ?? 0 }}</h4>
                            <small>Users with FCM Tokens</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <h4 class="text-warning">{{ $userVersionStats['total_users'] ?? 0 }}</h4>
                            <small>Total Active Users</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <h4 class="text-info">{{ $notificationCoverage ?? 0 }}%</h4>
                            <small>Notification Coverage</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Section 4: User Version Tracking -->
    <div class="analytics-card">
        <h5 class="mb-3">👥 Detailed User Version Tracking</h5>
        <div class="row">
            <div class="col-md-6">
                <h6 class="text-primary">📊 Version Distribution Chart</h6>
                <div class="card">
                    <div class="card-body">
                        <canvas id="versionChart" width="400" height="200"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <h6 class="text-primary">📈 Update Progress</h6>
                <div class="card">
                    <div class="card-body">
                        <div class="progress mb-3">
                            <div class="progress-bar bg-success" role="progressbar" style="width: {{ $notificationCoverage ?? 0 }}%">
                                {{ $notificationCoverage ?? 0 }}% Notified
                            </div>
                        </div>
                        <div class="d-flex justify-content-between">
                            <small>Users Notified: {{ $userVersionStats['users_with_fcm'] ?? 0 }}</small>
                            <small>Total Users: {{ $userVersionStats['total_users'] ?? 0 }}</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Section 5: Notification Management -->
    <div class="analytics-card">
        <h5 class="mb-3">🎛️ Notification Management</h5>
        <div class="row">
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h6 class="mb-0">📤 Send Notifications</h6>
                    </div>
                    <div class="card-body">
                        <a href="{{ route('admin.business-settings.app-settings') }}" class="btn btn-primary btn-block mb-2">
                            <i class="tio-notification mr-1"></i>
                            Send Update Notification
                        </a>
                        <small class="text-muted">Send notifications to all users with old versions</small>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h6 class="mb-0">📊 View Analytics</h6>
                    </div>
                    <div class="card-body">
                        <a href="{{ route('admin.business-settings.app-update-analytics') }}" class="btn btn-info btn-block mb-2">
                            <i class="tio-chart-pie mr-1"></i>
                            View Detailed Analytics
                        </a>
                        <small class="text-muted">View comprehensive update analytics</small>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h6 class="mb-0">⚙️ Manage Versions</h6>
                    </div>
                    <div class="card-body">
                        <a href="{{ route('admin.business-settings.app-settings') }}" class="btn btn-warning btn-block mb-2">
                            <i class="tio-settings mr-1"></i>
                            Manage App Versions
                        </a>
                        <small class="text-muted">Update version settings and store URLs</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Notifications -->
    <div class="analytics-card">
        <h5 class="mb-3">📱 Recent Update Notifications</h5>
        @if($notificationLogs->count() > 0)
            <div class="table-responsive">
                <table class="table table-sm">
                    <thead>
                        <tr>
                            <th>User ID</th>
                            <th>Platform</th>
                            <th>Target Version</th>
                            <th>Sent At</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($notificationLogs as $log)
                        @php
                            $data = is_string($log->data) ? json_decode($log->data, true) : $log->data;
                            $platform = $data['platform'] ?? 'unknown';
                            $targetVersion = $data['target_version'] ?? 'N/A';
                        @endphp
                        <tr>
                            <td>{{ $log->user_id ?? 'N/A' }}</td>
                            <td>
                                <span class="badge badge-{{ $platform == 'android' ? 'success' : 'info' }}">
                                    {{ ucfirst($platform) }}
                                </span>
                            </td>
                            <td>{{ $targetVersion }}</td>
                            <td>{{ $log->created_at ? \Carbon\Carbon::parse($log->created_at)->format('M d, Y H:i') : 'N/A' }}</td>
                            <td>
                                <span class="badge badge-warning">Sent</span>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="text-center py-4">
                <p class="text-muted">No update notifications sent yet.</p>
                <a href="{{ route('admin.business-settings.app-settings') }}" class="btn btn-primary">Send First Notification</a>
            </div>
        @endif
    </div>

    <!-- Quick Actions -->
    <div class="analytics-card">
        <h5 class="mb-3">⚡ Quick Actions</h5>
        <div class="row">
            <div class="col-md-3">
                <a href="{{ route('admin.business-settings.app-settings') }}" class="btn btn-primary btn-block">
                    <i class="tio-settings mr-2"></i>Manage Versions
                </a>
            </div>
            <div class="col-md-3">
                <a href="{{ route('admin.business-settings.app-settings') }}" class="btn btn-warning btn-block">
                    <i class="tio-notification mr-2"></i>Send Notifications
                </a>
            </div>
            <div class="col-md-3">
                <a href="/api/v1/app/versions" class="btn btn-info btn-block" target="_blank">
                    <i class="tio-code mr-2"></i>View API Data
                </a>
            </div>
            <div class="col-md-3">
                <button class="btn btn-success btn-block" onclick="testUpdateAPI()">
                    <i class="tio-play mr-2"></i>Test API
                </button>
            </div>
        </div>
    </div>
</div>

<script>
function testUpdateAPI() {
    // Test the update API
    fetch('/api/v1/app/version/check?platform=android&current=3.5.0')
        .then(response => response.json())
        .then(data => {
            alert('API Test Result:\n' + JSON.stringify(data, null, 2));
        })
        .catch(error => {
            alert('API Test Failed: ' + error);
        });
}
</script>
@endsection

@push('script')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Version Distribution Chart
    const ctx = document.getElementById('versionChart').getContext('2d');
    const versionChart = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Android Users', 'iOS Users', 'Users with FCM', 'Users without FCM'],
            datasets: [{
                data: [
                    {{ $userVersionStats['android']['total_users'] ?? 0 }},
                    {{ $userVersionStats['ios']['total_users'] ?? 0 }},
                    {{ $userVersionStats['users_with_fcm'] ?? 0 }},
                    {{ ($userVersionStats['total_users'] ?? 0) - ($userVersionStats['users_with_fcm'] ?? 0) }}
                ],
                backgroundColor: [
                    '#007bff',
                    '#17a2b8',
                    '#28a745',
                    '#dc3545'
                ],
                borderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom'
                },
                title: {
                    display: true,
                    text: 'User Distribution by Platform and FCM Status'
                }
            }
        }
    });

    // Auto-refresh analytics every 30 seconds
    setInterval(function() {
        location.reload();
    }, 30000);
});
</script>
@endpush
