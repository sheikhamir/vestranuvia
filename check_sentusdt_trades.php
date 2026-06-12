<?php
require_once __DIR__ . '/config.php';

echo "=============================================================\n";
echo "CHECKING VICTOR'S SENTUSDT TRADES\n";
echo "=============================================================\n\n";

$db = getDbConnection();

// Get all SENTUSDT trades for user_id = 3 (victor)
$stmt = $db->prepare("
    SELECT 
        id,
        symbol,
        position_type,
        status,
        entry_price,
        exit_price,
        quantity,
        realized_pnl,
        roi,
        leverage,
        created_at,
        closed_at
    FROM trades 
    WHERE user_id = 3 
    AND symbol = 'SENTUSDT'
    ORDER BY id DESC
");
$stmt->execute();
$trades = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "Found " . count($trades) . " SENTUSDT trades for victor:\n\n";

foreach ($trades as $trade) {
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    echo "Trade #{$trade['id']}: {$trade['symbol']} {$trade['position_type']}\n";
    echo "Status: {$trade['status']}\n";
    echo "Entry Price: {$trade['entry_price']}\n";
    echo "Exit Price: " . ($trade['exit_price'] ?? 'N/A') . "\n";
    echo "Quantity: {$trade['quantity']}\n";
    echo "Leverage: {$trade['leverage']}x\n";
    echo "Realized PnL: " . ($trade['realized_pnl'] ?? 'N/A') . " USDT\n";
    echo "ROI: " . ($trade['roi'] ?? 'N/A') . "%\n";
    echo "Created: {$trade['created_at']}\n";
    echo "Closed: " . ($trade['closed_at'] ?? 'N/A') . "\n";
    
    // Calculate what the ROI should be
    if ($trade['realized_pnl'] !== null && $trade['entry_price'] && $trade['quantity'] && $trade['leverage']) {
        $initial_margin = ($trade['entry_price'] * $trade['quantity']) / $trade['leverage'];
        $calculated_roi = ($trade['realized_pnl'] / $initial_margin) * 100;
        echo "\nCALCULATION CHECK:\n";
        echo "  Entry Price: {$trade['entry_price']}\n";
        echo "  Quantity: {$trade['quantity']}\n";
        echo "  Leverage: {$trade['leverage']}x\n";
        echo "  Initial Margin: " . number_format($initial_margin, 4) . " USDT\n";
        echo "  Realized PnL: {$trade['realized_pnl']} USDT\n";
        echo "  Calculated ROI: " . number_format($calculated_roi, 2) . "%\n";
        echo "  Stored ROI: " . ($trade['roi'] ?? 'N/A') . "%\n";
        
        if ($trade['roi'] !== null && abs($calculated_roi - $trade['roi']) > 0.01) {
            echo "  ⚠️  ROI MISMATCH! Stored ROI doesn't match calculated ROI!\n";
        } else {
            echo "  ✅ ROI is correct\n";
        }
    }
    echo "\n";
}

echo "=============================================================\n";
