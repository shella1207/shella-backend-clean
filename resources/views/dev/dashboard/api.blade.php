@extends('dev.layouts.master')

@section('title', 'API Monitoring')
@section('page-title', 'API Monitoring')
@section('page-subtitle', 'API performance metrics and endpoint monitoring')

@section('content')
    <div class="row">
        <div class="col-12 col-lg-6 mb-4">
            <div class="chart-container">
                <h5 class="mb-3"><i class="fas fa-chart-bar me-2"></i>API Endpoints</h5>
                <canvas id="endpointChart"></canvas>
            </div>
        </div>
        <div class="col-12 col-lg-6 mb-4">
            <div class="chart-container">
                <h5 class="mb-3"><i class="fas fa-exclamation-triangle me-2"></i>Error Rates</h5>
                <canvas id="errorChart"></canvas>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12 mb-4">
            <div class="chart-container">
                <h5 class="mb-3"><i class="fas fa-chart-line me-2"></i>Request Volume</h5>
                <canvas id="volumeChart"></canvas>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
<script>
    // API Endpoints Chart
    const endpointCtx = document.getElementById('endpointChart').getContext('2d');
    window.endpointChart = new Chart(endpointCtx, {
        type: 'bar',
        data: {
            labels: ['GET /api/orders', 'POST /api/orders', 'GET /api/products', 'POST /api/auth', 'GET /api/users'],
            datasets: [{
                label: 'Requests/min',
                data: [150, 80, 200, 45, 120],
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

    // Error Rates Chart
    const errorCtx = document.getElementById('errorChart').getContext('2d');
    window.errorChart = new Chart(errorCtx, {
        type: 'doughnut',
        data: {
            labels: ['Success', '4xx Errors', '5xx Errors'],
            datasets: [{
                data: [95, 4, 1],
                backgroundColor: ['#28a745', '#ffc107', '#dc3545'],
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });

    // Request Volume Chart
    const volumeCtx = document.getElementById('volumeChart').getContext('2d');
    window.volumeChart = new Chart(volumeCtx, {
        type: 'line',
        data: {
            labels: ['00:00', '04:00', '08:00', '12:00', '16:00', '20:00'],
            datasets: [{
                label: 'API Requests',
                data: [1200, 800, 1500, 2200, 1800, 2000],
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

    // Listen for theme changes to update chart colors
    window.addEventListener('themeChanged', (e) => {
        const theme = e.detail.theme;
        const isDark = theme === 'dark';
        
        // Update chart colors based on theme
        [window.endpointChart, window.errorChart, window.volumeChart].forEach(chart => {
            if (chart) {
                if (chart.options.scales) {
                    chart.options.scales.x.ticks.color = isDark ? '#ffffff' : '#000000';
                    chart.options.scales.y.ticks.color = isDark ? '#ffffff' : '#000000';
                }
                if (chart.options.plugins?.legend) {
                    chart.options.plugins.legend.labels.color = isDark ? '#ffffff' : '#000000';
                }
                chart.update('none');
            }
        });
    });
</script>
@endsection