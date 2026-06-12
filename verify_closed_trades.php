<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config.php';

$conn = Database::getInstance()->getConnection();

// Get all closed trades with details
$stmt = $conn->prepare("
    SELECT id, symbol, direction, side, entry_price, quantity, leverage, 
           realized_pnl, current_roi, status, closed_at
    FROM trades 
    WHERE status LIKE 'CLOSED%' 
    AND realized_pnl IS NOT NULL
    ORDER BY id DESC
");
$stmt->execute();
$trades = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "========== VERIFYING ALL CLOSED TRADES ==========\n\n";

$issuesFound = 0;

foreach ($trades as $trade) {
    $realizedPnl = floatval($trade['realized_pnl']);
    $entryPrice = floatval($trade['entry_price']);
    $qty = floatval($trade['quantity']);
    $leverage = floatval($trade['leverage']);
    $currentRoi = floatval($trade['current_roi']);
    
    // Calculate expected ROI
    $initialMargin = ($entryPrice * $qty) / $leverage;
    $expectedRoi = $initialMargin > 0 ? round(($realizedPnl / $initialMargin) * 100, 2) : 0;
    
    // Check if PnL and ROI have matching signs (both positive or both negative)
    $pnlPositive = $realizedPnl > 0;
    $roiPositive = $currentRoi > 0;
    
    $hasIssue = false;
    $issueDesc = "";
    
    // Issue 1: PnL and ROI have opposite signs
    if ($pnlPositive != $roiPositive && abs($realizedPnl) > 0.01) {
        $hasIssue = true;
        $issueDesc = "❌ SIGN MISMATCH: PnL is " . ($pnlPositive ? "PROFIT" : "LOSS") . 
                     " but ROI is " . ($roiPositive ? "positive" : "negative");
    }
    
    // Issue 2: ROI calculation doesn't match
    if (abs($currentRoi - $expectedRoi) > 0.02) {
        $hasIssue = true;
        $issueDesc .= ($issueDesc ? " | " : "") . "❌ WRONG ROI: DB={$currentRoi}%, Expected={$expectedRoi}%";
    }
    
    if ($hasIssue) {
        echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
        echo "Trade #{$trade['id']}: {$trade['symbol']} {$trade['direction']} ({$trade['side']})\n";
        echo "Status: {$trade['status']}\n";
        echo "Entry: {$entryPrice}, Qty: {$qty}, Leverage: {$leverage}x\n";
        echo "Margin: " . number_format($initialMargin, 4) . " USDT\n";
        echo "\n";
        echo "Realized PnL: " . ($realizedPnl >= 0 ? "+" : "") . $realizedPnl . " USDT ";
        echo ($realizedPnl >= 0 ? "✅ PROFIT" : "⚠️ LOSS") . "\n";
        echo "Current ROI:  {$currentRoi}%\n";
        echo "Expected ROI: {$expectedRoi}%\n";
        echo "\n";
        echo "{$issueDesc}\n";
        echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";
        $issuesFound++;
    }
}

echo "\n";
echo "========================================\n";
echo "Total Closed Trades: " . count($trades) . "\n";
echo "Issues Found: {$issuesFound}\n";
echo "========================================\n";

if ($issuesFound == 0) {
    echo "\n✅ All closed trades have correct ROI calculations!\n";
}
