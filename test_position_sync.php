<?php
/**
 * Test script for Bybit Position Sync
 * Run this to test the position sync functionality
 */

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/app/Core/Model.php';
require_once __DIR__ . '/app/Models/Trade.php';
require_once __DIR__ . '/app/Services/BybitPositionService.php';

use App\Services\BybitPositionService;
use App\Models\Trade;

echo "=== Testing Bybit Position Sync ===\n\n";

// Get a user exchange ID to test with
$tradeModel = new Trade();
$exchanges = $tradeModel->getAllUserExchanges(1); // User ID 1

if (empty($exchanges)) {
    echo "❌ No exchanges found for user 1\n";
    exit;
}

$exchange = $exchanges[0];
echo "Testing with exchange:\n";
echo "  ID: {$exchange['id']}\n";
echo "  Name: {$exchange['exchange_name']}\n";
echo "  Nickname: {$exchange['nickname']}\n";
echo "  Environment: {$exchange['environment']}\n\n";

// Get active trades
$activeTrades = $tradeModel->getActiveTrades(1);
echo "Active trades found: " . count($activeTrades) . "\n\n";

if (!empty($activeTrades)) {
    foreach ($activeTrades as $trade) {
        echo "Trade #{$trade['id']}:\n";
        echo "  Symbol: {$trade['symbol']}\n";
        echo "  Direction: {$trade['direction']}\n";
        echo "  Entry: \${$trade['entry_price']}\n";
        echo "  Status: {$trade['status']}\n";
        echo "  Exchange User ID: {$trade['exchange_user_id']}\n\n";
    }
}

echo "Testing position sync...\n";
$service = new BybitPositionService();
$result = $service->syncPositions($exchange['id']);

echo "\nSync Result:\n";
echo json_encode($result, JSON_PRETTY_PRINT);
echo "\n\n";

if ($result['success']) {
    echo "✅ Sync completed successfully!\n";
    echo "   Synced {$result['synced']} position(s)\n";
} else {
    echo "❌ Sync failed: {$result['error']}\n";
}

echo "\n=== Test Complete ===\n";
