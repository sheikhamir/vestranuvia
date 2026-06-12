<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>@yield('title', 'Welcome') - {{ APP_NAME }}</title>
    
    {{-- CSS Variables (must be first) --}}
    <link rel="stylesheet" href="/css/palette.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="/css/design-system.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="/css/global.css?v=<?php echo time(); ?>">
    
    {{-- Google Fonts --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Funnel+Sans:ital,wght@0,300..800;1,300..800&display=swap" rel="stylesheet">
    
    {{-- Font Awesome Icons --}}
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    
    {{-- Additional Styles --}}
    @yield('styles')
</head>
<body>
    @include('components/bottom-tabs')
    <div class="app-shell">
        @include('components/sidebar')
        <div class="app-main">
            <div class="app-content">
                @yield('content')
            </div>
            <footer class="main-footer">
                <div class="footer-container">
                    <img src="/public/img/logo.png" alt="VestraNuvia" class="footer-logo">
                </div>
            </footer>
        </div>
    </div>
    
    {{-- Mobile Sidebar JS --}}
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var menuToggle = document.getElementById('mobile-menu-toggle');
            var sidebar = document.getElementById('sidebar');
            var sidebarOverlay = document.getElementById('sidebar-overlay');
            var sidebarCloseBtn = document.getElementById('sidebar-close-btn');

            function openSidebar() {
                sidebar.classList.add('open');
                sidebarOverlay.classList.add('open');
                document.body.classList.add('sidebar-open');
                if (menuToggle) menuToggle.classList.add('active');
            }
            function closeSidebar() {
                sidebar.classList.remove('open');
                sidebarOverlay.classList.remove('open');
                document.body.classList.remove('sidebar-open');
                if (menuToggle) menuToggle.classList.remove('active');
            }
            if (menuToggle) menuToggle.addEventListener('click', function(e) { e.stopPropagation(); sidebar.classList.contains('open') ? closeSidebar() : openSidebar(); });
            if (sidebarOverlay) sidebarOverlay.addEventListener('click', closeSidebar);
            if (sidebarCloseBtn) sidebarCloseBtn.addEventListener('click', closeSidebar);
        });
    </script>
    
    {{-- Additional Scripts --}}
    @yield('scripts')
</body>
</html>
