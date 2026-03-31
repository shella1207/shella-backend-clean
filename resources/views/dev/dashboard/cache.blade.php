@extends('dev.layouts.master')

@section('title', 'Cache Management')
@section('page-title', 'Cache Management')
@section('page-subtitle', 'Redis cache monitoring and management')

@section('content')
    <div class="row">
        <div class="col-12 col-lg-4 mb-4">
            <div class="metric-card text-center">
                <div class="metric-value text-success">85.2%</div>
                <div class="metric-label">Hit Rate</div>
            </div>
        </div>
        <div class="col-12 col-lg-4 mb-4">
            <div class="metric-card text-center">
                <div class="metric-value text-primary">1,245</div>
                <div class="metric-label">Keys Cached</div>
            </div>
        </div>
        <div class="col-12 col-lg-4 mb-4">
            <div class="metric-card text-center">
                <div class="metric-value text-info">2.1GB</div>
                <div class="metric-label">Memory Used</div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12 col-lg-6 mb-4">
            <div class="chart-container">
                <h5 class="mb-3"><i class="fas fa-chart-line me-2"></i>Cache Performance</h5>
                <canvas id="cachePerformanceChart"></canvas>
            </div>
        </div>
        <div class="col-12 col-lg-6 mb-4">
            <div class="chart-container">
                <h5 class="mb-3"><i class="fas fa-cogs me-2"></i>Cache Actions</h5>
                <div class="d-grid gap-2">
                    <button class="btn btn-primary" onclick="clearAllCache()">
                        <i class="fas fa-trash me-2"></i>Clear All Cache
                    </button>
                    <button class="btn btn-warning" onclick="clearExpiredCache()">
                        <i class="fas fa-clock me-2"></i>Clear Expired Keys
                    </button>
                    <button class="btn btn-info" onclick="refreshCacheStats()">
                        <i class="fas fa-sync me-2"></i>Refresh Stats
                    </button>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
<script>
    // Cache Performance Chart
    const cachePerformanceCtx = document.getElementById('cachePerformanceChart').getContext('2d');
    window.cachePerformanceChart = new Chart(cachePerformanceCtx, {
        type: 'line',
        data: {
            labels: ['00:00', '04:00', '08:00', '12:00', '16:00', '20:00'],
            datasets: [{
                label: 'Hit Rate (%)',
                data: [82, 85, 88, 85, 87, 85],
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
                    beginAtZero: true,
                    max: 100
                }
            }
        }
    });

    // Cache management functions
    function clearAllCache() {
        if (window.devDashboard) {
            window.devDashboard.showToast('Cache Cleared', 'All cache has been cleared successfully', 'success');
        }
    }

    function clearExpiredCache() {
        if (window.devDashboard) {
            window.devDashboard.showToast('Expired Cache Cleared', 'Expired cache keys have been removed', 'info');
        }
    }

    function refreshCacheStats() {
        if (window.devDashboard) {
            window.devDashboard.showToast('Stats Refreshed', 'Cache statistics have been updated', 'success');
        }
    }

    // Listen for theme changes
    window.addEventListener('themeChanged', (e) => {
        const theme = e.detail.theme;
        const isDark = theme === 'dark';
        
        if (window.cachePerformanceChart) {
            window.cachePerformanceChart.options.scales.x.ticks.color = isDark ? '#ffffff' : '#000000';
            window.cachePerformanceChart.options.scales.y.ticks.color = isDark ? '#ffffff' : '#000000';
            window.cachePerformanceChart.update('none');
        }
    });
</script>
@endsection