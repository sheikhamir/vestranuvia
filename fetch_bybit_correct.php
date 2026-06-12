<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/app/Core/Model.php';
require_once __DIR__ . '/app/Models/ExchangeIntegration.php';

use App\Models\ExchangeIntegration;

$exchangeModel = new ExchangeIntegration();
$exchanges = $exchangeModel->getUserExchanges(3);

$bybitExchangeId = null;
foreach ($exchanges as $exchange) {
    if ($exchange['exchange_name'] === 'bybit') {
        $bybitExchangeId = $exchange['id'];
        break;
    }
}

$bybitExchange = $exchangeModel->getExchangeWithKeys($bybitExchangeId, 3);
$apiKey = $bybitExchange['api_key'];
$apiSecret = $bybitExchange['api_secret'];
$environment = $bybitExchange['environment'];
require_once __DIR__ . '/app/Models/IntegrationConfig.php';
$cfgModel = new \App\Models\IntegrationConfig();
$baseUrl = $cfgModel->getApiBaseUrl('bybit', $environment) ?: 'https://api.bybit.com';

echo "╔══════════════════════════════════════════════════════════════════════════════╗\n";
echo "║           FETCHING SENTUSDT TRADE DATA FROM BYBIT (FIXED AUTH)               ║\n";
echo "╚══════════════════════════════════════════════════════════════════════════════╝\n\n";

function bybitAuthRequest($endpoint, $apiKey, $apiSecret, $params, $baseUrl) {
    $timestamp = round(microtime(true) * 1000);
    $recvWindow = 5000;
    
    // Build query string WITHOUT timestamp/recv_window
    $queryString = http_build_query($params);
    
    // Signature: timestamp + apiKey + recvWindow + queryString
    $signString = $timestamp . $apiKey . $recvWindow . $queryString;
    $signature = hash_hmac('sha256', $signString, $apiSecret);
    
    $url = $baseUrl . $endpoint . ($queryString ? '?' . $queryString : '');
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'X-BAPI-API-KEY: ' . $apiKey,
        'X-BAPI-SIGN: ' . $signature,
        'X-BAPI-TIMESTAMP: ' . $timestamp,
        'X-BAPI-RECV-WINDOW: ' . $recvWindow,
        'Content-Type: application/json'
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    return [
        'httpCode' => $httpCode,
        'data' => json_decode($response, true),
        'raw' => $response
    ];
}

