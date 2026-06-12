<?php
// This must be accessed via web browser/HTTP to clear web server's OPcache
header('Content-Type: text/plain');

echo "=== Web PHP OPcache Clear ===\n\n";
echo "Time: " . date('Y-m-d H:i:s') . "\n";
echo "Timezone: " . date_default_timezone_get() . "\n\n";

if (function_exists('opcache_reset')) {
    $result = opcache_reset();
    echo "OPcache reset: " . ($result ? "SUCCESS ✓" : "FAILED ✗") . "\n";
} else {
    echo "OPcache reset: NOT AVAILABLE\n";
}

if (function_exists('opcache_get_status')) {
    $status = opcache_get_status(false);
    if ($status) {
        echo "\nOPcache Status:\n";
        echo "- Enabled: " . ($status['opcache_enabled'] ? 'YES' : 'NO') . "\n";
        echo "- Cache full: " . ($status['cache_full'] ? 'YES' : 'NO') . "\n";
        echo "- Restart pending: " . ($status['restart_pending'] ? 'YES' : 'NO') . "\n";
        echo "- Restart in progress: " . ($status['restart_in_progress'] ? 'YES' : 'NO') . "\n";
    }
}

// Also invalidate specific files
$files = [
    __DIR__ . '/app/Models/VolumeSpike.php',
    __DIR__ . '/app/Models/VolumeAnomalySignal.php',
    __DIR__ . '/app/Models/Trade.php',
    __DIR__ . '/app/Controllers/DashboardController.php',
    __DIR__ . '/app/Controllers/PortfolioController.php',
    __DIR__ . '/app/Views/dashboard/index.php',
    __DIR__ . '/app/Views/portfolio/index.php'
];

echo "\n--- Invalidating specific files ---\n";
if (function_exists('opcache_invalidate')) {
    foreach ($files as $file) {
        if (file_exists($file)) {
            $result = opcache_invalidate($file, true);
            echo ($result ? '✓' : '✗') . " " . basename($file) . "\n";
        }
    }
} else {
    echo "opcache_invalidate() not available\n";
}

echo "\n=== Access this page via HTTP (browser/curl) to clear web server cache ===\n";
echo "URL: http://vestranuvia.com/opcache_clear.php\n";
