<?php
/**
 * Alert Processor with PushBullet Notifications
 * This script should be run periodically (e.g., via cron) to check and trigger alerts
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/app/Models/PriceAlert.php';
require_once __DIR__ . '/app/Models/User.php';
require_once __DIR__ . '/app/Services/PushBulletService.php';

use App\Models\PriceAlert;
use App\Models\User;
use App\Services\PushBulletService;

// Initialize models and services
$alertModel = new PriceAlert();
$userModel = new User();
$pushBullet = new PushBulletService();

echo "[" . date('Y-m-d H:i:s') . "] Starting alert processor...\n";

// Get all active alerts
$activeAlerts = $alertModel->getAllActive();

if (empty($activeAlerts)) {
    echo "No active alerts to process.\n";
    exit(0);
}

echo "Processing " . count($activeAlerts) . " active alerts...\n";

$processedCount = 0;
$triggeredCount = 0;
$notificationsSent = 0;

foreach ($activeAlerts as $alert) {
    $processedCount++;
    
    // Get user information
    $user = $userModel->find($alert['user_id']);
    
    if (!$user) {
        echo "  ⚠ User not found for alert #{$alert['id']}\n";
        continue;
    }
    
    // Simulate checking if alert condition is met (replace with actual API call)
    $conditionMet = checkAlertCondition($alert);
    
    if ($conditionMet) {
        $triggeredCount++;
        echo "  🚨 Alert #{$alert['id']} triggered for {$user['username']} ({$alert['pair']})\n";
        
        // Update alert trigger count and timestamp
        $alertModel->recordTrigger($alert['id']);
        
        // Check if user has PushBullet enabled
        if ($userModel->hasPushBulletEnabled($alert['user_id'])) {
            $pbSettings = $userModel->getPushBulletSettings($alert['user_id']);
            
            // Send PushBullet notification
            $result = $pushBullet->sendAlertNotification(
                $pbSettings['token'],
                $alert,
                $conditionMet['current_price']
            );
            
            if ($result['success']) {
                $notificationsSent++;
                echo "    ✅ PushBullet notification sent\n";
            } else {
                echo "    ❌ Failed to send notification: {$result['message']}\n";
            }
        } else {
            echo "    ⚠ PushBullet not enabled for user\n";
        }
        
        // Handle one-time alerts
        if ($alert['frequency'] === 'one-time') {
            $alertModel->deactivateAlert($alert['id']);
            echo "    ℹ One-time alert deactivated\n";
        }
    }
}

echo "\n[" . date('Y-m-d H:i:s') . "] Alert processor completed\n";
echo "Summary:\n";
echo "  - Alerts processed: {$processedCount}\n";
echo "  - Alerts triggered: {$triggeredCount}\n";
echo "  - Notifications sent: {$notificationsSent}\n";

/**
 * Check if alert condition is met
 * This is a placeholder - implement actual price checking logic
 * 
 * @param array $alert Alert data
 * @return false|array False if not met, array with current_price if met
 */
function checkAlertCondition($alert) {
    // TODO: Implement actual price fetching from Binance API
    // This is a mock implementation for demonstration
    
    // Example: Fetch current price for the pair
    // $currentPrice = fetchBinancePrice($alert['pair'], $alert['pair_type']);
    
    // For now, return false (not triggered)
    // Replace this with actual logic:
    /*
    $currentPrice = 50000; // Mock price
    
    switch ($alert['condition_type']) {
        case 'price_above':
            if ($currentPrice > $alert['condition_value']) {
                return ['current_price' => $currentPrice];
            }
            break;
        case 'price_below':
            if ($currentPrice < $alert['condition_value']) {
                return ['current_price' => $currentPrice];
            }
            break;
        // Add other condition types...
    }
    */
    
    return false;
}

/**
 * Fetch price from Binance API (placeholder)
 * 
 * @param string $pair Trading pair (e.g., BTCUSDT)
 * @param string $type spot or futures
 * @return float Current price
 */
function fetchBinancePrice($pair, $type = 'spot') {
    // TODO: Implement Binance API call
    // Example:
    /*
    $url = $type === 'futures' 
        ? "https://fapi.binance.com/fapi/v1/ticker/price?symbol={$pair}"
        : "https://api.binance.com/api/v3/ticker/price?symbol={$pair}";
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $response = curl_exec($ch);
    curl_close($ch);
    
    $data = json_decode($response, true);
    return (float) $data['price'];
    */
    
    return 0.0;
}
