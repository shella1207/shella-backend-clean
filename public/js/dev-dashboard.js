/**
 * Developer Dashboard - Main JavaScript
 * Handles sidebar toggle, dark mode, notifications, and common interactions
 */

class DevDashboard {
    constructor() {
        this.init();
    }

    init() {
        this.setupEventListeners();
        this.initializeTheme();
        this.updateCurrentTime();
        this.setupTouchGestures();
        this.initializeCharts();
    }

    setupEventListeners() {
        // Sidebar toggle
        document.addEventListener('click', (e) => {
            if (e.target.closest('.sidebar-toggle')) {
                this.toggleSidebar();
            }
        });

        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', (e) => {
            if (window.innerWidth < 768) {
                const sidebar = document.getElementById('sidebar');
                const overlay = document.getElementById('mobileOverlay');
                
                if (sidebar && sidebar.classList.contains('active') && 
                    !e.target.closest('.sidebar') && 
                    !e.target.closest('.sidebar-toggle')) {
                    this.closeSidebar();
                }
            }
        });

        // Theme toggle
        document.addEventListener('click', (e) => {
            if (e.target.closest('[onclick="toggleTheme()"]') || 
                e.target.closest('.btn-icon[title="Toggle Dark Mode"]')) {
                this.toggleTheme();
            }
        });

        // Notification toggle
        document.addEventListener('click', (e) => {
            if (e.target.closest('[onclick="toggleNotifications()"]')) {
                this.toggleNotifications();
            }
        });

        // User menu toggle
        document.addEventListener('click', (e) => {
            if (e.target.closest('[onclick="toggleUserMenu()"]')) {
                this.toggleUserMenu();
            }
        });

        // Close dropdowns when clicking outside
        document.addEventListener('click', (e) => {
            if (!e.target.closest('.notification-dropdown')) {
                this.closeNotifications();
            }
            if (!e.target.closest('.user-menu')) {
                this.closeUserMenu();
            }
        });

        // Window resize handler
        window.addEventListener('resize', this.handleResize.bind(this));
        
        // Keyboard shortcuts
        document.addEventListener('keydown', this.handleKeyboard.bind(this));
    }

    setupTouchGestures() {
        let startX = 0;
        let startY = 0;
        let isDragging = false;

        // Touch start
        document.addEventListener('touchstart', (e) => {
            if (e.touches.length === 1) {
                startX = e.touches[0].clientX;
                startY = e.touches[0].clientY;
                isDragging = false;
            }
        }, { passive: true });

        // Touch move
        document.addEventListener('touchmove', (e) => {
            if (e.touches.length === 1) {
                const currentX = e.touches[0].clientX;
                const currentY = e.touches[0].clientY;
                const diffX = Math.abs(currentX - startX);
                const diffY = Math.abs(currentY - startY);

                if (diffX > diffY && diffX > 10) {
                    isDragging = true;
                }
            }
        }, { passive: true });

        // Touch end
        document.addEventListener('touchend', (e) => {
            if (isDragging && window.innerWidth < 768) {
                const currentX = e.changedTouches[0].clientX;
                const diffX = currentX - startX;

                // Swipe right to open sidebar
                if (diffX > 50 && startX < 50) {
                    this.openSidebar();
                }
                // Swipe left to close sidebar
                else if (diffX < -50) {
                    this.closeSidebar();
                }
            }
            isDragging = false;
        }, { passive: true });
    }

    handleKeyboard(e) {
        // ESC key closes modals and dropdowns
        if (e.key === 'Escape') {
            this.closeSidebar();
            this.closeNotifications();
            this.closeUserMenu();
        }

        // Ctrl/Cmd + D toggles dark mode
        if ((e.ctrlKey || e.metaKey) && e.key === 'd') {
            e.preventDefault();
            this.toggleTheme();
        }

        // Ctrl/Cmd + M toggles sidebar
        if ((e.ctrlKey || e.metaKey) && e.key === 'm') {
            e.preventDefault();
            this.toggleSidebar();
        }
    }

    handleResize() {
        // Close sidebar on mobile when resizing to desktop
        if (window.innerWidth >= 768) {
            this.closeSidebar();
        }
    }

    toggleSidebar() {
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('mobileOverlay');
        
        if (sidebar.classList.contains('active')) {
            this.closeSidebar();
        } else {
            this.openSidebar();
        }
    }

    openSidebar() {
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('mobileOverlay');
        
        sidebar.classList.add('active');
        if (window.innerWidth < 768) {
            overlay.classList.add('active');
            document.body.style.overflow = 'hidden';
        }
    }

    closeSidebar() {
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('mobileOverlay');
        
        sidebar.classList.remove('active');
        overlay.classList.remove('active');
        document.body.style.overflow = '';
    }

    initializeTheme() {
        const savedTheme = localStorage.getItem('dev-dashboard-theme') || 'light';
        this.setTheme(savedTheme);
    }

    toggleTheme() {
        const currentTheme = document.documentElement.getAttribute('data-theme');
        const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
        this.setTheme(newTheme);
        
        // Save preference
        localStorage.setItem('dev-dashboard-theme', newTheme);
        
        // Update theme icon
        const themeIcon = document.getElementById('themeIcon');
        if (themeIcon) {
            themeIcon.className = newTheme === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
        }

        // Show notification
        this.showToast('Theme Changed', `Switched to ${newTheme} mode`, 'success');
    }

    setTheme(theme) {
        document.documentElement.setAttribute('data-theme', theme);
        
        // Update theme icon
        const themeIcon = document.getElementById('themeIcon');
        if (themeIcon) {
            themeIcon.className = theme === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
        }

        // Update chart colors if charts exist
        this.updateChartColors(theme);
    }

    updateChartColors(theme) {
        // This will be called by individual chart components
        window.dispatchEvent(new CustomEvent('themeChanged', { detail: { theme } }));
    }

    toggleNotifications() {
        const menu = document.getElementById('notificationMenu');
        if (menu) {
            menu.classList.toggle('show');
        }
    }

    closeNotifications() {
        const menu = document.getElementById('notificationMenu');
        if (menu) {
            menu.classList.remove('show');
        }
    }

    toggleUserMenu() {
        const menu = document.getElementById('userMenu');
        if (menu) {
            menu.classList.toggle('show');
        }
    }

    closeUserMenu() {
        const menu = document.getElementById('userMenu');
        if (menu) {
            menu.classList.remove('show');
        }
    }

    updateCurrentTime() {
        const timeElement = document.getElementById('currentTime');
        if (timeElement) {
            const now = new Date();
            timeElement.textContent = now.toLocaleString('en-US', {
                month: 'short',
                day: 'numeric',
                year: 'numeric',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit'
            });
        }
        
        // Update every second
        setTimeout(() => this.updateCurrentTime(), 1000);
    }

    showToast(title, message, type = 'info') {
        const container = document.getElementById('toastContainer');
        if (!container) return;

        const toastId = 'toast-' + Date.now();
        const toastHtml = `
            <div class="toast" id="${toastId}" role="alert" aria-live="assertive" aria-atomic="true">
                <div class="toast-header">
                    <i class="fas fa-${this.getToastIcon(type)} text-${type} me-2"></i>
                    <strong class="me-auto">${title}</strong>
                    <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
                <div class="toast-body">
                    ${message}
                </div>
            </div>
        `;

        container.insertAdjacentHTML('beforeend', toastHtml);
        
        const toastElement = document.getElementById(toastId);
        const toast = new bootstrap.Toast(toastElement, {
            autohide: true,
            delay: 5000
        });
        
        toast.show();
        
        // Remove element after it's hidden
        toastElement.addEventListener('hidden.bs.toast', () => {
            toastElement.remove();
        });
    }

    getToastIcon(type) {
        const icons = {
            success: 'check-circle',
            error: 'exclamation-circle',
            warning: 'exclamation-triangle',
            info: 'info-circle'
        };
        return icons[type] || 'info-circle';
    }

    showLoading() {
        const spinner = document.getElementById('loadingSpinner');
        if (spinner) {
            spinner.classList.add('show');
        }
    }

    hideLoading() {
        const spinner = document.getElementById('loadingSpinner');
        if (spinner) {
            spinner.classList.remove('show');
        }
    }

    initializeCharts() {
        // Initialize charts with responsive settings
        window.addEventListener('load', () => {
            // Chart.js responsive configuration
            Chart.defaults.responsive = true;
            Chart.defaults.maintainAspectRatio = false;
            
            // Update all existing charts
            Chart.helpers.each(Chart.instances, (chart) => {
                chart.resize();
            });
        });
    }

    // Utility functions for global access
    refreshData() {
        this.showLoading();
        
        // Simulate data refresh
        setTimeout(() => {
            this.hideLoading();
            this.showToast('Data Refreshed', 'Dashboard data has been updated', 'success');
            location.reload(); // In real implementation, this would be an AJAX call
        }, 1000);
    }

    exportData() {
        this.showToast('Export Started', 'Preparing your data export...', 'info');
        
        // In real implementation, this would trigger a download
        setTimeout(() => {
            this.showToast('Export Complete', 'Your data has been downloaded', 'success');
        }, 2000);
    }

    markAllAsRead() {
        const badge = document.getElementById('notificationBadge');
        if (badge) {
            badge.style.display = 'none';
        }
        this.showToast('Notifications', 'All notifications marked as read', 'success');
    }
}

// Global functions for onclick handlers
function toggleSidebar() {
    window.devDashboard.toggleSidebar();
}

function toggleTheme() {
    window.devDashboard.toggleTheme();
}

function toggleNotifications() {
    window.devDashboard.toggleNotifications();
}

function toggleUserMenu() {
    window.devDashboard.toggleUserMenu();
}

function refreshData() {
    window.devDashboard.refreshData();
}

function exportData() {
    window.devDashboard.exportData();
}

function markAllAsRead() {
    window.devDashboard.markAllAsRead();
}

function showNotifications() {
    window.devDashboard.toggleNotifications();
}

// Initialize dashboard when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    window.devDashboard = new DevDashboard();
});

// Handle page visibility changes
document.addEventListener('visibilitychange', () => {
    if (document.visibilityState === 'visible') {
        // Page became visible, refresh data if needed
        console.log('Page visible - refreshing data');
    }
});

// Handle online/offline status
window.addEventListener('online', () => {
    window.devDashboard.showToast('Connection Restored', 'You are back online', 'success');
});

window.addEventListener('offline', () => {
    window.devDashboard.showToast('Connection Lost', 'You are offline', 'warning');
});
