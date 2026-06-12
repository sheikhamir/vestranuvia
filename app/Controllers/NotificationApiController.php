<?php
/**
 * Notification Broadcast API Controller
 * Secured API endpoint for sending notifications to all subscribers
 */

namespace App\Controllers;

use App\Middleware\ApiAuthMiddleware;

class NotificationApiController {
    
    /**
     * Send notification to all subscribers
     * POST /api/v1/broadcast
     * 
     * Headers:
     *   Authorization: Bearer YOUR_API_TOKEN
     * 
     * Body:
     *   {
     *     "message": "Your notification message",
     *     "title": "Optional title (default: VestraNuvia Alert)",
     *     "url": "Optional URL to open",
     *     "target": "all|alert_users" (default: all)
     *   }
     */
    public function broadcast() {
        // Authenticate request
        if (!ApiAuthMiddleware::authenticate()) {
            return; // Middleware already sent error response
        }
        
        // Parse request body
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input || !isset($input['message'])) {
            $this->sendResponse([
                'success' => false,
                'error' => 'Missing required field: message'
            ], 400);
            return;
        }
        
        $message = trim($input['message']);
        $title = $input['title'] ?? 'VestraNuvia Alert';
        $url = $input['url'] ?? 'https://www.vestranuvia.com/dashboard';
        $target = $input['target'] ?? 'all';
        
        if (empty($message)) {
            $this->sendResponse([
                'success' => false,
                'error' => 'Message cannot be empty'
            ], 400);
            return;
        }
        
        // Get target player IDs
        $playerIds = $this->getTargetPlayerIds($target);
        
        if (empty($playerIds)) {
            $this->sendResponse([
                'success' => false,
                'error' => 'No subscribers found for target: ' . $target
            ], 404);
            return;
        }
        
        // Send notification via OneSignal
        $result = $this->sendOneSignalNotification($playerIds, $title, $message, $url);
        
        if ($result['success']) {
            $this->sendResponse([
                'success' => true,
                'notification_id' => $result['notification_id'],
                'recipients' => count($playerIds),
                'message' => 'Notification sent successfully'
            ]);
        } else {
            $this->sendResponse([
                'success' => false,
                'error' => $result['error']
            ], 500);
        }
    }
    
    /**
     * Get status of sent notification
     * GET /api/v1/notification/{notification_id}
     */
    public function status($notificationId) {
        if (!ApiAuthMiddleware::authenticate()) {
            return;
        }
        
        $ch = curl_init("https://api.onesignal.com/notifications/{$notificationId}?app_id=" . ONESIGNAL_APP_ID);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Basic ' . ONESIGNAL_REST_API_KEY
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode === 200) {
            $data = json_decode($response, true);
            $this->sendResponse([
                'success' => true,
                'notification_id' => $notificationId,
                'successful' => $data['successful'] ?? 0,
                'failed' => $data['failed'] ?? 0,
                'errored' => $data['errored'] ?? 0,
                'remaining' => $data['remaining'] ?? 0
            ]);
        } else {
            $this->sendResponse([
                'success' => false,
                'error' => 'Notification not found'
            ], 404);
        }
    }
    
    /**
     * Get subscriber statistics
     * GET /api/v1/subscribers/stats
     */
    public function stats() {
        if (!ApiAuthMiddleware::authenticate()) {
            return;
        }
        
        $db = new \PDO(
            "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME,
            DB_USER,
            DB_PASS
        );
        
        // Total subscribers
        $stmt = $db->query("
            SELECT COUNT(*) as total 
            FROM users 
            WHERE notifications_enabled = 1 
            AND onesignal_player_id IS NOT NULL
        ");
        $totalSubscribers = $stmt->fetchColumn();
        
        // Subscribers with alerts
        $stmt = $db->query("
            SELECT COUNT(DISTINCT u.id) as total
            FROM users u
            INNER JOIN price_alerts a ON u.id = a.user_id
            WHERE u.notifications_enabled = 1
            AND u.onesignal_player_id IS NOT NULL
            AND a.is_active = 1
        ");
        $alertSubscribers = $stmt->fetchColumn();
        
        $this->sendResponse([
            'success' => true,
            'subscribers' => [
                'total' => (int)$totalSubscribers,
                'with_alerts' => (int)$alertSubscribers,
                'without_alerts' => (int)$totalSubscribers - (int)$alertSubscribers
            ]
        ]);
    }
    
    /**
     * Get player IDs based on target
     */
    private function getTargetPlayerIds($target) {
        $db = new \PDO(
            "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME,
            DB_USER,
            DB_PASS
        );
        
        if ($target === 'alert_users') {
            // Only users with active alerts
            $stmt = $db->query("
                SELECT DISTINCT u.onesignal_player_id
                FROM users u
                INNER JOIN price_alerts a ON u.id = a.user_id
                WHERE u.notifications_enabled = 1
                AND u.onesignal_player_id IS NOT NULL
                AND a.is_active = 1
            ");
        } else {
            // All subscribers (default)
            $stmt = $db->query("
                SELECT onesignal_player_id
                FROM users
                WHERE notifications_enabled = 1
                AND onesignal_player_id IS NOT NULL
            ");
        }
        
        return $stmt->fetchAll(\PDO::FETCH_COLUMN);
    }
    
    /**
     * Send notification via OneSignal API
     */
    private function sendOneSignalNotification($playerIds, $title, $message, $url) {
        $payload = [
            'app_id' => ONESIGNAL_APP_ID,
            'include_player_ids' => $playerIds,
            'headings' => ['en' => $title],
            'contents' => ['en' => $message],
            'url' => $url
        ];
        
        $ch = curl_init('https://api.onesignal.com/notifications');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Basic ' . ONESIGNAL_REST_API_KEY
        ]);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        $result = json_decode($response, true);
        
        if ($httpCode === 200 && isset($result['id'])) {
            return [
                'success' => true,
                'notification_id' => $result['id']
            ];
        } else {
            return [
                'success' => false,
                'error' => $result['errors'][0] ?? 'Failed to send notification'
            ];
        }
    }
    
    /**
     * Send JSON response
     */
    private function sendResponse($data, $code = 200) {
        http_response_code($code);
        header('Content-Type: application/json');
        echo json_encode($data, JSON_PRETTY_PRINT);
    }
}
