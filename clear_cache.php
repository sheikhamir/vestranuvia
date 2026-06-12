<?php
echo "=== PHP Cache Clearing ===\n\n";

// Check OPcache status
if (function_exists('opcache_get_status')) {
    echo "OPcache is available\n";
    $status = opcache_get_status();
    if ($status !== false) {
        echo "OPcache is enabled: " . ($status['opcache_enabled'] ? 'YES' : 'NO') . "\n";
        echo "Cache full: " . ($status['cache_full'] ? 'YES' : 'NO') . "\n";
        echo "Cached scripts: " . $status['opcache_statistics']['num_cached_scripts'] . "\n";
        echo "Memory used: " . round($status['memory_usage']['used_memory'] / 1024 / 1024, 2) . " MB\n";
    }
} else {
    echo "OPcache is NOT available\n";
}

echo "\n--- Clearing OPcache ---\n";
if (function_exists('opcache_reset')) {
    if (opcache_reset()) {
        echo "✓ OPcache reset successful\n";
    } else {
        echo "✗ OPcache reset failed\n";
    }
} else {
    echo "✗ opcache_reset() not available\n";
}

// Check realpath cache
echo "\n--- Realpath Cache ---\n";
echo "Size: " . realpath_cache_size() . " bytes\n";
if (function_exists('realpath_cache_get')) {
    $cache = realpath_cache_get();
    echo "Cached paths: " . count($cache) . "\n";
}

// Clear realpath cache by touching files
echo "\n--- Touching Model Files ---\n";
$modelFiles = [
    'app/Models/VolumeSpike.php',
    'app/Models/VolumeAnomalySignal.php',
    'app/Controllers/DashboardController.php'
];

foreach ($modelFiles as $file) {
    if (file_exists($file)) {
        touch($file);
        clearstatcache(true, $file);
        echo "✓ Touched: $file (modified: " . date('Y-m-d H:i:s', filemtime($file)) . ")\n";
    }
}

// Check APC/APCu
echo "\n--- APC/APCu Cache ---\n";
if (function_exists('apc_clear_cache')) {
    if (apc_clear_cache()) {
        echo "✓ APC cache cleared\n";
    } else {
        echo "✗ APC cache clear failed\n";
    }
} elseif (function_exists('apcu_clear_cache')) {
    if (apcu_clear_cache()) {
        echo "✓ APCu cache cleared\n";
    } else {
        echo "✗ APCu cache clear failed\n";
    }
} else {
    echo "APC/APCu not available\n";
}

// Clear stat cache
echo "\n--- Clearing Stat Cache ---\n";
clearstatcache(true);
echo "✓ Stat cache cleared\n";

echo "\n=== Cache clearing complete ===\n";
echo "Timestamp: " . date('Y-m-d H:i:s') . "\n";
