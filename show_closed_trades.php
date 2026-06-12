<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config.php';

$conn = Database::getInstance()->getConnection();

$stmt = $conn->prepare("
    SELECT id, symbol, direction, entry_price, quantity, leverage, 
           realized_pnl, current_roi, status, closed_at
    FROM trades 
    WHERE status LIKE 'CLOSED%' 
    AND realized_pnl IS NOT NULL
    ORDER BY closed_at DESC
    LIMIT 30
");
$stmt->execute();
$trades = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "╔════════════════════════════════════════════════════════════════════════════════╗\n";
echo "║                    RECENT CLOSED TRADES SUMMARY                                ║\n";
echo "╚════════════════════════════════════════════════════════════════════════════════╝\n\n";

foreach ($trades as $trade) {
    $pnl = floatval($trade['realized_pnl']);
    $roi = floatval($trade['current_roi']);
    $margin = ($trade['entry_price'] * $trade['quantity']) / $trade['leverage'];
    
    $pnlIcon = $pnl >= 0 ? "✅ PROFIT" : "⚠️ LOSS";
    $roiIcon = $roi >= 0 ? "📈" : "📉";
    
    echo "─────────────────────────────────────────────────────────────────────────────────\n";
    printf("Trade #%-3d | %s %-4s | %s\n", 
        $trade['id'], 
        $trade['symbol'], 
        $trade['direction'],
        $trade['status']
    );
    printf("Entry: %s | Qty: %s | Leverage: %dx | Margin: $%.2f\n",
        number_format($trade['entry_price'], 8),
        number_format($trade['quantity'], 2),
        $trade['leverage'],
        $margin
    );
    printf("\n");
    printf("  PnL:  %s%.2f USDT  %s\n", 
        $pnl >= 0 ? "+" : "", 
        $pnl, 
        $pnlIcon
    );
    printf("  ROI:  %s%s%.2f%%\n", 
        $roiIcon,
        $roi >= 0 ? "+" : "", 
        $roi
    );
    echo "\n";
}

echo "═════════════════════════════════════════════════════════════════════════════════\n";
echo "Showing most recent 30 closed trades\n";
echo "═════════════════════════════════════════════════════════════════════════════════\n";
