<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config.php';

$conn = Database::getInstance()->getConnection();

echo "╔════════════════════════════════════════════════════════════════════════════════╗\n";
echo "║           CHECKING ALL CLOSED TRADES FOR PNL/ROI SIGN MISMATCHES              ║\n";
echo "╚════════════════════════════════════════════════════════════════════════════════╝\n\n";

// Find all closed trades where PnL and ROI have opposite signs
$stmt = $conn->prepare("
    SELECT 
        t.id, 
        t.user_id,
        u.username,
        t.symbol, 
        t.direction, 
        t.entry_price, 
        t.quantity, 
        t.leverage, 
        t.realized_pnl, 
        t.current_roi,
        t.status,
        t.closed_at
    FROM trades t
    LEFT JOIN users u ON t.user_id = u.id
    WHERE t.status LIKE 'CLOSED%' 
    AND t.realized_pnl IS NOT NULL
    AND (
        (t.realized_pnl > 0 AND t.current_roi < 0) OR
        (t.realized_pnl < 0 AND t.current_roi > 0)
    )
    ORDER BY t.user_id, t.closed_at DESC
");
$stmt->execute();
$mismatches = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($mismatches)) {
    echo "✅ NO SIGN MISMATCHES FOUND!\n";
    echo "All closed trades have matching PnL and ROI signs.\n\n";
} else {
    echo "❌ FOUND " . count($mismatches) . " TRADES WITH SIGN MISMATCHES:\n\n";
    
    $byUser = [];
    foreach ($mismatches as $trade) {
        $userId = $trade['user_id'];
        if (!isset($byUser[$userId])) {
            $byUser[$userId] = [];
        }
        $byUser[$userId][] = $trade;
    }
    
    foreach ($byUser as $userId => $trades) {
        $username = $trades[0]['username'] ?? 'Unknown';
        echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
        echo "USER: {$username} (ID: {$userId}) - " . count($trades) . " affected trades\n";
        echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";
        
        foreach ($trades as $trade) {
            $pnl = floatval($trade['realized_pnl']);
            $roi = floatval($trade['current_roi']);
            
            $pnlStatus = $pnl > 0 ? "✅ PROFIT" : "⚠️ LOSS";
            $roiStatus = $roi > 0 ? "positive" : "negative";
            
            echo "Trade #{$trade['id']}: {$trade['symbol']} {$trade['direction']}\n";
            echo "  Status: {$trade['status']}\n";
            echo "  Closed: {$trade['closed_at']}\n";
            echo "  Entry: {$trade['entry_price']}, Qty: {$trade['quantity']}, Leverage: {$trade['leverage']}x\n";
            echo "\n";
            echo "  ❌ MISMATCH DETECTED:\n";
            echo "     PnL:  " . ($pnl >= 0 ? "+" : "") . "{$pnl} USDT  ({$pnlStatus})\n";
            echo "     ROI:  " . ($roi >= 0 ? "+" : "") . "{$roi}%  ({$roiStatus})\n";
            echo "\n";
            
            // Calculate what the ROI should be
            $margin = ($trade['entry_price'] * $trade['quantity']) / $trade['leverage'];
            $correctRoi = $margin > 0 ? round(($pnl / $margin) * 100, 2) : 0;
            
            echo "  ✅ SHOULD BE:\n";
            echo "     Margin: " . number_format($margin, 4) . " USDT\n";
            echo "     ROI:    {$correctRoi}%\n";
            echo "\n";
        }
    }
    
    echo "═════════════════════════════════════════════════════════════════════════════════\n";
    echo "SUMMARY:\n";
    echo "  Total users affected: " . count($byUser) . "\n";
    echo "  Total trades with mismatches: " . count($mismatches) . "\n";
    echo "═════════════════════════════════════════════════════════════════════════════════\n\n";
    
    // Ask if user wants to fix them
    echo "Do you want to fix all these trades? (yes/no): ";
    $handle = fopen("php://stdin", "r");
    $line = trim(fgets($handle));
    fclose($handle);
    
    if (strtolower($line) === 'yes' || strtolower($line) === 'y') {
        echo "\n🔄 FIXING ALL MISMATCHED TRADES...\n\n";
        
        $fixedCount = 0;
        foreach ($mismatches as $trade) {
            $pnl = floatval($trade['realized_pnl']);
            $margin = ($trade['entry_price'] * $trade['quantity']) / $trade['leverage'];
            $correctRoi = $margin > 0 ? round(($pnl / $margin) * 100, 2) : 0;
            
            $updateStmt = $conn->prepare("UPDATE trades SET current_roi = ? WHERE id = ?");
            $updateStmt->execute([$correctRoi, $trade['id']]);
            
            echo "✅ Fixed Trade #{$trade['id']}: ROI {$trade['current_roi']}% → {$correctRoi}%\n";
            $fixedCount++;
        }
        
        echo "\n✅ FIXED {$fixedCount} TRADES!\n";
    } else {
        echo "\n⏭️  Skipped fixing trades.\n";
    }
}

// Also check for other potential issues
echo "\n\n";
echo "╔════════════════════════════════════════════════════════════════════════════════╗\n";
echo "║                    CHECKING FOR OTHER CALCULATION ISSUES                       ║\n";
echo "╚════════════════════════════════════════════════════════════════════════════════╝\n\n";

$stmt = $conn->prepare("
    SELECT 
        COUNT(*) as total_closed,
        SUM(CASE WHEN realized_pnl > 0 THEN 1 ELSE 0 END) as profitable,
        SUM(CASE WHEN realized_pnl < 0 THEN 1 ELSE 0 END) as losing,
        SUM(CASE WHEN realized_pnl = 0 THEN 1 ELSE 0 END) as breakeven,
        SUM(CASE WHEN current_roi > 0 THEN 1 ELSE 0 END) as roi_positive,
        SUM(CASE WHEN current_roi < 0 THEN 1 ELSE 0 END) as roi_negative,
        SUM(CASE WHEN current_roi = 0 THEN 1 ELSE 0 END) as roi_zero
    FROM trades 
    WHERE status LIKE 'CLOSED%' 
    AND realized_pnl IS NOT NULL
");
$stmt->execute();
$stats = $stmt->fetch();

echo "DATABASE STATISTICS:\n";
echo "  Total closed trades: {$stats['total_closed']}\n";
echo "  Profitable (PnL > 0): {$stats['profitable']}\n";
echo "  Losing (PnL < 0): {$stats['losing']}\n";
echo "  Breakeven (PnL = 0): {$stats['breakeven']}\n";
echo "\n";
echo "  Positive ROI: {$stats['roi_positive']}\n";
echo "  Negative ROI: {$stats['roi_negative']}\n";
echo "  Zero ROI: {$stats['roi_zero']}\n";
echo "\n";

$expectedMatch = ($stats['profitable'] == $stats['roi_positive']) && 
                 ($stats['losing'] == $stats['roi_negative']) &&
                 ($stats['breakeven'] == $stats['roi_zero']);

if ($expectedMatch) {
    echo "✅ PnL and ROI signs match perfectly across all trades!\n";
} else {
    echo "⚠️  There may be sign mismatches (check the detailed report above)\n";
}
