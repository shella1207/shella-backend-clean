@extends('dev.layouts.master')

@section('title', 'Business Metrics')
@section('page-title', 'Business Metrics')
@section('page-subtitle', 'Revenue, orders, and business analytics')

@section('content')
    <div class="row">
        <div class="col-12 col-lg-4 mb-4">
            <div class="metric-card text-center">
                <div class="metric-value text-success">$12,450</div>
                <div class="metric-label">Today's Revenue</div>
            </div>
        </div>
        <div class="col-12 col-lg-4 mb-4">
            <div class="metric-card text-center">
                <div class="metric-value text-primary">156</div>
                <div class="metric-label">Orders Today</div>
            </div>
        </div>
        <div class="col-12 col-lg-4 mb-4">
            <div class="metric-card text-center">
                <div class="metric-value text-info">4.8/5</div>
                <div class="metric-label">Customer Rating</div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12 col-lg-6 mb-4">
            <div class="chart-container">
                <h5 class="mb-3"><i class="fas fa-chart-line me-2"></i>Revenue Trends</h5>
                <canvas id="revenueChart"></canvas>
            </div>
        </div>
        <div class="col-12 col-lg-6 mb-4">
            <div class="chart-container">
                <h5 class="mb-3"><i class="fas fa-chart-pie me-2"></i>Order Status</h5>
                <canvas id="orderStatusChart"></canvas>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
<script>
    // Revenue Chart
    const revenueCtx = document.getElementById('revenueChart').getContext('2d');
    window.revenueChart = new Chart(revenueCtx, {
        type: 'line',
        data: {
            labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
            datasets: [{
                label: 'Revenue ($)',
                data: [8500, 9200, 7800, 10500, 12000, 15000, 12450],
                borderColor: '#28a745',
                backgroundColor: 'rgba(40, 167, 69, 0.1)',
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

    // Order Status Chart
    const orderStatusCtx = document.getElementById('orderStatusChart').getContext('2d');
    window.orderStatusChart = new Chart(orderStatusCtx, {
        type: 'doughnut',
        data: {
            labels: ['Completed', 'Pending', 'Cancelled'],
            datasets: [{
                data: [85, 12, 3],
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

    // Listen for theme changes
    window.addEventListener('themeChanged', (e) => {
        const theme = e.detail.theme;
        const isDark = theme === 'dark';
        
        [window.revenueChart, window.orderStatusChart].forEach(chart => {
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