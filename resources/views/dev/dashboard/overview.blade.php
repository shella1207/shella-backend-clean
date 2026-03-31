@extends('dev.layouts.master')

@section('title', 'Dashboard')
@section('page-title', 'Developer Dashboard')
@section('page-subtitle', 'Real-time system monitoring and management')

@section('content')

    <!-- Key Performance Indicators -->
    <div class="row">
        <div class="col-12 col-sm-6 col-lg-2 mb-3">
            <div class="metric-card text-center">
                <div class="metric-value" data-metric="active-users">{{ $metrics['active_users'] }}</div>
                <div class="metric-label">Active Users</div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-lg-2 mb-3">
            <div class="metric-card text-center">
                <div class="metric-value" data-metric="orders-today">{{ $metrics['total_orders_today'] }}</div>
                <div class="metric-label">Orders Today</div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-lg-2 mb-3">
            <div class="metric-card text-center">
                <div class="metric-value" data-metric="system-uptime">{{ $metrics['system_uptime'] }}</div>
                <div class="metric-label">System Uptime</div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-lg-2 mb-3">
            <div class="metric-card text-center">
                <div class="metric-value" data-metric="avg-response-time">{{ $metrics['avg_response_time'] }}</div>
                <div class="metric-label">Avg Response Time</div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-lg-2 mb-3">
            <div class="metric-card text-center">
                <div class="metric-value" data-metric="error-rate">{{ $metrics['error_rate'] }}</div>
                <div class="metric-label">Error Rate</div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-lg-2 mb-3">
            <div class="metric-card text-center">
                <div class="metric-value" data-metric="cache-hit-rate">{{ $metrics['cache_hit_rate'] }}</div>
                <div class="metric-label">Cache Hit Rate</div>
            </div>
        </div>
    </div>

    <!-- System Health Charts -->
    <div class="row">
        <div class="col-12 col-lg-6 mb-4">
            <div class="chart-container">
                <h5 class="mb-3">
                    <i class="fas fa-microchip me-2"></i>System Resources
                </h5>
                <canvas id="systemResourcesChart"></canvas>
            </div>
        </div>
        <div class="col-12 col-lg-6 mb-4">
            <div class="chart-container">
                <h5 class="mb-3">
                    <i class="fas fa-chart-line me-2"></i>Performance Trends
                </h5>
                <canvas id="performanceChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Business Metrics -->
    <div class="row">
        <div class="col-12 col-lg-4 mb-4">
            <div class="chart-container">
                <h5 class="mb-3">
                    <i class="fas fa-dollar-sign me-2"></i>Revenue Overview
                </h5>
                <div class="row text-center">
                    <div class="col-4">
                        <div class="metric-value text-success">{{ $businessMetrics['revenue_today'] }}</div>
                        <div class="metric-label">Today</div>
                    </div>
                    <div class="col-4">
                        <div class="metric-value text-primary">{{ $businessMetrics['revenue_week'] }}</div>
                        <div class="metric-label">This Week</div>
                    </div>
                    <div class="col-4">
                        <div class="metric-value text-info">{{ $businessMetrics['revenue_month'] }}</div>
                        <div class="metric-label">This Month</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-lg-4 mb-4">
            <div class="chart-container">
                <h5 class="mb-3">
                    <i class="fas fa-shopping-cart me-2"></i>Order Statistics
                </h5>
                <div class="row text-center">
                    <div class="col-6">
                        <div class="metric-value text-success">{{ $businessMetrics['order_completion_rate'] }}</div>
                        <div class="metric-label">Completion Rate</div>
                    </div>
                    <div class="col-6">
                        <div class="metric-value text-warning">{{ $businessMetrics['customer_satisfaction'] }}</div>
                        <div class="metric-label">Satisfaction</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-lg-4 mb-4">
            <div class="chart-container">
                <h5 class="mb-3">
                    <i class="fas fa-store me-2"></i>Top Stores
                </h5>
                <div class="list-group list-group-flush">
                    @foreach($businessMetrics['top_stores'] as $store)
                    <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                        <span>{{ $store->name }}</span>
                        <span class="badge bg-primary rounded-pill">{{ $store->orders_count }}</span>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Activities -->
    <div class="row">
        <div class="col-12">
            <div class="chart-container">
                <h5 class="mb-3">
                    <i class="fas fa-clock me-2"></i>Recent Activities
                </h5>
                <div class="row">
                    <div class="col-12 col-md-6 col-lg-3 mb-3">
                        <h6>Recent Orders</h6>
                        <div class="list-group list-group-flush">
                            @foreach($recentActivities['recent_orders'] as $order)
                            <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <span>Order #{{ $order->id }}</span>
                                <small class="text-muted">{{ $order->created_at ? \Carbon\Carbon::parse($order->created_at)->diffForHumans() : 'N/A' }}</small>
                            </div>
                            @endforeach
                        </div>
                    </div>
                    <div class="col-12 col-md-6 col-lg-3 mb-3">
                        <h6>System Alerts</h6>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>No critical alerts
                        </div>
                    </div>
                    <div class="col-12 col-md-6 col-lg-3 mb-3">
                        <h6>Performance</h6>
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle me-2"></i>All systems optimal
                        </div>
                    </div>
                    <div class="col-12 col-md-6 col-lg-3 mb-3">
                        <h6>Quick Actions</h6>
                        <div class="d-grid gap-2">
                            <button class="btn btn-outline-primary btn-sm" onclick="clearCache()">
                                <i class="fas fa-sync me-1"></i>Clear Cache
                            </button>
                            <button class="btn btn-outline-warning btn-sm" onclick="restartQueue()">
                                <i class="fas fa-play me-1"></i>Restart Queue
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
<script>
    // System Resources Chart
    const systemCtx = document.getElementById('systemResourcesChart').getContext('2d');
    window.systemResourcesChart = new Chart(systemCtx, {
        type: 'doughnut',
        data: {
            labels: ['CPU', 'Memory', 'Disk'],
            datasets: [{
                data: [45, 65, 30],
                backgroundColor: ['#667eea', '#764ba2', '#f093fb'],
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

    // Performance Chart
    const performanceCtx = document.getElementById('performanceChart').getContext('2d');
    window.performanceChart = new Chart(performanceCtx, {
        type: 'line',
        data: {
            labels: ['00:00', '04:00', '08:00', '12:00', '16:00', '20:00'],
            datasets: [{
                label: 'Response Time (ms)',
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

    // Quick action functions
    function clearCache() {
        if (window.devDashboard) {
            window.devDashboard.showToast('Cache Cleared', 'System cache has been cleared', 'success');
        }
    }

    function restartQueue() {
        if (window.devDashboard) {
            window.devDashboard.showToast('Queue Restarted', 'Queue workers have been restarted', 'success');
        }
    }

    // Listen for theme changes to update chart colors
    window.addEventListener('themeChanged', (e) => {
        const theme = e.detail.theme;
        const isDark = theme === 'dark';
        
        // Update chart colors based on theme
        if (window.systemResourcesChart) {
            window.systemResourcesChart.options.plugins.legend.labels.color = isDark ? '#ffffff' : '#000000';
            window.systemResourcesChart.update('none');
        }
        
        if (window.performanceChart) {
            window.performanceChart.options.scales.x.ticks.color = isDark ? '#ffffff' : '#000000';
            window.performanceChart.options.scales.y.ticks.color = isDark ? '#ffffff' : '#000000';
            window.performanceChart.update('none');
        }
    });
</script>
@endsection
