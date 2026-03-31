<!-- Sidebar -->
<div class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <div class="developer-info">
            <div class="developer-avatar">
                <i class="fas fa-user-circle"></i>
            </div>
            <div class="developer-details">
                <h6 class="developer-name">{{ $developer->full_name }}</h6>
                <span class="role-badge">{{ $developer->role_display_name }}</span>
            </div>
        </div>
        <button class="sidebar-toggle d-lg-none" onclick="toggleSidebar()">
            <i class="fas fa-times"></i>
        </button>
    </div>
    
    <nav class="sidebar-nav">
        <a class="nav-link {{ request()->routeIs('developer.dashboard') ? 'active' : '' }}" href="{{ route('developer.dashboard') }}">
            <i class="fas fa-tachometer-alt"></i>
            <span>Dashboard</span>
        </a>
        
        <a class="nav-link {{ request()->routeIs('developer.performance') ? 'active' : '' }}" href="{{ route('developer.performance') }}">
            <i class="fas fa-chart-line"></i>
            <span>Performance</span>
        </a>
        
        <a class="nav-link {{ request()->routeIs('developer.database') ? 'active' : '' }}" href="{{ route('developer.database') }}">
            <i class="fas fa-database"></i>
            <span>Database</span>
        </a>
        
        <a class="nav-link {{ request()->routeIs('developer.api') ? 'active' : '' }}" href="{{ route('developer.api') }}">
            <i class="fas fa-code"></i>
            <span>API Monitoring</span>
        </a>
        
        <a class="nav-link {{ request()->routeIs('developer.business') ? 'active' : '' }}" href="{{ route('developer.business') }}">
            <i class="fas fa-chart-bar"></i>
            <span>Business Metrics</span>
        </a>
        
        <a class="nav-link {{ request()->routeIs('developer.health') ? 'active' : '' }}" href="{{ route('developer.health') }}">
            <i class="fas fa-heartbeat"></i>
            <span>System Health</span>
        </a>
        
        @if($developer->hasAccess('cache'))
        <a class="nav-link {{ request()->routeIs('developer.cache') ? 'active' : '' }}" href="{{ route('developer.cache') }}">
            <i class="fas fa-memory"></i>
            <span>Cache Management</span>
        </a>
        @endif
        
        @if($developer->hasAccess('queue'))
        <a class="nav-link {{ request()->routeIs('developer.queue') ? 'active' : '' }}" href="{{ route('developer.queue') }}">
            <i class="fas fa-tasks"></i>
            <span>Queue Management</span>
        </a>
        @endif
        
        @if($developer->hasAccess('security'))
        <a class="nav-link {{ request()->routeIs('developer.security') ? 'active' : '' }}" href="{{ route('developer.security') }}">
            <i class="fas fa-shield-alt"></i>
            <span>Security</span>
        </a>
        @endif
        
        @if($developer->hasAccess('tools'))
        <a class="nav-link {{ request()->routeIs('developer.tools') ? 'active' : '' }}" href="{{ route('developer.tools') }}">
            <i class="fas fa-tools"></i>
            <span>Development Tools</span>
        </a>
        @endif
        
        @if($developer->hasAccess('versions'))
        <a class="nav-link {{ request()->routeIs('developer.versions') ? 'active' : '' }}" href="{{ route('developer.versions') }}">
            <i class="fas fa-code-branch"></i>
            <span>Version Management</span>
        </a>
        @endif
        
        @if($developer->hasAccess('settings'))
        <a class="nav-link {{ request()->routeIs('developer.settings') ? 'active' : '' }}" href="{{ route('developer.settings') }}">
            <i class="fas fa-cog"></i>
            <span>Settings</span>
        </a>
        @endif
    </nav>
    
    <div class="sidebar-footer">
        <div class="connection-status" id="connectionStatus">
            <div class="status-indicator" id="statusIndicator"></div>
            <span id="statusText">Connecting...</span>
        </div>
    </div>
</div>