// Get database trades
$db = Database::getInstance()->getConnection();
$stmt = $db->prepare("
    SELECT id, order_id, symbol, side, direction, entry_price, quantity, leverage, 
           realized_pnl, current_roi, status, created_at, closed_at
    FROM trades 
    WHERE user_id = 3 AND symbol = 'SENTUSDT'
    ORDER BY id DESC
");
$stmt->execute();
$dbTrades = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "📊 Database Trades:\n";
foreach ($dbTrades as $trade) {
    echo "   Trade #{$trade['id']}: {$trade['direction']} | Order: " . substr($trade['order_id'], 0, 20) . "...\n";
    echo "   DB PnL: " . ($trade['realized_pnl'] ?? 'N/A') . " USDT | Status: {$trade['status']}\n\n";
}

echo "\n" . str_repeat("═", 80) . "\n";
echo "1️⃣  EXECUTION HISTORY (Last 50 fills)\n";
echo str_repeat("═", 80) . "\n\n";

$result = bybitAuthRequest('/v5/execution/list', $apiKey, $apiSecret, [
    'category' => 'linear',
    'symbol' => 'SENTUSDT',
    'limit' => 50
], $baseUrl);

echo "HTTP: {$result['httpCode']}\n";
if ($result['data']) {
    echo "Status: retCode={$result['data']['retCode']}, retMsg={$result['data']['retMsg']}\n\n";
    
    if ($result['data']['retCode'] == 0) {
        $executions = $result['data']['result']['list'] ?? [];
        echo "✅ Found " . count($executions) . " executions\n\n";
        
        foreach ($executions as $idx => $exec) {
            echo "Execution " . ($idx + 1) . ":\n";
            echo "  Order ID: {$exec['orderId']}\n";
            echo "  Side: {$exec['side']} | Price: {$exec['execPrice']} | Qty: {$exec['execQty']}\n";
            echo "  Exec Time: " . date('Y-m-d H:i:s', $exec['execTime'] / 1000) . "\n";
            echo "  Closed Size: {$exec['closedSize']}\n";
            
            foreach ($dbTrades as $dbTrade) {
                if ($dbTrade['order_id'] === $exec['orderId']) {
                    echo "  🔗 DB Trade #{$dbTrade['id']}\n";
                }
            }
            echo "\n";
        }
    }
} else {
    echo "❌ No response: {$result['raw']}\n\n";
}

echo "\n" . str_repeat("═", 80) . "\n";
echo "2️⃣  CLOSED PNL DATA\n";
echo str_repeat("═", 80) . "\n\n";

$result = bybitAuthRequest('/v5/position/closed-pnl', $apiKey, $apiSecret, [
    'category' => 'linear',
    'symbol' => 'SENTUSDT',
    'limit' => 50
], $baseUrl);

echo "HTTP: {$result['httpCode']}\n";
if ($result['data']) {
    echo "Status: retCode={$result['data']['retCode']}, retMsg={$result['data']['retMsg']}\n\n";
    
    if ($result['data']['retCode'] == 0) {
        $closedPositions = $result['data']['result']['list'] ?? [];
        echo "✅ Found " . count($closedPositions) . " closed positions\n\n";
        
        foreach ($closedPositions as $idx => $pos) {
            echo "Closed Position " . ($idx + 1) . ":\n";
            echo "  Order ID: {$pos['orderId']}\n";
            echo "  Side: {$pos['side']} | Qty: {$pos['qty']} | Leverage: {$pos['leverage']}x\n";
            echo "  Entry: {$pos['avgEntryPrice']} | Exit: {$pos['avgExitPrice']}\n";
            echo "  ⭐ Closed PnL: {$pos['closedPnl']} USDT\n";
            echo "  Closed: " . date('Y-m-d H:i:s', $pos['updatedTime'] / 1000) . "\n";
            
            // Match
            $matched = false;
            foreach ($dbTrades as $dbTrade) {
                if ($dbTrade['order_id'] === $pos['orderId']) {
                    echo "  🔗 MATCHED: DB Trade #{$dbTrade['id']}\n";
                    echo "     Bybit PnL: {$pos['closedPnl']} | DB PnL: {$dbTrade['realized_pnl']}\n";
                    $diff = floatval($pos['closedPnl']) - floatval($dbTrade['realized_pnl']);
                    if (abs($diff) > 0.01) {
                        echo "     ⚠️ MISMATCH: {$diff} USDT difference!\n";
                    } else {
                        echo "     ✅ Match\n";
                    }
                    $matched = true;
                    break;
                }
            }
            echo "\n";
        }
    }
} else {
    echo "❌ No response: {$result['raw']}\n\n";
}

echo "\n" . str_repeat("═", 80) . "\n";
echo "3️⃣  ORDER HISTORY\n";
echo str_repeat("═", 80) . "\n\n";

$result = bybitAuthRequest('/v5/order/history', $apiKey, $apiSecret, [
    'category' => 'linear',
    'symbol' => 'SENTUSDT',
    'limit' => 50
], $baseUrl);

echo "HTTP: {$result['httpCode']}\n";
if ($result['data']) {
    echo "Status: retCode={$result['data']['retCode']}, retMsg={$result['data']['retMsg']}\n\n";
    
    if ($result['data']['retCode'] == 0) {
        $orders = $result['data']['result']['list'] ?? [];
        echo "✅ Found " . count($orders) . " orders\n\n";
        
        foreach ($orders as $idx => $order) {
            echo "Order " . ($idx + 1) . ":\n";
            echo "  Order ID: {$order['orderId']}\n";
            echo "  Side: {$order['side']} | Qty: {$order['qty']} | Avg Price: {$order['avgPrice']}\n";
            echo "  Status: {$order['orderStatus']}\n";
            echo "  Updated: " . date('Y-m-d H:i:s', $order['updatedTime'] / 1000) . "\n";
            
            foreach ($dbTrades as $dbTrade) {
                if ($dbTrade['order_id'] === $order['orderId']) {
                    echo "  🔗 DB Trade #{$dbTrade['id']}\n";
                }
            }
            echo "\n";
        }
    }
} else {
    echo "❌ No response: {$result['raw']}\n\n";
}

echo "\n╔══════════════════════════════════════════════════════════════════════════════╗\n";
echo "║                              FETCH COMPLETE                                  ║\n";
echo "╚══════════════════════════════════════════════════════════════════════════════╝\n";
