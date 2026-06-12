<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/app/Core/Model.php';
require_once __DIR__ . '/app/Models/ExchangeIntegration.php';

use App\Models\ExchangeIntegration;

echo "╔══════════════════════════════════════════════════════════════════════════════╗\n";
echo "║              FETCHING SENTUSDT TRADE DATA FROM BYBIT API                     ║\n";
echo "╚══════════════════════════════════════════════════════════════════════════════╝\n\n";

// Get victor's Bybit exchange
$exchangeModel = new ExchangeIntegration();
$exchanges = $exchangeModel->getUserExchanges(3);

$bybitExchangeId = null;
foreach ($exchanges as $exchange) {
    if ($exchange['exchange_name'] === 'bybit') {
        $bybitExchangeId = $exchange['id'];
        break;
    }
}

if (!$bybitExchangeId) {
    die("❌ No Bybit exchange found!\n");
}

$bybitExchange = $exchangeModel->getExchangeWithKeys($bybitExchangeId, 3);
$apiKey = $bybitExchange['api_key'];
$apiSecret = $bybitExchange['api_secret'];
$environment = $bybitExchange['environment'];
require_once __DIR__ . '/app/Models/IntegrationConfig.php';
$cfgModel = new \App\Models\IntegrationConfig();
$baseUrl = $cfgModel->getApiBaseUrl('bybit', $environment) ?: 'https://api.bybit.com';

echo "🔑 API Configuration:\n";
echo "   Base URL: {$baseUrl}\n";
echo "   API Key: " . substr($apiKey, 0, 8) . "..." . substr($apiKey, -4) . "\n\n";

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
    echo "   Trade #{$trade['id']}: {$trade['direction']} | Status: {$trade['status']}\n";
    echo "   Order ID: {$trade['order_id']}\n";
    echo "   PnL: " . ($trade['realized_pnl'] ?? 'N/A') . " USDT\n";
    echo "   Closed: " . ($trade['closed_at'] ?? 'OPEN') . "\n\n";
}

function bybitRequest($endpoint, $apiKey, $apiSecret, $params = [], $baseUrl) {
    $timestamp = round(microtime(true) * 1000);
    $recvWindow = 5000;
    
    $queryString = http_build_query(array_merge($params, [
        'timestamp' => $timestamp,
        'recv_window' => $recvWindow
    ]));
    
    $signature = hash_hmac('sha256', $timestamp . $apiKey . $recvWindow . $queryString, $apiSecret);
    
    $url = $baseUrl . $endpoint . '?' . $queryString;
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'X-BAPI-API-KEY: ' . $apiKey,
        'X-BAPI-SIGN: ' . $signature,
        'X-BAPI-TIMESTAMP: ' . $timestamp,
        'X-BAPI-RECV-WINDOW: ' . $recvWindow
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    return [
        'httpCode' => $httpCode,
        'data' => json_decode($response, true)
    ];
}

echo "\n" . str_repeat("═", 80) . "\n";
echo "1️⃣  FETCHING EXECUTION HISTORY (Trade Fills)\n";
echo str_repeat("═", 80) . "\n\n";

$execResponse = bybitRequest('/v5/execution/list', $apiKey, $apiSecret, [
    'category' => 'linear',
    'symbol' => 'SENTUSDT',
    'limit' => 50
], $baseUrl);

echo "HTTP Code: {$execResponse['httpCode']}\n";
echo "Response: " . json_encode($execResponse['data'], JSON_PRETTY_PRINT) . "\n\n";

