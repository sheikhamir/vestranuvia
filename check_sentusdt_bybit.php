<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/app/Core/Model.php';
require_once __DIR__ . '/app/Models/ExchangeIntegration.php';

use App\Models\ExchangeIntegration;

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
    die("No Bybit exchange found for victor!\n");
}

// Get exchange with decrypted credentials
$bybitExchange = $exchangeModel->getExchangeWithKeys($bybitExchangeId, 3); // Exchange ID and User ID

if (!$bybitExchange) {
    die("Could not get Bybit exchange with keys!\n");
}

// API credentials are already decrypted
$apiKey = $bybitExchange['api_key'];
$apiSecret = $bybitExchange['api_secret'];
$environment = $bybitExchange['environment'];

require_once __DIR__ . '/app/Models/IntegrationConfig.php';
$configModel = new \App\Models\IntegrationConfig();
$baseUrl = $configModel->getApiBaseUrl('bybit', $environment) ?: 'https://api.bybit.com';

// Function to make authenticated Bybit API request
function bybitRequest($method, $endpoint, $apiKey, $apiSecret, $params = []) {
    global $baseUrl;
    
    $timestamp = round(microtime(true) * 1000);
    $recvWindow = 5000;
    
    // Build query string
    $queryString = http_build_query(array_merge($params, [
        'timestamp' => $timestamp,
        'recv_window' => $recvWindow
    ]));
    
    // Generate signature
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

echo "Checking Bybit for SENTUSDT closed positions...\n";
echo str_repeat("=", 80) . "\n\n";

// Query closed PnL for SENTUSDT
$response = bybitRequest('GET', '/v5/position/closed-pnl', $apiKey, $apiSecret, [
    'category' => 'linear',
    'symbol' => 'SENTUSDT',
    'limit' => 50
]);

if ($response['retCode'] != 0) {
    die("Bybit API Error: " . $response['retMsg'] . "\n");
}

$closedPositions = $response['result']['list'] ?? [];

echo "Found " . count($closedPositions) . " closed SENTUSDT positions on Bybit:\n\n";

foreach ($closedPositions as $pos) {
    $closedTime = date('Y-m-d H:i:s', intval($pos['updatedTime']) / 1000);
    $createdTime = date('Y-m-d H:i:s', intval($pos['createdTime']) / 1000);
    
    echo "Bybit Position:\n";
    echo "  Symbol: {$pos['symbol']}\n";
    echo "  Side: {$pos['side']}\n";
    echo "  Qty: {$pos['qty']}\n";
    echo "  Avg Entry: {$pos['avgEntryPrice']}\n";
    echo "  Avg Exit: {$pos['avgExitPrice']}\n";
    echo "  Leverage: {$pos['leverage']}\n";
    echo "  Closed PnL: {$pos['closedPnl']} USDT\n";
    echo "  Created: {$createdTime}\n";
    echo "  Closed: {$closedTime}\n";
    echo "  Order ID: {$pos['orderId']}\n";
    echo str_repeat("-", 80) . "\n\n";
}

// Now compare with our database trades
$db = Database::getInstance()->getConnection();
$stmt = $db->prepare("
    SELECT id, order_id, side, direction, entry_price, quantity, leverage, 
           realized_pnl, current_roi, status, created_at, closed_at
    FROM trades 
    WHERE user_id = 3 AND symbol = 'SENTUSDT' AND status LIKE 'CLOSED%'
    ORDER BY id DESC
");
$stmt->execute();
$dbTrades = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "\n" . str_repeat("=", 80) . "\n";
echo "OUR DATABASE TRADES:\n";
echo str_repeat("=", 80) . "\n\n";

foreach ($dbTrades as $trade) {
    echo "Trade #{$trade['id']}:\n";
    echo "  Order ID: {$trade['order_id']}\n";
    echo "  Side: {$trade['side']}, Direction: {$trade['direction']}\n";
    echo "  Entry: {$trade['entry_price']}, Qty: {$trade['quantity']}\n";
    echo "  Leverage: {$trade['leverage']}x\n";
    echo "  DB PnL: {$trade['realized_pnl']} USDT\n";
    echo "  DB ROI: {$trade['current_roi']}%\n";
    echo "  Status: {$trade['status']}\n";
    echo "  Created: {$trade['created_at']}\n";
    echo "  Closed: {$trade['closed_at']}\n";
    
    // Try to match with Bybit position by time
    foreach ($closedPositions as $pos) {
        $dbClosedTime = strtotime($trade['closed_at']);
        $bybitClosedTime = intval($pos['updatedTime']) / 1000;
        $timeDiff = abs($dbClosedTime - $bybitClosedTime);
        
        // If within 5 minutes, consider it a match
        if ($timeDiff < 300) {
            echo "\n  MATCHED WITH BYBIT:\n";
            echo "    Bybit PnL: {$pos['closedPnl']} USDT\n";
            echo "    DB PnL: {$trade['realized_pnl']} USDT\n";
            echo "    DIFFERENCE: " . ($pos['closedPnl'] - $trade['realized_pnl']) . " USDT\n";
            
            if (abs($pos['closedPnl'] - $trade['realized_pnl']) > 0.01) {
                echo "    ⚠️  PNL MISMATCH!\n";
            } else {
                echo "    ✅ PnL matches\n";
            }
            break;
        }
    }
    
    echo "\n" . str_repeat("-", 80) . "\n\n";
}
