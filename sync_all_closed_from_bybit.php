<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config.php';
require_once 'vendor/autoload.php';
require_once 'app/Core/Model.php';
require_once 'app/Models/ExchangeIntegration.php';

$conn = Database::getInstance()->getConnection();

// Get exchange credentials
$userId = 1;
$exchangeModel = new \App\Models\ExchangeIntegration();

$stmt = $conn->prepare("SELECT id FROM user_exchanges WHERE user_id = ? LIMIT 1");
$stmt->execute([$userId]);
$exchangeData = $stmt->fetch();

if (!$exchangeData) {
    die("No exchange found\n");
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
echo "║          FETCHING ALL AVAILABLE CLOSED POSITIONS FROM BYBIT                    ║\n";
echo "╚════════════════════════════════════════════════════════════════════════════════╝\n\n";

// Get ALL closed positions from Bybit with pagination
$allBybitPositions = [];
$cursor = null;
$page = 1;

do {
    $timestamp = (string)round(microtime(true) * 1000);
    $recvWindow = '5000';
    
    $params = [
        'category' => 'linear',
        'limit' => 100
    ];
    
    if ($cursor) {
        $params['cursor'] = $cursor;
    }
    
    $queryString = http_build_query($params);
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
    
    if ($data['retCode'] != 0) {
        echo "Error from Bybit: {$data['retMsg']}\n";
        break;
    }
    
    $positions = $data['result']['list'] ?? [];
    $allBybitPositions = array_merge($allBybitPositions, $positions);
    
    echo "Page {$page}: Found " . count($positions) . " positions\n";
    
    $cursor = $data['result']['nextPageCursor'] ?? null;
    $page++;
    
    if ($cursor) {
        usleep(200000); // 200ms delay between pages
    }
    
} while ($cursor && $page <= 10); // Max 10 pages = 1000 positions

echo "\nTotal closed positions fetched from Bybit: " . count($allBybitPositions) . "\n\n";

if (empty($allBybitPositions)) {
    die("No closed positions found on Bybit\n");
}

// Show date range
$times = array_map(function($p) { return intval($p['updatedTime']) / 1000; }, $allBybitPositions);
echo "Date range: " . date('Y-m-d H:i', min($times)) . " to " . date('Y-m-d H:i', max($times)) . "\n\n";

echo "════════════════════════════════════════════════════════════════════════════════\n\n";

// Get recent 20 closed trades from database
$stmt = $conn->prepare("
    SELECT id, symbol, direction, side, entry_price, quantity, leverage, 
           realized_pnl, current_roi, status, closed_at
    FROM trades 
    WHERE status LIKE 'CLOSED%' 
    AND closed_at IS NOT NULL
    ORDER BY closed_at DESC
    LIMIT 20
");
$stmt->execute();
$dbTrades = $stmt->fetchAll(PDO::FETCH_ASSOC);

$updatedCount = 0;
$matchedCount = 0;

foreach ($dbTrades as $dbTrade) {
    echo "Trade #{$dbTrade['id']}: {$dbTrade['symbol']} {$dbTrade['direction']}\n";
    echo "Closed: {$dbTrade['closed_at']} | DB PnL: {$dbTrade['realized_pnl']} | DB ROI: {$dbTrade['current_roi']}%\n";
    
    $closedTime = strtotime($dbTrade['closed_at']);
    $matched = false;
    
    // Try to match with Bybit positions
    foreach ($allBybitPositions as $bybitPos) {
        if ($bybitPos['symbol'] !== $dbTrade['symbol']) {
            continue;
        }
        
        $bybitTime = intval($bybitPos['updatedTime']) / 1000;
        $timeDiff = abs($closedTime - $bybitTime);
        
        // Match by symbol, side, and time (within 30 minutes)
        $sideMatch = (strtolower($bybitPos['side']) === 'buy' && strtoupper($dbTrade['direction']) === 'LONG') ||
                     (strtolower($bybitPos['side']) === 'sell' && strtoupper($dbTrade['direction']) === 'SHORT');
        
        if ($sideMatch && $timeDiff < 1800) {
            $bybitPnl = floatval($bybitPos['closedPnl']);
            $bybitQty = floatval($bybitPos['qty']);
            $bybitEntry = floatval($bybitPos['avgEntryPrice']);
            $bybitLeverage = floatval($bybitPos['leverage']);
            
            $margin = ($bybitEntry * $bybitQty) / $bybitLeverage;
            $bybitRoi = $margin > 0 ? round(($bybitPnl / $margin) * 100, 2) : 0;
            
            echo "  ✅ MATCHED: Bybit PnL={$bybitPnl}, ROI={$bybitRoi}% (time diff: " . round($timeDiff/60) . "min)\n";
            
            $pnlDiff = abs(floatval($dbTrade['realized_pnl']) - $bybitPnl);
            $roiDiff = abs(floatval($dbTrade['current_roi']) - $bybitRoi);
            
            if ($pnlDiff > 0.01 || $roiDiff > 0.1) {
                echo "  🔄 UPDATING: PnL {$dbTrade['realized_pnl']}→{$bybitPnl}, ROI {$dbTrade['current_roi']}%→{$bybitRoi}%\n";
                
                $updateStmt = $conn->prepare("UPDATE trades SET realized_pnl = ?, current_roi = ? WHERE id = ?");
                $updateStmt->execute([$bybitPnl, $bybitRoi, $dbTrade['id']]);
                
                $updatedCount++;
            } else {
                echo "  ✓ Already correct\n";
            }
            
            $matchedCount++;
            $matched = true;
            break;
        }
    }
    
    if (!$matched) {
        echo "  ⚠️ Not found in Bybit data\n";
    }
    
    echo "\n";
}

echo "═════════════════════════════════════════════════════════════════════════════════\n";
echo "SUMMARY: Matched {$matchedCount}/20, Updated {$updatedCount}\n";
echo "═════════════════════════════════════════════════════════════════════════════════\n";
