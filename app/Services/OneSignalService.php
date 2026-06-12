<?php

namespace App\Services;

/**
 * OneSignal Notification Service
 * Handles sending push notifications via OneSignal REST API
 * 
 * OneSignal provides web push notifications that work across browsers
 * without requiring users to install additional apps or manage tokens.
 */
class OneSignalService {
    
    private $appId;
    private $restApiKey;
    private const API_URL = 'https://onesignal.com/api/v1/notifications';
    
    /**
     * Initialize OneSignal service
     * 
     * @param string $appId OneSignal App ID from dashboard
     * @param string $restApiKey OneSignal REST API Key from dashboard
     */
    public function __construct($appId = null, $restApiKey = null) {
        // Load from environment or constants
        $this->appId = $appId ?? (defined('ONESIGNAL_APP_ID') ? ONESIGNAL_APP_ID : getenv('ONESIGNAL_APP_ID'));
        $this->restApiKey = $restApiKey ?? (defined('ONESIGNAL_REST_API_KEY') ? ONESIGNAL_REST_API_KEY : getenv('ONESIGNAL_REST_API_KEY'));
    }
    
    /**
     * Send notification to specific user by player ID
     * 
     * @param string $playerId OneSignal player ID (subscription ID)
     * @param string $title Notification title
     * @param string $message Notification body
     * @param string|null $url Optional URL to open when clicked
     * @param array $data Optional additional data
     * @return array ['success' => bool, 'message' => string, 'id' => string|null]
     */
    public function sendToPlayer($playerId, $title, $message, $url = null, $data = []) {
        $content = [
            'app_id' => $this->appId,
            'include_player_ids' => [$playerId],
            'headings' => ['en' => $title],
            'contents' => ['en' => $message]
        ];
        
        if ($url) {
            $content['url'] = $url;
        }
        
        if (!empty($data)) {
            $content['data'] = $data;
        }
        
        return $this->sendNotification($content);
    }
    
    /**
     * Send notification to multiple users by player IDs
     * 
     * @param array $playerIds Array of OneSignal player IDs
     * @param string $title Notification title
     * @param string $message Notification body
     * @param string|null $url Optional URL
     * @param array $data Optional data
     * @return array Result of notification send
     */
    public function sendToPlayers($playerIds, $title, $message, $url = null, $data = []) {
        if (empty($playerIds)) {
            return [
                'success' => false,
                'message' => 'No player IDs provided',
                'id' => null
            ];
        }
        
        $content = [
            'app_id' => $this->appId,
            'include_player_ids' => $playerIds,
            'headings' => ['en' => $title],
            'contents' => ['en' => $message]
        ];
        
        if ($url) {
            $content['url'] = $url;
        }
        
        if (!empty($data)) {
            $content['data'] = $data;
        }
        
        return $this->sendNotification($content);
    }
    
    /**
     * Send notification to all subscribed users
     * 
     * @param string $title Notification title
     * @param string $message Notification body
     * @param string|null $url Optional URL
     * @param array $data Optional data
     * @return array Result of notification send
     */
    public function sendToAll($title, $message, $url = null, $data = []) {
        $content = [
            'app_id' => $this->appId,
            'included_segments' => ['Subscribed Users'],
            'headings' => ['en' => $title],
            'contents' => ['en' => $message]
        ];
        
        if ($url) {
            $content['url'] = $url;
        }
        
        if (!empty($data)) {
            $content['data'] = $data;
        }
        
        return $this->sendNotification($content);
    }
    
    /**
     * Send price alert notification
     * 
     * @param string $playerId User's OneSignal player ID
     * @param array $alert Alert data
     * @param float $currentPrice Current price that triggered alert
     * @return array Result of notification send
     */
    public function sendAlertNotification($playerId, $alert, $currentPrice) {
        $pair = strtoupper($alert['pair']);
        $condition = $this->formatConditionType($alert['condition_type']);
        $targetValue = number_format($alert['condition_value'], 2);
        $currentFormatted = number_format($currentPrice, 2);
        
        $title = "🚨 Alert: {$pair}";
        $message = "{$pair} {$condition} | Target: {$targetValue} | Current: {$currentFormatted}";
        
        $url = APP_URL . '/alerts';
        
        $data = [
            'type' => 'price_alert',
            'alert_id' => $alert['id'],
            'pair' => $alert['pair'],
            'current_price' => $currentPrice
        ];
        
        return $this->sendToPlayer($playerId, $title, $message, $url, $data);
    }
    
