<?php
/**
 * Alert Processor with OneSignal Notifications
 * This script should be run periodically (e.g., via cron) to check and trigger alerts
 * 
 * OneSignal sends notifications directly to user's browser - no app installation needed!
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/app/Models/PriceAlert.php';
require_once __DIR__ . '/app/Models/User.php';
require_once __DIR__ . '/app/Services/OneSignalService.php';

use App\Models\PriceAlert;
use App\Models\User;
use App\Services\OneSignalService;

// Initialize models and services
$alertModel = new PriceAlert();
$userModel = new User();
$oneSignal = new OneSignalService();

echo "[" . date('Y-m-d H:i:s') . "] Starting alert processor...\n";

// Check if OneSignal is configured
if (!$oneSignal->isConfigured()) {
    echo "⚠ OneSignal not configured. Please set ONESIGNAL_APP_ID and ONESIGNAL_REST_API_KEY in .env\n";
    echo "Continuing without notifications...\n\n";
}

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
$notificationsFailed = 0;

foreach ($activeAlerts as $alert) {
    $processedCount++;
    
    // Get user information
    $user = $userModel->find($alert['user_id']);
    
    if (!$user) {
        echo "  ⚠ User not found for alert #{$alert['id']}\n";
        continue;
    }
    
    // Check if alert condition is met (replace with actual API call)
    $conditionMet = checkAlertCondition($alert);
    
    if ($conditionMet) {
        $triggeredCount++;
        echo "  🚨 Alert #{$alert['id']} triggered for {$user['username']} ({$alert['pair']})\n";
        
        // Update alert trigger count and timestamp
        $alertModel->recordTrigger($alert['id'], $conditionMet['current_price']);
        
        // Check if user has notifications enabled
        if ($userModel->hasNotificationsEnabled($alert['user_id'])) {
            $playerId = $userModel->getOneSignalPlayerId($alert['user_id']);
            
            if ($playerId) {
                // Send OneSignal notification
                $result = $oneSignal->sendAlertNotification(
                    $playerId,
                    $alert,
                    $conditionMet['current_price']
                );
                
                if ($result['success']) {
                    $notificationsSent++;
                    echo "    ✅ Notification sent to {$user['username']}\n";
                } else {
                    $notificationsFailed++;
                    echo "    ❌ Failed to send notification: {$result['message']}\n";
                }
            } else {
                echo "    ⚠ No player ID found for user\n";
            }
        } else {
            echo "    ⚠ Notifications not enabled for user\n";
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
if ($notificationsFailed > 0) {
    echo "  - Notifications failed: {$notificationsFailed}\n";
}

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
        case '24h_rise':
        case '24h_fall':
        case '4h_rise':
        case '4h_fall':
        case '1h_rise':
        case '1h_fall':
        case '5m_rise':
        case '5m_fall':
            // Implement percentage change logic
            break;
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
    curl_setopt($ch, CURLOPT_TIMEOUT, 5);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode === 200) {
        $data = json_decode($response, true);
        return (float) $data['price'];
    }
    */
    
    return 0.0;
}
