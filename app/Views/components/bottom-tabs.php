<?php
$currentPath = isset($_SERVER['REQUEST_URI']) ? parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) : '/';
$currentPath = rtrim($currentPath, '/');
?>

<nav class="bottom-tabs" id="bottom-tabs">
    <a href="/" class="bottom-tab <?php echo ($currentPath === '' || $currentPath === '/' || $currentPath === '/dashboard') ? 'active' : ''; ?>">
        <span class="bottom-tab-icon"><i class="fa-solid fa-house"></i></span>
        <span class="bottom-tab-label">Dashboard</span>
    </a>
    <a href="/portfolio" class="bottom-tab <?php echo (strpos($currentPath, '/portfolio') === 0) ? 'active' : ''; ?>">
        <span class="bottom-tab-icon"><i class="fa-solid fa-chart-pie"></i></span>
        <span class="bottom-tab-label">Portfolio</span>
    </a>
    <a href="/signals" class="bottom-tab <?php echo (strpos($currentPath, '/signals') === 0) ? 'active' : ''; ?>">
        <span class="bottom-tab-icon"><i class="fa-solid fa-chart-line"></i></span>
        <span class="bottom-tab-label">Signals</span>
    </a>
    <a href="/spikes" class="bottom-tab <?php echo (strpos($currentPath, '/spikes') === 0) ? 'active' : ''; ?>">
        <span class="bottom-tab-icon"><i class="fa-solid fa-chart-simple"></i></span>
        <span class="bottom-tab-label">Spikes</span>
    </a>
    <a href="/alerts" class="bottom-tab <?php echo (strpos($currentPath, '/alerts') === 0) ? 'active' : ''; ?>">
        <span class="bottom-tab-icon"><i class="fa-solid fa-bell"></i></span>
        <span class="bottom-tab-label">Alerts</span>
    </a>
</nav>