if ($execResponse['data']['retCode'] == 0) {
    $executions = $execResponse['data']['result']['list'] ?? [];
    echo "✅ Found " . count($executions) . " execution records\n\n";
    
    foreach ($executions as $idx => $exec) {
        echo "Execution #" . ($idx + 1) . ":\n";
        echo "  Order ID: {$exec['orderId']}\n";
        echo "  Side: {$exec['side']}\n";
        echo "  Exec Price: {$exec['execPrice']}\n";
        echo "  Exec Qty: {$exec['execQty']}\n";
        echo "  Exec Value: {$exec['execValue']}\n";
        echo "  Exec Fee: {$exec['execFee']}\n";
        echo "  Closed Size: {$exec['closedSize']}\n";
        echo "  Exec Time: " . date('Y-m-d H:i:s', intval($exec['execTime']) / 1000) . "\n";
        
        // Match with DB trades
        foreach ($dbTrades as $dbTrade) {
            if ($dbTrade['order_id'] === $exec['orderId']) {
                echo "  🔗 MATCHED: DB Trade #{$dbTrade['id']}\n";
                echo "     DB PnL: {$dbTrade['realized_pnl']} USDT\n";
            }
        }
        echo "\n";
    }
} else {
    echo "❌ Error: {$execResponse['data']['retMsg']}\n\n";
}

echo "\n" . str_repeat("═", 80) . "\n";
echo "2️⃣  FETCHING ORDER HISTORY BY ORDER ID\n";
echo str_repeat("═", 80) . "\n\n";

foreach ($dbTrades as $trade) {
    echo "Querying Order ID: {$trade['order_id']} (Trade #{$trade['id']})\n";
    
    $orderResponse = bybitRequest('/v5/order/history', $apiKey, $apiSecret, [
        'category' => 'linear',
        'orderId' => $trade['order_id']
    ], $baseUrl);
    
    if ($orderResponse['data']['retCode'] == 0) {
        $orders = $orderResponse['data']['result']['list'] ?? [];
        if (count($orders) > 0) {
            $order = $orders[0];
            echo "  ✅ Order Found:\n";
            echo "     Symbol: {$order['symbol']}\n";
            echo "     Side: {$order['side']}\n";
            echo "     Qty: {$order['qty']}\n";
            echo "     Price: {$order['price']}\n";
            echo "     Avg Price: {$order['avgPrice']}\n";
            echo "     Order Status: {$order['orderStatus']}\n";
            echo "     Cum Exec Qty: {$order['cumExecQty']}\n";
            echo "     Cum Exec Value: {$order['cumExecValue']}\n";
            echo "     Cum Exec Fee: {$order['cumExecFee']}\n";
            echo "     Created: " . date('Y-m-d H:i:s', intval($order['createdTime']) / 1000) . "\n";
            echo "     Updated: " . date('Y-m-d H:i:s', intval($order['updatedTime']) / 1000) . "\n";
        } else {
            echo "  ❌ Order not found\n";
        }
    } else {
        echo "  ❌ Error: {$orderResponse['data']['retMsg']}\n";
    }
    echo "\n";
}

echo "\n" . str_repeat("═", 80) . "\n";
echo "3️⃣  FETCHING CLOSED PNL DATA\n";
echo str_repeat("═", 80) . "\n\n";

$closedPnlResponse = bybitRequest('/v5/position/closed-pnl', $apiKey, $apiSecret, [
    'category' => 'linear',
    'symbol' => 'SENTUSDT',
    'limit' => 50
], $baseUrl);

echo "HTTP Code: {$closedPnlResponse['httpCode']}\n";

