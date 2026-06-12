<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/app/Core/Model.php';
require_once __DIR__ . '/app/Models/ExchangeIntegration.php';

use App\Models\ExchangeIntegration;

echo "╔══════════════════════════════════════════════════════════════════════════════╗\n";
echo "║           VERIFYING SENTUSDT TRADES WITH BYBIT API                           ║\n";
echo "╚══════════════════════════════════════════════════════════════════════════════╝\n\n";

// Get victor's Bybit exchange
$exchangeModel = new ExchangeIntegration();
$exchanges = $exchangeModel->getUserExchanges(3); // user_id = 3 (victor)

$bybitExchangeId = null;
foreach ($exchanges as $exchange) {
    if ($exchange['exchange_name'] === 'bybit') {
        $bybitExchangeId = $exchange['id'];
        break;
    }
}

if (!$bybitExchangeId) {
    die("❌ No Bybit exchange found for victor!\n");
}

// Get exchange with decrypted credentials
$bybitExchange = $exchangeModel->getExchangeWithKeys($bybitExchangeId, 3);

if (!$bybitExchange) {
    die("❌ Could not get Bybit exchange with keys!\n");
}

$apiKey = $bybitExchange['api_key'];
$apiSecret = $bybitExchange['api_secret'];
$environment = $bybitExchange['environment'];
require_once __DIR__ . '/app/Models/IntegrationConfig.php';
$cfgModel = new \App\Models\IntegrationConfig();
$baseUrl = $cfgModel->getApiBaseUrl('bybit', $environment) ?: 'https://api.bybit.com';

echo " Bybit API: {$environment}\n";
echo " API Key: " . substr($apiKey, 0, 8) . "..." . substr($apiKey, -4) . "\n\n";

