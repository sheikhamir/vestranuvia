<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config.php';
require_once 'vendor/autoload.php';
require_once 'app/Core/Model.php';
require_once 'app/Models/ExchangeIntegration.php';

$conn = Database::getInstance()->getConnection();

// Get the first exchange credentials
$userId = 1; // Adjust if needed
$exchangeModel = new \App\Models\ExchangeIntegration();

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

// Get recent 20 closed trades from database
$stmt = $conn->prepare("
    SELECT id, symbol, direction, side, entry_price, quantity, leverage, 
           realized_pnl, current_roi, status, closed_at, order_id
    FROM trades 
    WHERE status LIKE 'CLOSED%' 
    AND closed_at IS NOT NULL
    ORDER BY closed_at DESC
    LIMIT 20
");
$stmt->execute();
$dbTrades = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "╔════════════════════════════════════════════════════════════════════════════════╗\n";
echo "║            SYNCING RECENT 20 CLOSED TRADES FROM BYBIT                          ║\n";
echo "╚════════════════════════════════════════════════════════════════════════════════╝\n\n";

$apiKey = $exchange['api_key'];
$apiSecret = $exchange['api_secret'];
$environment = $exchange['environment'];
require_once __DIR__ . '/app/Models/IntegrationConfig.php';
$cfgModel = new \App\Models\IntegrationConfig();
$baseUrl = $cfgModel->getApiBaseUrl('bybit', $environment) ?: 'https://api.bybit.com';

$updatedCount = 0;
$matchedCount = 0;
$notFoundCount = 0;

foreach ($dbTrades as $dbTrade) {
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    echo "Checking Trade #{$dbTrade['id']}: {$dbTrade['symbol']} {$dbTrade['direction']}\n";
    echo "Closed at: {$dbTrade['closed_at']}\n";
    echo "DB PnL: {$dbTrade['realized_pnl']} USDT | DB ROI: {$dbTrade['current_roi']}%\n\n";
    
    // Query Bybit for closed PnL
    $timestamp = (string)round(microtime(true) * 1000);
    $recvWindow = '5000';
    
    $queryString = http_build_query([
        'category' => 'linear',
        'symbol' => $dbTrade['symbol'],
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
    
    if ($data['retCode'] != 0 || empty($data['result']['list'])) {
        echo "⚠️  No closed positions found on Bybit for {$dbTrade['symbol']}\n\n";
        $notFoundCount++;
        continue;
    }
    
    // Try to match this trade with Bybit's closed positions
    $matched = false;
    $closedTime = strtotime($dbTrade['closed_at']);
    
    foreach ($data['result']['list'] as $bybitPnl) {
        $bybitClosedTime = intval($bybitPnl['updatedTime']) / 1000;
        $timeDiff = abs($closedTime - $bybitClosedTime);
        
        // Match by: same side AND closed within 10 minutes
        $sideMatch = (strtolower($bybitPnl['side']) === 'buy' && strtoupper($dbTrade['direction']) === 'LONG') ||
                     (strtolower($bybitPnl['side']) === 'sell' && strtoupper($dbTrade['direction']) === 'SHORT');
        
        if ($sideMatch && $timeDiff < 600) { // Within 10 minutes
            $matched = true;
            
            $bybitPnl = floatval($bybitPnl['closedPnl']);
            $bybitQty = floatval($bybitPnl['qty']);
            $bybitEntry = floatval($bybitPnl['avgEntryPrice']);
            $bybitLeverage = floatval($bybitPnl['leverage']);
            
            // Calculate ROI from Bybit data
            $margin = ($bybitEntry * $bybitQty) / $bybitLeverage;
            $bybitRoi = $margin > 0 ? round(($bybitPnl / $margin) * 100, 2) : 0;
            
            echo "✅ MATCHED on Bybit:\n";
            echo "   Bybit PnL: {$bybitPnl} USDT\n";
            echo "   Bybit Entry: {$bybitEntry}, Qty: {$bybitQty}, Leverage: {$bybitLeverage}x\n";
            echo "   Calculated ROI: {$bybitRoi}%\n";
            echo "   Time diff: " . round($timeDiff / 60, 1) . " minutes\n\n";
            
            // Check if update is needed
            $pnlDiff = abs(floatval($dbTrade['realized_pnl']) - $bybitPnl);
            $roiDiff = abs(floatval($dbTrade['current_roi']) - $bybitRoi);
            
            if ($pnlDiff > 0.01 || $roiDiff > 0.1) {
                echo "🔄 UPDATING database values:\n";
                echo "   PnL: {$dbTrade['realized_pnl']} → {$bybitPnl}\n";
                echo "   ROI: {$dbTrade['current_roi']}% → {$bybitRoi}%\n";
                
                $updateStmt = $conn->prepare("UPDATE trades SET realized_pnl = ?, current_roi = ? WHERE id = ?");
                $updateStmt->execute([$bybitPnl, $bybitRoi, $dbTrade['id']]);
                
                echo "   ✅ Updated!\n\n";
                $updatedCount++;
            } else {
                echo "✓  Values already match - no update needed\n\n";
            }
            
            $matchedCount++;
            break;
        }
    }
    
    if (!$matched) {
        echo "⚠️  Could not match this trade with Bybit's closed positions\n";
        echo "   (May be too old or not in recent 50 closed positions)\n\n";
        $notFoundCount++;
    }
    
    // Small delay to avoid rate limiting
    usleep(200000); // 200ms
}

echo "═════════════════════════════════════════════════════════════════════════════════\n";
echo "SUMMARY:\n";
echo "  Total checked: " . count($dbTrades) . "\n";
echo "  ✅ Matched: {$matchedCount}\n";
echo "  🔄 Updated: {$updatedCount}\n";
echo "  ⚠️  Not found: {$notFoundCount}\n";
echo "═════════════════════════════════════════════════════════════════════════════════\n";
