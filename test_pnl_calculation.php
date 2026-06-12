<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "Starting PnL test...\n";

require_once __DIR__ . '/vendor/autoload.php';

echo "Autoload loaded\n";

require_once __DIR__ . '/config.php';

echo "Config loaded\n";

use App\Models\Trade;

// Initialize database connection
$pdo = Database::getInstance()->getConnection();

echo "Database connected\n";

// Get a sample trade to test
$tradeModel = new Trade();

// Try to get any trades (all statuses)
$stmt = $pdo->prepare("SELECT * FROM trades ORDER BY id DESC LIMIT 5");
$stmt->execute();
$trades = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "Found " . count($trades) . " trades in database\n\n";

if (empty($trades)) {
    die("No trades found to test\n");
}

// Filter for an OPEN trade if possible
$openTrade = null;
foreach ($trades as $t) {
    if ($t['status'] === 'OPEN') {
        $openTrade = $t;
        break;
    }
}

$trade = $openTrade ?: $trades[0];

echo "Using " . ($openTrade ? "OPEN" : $trade['status']) . " trade for testing\n\n";

$trade = $trades[0];

echo "=== TRADE DATA FROM DATABASE ===\n";
echo "Trade ID: {$trade['id']}\n";
echo "Symbol: {$trade['symbol']}\n";
echo "Direction: {$trade['direction']}\n";
echo "Entry Price: {$trade['entry_price']}\n";
echo "Quantity: {$trade['quantity']}\n";
echo "Leverage: {$trade['leverage']}\n";
echo "Unrealized PnL (DB): {$trade['unrealized_pnl']}\n";
echo "Status: {$trade['status']}\n\n";

// Get exchange credentials
$stmt = $pdo->prepare("SELECT * FROM user_exchanges WHERE id = ?");
$stmt->execute([$trade['exchange_user_id']]);
$exchange = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$exchange) {
    die("Exchange not found\n");
}

// Decrypt credentials
function decrypt($data) {
    $encryptionKey = getenv('ENCRYPTION_KEY') ?: $_ENV['ENCRYPTION_KEY'] ?? null;
    
    if (!$encryptionKey) {
        throw new Exception('Encryption key not configured');
    }
    
    $data = base64_decode($data);
    $iv = substr($data, 0, openssl_cipher_iv_length('AES-256-CBC'));
    $encrypted = substr($data, openssl_cipher_iv_length('AES-256-CBC'));
    
    return openssl_decrypt($encrypted, 'AES-256-CBC', $encryptionKey, 0, $iv);
}

$apiKey = decrypt($exchange['api_key']);
$apiSecret = decrypt($exchange['api_secret']);
$environment = $exchange['environment'];

require_once __DIR__ . '/app/Models/IntegrationConfig.php';
$cfgModel = new \App\Models\IntegrationConfig();
$baseUrl = $cfgModel->getApiBaseUrl('bybit', $environment) ?: 'https://api.bybit.com';

echo "=== FETCHING FROM BYBIT API ===\n";
echo "API Endpoint: {$baseUrl}\n";
echo "Symbol: {$trade['symbol']}\n\n";

// Get position from Bybit
$timestamp = round(microtime(true) * 1000);
$recvWindow = 5000;

$params = [
    'category' => 'linear',
    'symbol' => $trade['symbol'],
    'settleCoin' => 'USDT'
];

$queryString = http_build_query($params);
$queryString .= "&timestamp={$timestamp}&recv_window={$recvWindow}";

$signature = hash_hmac('sha256', $queryString, $apiSecret);

$url = "{$baseUrl}/v5/position/list?{$queryString}&sign={$signature}";

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "X-BAPI-API-KEY: {$apiKey}",
    "X-BAPI-TIMESTAMP: {$timestamp}",
    "X-BAPI-SIGN: {$signature}",
    "Content-Type: application/json"
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "HTTP Status: {$httpCode}\n";

if ($httpCode !== 200) {
    die("API Error: {$response}\n");
}

$data = json_decode($response, true);

if ($data['retCode'] != 0) {
    die("Bybit Error: " . json_encode($data, JSON_PRETTY_PRINT) . "\n");
}

if (empty($data['result']['list'])) {
    echo "No active positions found\n\n";
    echo "Full Response:\n";
    echo json_encode($data, JSON_PRETTY_PRINT) . "\n";
    exit;
}

echo "=== BYBIT POSITION DATA ===\n";
foreach ($data['result']['list'] as $position) {
    if (floatval($position['size']) > 0) {
        echo json_encode($position, JSON_PRETTY_PRINT) . "\n\n";
        
        echo "=== PNL CALCULATION COMPARISON ===\n";
        $currentPrice = floatval($position['markPrice']);
        $entryPrice = floatval($position['avgPrice']);
        $size = floatval($position['size']);
        $leverage = floatval($position['leverage']);
        $unrealisedPnl = floatval($position['unrealisedPnl']);
        $positionValue = floatval($position['positionValue']);
        
        echo "Current Price (Mark): {$currentPrice}\n";
        echo "Entry Price (Avg): {$entryPrice}\n";
        echo "Size (Quantity): {$size}\n";
        echo "Leverage: {$leverage}x\n";
        echo "Position Value (from Bybit): {$positionValue}\n";
        echo "Unrealised PnL (from Bybit): {$unrealisedPnl} USDT\n\n";
        
        // Test different calculation methods
        echo "--- Testing Different Formulas ---\n";
        
        // Method 1: Simple price diff * quantity
        $priceDiff = $trade['direction'] === 'Long' 
            ? ($currentPrice - $entryPrice) 
            : ($entryPrice - $currentPrice);
        $pnl1 = $priceDiff * $size;
        echo "Method 1 (price_diff * size): {$pnl1} USDT\n";
        
        // Method 2: With leverage multiplier (WRONG)
        $pnl2 = $priceDiff * $size * $leverage;
        echo "Method 2 (price_diff * size * leverage): {$pnl2} USDT [WRONG]\n";
        
        // Method 3: Percentage change * position value
        $pnl3 = ($priceDiff / $entryPrice) * $positionValue;
        echo "Method 3 ((price_diff / entry) * position_value): {$pnl3} USDT\n";
        
        // Method 4: Using quantity/leverage (user suggestion)
        $adjustedQuantity = $size / $leverage;
        $pnl4 = $priceDiff * $adjustedQuantity;
        echo "Method 4 (price_diff * (size / leverage)): {$pnl4} USDT [User suggestion]\n";
        
        // Method 5: Database quantity instead of Bybit size
        $dbQuantity = floatval($trade['quantity']);
        $pnl5 = $priceDiff * $dbQuantity;
        echo "Method 5 (price_diff * DB_quantity={$dbQuantity}): {$pnl5} USDT\n";
        
        echo "\n";
        echo "✅ CORRECT PnL (from Bybit): {$unrealisedPnl} USDT\n";
        echo "\n";
        
        // Find closest match
        $methods = [
            'Method 1' => $pnl1,
            'Method 2' => $pnl2,
            'Method 3' => $pnl3,
            'Method 4' => $pnl4,
            'Method 5' => $pnl5
        ];
        
        $closest = null;
        $closestDiff = PHP_FLOAT_MAX;
        foreach ($methods as $name => $value) {
            $diff = abs($value - $unrealisedPnl);
            if ($diff < $closestDiff) {
                $closestDiff = $diff;
                $closest = $name;
            }
        }
        
        echo "🎯 Closest match: {$closest} (difference: " . number_format($closestDiff, 8) . ")\n";
    }
}
