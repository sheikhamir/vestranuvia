<?php
$currentPath = isset($_SERVER['REQUEST_URI']) ? parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) : '/';
$currentPath = rtrim($currentPath, '/');
?>

<div class="sidebar-overlay" id="sidebar-overlay"></div>
<aside class="sidebar" id="sidebar">
    <div class="sidebar-mobile-header">
        <span class="sidebar-mobile-title">Menu</span>
        <button class="sidebar-close-btn" id="sidebar-close-btn" aria-label="Close menu">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>
    <nav class="sidebar-nav">
        <a href="/" class="sidebar-link <?php echo ($currentPath === '' || $currentPath === '/') ? 'active' : ''; ?><?php echo ($currentPath === '/dashboard') ? 'active' : ''; ?>">
            <span class="sidebar-link-icon"><i class="fa-solid fa-house"></i></span>
            <span>Dashboard</span>
        </a>
        <a href="/portfolio" class="sidebar-link <?php echo (strpos($currentPath, '/portfolio') === 0) ? 'active' : ''; ?>">
            <span class="sidebar-link-icon"><i class="fa-solid fa-chart-pie"></i></span>
            <span>My Portfolio</span>
        </a>
        <a href="/signals" class="sidebar-link <?php echo (strpos($currentPath, '/signals') === 0) ? 'active' : ''; ?>">
            <span class="sidebar-link-icon"><i class="fa-solid fa-chart-line"></i></span>
            <span>Signals</span>
        </a>
        <a href="/spikes" class="sidebar-link <?php echo (strpos($currentPath, '/spikes') === 0) ? 'active' : ''; ?>">
            <span class="sidebar-link-icon"><i class="fa-solid fa-chart-simple"></i></span>
            <span>Spikes</span>
        </a>
        <a href="/alerts" class="sidebar-link <?php echo (strpos($currentPath, '/alerts') === 0) ? 'active' : ''; ?>">
            <span class="sidebar-link-icon"><i class="fa-solid fa-bell"></i></span>
            <span>Alerts</span>
        </a>
        <a href="/analytics" class="sidebar-link <?php echo (strpos($currentPath, '/analytics') === 0) ? 'active' : ''; ?>">
            <span class="sidebar-link-icon"><i class="fa-solid fa-chart-bar"></i></span>
            <span>Analytics</span>
        </a>

        <hr>

        <a href="/portfolio" class="sidebar-link <?php echo (strpos($currentPath, '/portfolio-dd') === 0) ? 'active' : ''; ?>">
            <span class="sidebar-link-icon"><i class="fa-solid fa-robot"></i></span>
            <span>DCA Bot</span>
        </a>
        <a href="/portfolio" class="sidebar-link <?php echo (strpos($currentPath, '/portfolio-dd') === 0) ? 'active' : ''; ?>">
            <span class="sidebar-link-icon"><i class="fa-solid fa-broadcast-tower"></i></span>
            <span>Signal Bot</span>
        </a>
        <a href="/portfolio" class="sidebar-link <?php echo (strpos($currentPath, '/portfolio-dd') === 0) ? 'active' : ''; ?>">
            <span class="sidebar-link-icon"><i class="fa-solid fa-line-chart"></i></span>
            <span>GRID Bot</span>
        </a>
        <a href="/portfolio" class="sidebar-link <?php echo (strpos($currentPath, '/portfolio-dd') === 0) ? 'active' : ''; ?>">
            <span class="sidebar-link-icon"><i class="fa-solid fa-area-chart"></i></span>
            <span>SmartTrade</span>
        </a>
        <a href="/portfolio" class="sidebar-link <?php echo (strpos($currentPath, '/portfolio-dd') === 0) ? 'active' : ''; ?>">
            <span class="sidebar-link-icon"><i class="fa-solid fa-code"></i></span>
            <span>Terminal</span>
        </a>
        <a href="/integrations" class="sidebar-link <?php echo (strpos($currentPath, '/integrations') === 0) ? 'active' : ''; ?>">
            <span class="sidebar-link-icon"><i class="fa-solid fa-puzzle-piece"></i></span>
            <span>Integrations</span>
        </a>

        <?php if (isAdmin()): ?>
        <?php
            $tradesAdminActive = (strpos($currentPath, '/trade-override') === 0 || strpos($currentPath, '/trades-admin') === 0 || strpos($currentPath, '/admin/') === 0);
        ?>
        <style>
            .sidebar-group-toggle {
                display: flex;
                align-items: center;
                gap: 0.75rem;
                width: 100%;
                padding: 0.65rem 1rem;
                background: transparent;
                border: none;
                color: var(--text-secondary, #94a3b8);
                cursor: pointer;
                font-size: 0.9rem;
                font-weight: 500;
                text-align: left;
                border-radius: 6px;
                transition: background 0.2s, color 0.2s;
                position: relative;
            }
            .sidebar-group-toggle:hover,
            .sidebar-group-toggle.active {
                background: var(--hover-bg, rgba(255,255,255,0.06));
                color: var(--text-primary, #f1f5f9);
            }
            .sidebar-group-chevron {
                margin-left: auto;
                font-size: 0.65rem;
                transition: transform 0.25s;
                opacity: 0.6;
            }
            .sidebar-group-toggle.open .sidebar-group-chevron {
                transform: rotate(180deg);
            }
            .sidebar-group-items {
                overflow: hidden;
                max-height: 0;
                transition: max-height 0.3s ease;
            }
            .sidebar-group-items.open {
                max-height: 200px;
            }
            .sidebar-sub-link {
                display: flex;
                align-items: center;
                gap: 0.75rem;
                padding: 0.55rem 1rem 0.55rem 2.6rem;
                color: var(--text-secondary, #94a3b8);
                text-decoration: none;
                font-size: 0.85rem;
                font-weight: 500;
                border-radius: 6px;
                transition: background 0.2s, color 0.2s;
                margin: 1px 0;
            }
            .sidebar-sub-link:hover,
            .sidebar-sub-link.active {
                background: var(--hover-bg, rgba(255,255,255,0.06));
                color: var(--text-primary, #f1f5f9);
            }
            .sidebar-admin-badge {
                display: inline-flex;
                align-items: center;
                gap: 4px;
                font-size: 0.6rem;
                font-weight: 700;
                text-transform: uppercase;
                letter-spacing: 0.05em;
                background: rgba(168, 85, 247, 0.2);
                color: #c084fc;
                border: 1px solid rgba(168, 85, 247, 0.3);
                border-radius: 4px;
                padding: 1px 5px;
                margin-left: auto;
            }
        </style>
        <div class="sidebar-group" id="sidebarTradesAdminGroup">
            <button class="sidebar-group-toggle <?php echo $tradesAdminActive ? 'active open' : ''; ?>" id="sidebarTradesAdminToggle">
                <span class="sidebar-link-icon"><i class="fa-solid fa-shield-halved"></i></span>
                <span>Trades Admin</span>
                <span class="sidebar-admin-badge"><i class="fa-solid fa-lock"></i> Admin</span>
                <i class="fa-solid fa-chevron-down sidebar-group-chevron"></i>
            </button>
            <div class="sidebar-group-items <?php echo $tradesAdminActive ? 'open' : ''; ?>" id="sidebarTradesAdminItems">
                <a href="/trade-override" class="sidebar-sub-link <?php echo (strpos($currentPath, '/trade-override') === 0) ? 'active' : ''; ?>">
                    <i class="fa-solid fa-bolt"></i>
                    <span>Live Trades</span>
                </a>
                <a href="/trades-admin/closed" class="sidebar-sub-link <?php echo (strpos($currentPath, '/trades-admin/closed') === 0) ? 'active' : ''; ?>">
                    <i class="fa-solid fa-box-archive"></i>
                    <span>Closed Trades</span>
                </a>
                <a href="/trades-admin/exchanges" class="sidebar-sub-link <?php echo (strpos($currentPath, '/trades-admin/exchanges') === 0) ? 'active' : ''; ?>">
                    <i class="fa-solid fa-wallet"></i>
                    <span>User Exchanges</span>
                </a>
                <a href="/admin/integration-config" class="sidebar-sub-link <?php echo (strpos($currentPath, '/admin/integration-config') === 0) ? 'active' : ''; ?>">
                    <i class="fa-solid fa-gear"></i>
                    <span>Integration Config</span>
                </a>
            </div>
        </div>
        <script>
        (function() {
            var toggle = document.getElementById('sidebarTradesAdminToggle');
            var items  = document.getElementById('sidebarTradesAdminItems');
            if (toggle && items) {
                toggle.addEventListener('click', function() {
                    var isOpen = items.classList.contains('open');
                    items.classList.toggle('open', !isOpen);
                    toggle.classList.toggle('open', !isOpen);
                });
            }
        })();
        </script>
        <?php endif; ?>

        <hr>

        <a href="/portfolio" class="sidebar-link <?php echo (strpos($currentPath, '/portfolio-dd') === 0) ? 'active' : ''; ?>">
            <span class="sidebar-link-icon"><i class="fa-solid fa-user-plus"></i></span>
            <span>Invite Friends</span>
        </a>

        <a href="/subscription" class="sidebar-link <?php echo (strpos($currentPath, '/subscription') === 0) ? 'active' : ''; ?>">
            <span class="sidebar-link-icon"><i class="fa-solid fa-wallet"></i></span>
            <span>Subscription</span>
        </a>
    </nav>
</aside>