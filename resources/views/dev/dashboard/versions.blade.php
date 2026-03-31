@extends('dev.layouts.master')

@section('title', 'Version Management')
@section('page-title', 'Version Management')
@section('page-subtitle', 'Application version control and deployment tracking')

@section('content')
    <div class="row">
        <div class="col-12 col-lg-4 mb-4">
            <div class="metric-card text-center">
                <div class="metric-value text-primary">v2.1.4</div>
                <div class="metric-label">Current Version</div>
            </div>
        </div>
        <div class="col-12 col-lg-4 mb-4">
            <div class="metric-card text-center">
                <div class="metric-value text-success">15</div>
                <div class="metric-label">Deployments This Month</div>
            </div>
        </div>
        <div class="col-12 col-lg-4 mb-4">
            <div class="metric-card text-center">
                <div class="metric-value text-info">2 days</div>
                <div class="metric-label">Last Deployment</div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12 col-lg-6 mb-4">
            <div class="chart-container">
                <h5 class="mb-3"><i class="fas fa-code-branch me-2"></i>Recent Deployments</h5>
                <div class="deployment-list">
                    <div class="deployment-item">
                        <div class="deployment-header">
                            <span class="deployment-version">v2.1.4</span>
                            <span class="deployment-status success">Success</span>
                        </div>
                        <div class="deployment-details">
                            <p>Fixed user authentication bug and improved performance</p>
                            <small>Deployed 2 days ago by Aziz Developer</small>
                        </div>
                    </div>
                    <div class="deployment-item">
                        <div class="deployment-header">
                            <span class="deployment-version">v2.1.3</span>
                            <span class="deployment-status success">Success</span>
                        </div>
                        <div class="deployment-details">
                            <p>Added new analytics dashboard features</p>
                            <small>Deployed 1 week ago by Aziz Developer</small>
                        </div>
                    </div>
                    <div class="deployment-item">
                        <div class="deployment-header">
                            <span class="deployment-version">v2.1.2</span>
                            <span class="deployment-status warning">Warning</span>
                        </div>
                        <div class="deployment-details">
                            <p>Database migration with minor issues</p>
                            <small>Deployed 2 weeks ago by Aziz Developer</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-lg-6 mb-4">
            <div class="chart-container">
                <h5 class="mb-3"><i class="fas fa-chart-line me-2"></i>Deployment History</h5>
                <canvas id="deploymentChart"></canvas>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
<script>
    // Deployment History Chart
    const deploymentCtx = document.getElementById('deploymentChart').getContext('2d');
    window.deploymentChart = new Chart(deploymentCtx, {
        type: 'line',
        data: {
            labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
            datasets: [{
                label: 'Deployments',
                data: [8, 12, 15, 10, 18, 15],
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
        
        if (window.deploymentChart) {
            window.deploymentChart.options.scales.x.ticks.color = isDark ? '#ffffff' : '#000000';
            window.deploymentChart.options.scales.y.ticks.color = isDark ? '#ffffff' : '#000000';
            window.deploymentChart.update('none');
        }
    });
</script>

<style>
.deployment-list {
    max-height: 400px;
    overflow-y: auto;
}

.deployment-item {
    padding: 1rem 0;
    border-bottom: 1px solid var(--border-light);
}

.deployment-item:last-child {
    border-bottom: none;
}

.deployment-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 0.5rem;
}

.deployment-version {
    font-weight: 600;
    color: var(--primary-color);
    font-family: 'Courier New', monospace;
}

.deployment-status {
    padding: 0.25rem 0.75rem;
    border-radius: 1rem;
    font-size: 0.8rem;
    font-weight: 600;
    text-transform: uppercase;
}

.deployment-status.success {
    background: rgba(40, 167, 69, 0.1);
    color: #28a745;
}

.deployment-status.warning {
    background: rgba(255, 193, 7, 0.1);
    color: #ffc107;
}

.deployment-status.error {
    background: rgba(220, 53, 69, 0.1);
    color: #dc3545;
}

.deployment-details p {
    margin: 0 0 0.5rem 0;
    color: var(--text-primary);
    font-size: 0.9rem;
}

.deployment-details small {
    color: var(--text-muted);
    font-size: 0.8rem;
}
</style>
@endsection