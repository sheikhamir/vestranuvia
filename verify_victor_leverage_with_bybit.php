<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config.php';
require_once 'vendor/autoload.php';
require_once 'app/Core/Model.php';
require_once 'app/Models/ExchangeIntegration.php';

$conn = Database::getInstance()->getConnection();

// Get victor's user ID (3)
$userId = 3;
$exchangeModel = new \App\Models\ExchangeIntegration();

// Get victor's exchange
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

$apiKey = $exchange['api_key'];
$apiSecret = $exchange['api_secret'];
$environment = $exchange['environment'];
require_once __DIR__ . '/app/Models/IntegrationConfig.php';
$cfgModel = new \App\Models\IntegrationConfig();
$baseUrl = $cfgModel->getApiBaseUrl('bybit', $environment) ?: 'https://api.bybit.com';

echo "╔════════════════════════════════════════════════════════════════════════════════╗\n";
echo "║              VERIFYING VICTOR'S TRADES LEVERAGE WITH BYBIT                     ║\n";
echo "╚════════════════════════════════════════════════════════════════════════════════╝\n\n";

// Get all victor's trades
$stmt = $conn->prepare("
    SELECT id, symbol, direction, leverage, status, created_at 
    FROM trades 
    WHERE user_id = ? 
    ORDER BY id DESC
");
$stmt->execute([$userId]);
$trades = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "Total trades for victor: " . count($trades) . "\n\n";

$verified = 0;
$mismatches = 0;
$notFound = 0;

foreach ($trades as $trade) {
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    echo "Trade #{$trade['id']}: {$trade['symbol']} {$trade['direction']}\n";
    echo "Status: {$trade['status']} | DB Leverage: {$trade['leverage']}x\n";
    
    $bybitLeverage = null;
    
    // Check if it's an open trade
    if (in_array($trade['status'], ['OPEN', 'PARTIAL_TP', 'PENDING'])) {
        // Query current position from Bybit
        $timestamp = (string)round(microtime(true) * 1000);
        $recvWindow = '5000';
        
        $queryString = http_build_query([
            'category' => 'linear',
            'symbol' => $trade['symbol'],
            'settleCoin' => 'USDT'
        ]);
        
        $signString = $timestamp . $apiKey . $recvWindow . $queryString;
        $signature = hash_hmac('sha256', $signString, $apiSecret);
        
        $url = "{$baseUrl}/v5/position/list?{$queryString}";
        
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
        curl_close($ch);
        
        $data = json_decode($response, true);
        
        if ($data['retCode'] == 0 && !empty($data['result']['list'])) {
            foreach ($data['result']['list'] as $position) {
                if (floatval($position['size']) > 0) {
                    $bybitLeverage = floatval($position['leverage']);
                    echo "✅ Found on Bybit (OPEN position)\n";
                    echo "   Bybit Leverage: {$bybitLeverage}x\n";
                    break;
                }
            }
        }
    } else if (strpos($trade['status'], 'CLOSED') === 0) {
        // Query closed PnL from Bybit (only keeps ~3 days)
        $timestamp = (string)round(microtime(true) * 1000);
        $recvWindow = '5000';
        
        $queryString = http_build_query([
            'category' => 'linear',
            'symbol' => $trade['symbol'],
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
        curl_close($ch);
        
        $data = json_decode($response, true);
        
        if ($data['retCode'] == 0 && !empty($data['result']['list'])) {
            $closedTime = strtotime($trade['created_at']);
            
            foreach ($data['result']['list'] as $pnl) {
                $bybitTime = intval($pnl['updatedTime']) / 1000;
                $timeDiff = abs($closedTime - $bybitTime);
                
                // Match by time (within 30 minutes)
                if ($timeDiff < 1800) {
                    $bybitLeverage = floatval($pnl['leverage']);
                    echo "✅ Found on Bybit (CLOSED position)\n";
                    echo "   Bybit Leverage: {$bybitLeverage}x\n";
                    break;
                }
            }
        }
    }
    
    if ($bybitLeverage === null) {
        echo "⚠️  Not found on Bybit (too old or not in API response)\n";
        $notFound++;
    } else {
        // Compare
        $dbLeverage = floatval($trade['leverage']);
        
        if ($dbLeverage == $bybitLeverage) {
            echo "✅ VERIFIED: Database matches Bybit\n";
            $verified++;
        } else {
            echo "❌ MISMATCH: Database = {$dbLeverage}x, Bybit = {$bybitLeverage}x\n";
            echo "🔄 UPDATING to correct value...\n";
            
            $updateStmt = $conn->prepare("UPDATE trades SET leverage = ? WHERE id = ?");
            $updateStmt->execute([$bybitLeverage, $trade['id']]);
            
            echo "✅ Updated!\n";
            $mismatches++;
        }
    }
    
    echo "\n";
    usleep(200000); // 200ms delay between API calls
}

echo "═════════════════════════════════════════════════════════════════════════════════\n";
echo "SUMMARY:\n";
echo "  ✅ Verified (matches Bybit): {$verified}\n";
echo "  ❌ Mismatches (fixed): {$mismatches}\n";
echo "  ⚠️  Not found on Bybit: {$notFound}\n";
echo "═════════════════════════════════════════════════════════════════════════════════\n";
