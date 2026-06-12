<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/config.php';

try {
    $db = Database::getInstance()->getConnection();
    
    echo "Checking SENTUSDT trades for victor (user_id = 3)...\n\n";
    
    $stmt = $db->prepare("
        SELECT id, symbol, side, direction, status, entry_price, 
               quantity, realized_pnl, current_roi, leverage, created_at, closed_at
        FROM trades 
        WHERE user_id = 3 AND symbol = 'SENTUSDT'
        ORDER BY id DESC
    ");
    $stmt->execute();
    $trades = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Found " . count($trades) . " SENTUSDT trade(s):\n";
    echo str_repeat("=", 80) . "\n\n";
    
    foreach ($trades as $trade) {
        echo "Trade ID: {$trade['id']}\n";
        echo "Symbol: {$trade['symbol']}\n";
        echo "Side: {$trade['side']}\n";
        echo "Direction: {$trade['direction']}\n";
        echo "Status: {$trade['status']}\n";
        echo "Entry Price: {$trade['entry_price']}\n";
        echo "Quantity: {$trade['quantity']}\n";
        echo "Leverage: {$trade['leverage']}x\n";
        echo "Realized PnL: " . ($trade['realized_pnl'] ?: 'N/A') . " USDT\n";
        echo "ROI (current_roi): " . ($trade['current_roi'] ?: 'N/A') . "%\n";
        echo "Created: {$trade['created_at']}\n";
        echo "Closed: " . ($trade['closed_at'] ?: 'Still Open') . "\n";
        echo str_repeat("-", 80) . "\n\n";
    }
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    echo "Trace: " . $e->getTraceAsString() . "\n";
}
