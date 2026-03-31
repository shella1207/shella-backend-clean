@extends('dev.layouts.master')

@section('title', 'Development Tools')
@section('page-title', 'Development Tools')
@section('page-subtitle', 'Development utilities and debugging tools')

@section('content')
    <div class="row">
        <div class="col-12 col-lg-6 mb-4">
            <div class="chart-container">
                <h5 class="mb-3"><i class="fas fa-terminal me-2"></i>System Commands</h5>
                <div class="d-grid gap-2">
                    <button class="btn btn-primary" onclick="runCommand('cache:clear')">
                        <i class="fas fa-broom me-2"></i>Clear Application Cache
                    </button>
                    <button class="btn btn-warning" onclick="runCommand('config:clear')">
                        <i class="fas fa-cog me-2"></i>Clear Config Cache
                    </button>
                    <button class="btn btn-info" onclick="runCommand('route:clear')">
                        <i class="fas fa-route me-2"></i>Clear Route Cache
                    </button>
                    <button class="btn btn-success" onclick="runCommand('view:clear')">
                        <i class="fas fa-eye me-2"></i>Clear View Cache
                    </button>
                </div>
            </div>
        </div>
        <div class="col-12 col-lg-6 mb-4">
            <div class="chart-container">
                <h5 class="mb-3"><i class="fas fa-database me-2"></i>Database Tools</h5>
                <div class="d-grid gap-2">
                    <button class="btn btn-primary" onclick="runCommand('migrate')">
                        <i class="fas fa-arrow-up me-2"></i>Run Migrations
                    </button>
                    <button class="btn btn-warning" onclick="runCommand('db:seed')">
                        <i class="fas fa-seedling me-2"></i>Run Seeders
                    </button>
                    <button class="btn btn-info" onclick="runCommand('tinker')">
                        <i class="fas fa-code me-2"></i>Open Tinker
                    </button>
                    <button class="btn btn-success" onclick="runCommand('queue:work')">
                        <i class="fas fa-tasks me-2"></i>Start Queue Worker
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12 col-lg-6 mb-4">
            <div class="chart-container">
                <h5 class="mb-3"><i class="fas fa-file-alt me-2"></i>Logs</h5>
                <div class="log-viewer">
                    <div class="log-entry">
                        <span class="log-time">[2024-01-15 10:30:15]</span>
                        <span class="log-level info">INFO:</span>
                        <span class="log-message">Application cache cleared successfully</span>
                    </div>
                    <div class="log-entry">
                        <span class="log-time">[2024-01-15 10:29:45]</span>
                        <span class="log-level warning">WARNING:</span>
                        <span class="log-message">High memory usage detected</span>
                    </div>
                    <div class="log-entry">
                        <span class="log-time">[2024-01-15 10:28:30]</span>
                        <span class="log-level error">ERROR:</span>
                        <span class="log-message">Database connection timeout</span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-lg-6 mb-4">
            <div class="chart-container">
                <h5 class="mb-3"><i class="fas fa-chart-line me-2"></i>System Info</h5>
                <div class="system-info">
                    <div class="info-item">
                        <span class="info-label">PHP Version:</span>
                        <span class="info-value">8.1.0</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Laravel Version:</span>
                        <span class="info-value">9.0.0</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Server:</span>
                        <span class="info-value">Apache 2.4.41</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Database:</span>
                        <span class="info-value">MySQL 8.0.25</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
<script>
    function runCommand(command) {
        if (window.devDashboard) {
            window.devDashboard.showToast('Command Executed', `Running: php artisan ${command}`, 'info');
        }
    }
</script>

<style>
.log-viewer {
    max-height: 300px;
    overflow-y: auto;
    background: var(--bg-tertiary);
    border-radius: 0.5rem;
    padding: 1rem;
    font-family: 'Courier New', monospace;
    font-size: 0.8rem;
}

.log-entry {
    display: block;
    margin-bottom: 0.5rem;
    padding: 0.25rem 0;
}

.log-time {
    color: var(--text-muted);
    margin-right: 0.5rem;
}

.log-level {
    font-weight: bold;
    margin-right: 0.5rem;
}

.log-level.info {
    color: #17a2b8;
}

.log-level.warning {
    color: #ffc107;
}

.log-level.error {
    color: #dc3545;
}

.log-message {
    color: var(--text-primary);
}

.system-info {
    padding: 1rem 0;
}

.info-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0.5rem 0;
    border-bottom: 1px solid var(--border-light);
}

.info-item:last-child {
    border-bottom: none;
}

.info-label {
    font-weight: 500;
    color: var(--text-secondary);
}

.info-value {
    color: var(--text-primary);
    font-family: 'Courier New', monospace;
}
</style>
@endsection