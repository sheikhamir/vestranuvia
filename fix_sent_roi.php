<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config.php';

$conn = Database::getInstance()->getConnection();

// Get all SENT trades with status CLOSED that have realized_pnl
$stmt = $conn->prepare("
    SELECT id, symbol, direction, entry_price, quantity, leverage, realized_pnl, current_roi 
    FROM trades 
    WHERE symbol = 'SENTUSDT' 
    AND status LIKE 'CLOSED%' 
    AND realized_pnl IS NOT NULL
    ORDER BY id DESC
");
$stmt->execute();
$trades = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "Found " . count($trades) . " closed SENT trades to fix\n\n";

foreach ($trades as $trade) {
    echo "Trade #{$trade['id']}: {$trade['direction']}\n";
    echo "  Entry: {$trade['entry_price']}, Qty: {$trade['quantity']}, Leverage{$trade['leverage']}x\n";
    echo "  Realized PnL: {$trade['realized_pnl']} USDT\n";
    echo "  OLD ROI: {$trade['current_roi']}%\n";
    
    // Recalculate correct ROI
    $realizedPnl = floatval($trade['realized_pnl']);
    $entryPrice = floatval($trade['entry_price']);
    $qty = floatval($trade['quantity']);
    $leverage = floatval($trade['leverage']);
    
    $roi = 0;
    if ($entryPrice > 0 && $qty > 0 && $leverage > 0) {
        $initialMargin = ($entryPrice * $qty) / $leverage;
        if ($initialMargin > 0) {
            $roi = round(($realizedPnl / $initialMargin) * 100, 2);
        }
    }
    
    echo "  NEW ROI: {$roi}%\n";
    
    // Update the database
    $updateStmt = $conn->prepare("UPDATE trades SET current_roi = ? WHERE id = ?");
    $updateStmt->execute([$roi, $trade['id']]);
    
    echo "  ✅ Updated!\n\n";
}

echo "All SENT trades fixed!\n";
