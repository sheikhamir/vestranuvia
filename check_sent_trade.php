<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config.php';

$conn = Database::getInstance()->getConnection();
$stmt = $conn->prepare("SELECT id, symbol, direction, entry_price, quantity, leverage, realized_pnl, current_roi, status, closed_at FROM trades WHERE symbol = 'SENTUSDT' ORDER BY id DESC LIMIT 5");
$stmt->execute();
$trades = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($trades as $t) {
    echo "Trade #{$t['id']}: {$t['symbol']} {$t['direction']} - Status: {$t['status']}\n";
    echo "  Entry: {$t['entry_price']}, Qty: {$t['quantity']}, Leverage: {$t['leverage']}x\n";
    echo "  Realized PnL: {$t['realized_pnl']}, ROI: {$t['current_roi']}%\n";
    echo "  Closed at: {$t['closed_at']}\n";
    
    $margin = ($t['entry_price'] * $t['quantity']) / $t['leverage'];
    $expectedRoi = $margin > 0 ? ($t['realized_pnl'] / $margin) * 100 : 0;
    echo "  Calculated Margin: {$margin}\n";
    echo "  Expected ROI (from realized_pnl / margin): " . round($expectedRoi, 2) . "%\n";
    echo "---\n";
}
