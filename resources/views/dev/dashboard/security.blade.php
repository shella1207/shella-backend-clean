@extends('dev.layouts.master')

@section('title', 'Security')
@section('page-title', 'Security Monitoring')
@section('page-subtitle', 'Security events and threat monitoring')

@section('content')
    <div class="row">
        <div class="col-12 col-lg-3 mb-4">
            <div class="metric-card text-center">
                <div class="metric-value text-success">0</div>
                <div class="metric-label">Active Threats</div>
            </div>
        </div>
        <div class="col-12 col-lg-3 mb-4">
            <div class="metric-card text-center">
                <div class="metric-value text-warning">12</div>
                <div class="metric-label">Failed Logins</div>
            </div>
        </div>
        <div class="col-12 col-lg-3 mb-4">
            <div class="metric-card text-center">
                <div class="metric-value text-info">1,245</div>
                <div class="metric-label">Security Events</div>
            </div>
        </div>
        <div class="col-12 col-lg-3 mb-4">
            <div class="metric-card text-center">
                <div class="metric-value text-primary">99.8%</div>
                <div class="metric-label">Security Score</div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12 col-lg-6 mb-4">
            <div class="chart-container">
                <h5 class="mb-3"><i class="fas fa-shield-alt me-2"></i>Security Events</h5>
                <canvas id="securityEventsChart"></canvas>
            </div>
        </div>
        <div class="col-12 col-lg-6 mb-4">
            <div class="chart-container">
                <h5 class="mb-3"><i class="fas fa-exclamation-triangle me-2"></i>Recent Alerts</h5>
                <div class="alert-list">
                    <div class="alert-item">
                        <i class="fas fa-info-circle text-info"></i>
                        <span>Multiple failed login attempts detected</span>
                        <small>2 minutes ago</small>
                    </div>
                    <div class="alert-item">
                        <i class="fas fa-check-circle text-success"></i>
                        <span>SSL certificate renewed successfully</span>
                        <small>1 hour ago</small>
                    </div>
                    <div class="alert-item">
                        <i class="fas fa-shield-alt text-primary"></i>
                        <span>Firewall rules updated</span>
                        <small>3 hours ago</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
<script>
    // Security Events Chart
    const securityEventsCtx = document.getElementById('securityEventsChart').getContext('2d');
    window.securityEventsChart = new Chart(securityEventsCtx, {
        type: 'line',
        data: {
            labels: ['00:00', '04:00', '08:00', '12:00', '16:00', '20:00'],
            datasets: [{
                label: 'Security Events',
                data: [5, 8, 12, 15, 10, 7],
                borderColor: '#dc3545',
                backgroundColor: 'rgba(220, 53, 69, 0.1)',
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
        
        if (window.securityEventsChart) {
            window.securityEventsChart.options.scales.x.ticks.color = isDark ? '#ffffff' : '#000000';
            window.securityEventsChart.options.scales.y.ticks.color = isDark ? '#ffffff' : '#000000';
            window.securityEventsChart.update('none');
        }
    });
</script>

<style>
.alert-list {
    padding: 1rem 0;
}

.alert-item {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0.75rem 0;
    border-bottom: 1px solid var(--border-light);
}

.alert-item:last-child {
    border-bottom: none;
}

.alert-item i {
    width: 20px;
    text-align: center;
}

.alert-item span {
    flex: 1;
    font-size: 0.9rem;
    color: var(--text-primary);
}

.alert-item small {
    color: var(--text-muted);
    font-size: 0.8rem;
}
</style>
@endsection