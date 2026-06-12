<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>@yield('title', 'See the Signal. Make the Decision.') - {{ APP_NAME }}</title>
    
    {{-- PWA Manifest --}}
    <link rel="manifest" href="/manifest.json">
    
    {{-- iOS Meta Tags --}}
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="VestraNuvia">
    <link rel="apple-touch-icon" href="/public/img/vn-full-logo.png">
    
    {{-- Theme Colors --}}
    <meta name="theme-color" content="#4a90e2">
    <meta name="msapplication-TileColor" content="#1a1a2e">
    
    {{-- Google Fonts --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Funnel+Sans:ital,wght@0,300..800;1,300..800&display=swap" rel="stylesheet">
    
    {{-- Font Awesome Icons --}}
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    
    {{-- CSS Variables (must be first) --}}
    <link rel="stylesheet" href="/css/palette.css?v=<?php echo time(); ?>">
    
    {{-- Design System --}}
    <link rel="stylesheet" href="/css/design-system.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="/css/global.css?v=<?php echo time(); ?>">
    
    {{-- OneSignal Notifications --}}
    <link rel="stylesheet" href="/public/css/notifications.css">
    <script src="https://cdn.onesignal.com/sdks/web/v16/OneSignalSDK.page.js" defer></script>
    
    {{-- Additional Styles --}}
    @yield('styles')
    <style>
        .navbar-user-dropdown {
            position: relative;
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .user-menu-toggle {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            background: transparent;
            border: 1px solid var(--border-color, #333);
            border-radius: 4px;
            color: var(--text-primary, #fff);
            cursor: pointer;
            font-weight: 500;
            transition: all 0.2s;
        }
        
        .user-menu-toggle:hover {
            background: var(--hover-bg, #222);
            border-color: var(--accent-color, #4a9eff);
        }
        
        .dropdown-menu {
            position: absolute;
            top: 100%;
            right: 0;
            margin-top: 0.5rem;
            background: var(--card-bg, #1a1a1a);
            border: 1px solid var(--border-color, #333);
            border-radius: 4px;
            min-width: 200px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
            opacity: 0;
            visibility: hidden;
            transform: translateY(-10px);
            transition: all 0.2s;
            z-index: 1000;
        }
        
        .navbar-user-dropdown.active .dropdown-menu {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }
        
        .dropdown-menu a {
            display: block;
            padding: 0.75rem 1rem;
            color: var(--text-primary, #fff);
            text-decoration: none;
            border-bottom: 1px solid var(--border-color, #333);
            transition: all 0.2s;
        }
        
        .dropdown-menu a:last-child {
            border-bottom: none;
        }
        
        .dropdown-menu a:hover {
            background: var(--hover-bg, #222);
            color: var(--accent-color, #4a9eff);
        }
        
        .dropdown-menu a.logout {
            color: #ef4444;
        }
        
        .dropdown-menu a.logout:hover {
            background: rgba(239, 68, 68, 0.1);
        }
        
        .chevron-down {
            display: inline-block;
            width: 0.4em;
            height: 0.4em;
            border-right: 2px solid currentColor;
            border-bottom: 2px solid currentColor;
            transform: rotate(-45deg);
            transition: transform 0.2s;
        }
        
        .navbar-user-dropdown.active .chevron-down {
            transform: rotate(135deg);
        }
    </style>
</head>
<body>
    @include('components/topnav')
    @include('components/bottom-tabs')
    <div class="app-shell">
        @include('components/sidebar')
        <div class="app-main">
            <div class="app-content">
                @yield('content')
            </div>
            {{-- 
            <!-- Footer -->
            <footer class="main-footer">
                <div class="footer-container">
                    <img src="/public/img/logo.png" alt="VestraNuvia" class="footer-logo">
                </div>
            </footer>
            --}}
        </div>
    </div>
    
    {{-- OneSignal Initialization --}}
    <script src="/public/js/onesignal-init.js"></script>
    
    {{-- User Dropdown Menu --}}
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // User dropdown
            const topnavUserBtn = document.getElementById('topnav-user-btn');
            const topnavDropdown = document.querySelector('.topnav-user-dropdown');
            
            if (topnavUserBtn && topnavDropdown) {
                topnavUserBtn.addEventListener('click', function(e) {
                    e.stopPropagation();
                    topnavDropdown.classList.toggle('active');
                });
                
                document.addEventListener('click', function(e) {
                    if (!topnavDropdown.contains(e.target)) {
                        topnavDropdown.classList.remove('active');
                    }
                });
            }

            // Mobile sidebar drawer
            const menuToggle = document.getElementById('mobile-menu-toggle');
            const sidebar = document.getElementById('sidebar');
            const sidebarOverlay = document.getElementById('sidebar-overlay');
            const sidebarCloseBtn = document.getElementById('sidebar-close-btn');

            function openSidebar() {
                sidebar.classList.add('open');
                sidebarOverlay.classList.add('open');
                document.body.classList.add('sidebar-open');
                menuToggle.classList.add('active');
            }

            function closeSidebar() {
                sidebar.classList.remove('open');
                sidebarOverlay.classList.remove('open');
                document.body.classList.remove('sidebar-open');
                menuToggle.classList.remove('active');
            }

            if (menuToggle) {
                menuToggle.addEventListener('click', function(e) {
                    e.stopPropagation();
                    if (sidebar.classList.contains('open')) {
                        closeSidebar();
                    } else {
                        openSidebar();
                    }
                });
            }

            if (sidebarOverlay) {
                sidebarOverlay.addEventListener('click', closeSidebar);
            }

            if (sidebarCloseBtn) {
                sidebarCloseBtn.addEventListener('click', closeSidebar);
            }
        });
    </script>
    
    {{-- Additional Scripts --}}
    @yield('scripts')
</body>
</html>