// Function to make authenticated Bybit API request
function bybitRequest($endpoint, $apiKey, $apiSecret, $params = []) {
    global $baseUrl;
    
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
    
    return json_decode($response, true);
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

echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
echo "DATABASE TRADES (SENTUSDT):\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

foreach ($dbTrades as $trade) {
    echo "Trade #{$trade['id']}: {$trade['direction']}\n";
    echo "  Order ID: {$trade['order_id']}\n";
    echo "  Entry: {$trade['entry_price']}, Qty: {$trade['quantity']}, Leverage: {$trade['leverage']}x\n";
    echo "  DB PnL: " . ($trade['realized_pnl'] ?? 'N/A') . " USDT, ROI: " . ($trade['current_roi'] ?? 'N/A') . "%\n";
    echo "  Status: {$trade['status']}\n";
    echo "  Closed: " . ($trade['closed_at'] ?? 'OPEN') . "\n\n";
}

echo "\n━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
echo "BYBIT API: CLOSED PNL DATA\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

// Query 1: Get closed PnL for SENTUSDT
$closedPnlResponse = bybitRequest('/v5/position/closed-pnl', $apiKey, $apiSecret, [
    'category' => 'linear',
    'symbol' => 'SENTUSDT',
    'limit' => 50
]);

if ($closedPnlResponse['retCode'] != 0) {
    echo "❌ Bybit API Error: " . $closedPnlResponse['retMsg'] . "\n\n";
} else {
    $closedPositions = $closedPnlResponse['result']['list'] ?? [];
    echo "Found " . count($closedPositions) . " closed positions on Bybit\n\n";
    
    if (count($closedPositions) > 0) {
        foreach ($closedPositions as $idx => $pos) {
            $closedTime = date('Y-m-d H:i:s', intval($pos['updatedTime']) / 1000);
            $createdTime = date('Y-m-d H:i:s', intval($pos['createdTime']) / 1000);
            
            echo "Bybit Position #" . ($idx + 1) . ":\n";
            echo "  Symbol: {$pos['symbol']}\n";
            echo "  Side: {$pos['side']}\n";
            echo "  Qty: {$pos['qty']}\n";
            echo "  Avg Entry: {$pos['avgEntryPrice']}\n";
            echo "  Avg Exit: {$pos['avgExitPrice']}\n";
            echo "  Leverage: {$pos['leverage']}\n";
            echo "  ⭐ Closed PnL: {$pos['closedPnl']} USDT\n";
            echo "  Created: {$createdTime}\n";
            echo "  Closed: {$closedTime}\n";
            echo "  Order ID: {$pos['orderId']}\n";
            
            // Calculate what ROI should be
            $margin = ($pos['avgEntryPrice'] * $pos['qty']) / $pos['leverage'];
            $roi = ($pos['closedPnl'] / $margin) * 100;
            echo "  Calculated ROI: " . number_format($roi, 2) . "%\n";
            echo "\n";
            
            // Try to match with DB trade
            foreach ($dbTrades as $dbTrade) {
                if ($dbTrade['closed_at']) {
                    $dbClosedTime = strtotime($dbTrade['closed_at']);
                    $bybitClosedTime = intval($pos['updatedTime']) / 1000;
                    $timeDiff = abs($dbClosedTime - $bybitClosedTime);
                    
                    // Match within 30 minutes
                    if ($timeDiff < 1800) {
                        echo "  🔗 MATCHED WITH DB Trade #{$dbTrade['id']}\n";
                        echo "     Bybit PnL: {$pos['closedPnl']} USDT\n";
                        echo "     DB PnL: {$dbTrade['realized_pnl']} USDT\n";
                        
                        $pnlDiff = floatval($pos['closedPnl']) - floatval($dbTrade['realized_pnl']);
                        echo "     Difference: " . number_format($pnlDiff, 8) . " USDT\n";
                        
                        if (abs($pnlDiff) > 0.01) {
                            echo "     ⚠️  PNL MISMATCH DETECTED!\n";
                        } else {
                            echo "     ✅ PnL matches\n";
                        }
                        echo "\n";
                        break;
                    }
                }
            }
            
            echo str_repeat("-", 80) . "\n\n";
        }
    }
}

echo "\n━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
echo "BYBIT API: OPEN POSITIONS\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

// Query 2: Get open positions
$openPosResponse = bybitRequest('/v5/position/list', $apiKey, $apiSecret, [
    'category' => 'linear',
    'symbol' => 'SENTUSDT'
]);

if ($openPosResponse['retCode'] != 0) {
    echo "❌ Bybit API Error: " . $openPosResponse['retMsg'] . "\n\n";
} else {
    $openPositions = $openPosResponse['result']['list'] ?? [];
    echo "Found " . count($openPositions) . " open positions on Bybit\n\n";
    
    if (count($openPositions) > 0) {
        foreach ($openPositions as $pos) {
            echo "Open Position:\n";
            echo "  Symbol: {$pos['symbol']}\n";
            echo "  Side: {$pos['side']}\n";
            echo "  Size: {$pos['size']}\n";
            echo "  Avg Price: {$pos['avgPrice']}\n";
            echo "  Leverage: {$pos['leverage']}\n";
            echo "  Unrealized PnL: {$pos['unrealisedPnl']} USDT\n";
            echo "  Created Time: " . date('Y-m-d H:i:s', intval($pos['createdTime']) / 1000) . "\n\n";
        }
    } else {
        echo "  No open SENTUSDT positions on Bybit\n\n";
    }
}

echo "\n━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
echo "BYBIT API: ORDER HISTORY\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

// Query 3: Get order history for SENTUSDT
$orderHistoryResponse = bybitRequest('/v5/order/history', $apiKey, $apiSecret, [
    'category' => 'linear',
    'symbol' => 'SENTUSDT',
    'limit' => 50
]);

if ($orderHistoryResponse['retCode'] != 0) {
    echo "❌ Bybit API Error: " . $orderHistoryResponse['retMsg'] . "\n\n";
} else {
    $orders = $orderHistoryResponse['result']['list'] ?? [];
    echo "Found " . count($orders) . " orders in history\n\n";
    
    if (count($orders) > 0) {
        foreach ($orders as $idx => $order) {
            echo "Order #" . ($idx + 1) . ":\n";
            echo "  Order ID: {$order['orderId']}\n";
            echo "  Side: {$order['side']}\n";
            echo "  Order Type: {$order['orderType']}\n";
            echo "  Qty: {$order['qty']}\n";
            echo "  Price: {$order['price']}\n";
            echo "  Avg Price: {$order['avgPrice']}\n";
            echo "  Order Status: {$order['orderStatus']}\n";
            echo "  Created: " . date('Y-m-d H:i:s', intval($order['createdTime']) / 1000) . "\n";
            echo "  Updated: " . date('Y-m-d H:i:s', intval($order['updatedTime']) / 1000) . "\n";
            
            // Match with DB trades
            foreach ($dbTrades as $dbTrade) {
                if ($dbTrade['order_id'] === $order['orderId']) {
                    echo "  🔗 MATCHED WITH DB Trade #{$dbTrade['id']}\n";
                    break;
                }
            }
            
            echo str_repeat("-", 80) . "\n\n";
        }
    }
}

echo "\n╔══════════════════════════════════════════════════════════════════════════════╗\n";
echo "║                            VERIFICATION COMPLETE                             ║\n";
echo "╚══════════════════════════════════════════════════════════════════════════════╝\n";
