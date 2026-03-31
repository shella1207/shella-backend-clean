@extends('dev.layouts.master')

@section('title', 'Database')
@section('page-title', 'Database Monitoring')
@section('page-subtitle', 'Database performance metrics and query analytics')

@section('content')
    <div class="row">
        <div class="col-12 col-lg-6 mb-4">
            <div class="chart-container">
                <h5 class="mb-3"><i class="fas fa-chart-pie me-2"></i>Query Performance</h5>
                <canvas id="queryChart"></canvas>
            </div>
        </div>
        <div class="col-12 col-lg-6 mb-4">
            <div class="chart-container">
                <h5 class="mb-3"><i class="fas fa-table me-2"></i>Table Sizes</h5>
                <canvas id="tableChart"></canvas>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12 mb-4">
            <div class="chart-container">
                <h5 class="mb-3"><i class="fas fa-clock me-2"></i>Connection Activity</h5>
                <canvas id="connectionChart"></canvas>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
<script>
    // Query Performance Chart
    const queryCtx = document.getElementById('queryChart').getContext('2d');
    window.queryChart = new Chart(queryCtx, {
        type: 'doughnut',
        data: {
            labels: ['Fast', 'Medium', 'Slow'],
            datasets: [{
                data: [70, 25, 5],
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

    // Table Sizes Chart
    const tableCtx = document.getElementById('tableChart').getContext('2d');
    window.tableChart = new Chart(tableCtx, {
        type: 'bar',
        data: {
            labels: ['Users', 'Orders', 'Products', 'Stores', 'Categories'],
            datasets: [{
                label: 'Size (MB)',
                data: [45, 120, 80, 35, 15],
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

    // Connection Activity Chart
    const connectionCtx = document.getElementById('connectionChart').getContext('2d');
    window.connectionChart = new Chart(connectionCtx, {
        type: 'line',
        data: {
            labels: ['00:00', '04:00', '08:00', '12:00', '16:00', '20:00'],
            datasets: [{
                label: 'Active Connections',
                data: [12, 8, 15, 25, 18, 22],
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
        if (window.queryChart) {
            window.queryChart.options.plugins.legend.labels.color = isDark ? '#ffffff' : '#000000';
            window.queryChart.update('none');
        }
        
        if (window.tableChart) {
            window.tableChart.options.scales.x.ticks.color = isDark ? '#ffffff' : '#000000';
            window.tableChart.options.scales.y.ticks.color = isDark ? '#ffffff' : '#000000';
            window.tableChart.update('none');
        }
        
        if (window.connectionChart) {
            window.connectionChart.options.scales.x.ticks.color = isDark ? '#ffffff' : '#000000';
            window.connectionChart.options.scales.y.ticks.color = isDark ? '#ffffff' : '#000000';
            window.connectionChart.update('none');
        }
    });
</script>
@endsection
