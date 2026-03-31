@extends('dev.layouts.master')

@section('title', 'Performance')
@section('page-title', 'Performance Monitoring')
@section('page-subtitle', 'Real-time performance metrics and system monitoring')

@section('content')
    <div class="row">
        <div class="col-12 col-lg-6 mb-4">
            <div class="chart-container">
                <h5 class="mb-3"><i class="fas fa-tachometer-alt me-2"></i>Response Times</h5>
                <canvas id="responseTimeChart"></canvas>
            </div>
        </div>
        <div class="col-12 col-lg-6 mb-4">
            <div class="chart-container">
                <h5 class="mb-3"><i class="fas fa-memory me-2"></i>Memory Usage</h5>
                <canvas id="memoryChart"></canvas>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12 mb-4">
            <div class="chart-container">
                <h5 class="mb-3"><i class="fas fa-server me-2"></i>System Performance</h5>
                <canvas id="systemChart"></canvas>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
<script>
    // Response Time Chart
    const responseCtx = document.getElementById('responseTimeChart').getContext('2d');
    window.responseTimeChart = new Chart(responseCtx, {
        type: 'line',
        data: {
            labels: ['00:00', '04:00', '08:00', '12:00', '16:00', '20:00'],
            datasets: [{
                label: 'API Response Time (ms)',
                data: [200, 250, 180, 300, 220, 280],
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

    // Memory Chart
    const memoryCtx = document.getElementById('memoryChart').getContext('2d');
    window.memoryChart = new Chart(memoryCtx, {
        type: 'doughnut',
        data: {
            labels: ['Used', 'Available'],
            datasets: [{
                data: [65, 35],
                backgroundColor: ['#667eea', '#e9ecef'],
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

    // System Chart
    const systemCtx = document.getElementById('systemChart').getContext('2d');
    window.systemChart = new Chart(systemCtx, {
        type: 'bar',
        data: {
            labels: ['CPU', 'Memory', 'Disk', 'Network'],
            datasets: [{
                label: 'Usage %',
                data: [45, 65, 30, 25],
                backgroundColor: ['#667eea', '#764ba2', '#f093fb', '#f5576c']
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    max: 100
                }
            }
        }
    });

    // Listen for theme changes to update chart colors
    window.addEventListener('themeChanged', (e) => {
        const theme = e.detail.theme;
        const isDark = theme === 'dark';
        
        // Update chart colors based on theme
        if (window.responseTimeChart) {
            window.responseTimeChart.options.scales.x.ticks.color = isDark ? '#ffffff' : '#000000';
            window.responseTimeChart.options.scales.y.ticks.color = isDark ? '#ffffff' : '#000000';
            window.responseTimeChart.update('none');
        }
        
        if (window.memoryChart) {
            window.memoryChart.options.plugins.legend.labels.color = isDark ? '#ffffff' : '#000000';
            window.memoryChart.update('none');
        }
        
        if (window.systemChart) {
            window.systemChart.options.scales.x.ticks.color = isDark ? '#ffffff' : '#000000';
            window.systemChart.options.scales.y.ticks.color = isDark ? '#ffffff' : '#000000';
            window.systemChart.update('none');
        }
    });
</script>
@endsection
