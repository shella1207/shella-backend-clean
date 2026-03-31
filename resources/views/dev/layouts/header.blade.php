<!-- Header -->
<div class="header">
    <div class="header-left">
        <button class="sidebar-toggle d-lg-none" onclick="toggleSidebar()">
            <i class="fas fa-bars"></i>
        </button>
        <div class="page-title">
            <h2>@yield('page-title', 'Developer Dashboard')</h2>
            <p class="page-subtitle">@yield('page-subtitle', 'Real-time system monitoring and management')</p>
        </div>
    </div>
    
    <div class="header-right">
        <div class="header-actions">
            <!-- Theme Toggle -->
            <button class="btn btn-icon" onclick="toggleTheme()" title="Toggle Dark Mode">
                <i class="fas fa-moon" id="themeIcon"></i>
            </button>
            
            <!-- Notifications -->
            <div class="notification-dropdown">
                <button class="btn btn-icon" onclick="toggleNotifications()" title="Notifications">
                    <i class="fas fa-bell"></i>
                    <span class="notification-badge" id="notificationBadge" style="display: none;">0</span>
                </button>
                <div class="notification-menu" id="notificationMenu">
                    <div class="notification-header">
                        <h6>Notifications</h6>
                        <button class="btn btn-sm btn-link" onclick="markAllAsRead()">Mark all read</button>
                    </div>
                    <div class="notification-list" id="notificationList">
                        <div class="notification-item">
                            <i class="fas fa-info-circle text-info"></i>
                            <div class="notification-content">
                                <p>System is running smoothly</p>
                                <small>2 minutes ago</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- System Status -->
            <div class="system-status">
                <div class="status-indicator status-healthy" id="systemStatusIndicator"></div>
                <span class="status-text" id="systemStatusText">System Healthy</span>
            </div>
            
            <!-- User Menu -->
            <div class="user-menu">
                <button class="btn btn-icon" onclick="toggleUserMenu()" title="User Menu">
                    <i class="fas fa-user-circle"></i>
                </button>
                <div class="user-menu-dropdown" id="userMenu">
                    <div class="user-info">
                        <h6>{{ $developer->full_name }}</h6>
                        <small>{{ $developer->role_display_name }}</small>
                    </div>
                    <div class="user-menu-items">
                        <a href="{{ route('dev.profile') }}" class="menu-item">
                            <i class="fas fa-user"></i>
                            <span>Profile</span>
                        </a>
                        <a href="#" class="menu-item" onclick="exportData()">
                            <i class="fas fa-download"></i>
                            <span>Export Data</span>
                        </a>
                        <hr>
                        <form method="POST" action="{{ route('dev.logout') }}" class="d-inline">
                            @csrf
                            <button type="submit" class="menu-item logout-btn">
                                <i class="fas fa-sign-out-alt"></i>
                                <span>Logout</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="header-meta">
            <span class="current-time" id="currentTime">{{ now()->format('M d, Y H:i:s') }}</span>
        </div>
    </div>
</div>
