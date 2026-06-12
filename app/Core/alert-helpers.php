<?php
/**
 * Alert Notification Helper
 * Simple functions to send notifications when alerts trigger
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/app/Core/Model.php';
require_once __DIR__ . '/app/Models/User.php';
require_once __DIR__ . '/app/Services/OneSignalService.php';

use App\Models\User;
use App\Services\OneSignalService;

/**
 * Send notification for a triggered alert
 * 
 * @param array $alert The alert that was triggered
 * @param float $currentPrice The current price that triggered the alert
 * @return bool True if notification was sent
 */
function notifyAlertTriggered($alert, $currentPrice) {
    // Get the user who owns this alert
    $user = User::find($alert['user_id']);
    
    if (!$user) {
        error_log("Alert #{$alert['id']}: User #{$alert['user_id']} not found");
        return false;
    }
    
    // Check if user has notifications enabled
    if (!$user['notifications_enabled']) {
        error_log("Alert #{$alert['id']}: User {$user['username']} has notifications disabled");
        return false;
    }
    
    // Check if user has a player ID (subscribed to push)
    if (!$user['onesignal_player_id']) {
        error_log("Alert #{$alert['id']}: User {$user['username']} not subscribed to push notifications");
        return false;
    }
    
    // Send the notification
    $oneSignal = new OneSignalService();
    $result = $oneSignal->sendAlertNotification(
        $user['onesignal_player_id'],
        $alert['pair'],
        $alert['condition_type'],
        $alert['condition_value'],
        $currentPrice
    );
    
    if ($result['success']) {
        error_log("Alert #{$alert['id']}: Notification sent to {$user['username']} (ID: {$result['notification_id']})");
        return true;
    } else {
        error_log("Alert #{$alert['id']}: Failed to send notification - {$result['error']}");
        return false;
    }
}

/**
 * Send notification to a specific user by user ID
 * 
 * @param int $userId The user ID
 * @param string $title Notification title
 * @param string $message Notification message
 * @param string $url Optional URL to open
 * @return bool True if sent
 */
function notifyUser($userId, $title, $message, $url = null) {
    $user = User::find($userId);
    
    if (!$user || !$user['notifications_enabled'] || !$user['onesignal_player_id']) {
        return false;
    }
    
    $oneSignal = new OneSignalService();
    $result = $oneSignal->sendToPlayer(
        $user['onesignal_player_id'],
        $title,
        $message,
        $url
    );
    
    return $result['success'];
}

/**
 * Update alert after it has been triggered
 * 
 * @param int $alertId The alert ID
 * @param float $price The price at which it triggered
 */
function updateTriggeredAlert($alertId, $price) {
    $db = Database::getInstance()->getConnection();
    
    $stmt = $db->prepare("
        UPDATE price_alerts 
        SET trigger_count = trigger_count + 1,
            last_triggered_at = NOW(),
            last_triggered_price = ?,
            is_active = CASE 
                WHEN frequency = 'one-time' THEN 0 
                ELSE is_active 
            END
        WHERE id = ?
    ");
    
    return $stmt->execute([$price, $alertId]);
}
