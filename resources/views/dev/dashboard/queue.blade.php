@extends('dev.layouts.master')

@section('title', 'Queue Management')
@section('page-title', 'Queue Management')
@section('page-subtitle', 'Job queue monitoring and management')

@section('content')
    <div class="row">
        <div class="col-12 col-lg-3 mb-4">
            <div class="metric-card text-center">
                <div class="metric-value text-primary">45</div>
                <div class="metric-label">Pending Jobs</div>
            </div>
        </div>
        <div class="col-12 col-lg-3 mb-4">
            <div class="metric-card text-center">
                <div class="metric-value text-success">1,234</div>
                <div class="metric-label">Completed Today</div>
            </div>
        </div>
        <div class="col-12 col-lg-3 mb-4">
            <div class="metric-card text-center">
                <div class="metric-value text-warning">3</div>
                <div class="metric-label">Failed Jobs</div>
            </div>
        </div>
        <div class="col-12 col-lg-3 mb-4">
            <div class="metric-card text-center">
                <div class="metric-value text-info">2.5s</div>
                <div class="metric-label">Avg Process Time</div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12 col-lg-6 mb-4">
            <div class="chart-container">
                <h5 class="mb-3"><i class="fas fa-chart-bar me-2"></i>Queue Status</h5>
                <canvas id="queueStatusChart"></canvas>
            </div>
        </div>
        <div class="col-12 col-lg-6 mb-4">
            <div class="chart-container">
                <h5 class="mb-3"><i class="fas fa-cogs me-2"></i>Queue Actions</h5>
                <div class="d-grid gap-2">
                    <button class="btn btn-primary" onclick="restartQueue()">
                        <i class="fas fa-play me-2"></i>Restart Queue Workers
                    </button>
                    <button class="btn btn-warning" onclick="retryFailedJobs()">
                        <i class="fas fa-redo me-2"></i>Retry Failed Jobs
                    </button>
                    <button class="btn btn-danger" onclick="clearFailedJobs()">
                        <i class="fas fa-trash me-2"></i>Clear Failed Jobs
                    </button>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
<script>
    // Queue Status Chart
    const queueStatusCtx = document.getElementById('queueStatusChart').getContext('2d');
    window.queueStatusChart = new Chart(queueStatusCtx, {
        type: 'bar',
        data: {
            labels: ['Emails', 'Notifications', 'Reports', 'Analytics', 'Cleanup'],
            datasets: [{
                label: 'Jobs in Queue',
                data: [12, 8, 5, 15, 3],
                backgroundColor: '#667eea'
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

    // Queue management functions
    function restartQueue() {
        if (window.devDashboard) {
            window.devDashboard.showToast('Queue Restarted', 'Queue workers have been restarted', 'success');
        }
    }

    function retryFailedJobs() {
        if (window.devDashboard) {
            window.devDashboard.showToast('Failed Jobs Retried', 'Failed jobs are being retried', 'info');
        }
    }

    function clearFailedJobs() {
        if (window.devDashboard) {
            window.devDashboard.showToast('Failed Jobs Cleared', 'All failed jobs have been removed', 'success');
        }
    }

    // Listen for theme changes
    window.addEventListener('themeChanged', (e) => {
        const theme = e.detail.theme;
        const isDark = theme === 'dark';
        
        if (window.queueStatusChart) {
            window.queueStatusChart.options.scales.x.ticks.color = isDark ? '#ffffff' : '#000000';
            window.queueStatusChart.options.scales.y.ticks.color = isDark ? '#ffffff' : '#000000';
            window.queueStatusChart.update('none');
        }
    });
</script>
@endsection