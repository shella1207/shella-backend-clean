<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#667eea">
    <title>@yield('title', 'Developer Dashboard') - Shellafood</title>
    
    <!-- PWA Manifest -->
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    
    <!-- External Dependencies -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
    
    <!-- Custom Styles -->
    <link href="{{ asset('css/dev-dashboard.css') }}" rel="stylesheet">
    
    <!-- Apple Touch Icons -->
    <link rel="apple-touch-icon" href="{{ asset('icons/icon-192x192.png') }}">
    
    <!-- Meta Tags for PWA -->
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="Dev Dashboard">
</head>
<body>
    <!-- Mobile Overlay -->
    <div class="mobile-overlay" id="mobileOverlay"></div>
    
    <!-- Sidebar -->
    @include('dev.layouts.sidebar')
    
    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <!-- Header -->
        @include('dev.layouts.header')
        
        <!-- Page Content -->
        <div class="content-wrapper">
            @yield('content')
        </div>
    </div>
    
    <!-- Mobile Bottom Navigation -->
    <div class="mobile-bottom-nav d-lg-none">
        <div class="bottom-nav-item" onclick="toggleSidebar()">
            <i class="fas fa-bars"></i>
            <span>Menu</span>
        </div>
        <div class="bottom-nav-item" onclick="toggleTheme()">
            <i class="fas fa-moon" id="themeIcon"></i>
            <span>Theme</span>
        </div>
        <div class="bottom-nav-item" onclick="refreshData()">
            <i class="fas fa-sync-alt"></i>
            <span>Refresh</span>
        </div>
        <div class="bottom-nav-item" onclick="showNotifications()">
            <i class="fas fa-bell"></i>
            <span>Alerts</span>
        </div>
    </div>
    
    <!-- Notification Toast Container -->
    <div class="toast-container position-fixed top-0 end-0 p-3" id="toastContainer"></div>
    
    <!-- Loading Spinner -->
    <div class="loading-spinner" id="loadingSpinner">
        <div class="spinner-border text-primary" role="status">
            <span class="visually-hidden">Loading...</span>
        </div>
    </div>
    
    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('js/dev-dashboard.js') }}"></script>
    <script src="{{ asset('js/websocket-client.js') }}"></script>
    
    @yield('scripts')
    
    <!-- PWA Install Prompt -->
    <script>
        // Register service worker
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('/sw.js')
                    .then((registration) => {
                        console.log('SW registered: ', registration);
                    })
                    .catch((registrationError) => {
                        console.log('SW registration failed: ', registrationError);
                    });
            });
        }
        
        // PWA Install Prompt
        let deferredPrompt;
        window.addEventListener('beforeinstallprompt', (e) => {
            e.preventDefault();
            deferredPrompt = e;
            showInstallPrompt();
        });
        
        function showInstallPrompt() {
            if (deferredPrompt) {
                const toast = createToast('Install App', 'Add this app to your home screen for quick access!', 'info');
                toast.querySelector('.btn-primary').addEventListener('click', () => {
                    deferredPrompt.prompt();
                    deferredPrompt.userChoice.then((choiceResult) => {
                        if (choiceResult.outcome === 'accepted') {
                            console.log('User accepted the install prompt');
                        }
                        deferredPrompt = null;
                    });
                });
            }
        }
    </script>
</body>
</html>
