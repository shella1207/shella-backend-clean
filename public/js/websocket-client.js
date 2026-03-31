/**
 * WebSocket Client for Real-time Dashboard Updates
 * Handles connection to Laravel Echo Server for live metrics
 */

class WebSocketClient {
    constructor() {
        this.echo = null;
        this.isConnected = false;
        this.reconnectAttempts = 0;
        this.maxReconnectAttempts = 5;
        this.reconnectDelay = 1000; // Start with 1 second
        this.channels = {};
        this.init();
    }

    init() {
        this.setupConnectionStatus();
        this.initializeEcho();
        this.setupEventListeners();
    }

    setupConnectionStatus() {
        const statusIndicator = document.getElementById('statusIndicator');
        const statusText = document.getElementById('statusText');
        
        if (statusIndicator) {
            statusIndicator.className = 'status-indicator';
        }
        if (statusText) {
            statusText.textContent = 'Connecting...';
        }
    }

    initializeEcho() {
        // Check if Laravel Echo is available
        if (typeof Echo === 'undefined') {
            console.warn('Laravel Echo not found. Real-time updates disabled.');
            this.updateConnectionStatus('disconnected', 'Echo not available');
            return;
        }

        try {
            // Initialize Echo with Pusher or Socket.IO
            this.echo = new Echo({
                broadcaster: 'pusher', // or 'socket.io'
                key: process.env.MIX_PUSHER_APP_KEY || 'your-pusher-key',
                cluster: process.env.MIX_PUSHER_APP_CLUSTER || 'mt1',
                wsHost: window.location.hostname,
                wsPort: 6001,
                wssPort: 6001,
                forceTLS: false,
                enabledTransports: ['ws', 'wss'],
                authEndpoint: '/broadcasting/auth',
                auth: {
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
                    }
                }
            });

            this.setupEchoListeners();
            this.subscribeToChannels();
            
        } catch (error) {
            console.error('Failed to initialize Echo:', error);
            this.updateConnectionStatus('disconnected', 'Connection failed');
        }
    }

    setupEchoListeners() {
        if (!this.echo) return;

        // Connection events
        this.echo.connector.pusher.connection.bind('connected', () => {
            this.onConnected();
        });

        this.echo.connector.pusher.connection.bind('disconnected', () => {
            this.onDisconnected();
        });

        this.echo.connector.pusher.connection.bind('error', (error) => {
            this.onError(error);
        });
    }

    subscribeToChannels() {
        if (!this.echo) return;

        // Subscribe to dashboard metrics channel
        this.channels.dashboard = this.echo.channel('dashboard-metrics')
            .listen('MetricsUpdated', (e) => {
                this.handleMetricsUpdate(e);
            })
            .listen('SystemAlert', (e) => {
                this.handleSystemAlert(e);
            })
            .listen('PerformanceUpdate', (e) => {
                this.handlePerformanceUpdate(e);
            });

        // Subscribe to user-specific notifications
        const userId = this.getCurrentUserId();
        if (userId) {
            this.channels.user = this.echo.private(`user.${userId}`)
                .listen('NotificationReceived', (e) => {
                    this.handleNotification(e);
                });
        }
    }

    onConnected() {
        this.isConnected = true;
        this.reconnectAttempts = 0;
        this.reconnectDelay = 1000;
        this.updateConnectionStatus('connected', 'Connected');
        
        if (window.devDashboard) {
            window.devDashboard.showToast('Connected', 'Real-time updates enabled', 'success');
        }
    }

    onDisconnected() {
        this.isConnected = false;
        this.updateConnectionStatus('disconnected', 'Disconnected');
        this.attemptReconnect();
    }

    onError(error) {
        console.error('WebSocket error:', error);
        this.updateConnectionStatus('disconnected', 'Connection error');
        this.attemptReconnect();
    }

    attemptReconnect() {
        if (this.reconnectAttempts >= this.maxReconnectAttempts) {
            this.updateConnectionStatus('disconnected', 'Max reconnects reached');
            return;
        }

        this.reconnectAttempts++;
        const delay = this.reconnectDelay * Math.pow(2, this.reconnectAttempts - 1); // Exponential backoff
        
        setTimeout(() => {
            console.log(`Attempting to reconnect... (${this.reconnectAttempts}/${this.maxReconnectAttempts})`);
            this.initializeEcho();
        }, delay);
    }

    updateConnectionStatus(status, message) {
        const statusIndicator = document.getElementById('statusIndicator');
        const statusText = document.getElementById('statusText');
        
        if (statusIndicator) {
            statusIndicator.className = `status-indicator ${status}`;
        }
        
        if (statusText) {
            statusText.textContent = message;
        }

        // Update system status in header
        const systemStatusIndicator = document.getElementById('systemStatusIndicator');
        const systemStatusText = document.getElementById('systemStatusText');
        
        if (systemStatusIndicator && systemStatusText) {
            if (status === 'connected') {
                systemStatusIndicator.className = 'status-indicator status-healthy';
                systemStatusText.textContent = 'System Healthy';
            } else {
                systemStatusIndicator.className = 'status-indicator status-warning';
                systemStatusText.textContent = 'Connection Issues';
            }
        }
    }

    handleMetricsUpdate(data) {
        console.log('Metrics updated:', data);
        
        // Update metric cards
        this.updateMetricCard('active-users', data.active_users);
        this.updateMetricCard('orders-today', data.total_orders_today);
        this.updateMetricCard('system-uptime', data.system_uptime);
        this.updateMetricCard('avg-response-time', data.avg_response_time);
        this.updateMetricCard('error-rate', data.error_rate);
        this.updateMetricCard('cache-hit-rate', data.cache_hit_rate);

        // Update charts if they exist
        this.updateCharts(data);
    }

    handleSystemAlert(data) {
        console.log('System alert:', data);
        
        if (window.devDashboard) {
            window.devDashboard.showToast(
                data.title || 'System Alert',
                data.message,
                data.severity || 'warning'
            );
        }

        // Update notification badge
        this.updateNotificationBadge();
    }

    handlePerformanceUpdate(data) {
        console.log('Performance update:', data);
        
        // Update performance charts
        this.updatePerformanceCharts(data);
    }

    handleNotification(data) {
        console.log('Notification received:', data);
        
        if (window.devDashboard) {
            window.devDashboard.showToast(
                data.title,
                data.message,
                data.type || 'info'
            );
        }

        // Add to notification list
        this.addNotificationToList(data);
        this.updateNotificationBadge();
    }

    updateMetricCard(metricId, value) {
        const element = document.querySelector(`[data-metric="${metricId}"]`);
        if (element) {
            // Animate value change
            const currentValue = element.textContent;
            if (currentValue !== value.toString()) {
                element.style.transition = 'color 0.3s ease';
                element.style.color = '#28a745'; // Green flash
                element.textContent = value;
                
                setTimeout(() => {
                    element.style.color = '';
                }, 1000);
            }
        }
    }

    updateCharts(data) {
        // Update system resources chart
        if (window.systemResourcesChart) {
            window.systemResourcesChart.data.datasets[0].data = [
                data.cpu_usage || 45,
                data.memory_usage || 65,
                data.disk_usage || 30
            ];
            window.systemResourcesChart.update('none');
        }

        // Update performance trends chart
        if (window.performanceChart) {
            const newData = data.performance_trends || [200, 250, 180, 300, 220, 280];
            window.performanceChart.data.datasets[0].data = newData;
            window.performanceChart.update('none');
        }
    }

    updatePerformanceCharts(data) {
        // Update response time chart
        if (window.responseTimeChart) {
            window.responseTimeChart.data.datasets[0].data = data.response_times || [];
            window.responseTimeChart.update('none');
        }

        // Update memory usage chart
        if (window.memoryChart) {
            window.memoryChart.data.datasets[0].data = [
                data.memory_used || 65,
                data.memory_available || 35
            ];
            window.memoryChart.update('none');
        }
    }

    addNotificationToList(notification) {
        const notificationList = document.getElementById('notificationList');
        if (!notificationList) return;

        const notificationHtml = `
            <div class="notification-item">
                <i class="fas fa-${this.getNotificationIcon(notification.type)} text-${notification.type}"></i>
                <div class="notification-content">
                    <p>${notification.title}</p>
                    <small>${this.formatTime(notification.created_at)}</small>
                </div>
            </div>
        `;

        notificationList.insertAdjacentHTML('afterbegin', notificationHtml);
    }

    updateNotificationBadge() {
        const badge = document.getElementById('notificationBadge');
        if (badge) {
            const currentCount = parseInt(badge.textContent) || 0;
            badge.textContent = currentCount + 1;
            badge.style.display = 'block';
        }
    }

    getNotificationIcon(type) {
        const icons = {
            info: 'info-circle',
            success: 'check-circle',
            warning: 'exclamation-triangle',
            error: 'exclamation-circle',
            alert: 'bell'
        };
        return icons[type] || 'bell';
    }

    formatTime(timestamp) {
        const date = new Date(timestamp);
        const now = new Date();
        const diff = now - date;
        
        if (diff < 60000) { // Less than 1 minute
            return 'Just now';
        } else if (diff < 3600000) { // Less than 1 hour
            return Math.floor(diff / 60000) + ' minutes ago';
        } else if (diff < 86400000) { // Less than 1 day
            return Math.floor(diff / 3600000) + ' hours ago';
        } else {
            return date.toLocaleDateString();
        }
    }

    getCurrentUserId() {
        // Get user ID from meta tag or data attribute
        const userIdElement = document.querySelector('meta[name="user-id"]');
        return userIdElement ? userIdElement.getAttribute('content') : null;
    }

    // Public methods
    disconnect() {
        if (this.echo) {
            Object.values(this.channels).forEach(channel => {
                this.echo.leave(channel.name);
            });
            this.echo.disconnect();
        }
    }

    reconnect() {
        this.disconnect();
        this.reconnectAttempts = 0;
        this.initializeEcho();
    }

    isConnected() {
        return this.isConnected;
    }
}

// Initialize WebSocket client when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    window.webSocketClient = new WebSocketClient();
});

// Handle page visibility changes
document.addEventListener('visibilitychange', () => {
    if (window.webSocketClient) {
        if (document.visibilityState === 'visible') {
            // Page became visible, reconnect if needed
            if (!window.webSocketClient.isConnected()) {
                window.webSocketClient.reconnect();
            }
        } else {
            // Page became hidden, we can optionally disconnect to save resources
            // window.webSocketClient.disconnect();
        }
    }
});

// Handle online/offline status
window.addEventListener('online', () => {
    if (window.webSocketClient) {
        window.webSocketClient.reconnect();
    }
});

window.addEventListener('offline', () => {
    if (window.webSocketClient) {
        window.webSocketClient.updateConnectionStatus('disconnected', 'Offline');
    }
});
