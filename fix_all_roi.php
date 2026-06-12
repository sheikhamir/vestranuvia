<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config.php';

$conn = Database::getInstance()->getConnection();

// Get all closed trades that have realized_pnl
$stmt = $conn->prepare("
    SELECT id, symbol, direction, entry_price, quantity, leverage, realized_pnl, current_roi, status
    FROM trades 
    WHERE status LIKE 'CLOSED%' 
    AND realized_pnl IS NOT NULL
    ORDER BY id ASC
");
$stmt->execute();
$trades = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "Found " . count($trades) . " closed trades to check\n\n";

$fixedCount = 0;
$alreadyCorrect = 0;

foreach ($trades as $trade) {
    // Recalculate correct ROI
    $realizedPnl = floatval($trade['realized_pnl']);
    $entryPrice = floatval($trade['entry_price']);
    $qty = floatval($trade['quantity']);
    $leverage = floatval($trade['leverage']);
    
    $correctRoi = 0;
    if ($entryPrice > 0 && $qty > 0 && $leverage > 0) {
        $initialMargin = ($entryPrice * $qty) / $leverage;
        if ($initialMargin > 0) {
            $correctRoi = round(($realizedPnl / $initialMargin) * 100, 2);
        }
    }
    
    $currentRoi = floatval($trade['current_roi']);
    
    // Check if ROI needs to be fixed (allow small rounding difference)
    if (abs($currentRoi - $correctRoi) > 0.02) {
        echo "Trade #{$trade['id']} ({$trade['symbol']} {$trade['direction']}): {$currentRoi}% → {$correctRoi}%\n";
        
        // Update the database
        $updateStmt = $conn->prepare("UPDATE trades SET current_roi = ? WHERE id = ?");
        $updateStmt->execute([$correctRoi, $trade['id']]);
        
        $fixedCount++;
    } else {
        $alreadyCorrect++;
    }
}

echo "\n========================================\n";
echo "✅ Fixed: {$fixedCount} trades\n";
echo "✓ Already correct: {$alreadyCorrect} trades\n";
echo "========================================\n";