if ($closedPnlResponse['data']['retCode'] == 0) {
    $closedPositions = $closedPnlResponse['data']['result']['list'] ?? [];
    echo "✅ Found " . count($closedPositions) . " closed positions\n\n";
    
    foreach ($closedPositions as $idx => $pos) {
        echo "Closed Position #" . ($idx + 1) . ":\n";
        echo "  Symbol: {$pos['symbol']}\n";
        echo "  Order ID: {$pos['orderId']}\n";
        echo "  Side: {$pos['side']}\n";
        echo "  Qty: {$pos['qty']}\n";
        echo "  Avg Entry: {$pos['avgEntryPrice']}\n";
        echo "  Avg Exit: {$pos['avgExitPrice']}\n";
        echo "  Leverage: {$pos['leverage']}\n";
        echo "  ⭐ Closed PnL: {$pos['closedPnl']} USDT\n";
        echo "  Created: " . date('Y-m-d H:i:s', intval($pos['createdTime']) / 1000) . "\n";
        echo "  Closed: " . date('Y-m-d H:i:s', intval($pos['updatedTime']) / 1000) . "\n";
        
        // Match with DB trades
        $matched = false;
        foreach ($dbTrades as $dbTrade) {
            if ($dbTrade['order_id'] === $pos['orderId']) {
                echo "  🔗 MATCHED BY ORDER ID: DB Trade #{$dbTrade['id']}\n";
                echo "     Bybit PnL: {$pos['closedPnl']} USDT\n";
                echo "     DB PnL: {$dbTrade['realized_pnl']} USDT\n";
                $pnlDiff = floatval($pos['closedPnl']) - floatval($dbTrade['realized_pnl']);
                if (abs($pnlDiff) > 0.01) {
                    echo "     ⚠️  MISMATCH: Difference = {$pnlDiff} USDT\n";
                } else {
                    echo "     ✅ PnL matches\n";
                }
                $matched = true;
                break;
            }
        }
        
        if (!$matched && isset($pos['updatedTime'])) {
            // Try time-based matching
            foreach ($dbTrades as $dbTrade) {
                if ($dbTrade['closed_at']) {
                    $dbTime = strtotime($dbTrade['closed_at']);
                    $bybitTime = intval($pos['updatedTime']) / 1000;
                    $timeDiff = abs($dbTime - $bybitTime);
                    
                    if ($timeDiff < 1800) { // 30 minutes
                        echo "  🔗 MATCHED BY TIME (~" . round($timeDiff / 60) . " min diff): DB Trade #{$dbTrade['id']}\n";
                        echo "     Bybit PnL: {$pos['closedPnl']} USDT\n";
                        echo "     DB PnL: {$dbTrade['realized_pnl']} USDT\n";
                        $pnlDiff = floatval($pos['closedPnl']) - floatval($dbTrade['realized_pnl']);
                        if (abs($pnlDiff) > 0.01) {
                            echo "     ⚠️  MISMATCH: Difference = {$pnlDiff} USDT\n";
                        } else {
                            echo "     ✅ PnL matches\n";
                        }
                        break;
                    }
                }
            }
        }
        
        echo "\n";
    }
} else {
    echo "❌ Error: {$closedPnlResponse['data']['retMsg']}\n\n";
}

echo "\n" . str_repeat("═", 80) . "\n";
echo "4️⃣  FETCHING OPEN POSITIONS\n";
echo str_repeat("═", 80) . "\n\n";

$openPosResponse = bybitRequest('/v5/position/list', $apiKey, $apiSecret, [
    'category' => 'linear',
    'symbol' => 'SENTUSDT'
], $baseUrl);

if ($openPosResponse['data']['retCode'] == 0) {
    $openPositions = $openPosResponse['data']['result']['list'] ?? [];
    echo "✅ Found " . count($openPositions) . " open positions\n\n";
    
    foreach ($openPositions as $pos) {
        echo "Open Position:\n";
        echo "  Symbol: {$pos['symbol']}\n";
        echo "  Side: {$pos['side']}\n";
        echo "  Size: {$pos['size']}\n";
        echo "  Avg Price: {$pos['avgPrice']}\n";
        echo "  Leverage: {$pos['leverage']}\n";
        echo "  Unrealized PnL: {$pos['unrealisedPnl']} USDT\n";
        echo "  Created: " . date('Y-m-d H:i:s', intval($pos['createdTime']) / 1000) . "\n\n";
    }
} else {
    echo "❌ Error: {$openPosResponse['data']['retMsg']}\n\n";
}

echo "\n╔══════════════════════════════════════════════════════════════════════════════╗\n";
echo "║                           DATA FETCH COMPLETE                                ║\n";
echo "╚══════════════════════════════════════════════════════════════════════════════╝\n";
