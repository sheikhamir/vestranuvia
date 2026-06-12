<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Simulate the getData request
$_SESSION['user_id'] = 1; // Adjust if needed

require_once 'config.php';
require_once 'vendor/autoload.php';
require_once 'app/Core/Model.php';
require_once 'app/Models/Trade.php';

$userId = 1;
$tradeModel = new \App\Models\Trade();

$result = $tradeModel->getTradesForDataTable([
    'userId' => $userId,
    'exchangeId' => null,
    'start' => 0,
    'length' => 10,
    'search' => '',
    'orderColumn' => 'created_at',
    'orderDir' => 'DESC'
]);

echo "Recent 10 trades from API:\n";
echo str_repeat('=', 100) . "\n";
printf("%-5s | %-10s | %-6s | %-10s | %s\n", "ID", "Symbol", "Lever", "Status", "PnL");
echo str_repeat('=', 100) . "\n";

foreach ($result['data'] as $trade) {
    printf("%-5s | %-10s | %-6s | %-10s | %s\n", 
        $trade['id'],
        $trade['symbol'],
        $trade['leverage'] . 'x',
        $trade['status'],
        $trade['realized_pnl'] ?? $trade['unrealized_pnl'] ?? '0'
    );
}

echo "\nLeverage values in the API response:\n";
echo str_repeat('=', 100) . "\n";
$leverages = array_count_values(array_column($result['data'], 'leverage'));
foreach ($leverages as $lev => $count) {
    echo "Leverage {$lev}x: {$count} trades\n";
}