    /**
     * Send volume spike notification
     * 
     * @param string $playerId User's OneSignal player ID
     * @param array $spike Volume spike data
     * @return array Result of notification send
     */
    public function sendVolumeSpikeNotification($playerId, $spike) {
        $pair = strtoupper($spike['pair']);
        $increase = number_format($spike['volume_increase_percent'], 1);
        
        $title = "📊 Volume Spike: {$pair}";
        $message = "{$pair} volume increased {$increase}% - Check it out!";
        
        $url = APP_URL . '/signals/' . strtolower($spike['pair']);
        
        $data = [
            'type' => 'volume_spike',
            'pair' => $spike['pair'],
            'increase_percent' => $spike['volume_increase_percent']
        ];
        
        return $this->sendToPlayer($playerId, $title, $message, $url, $data);
    }
    
    /**
     * Send trajectory alert notification
     * 
     * @param string $playerId User's OneSignal player ID
     * @param array $trajectory Trajectory data
     * @return array Result of notification send
     */
    public function sendTrajectoryNotification($playerId, $trajectory) {
        $pair = strtoupper($trajectory['pair']);
        $change = number_format($trajectory['price_change_percent'], 2);
        $emoji = $trajectory['direction'] === 'up' ? '📈' : '📉';
        
        $title = "{$emoji} {$pair} Trending {$trajectory['direction']}";
        $message = "{$pair} showing {$trajectory['direction']}ward movement: {$change}%";
        
        $url = APP_URL . '/signals/' . strtolower($trajectory['pair']);
        
        $data = [
            'type' => 'trajectory',
            'pair' => $trajectory['pair'],
            'direction' => $trajectory['direction'],
            'change_percent' => $trajectory['price_change_percent']
        ];
        
        return $this->sendToPlayer($playerId, $title, $message, $url, $data);
    }
    
    /**
     * Send test notification
     * 
     * @param string $playerId User's OneSignal player ID
     * @return array Result of notification send
     */
    public function sendTestNotification($playerId) {
        $title = "✅ VestraNuvia Connected!";
        $message = "You'll now receive trading alerts instantly. Happy trading!";
        $url = APP_URL . '/dashboard';
        
        return $this->sendToPlayer($playerId, $title, $message, $url);
    }
    
    /**
     * Get device information by player ID
     * 
     * @param string $playerId OneSignal player ID
     * @return array|null Device information or null on failure
     */
    public function getPlayer($playerId) {
        $url = "https://onesignal.com/api/v1/players/{$playerId}?app_id={$this->appId}";
        
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Basic ' . $this->restApiKey
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode === 200) {
            return json_decode($response, true);
        }
        
        return null;
    }
    
    /**
     * Check if player ID is valid and subscribed
     * 
     * @param string $playerId OneSignal player ID
     * @return bool True if player is valid and subscribed
     */
    public function isPlayerSubscribed($playerId) {
        $player = $this->getPlayer($playerId);
        
        if (!$player) {
            return false;
        }
        
        // Check if player is still subscribed (not unsubscribed)
        return isset($player['id']) && 
               (!isset($player['invalid_identifier']) || !$player['invalid_identifier']);
    }
    
    /**
     * Send notification (core method)
     * 
     * @param array $content Notification content following OneSignal format
     * @return array ['success' => bool, 'message' => string, 'id' => string|null]
     */
    private function sendNotification($content) {
        if (empty($this->appId) || empty($this->restApiKey)) {
            return [
                'success' => false,
                'message' => 'OneSignal not configured - missing App ID or REST API Key',
                'id' => null
            ];
        }
        
        $ch = curl_init(self::API_URL);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($content));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json; charset=utf-8',
            'Authorization: Basic ' . $this->restApiKey
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($httpCode === 200) {
            $data = json_decode($response, true);
            return [
                'success' => true,
                'message' => 'Notification sent successfully',
                'id' => $data['id'] ?? null,
                'recipients' => $data['recipients'] ?? 0
            ];
        }
        
        $responseData = json_decode($response, true);
        $errorMessage = $responseData['errors'][0] ?? $error ?? 'Unknown error';
        
        return [
            'success' => false,
            'message' => "Failed to send notification: {$errorMessage}",
            'id' => null
        ];
    }
    
    /**
     * Format condition type for display
     * 
     * @param string $conditionType Raw condition type
     * @return string Formatted condition
     */
    private function formatConditionType($conditionType) {
        $map = [
            'price_above' => 'rose above',
            'price_below' => 'fell below',
            '24h_rise' => 'rose (24h)',
            '24h_fall' => 'fell (24h)',
            '4h_rise' => 'rose (4h)',
            '4h_fall' => 'fell (4h)',
            '1h_rise' => 'rose (1h)',
            '1h_fall' => 'fell (1h)',
            '5m_rise' => 'rose (5m)',
            '5m_fall' => 'fell (5m)'
        ];
        
        return $map[$conditionType] ?? str_replace('_', ' ', $conditionType);
    }
    
    /**
     * Check if OneSignal is properly configured
     * 
     * @return bool True if App ID and REST API Key are set
     */
    public function isConfigured() {
        return !empty($this->appId) && !empty($this->restApiKey);
    }
}
