<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config.php';
require_once 'vendor/autoload.php';
require_once 'app/Core/Model.php';
require_once 'app/Models/ExchangeIntegration.php';

$userId = 1; // Adjust if needed
$exchangeModel = new \App\Models\ExchangeIntegration();

// Get the first exchange
$conn = Database::getInstance()->getConnection();
$stmt = $conn->prepare("SELECT id FROM user_exchanges WHERE user_id = ? LIMIT 1");
$stmt->execute([$userId]);
$exchangeData = $stmt->fetch();

if (!$exchangeData) {
    die("No exchange found for user\n");
}

$exchange = $exchangeModel->getExchangeWithKeys($exchangeData['id'], $userId);

if (!$exchange) {
    die("Could not get exchange credentials\n");
}

// Query Bybit for closed PnL on SENTUSDT
$apiKey = $exchange['api_key'];
$apiSecret = $exchange['api_secret'];
$environment = $exchange['environment'];
require_once __DIR__ . '/app/Models/IntegrationConfig.php';
$cfgModel = new \App\Models\IntegrationConfig();
$baseUrl = $cfgModel->getApiBaseUrl('bybit', $environment) ?: 'https://api.bybit.com';

$timestamp = (string)round(microtime(true) * 1000);
$recvWindow = '5000';

$queryString = http_build_query([
    'category' => 'linear',
    'symbol' => 'SENTUSDT',
    'limit' => 50
]);

$signString = $timestamp . $apiKey . $recvWindow . $queryString;
$signature = hash_hmac('sha256', $signString, $apiSecret);

$url = "{$baseUrl}/v5/position/closed-pnl?{$queryString}";

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "X-BAPI-API-KEY: {$apiKey}",
    "X-BAPI-TIMESTAMP: {$timestamp}",
    "X-BAPI-SIGN: {$signature}",
    "X-BAPI-RECV-WINDOW: {$recvWindow}",
    "Content-Type: application/json"
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "HTTP Code: {$httpCode}\n";
echo "Response:\n";
$data = json_decode($response, true);
print_r($data);

if ($data && isset($data['result']['list'])) {
    echo "\n\n=== ANALYZING CLOSED POSITIONS ===\n";
    foreach ($data['result']['list'] as $idx => $pnl) {
        echo "\n--- Position " . ($idx + 1) . " ---\n";
        echo "Symbol: {$pnl['symbol']}\n";
        echo "Side: {$pnl['side']}\n";
        echo "Qty: {$pnl['qty']}\n";
        echo "Avg Entry Price: {$pnl['avgEntryPrice']}\n";
        echo "Avg Exit Price: {$pnl['avgExitPrice']}\n";
        echo "Closed PnL: {$pnl['closedPnl']}\n";
        echo "Leverage: {$pnl['leverage']}\n";
        echo "Closed Time: " . date('Y-m-d H:i:s', intval($pnl['updatedTime']) / 1000) . "\n";
        
        // Calculate what our ROI should be
        $realizedPnl = floatval($pnl['closedPnl']);
        $entryPrice = floatval($pnl['avgEntryPrice']);
        $qty = floatval($pnl['qty']);
        $leverage = floatval($pnl['leverage']);
        
        $initialMargin = ($entryPrice * $qty) / $leverage;
        $roi = round(($realizedPnl / $initialMargin) * 100, 2);
        
        echo "Calculated Initial Margin: {$initialMargin}\n";
        echo "Calculated ROI: {$roi}%\n";
    }
}
