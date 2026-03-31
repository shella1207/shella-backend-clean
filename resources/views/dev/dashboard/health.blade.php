@extends('dev.layouts.master')

@section('title', 'System Health')
@section('page-title', 'System Health')
@section('page-subtitle', 'Overall system status and health monitoring')

@section('content')
    <div class="row">
        <div class="col-12 col-lg-3 mb-4">
            <div class="metric-card text-center">
                <div class="metric-value text-success">99.9%</div>
                <div class="metric-label">Uptime</div>
            </div>
        </div>
        <div class="col-12 col-lg-3 mb-4">
            <div class="metric-card text-center">
                <div class="metric-value text-primary">45%</div>
                <div class="metric-label">CPU Usage</div>
            </div>
        </div>
        <div class="col-12 col-lg-3 mb-4">
            <div class="metric-card text-center">
                <div class="metric-value text-info">2.1GB</div>
                <div class="metric-label">Memory Used</div>
            </div>
        </div>
        <div class="col-12 col-lg-3 mb-4">
            <div class="metric-card text-center">
                <div class="metric-value text-warning">25%</div>
                <div class="metric-label">Disk Usage</div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12 col-lg-6 mb-4">
            <div class="chart-container">
                <h5 class="mb-3"><i class="fas fa-heartbeat me-2"></i>System Load</h5>
                <canvas id="systemLoadChart"></canvas>
            </div>
        </div>
        <div class="col-12 col-lg-6 mb-4">
            <div class="chart-container">
                <h5 class="mb-3"><i class="fas fa-server me-2"></i>Service Status</h5>
                <div class="service-status">
                    <div class="service-item">
                        <span class="service-name">Web Server</span>
                        <span class="status-badge status-healthy">Online</span>
                    </div>
                    <div class="service-item">
                        <span class="service-name">Database</span>
                        <span class="status-badge status-healthy">Online</span>
                    </div>
                    <div class="service-item">
                        <span class="service-name">Redis Cache</span>
                        <span class="status-badge status-healthy">Online</span>
                    </div>
                    <div class="service-item">
                        <span class="service-name">Queue Workers</span>
                        <span class="status-badge status-warning">Warning</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
<script>
    // System Load Chart
    const systemLoadCtx = document.getElementById('systemLoadChart').getContext('2d');
    window.systemLoadChart = new Chart(systemLoadCtx, {
        type: 'line',
        data: {
            labels: ['00:00', '04:00', '08:00', '12:00', '16:00', '20:00'],
            datasets: [{
                label: 'Load Average',
                data: [0.5, 0.8, 1.2, 0.9, 1.1, 0.7],
                borderColor: '#667eea',
                backgroundColor: 'rgba(102, 126, 234, 0.1)',
                tension: 0.4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });

    // Listen for theme changes
    window.addEventListener('themeChanged', (e) => {
        const theme = e.detail.theme;
        const isDark = theme === 'dark';
        
        if (window.systemLoadChart) {
            window.systemLoadChart.options.scales.x.ticks.color = isDark ? '#ffffff' : '#000000';
            window.systemLoadChart.options.scales.y.ticks.color = isDark ? '#ffffff' : '#000000';
            window.systemLoadChart.update('none');
        }
    });
</script>

<style>
.service-status {
    padding: 1rem 0;
}

.service-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0.75rem 0;
    border-bottom: 1px solid var(--border-light);
}

.service-item:last-child {
    border-bottom: none;
}

.service-name {
    font-weight: 500;
    color: var(--text-primary);
}

.status-badge {
    padding: 0.25rem 0.75rem;
    border-radius: 1rem;
    font-size: 0.8rem;
    font-weight: 600;
    text-transform: uppercase;
}

.status-healthy {
    background: rgba(40, 167, 69, 0.1);
    color: #28a745;
}

.status-warning {
    background: rgba(255, 193, 7, 0.1);
    color: #ffc107;
}

.status-danger {
    background: rgba(220, 53, 69, 0.1);
    color: #dc3545;
}
</style>
@endsection