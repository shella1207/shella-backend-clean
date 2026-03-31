@extends('dev.layouts.master')

@section('title', 'Settings')
@section('page-title', 'Settings')
@section('page-subtitle', 'Dashboard configuration and preferences')

@section('content')
    <div class="row">
        <div class="col-12 col-lg-8 mb-4">
            <div class="chart-container">
                <h5 class="mb-3"><i class="fas fa-cog me-2"></i>General Settings</h5>
                <form>
                    <div class="row">
                        <div class="col-12 col-md-6 mb-3">
                            <label class="form-label">Dashboard Refresh Interval</label>
                            <select class="form-select">
                                <option value="30">30 seconds</option>
                                <option value="60" selected>1 minute</option>
                                <option value="300">5 minutes</option>
                                <option value="600">10 minutes</option>
                            </select>
                        </div>
                        <div class="col-12 col-md-6 mb-3">
                            <label class="form-label">Default Time Range</label>
                            <select class="form-select">
                                <option value="1h">Last Hour</option>
                                <option value="24h" selected>Last 24 Hours</option>
                                <option value="7d">Last 7 Days</option>
                                <option value="30d">Last 30 Days</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-12 mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="darkMode" checked>
                                <label class="form-check-label" for="darkMode">
                                    Enable Dark Mode
                                </label>
                            </div>
                        </div>
                        <div class="col-12 mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="notifications" checked>
                                <label class="form-check-label" for="notifications">
                                    Enable Notifications
                                </label>
                            </div>
                        </div>
                        <div class="col-12 mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="autoRefresh">
                                <label class="form-check-label" for="autoRefresh">
                                    Auto-refresh Dashboard
                                </label>
                            </div>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-2"></i>Save Settings
                    </button>
                </form>
            </div>
        </div>
        
        <div class="col-12 col-lg-4 mb-4">
            <div class="chart-container">
                <h5 class="mb-3"><i class="fas fa-user me-2"></i>Profile Settings</h5>
                <div class="profile-info">
                    <div class="profile-avatar">
                        <i class="fas fa-user-circle"></i>
                    </div>
                    <div class="profile-details">
                        <h6>{{ $developer->full_name }}</h6>
                        <p class="text-muted">{{ $developer->role_display_name }}</p>
                        <p class="text-muted">Last login: {{ $developer->last_login_at ? $developer->last_login_at->format('M d, Y H:i') : 'Never' }}</p>
                    </div>
                </div>
                
                <div class="d-grid gap-2 mt-3">
                    <button class="btn btn-outline-primary" onclick="changePassword()">
                        <i class="fas fa-key me-2"></i>Change Password
                    </button>
                    <button class="btn btn-outline-info" onclick="exportData()">
                        <i class="fas fa-download me-2"></i>Export Data
                    </button>
                    <button class="btn btn-outline-warning" onclick="clearCache()">
                        <i class="fas fa-broom me-2"></i>Clear Cache
                    </button>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
<script>
    function changePassword() {
        if (window.devDashboard) {
            window.devDashboard.showToast('Password Change', 'Password change functionality would be implemented here', 'info');
        }
    }

    function exportData() {
        if (window.devDashboard) {
            window.devDashboard.showToast('Data Export', 'Exporting your dashboard data...', 'info');
        }
    }

    function clearCache() {
        if (window.devDashboard) {
            window.devDashboard.showToast('Cache Cleared', 'All cache has been cleared successfully', 'success');
        }
    }

    // Handle dark mode toggle
    document.getElementById('darkMode').addEventListener('change', function() {
        if (window.devDashboard) {
            window.devDashboard.toggleTheme();
        }
    });
</script>

<style>
.profile-info {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 1rem 0;
}

.profile-avatar {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    background: var(--primary-color);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 2rem;
}

.profile-details h6 {
    margin: 0 0 0.25rem 0;
    color: var(--text-primary);
}

.profile-details p {
    margin: 0;
    font-size: 0.9rem;
}
</style>
@endsection