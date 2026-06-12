<?php

namespace App\Services;

/**
 * PushBullet Notification Service
 * Handles sending push notifications via PushBullet API
 */
class PushBulletService {
    
    private const API_URL = 'https://api.pushbullet.com/v2/pushes';
    
    /**
     * Send a note notification
     * 
     * @param string $accessToken User's PushBullet access token
     * @param string $title Notification title
     * @param string $body Notification body
     * @param string|null $deviceIden Optional device identifier to target specific device
     * @return array ['success' => bool, 'message' => string, 'response' => array|null]
     */
    public function sendNote($accessToken, $title, $body, $deviceIden = null) {
        $data = [
            'type' => 'note',
            'title' => $title,
            'body' => $body
        ];
        
        if ($deviceIden) {
            $data['device_iden'] = $deviceIden;
        }
        
        return $this->sendPush($accessToken, $data);
    }
    
    /**
     * Send a link notification
     * 
     * @param string $accessToken User's PushBullet access token
     * @param string $title Notification title
     * @param string $body Notification body
     * @param string $url URL to include
     * @param string|null $deviceIden Optional device identifier
     * @return array ['success' => bool, 'message' => string, 'response' => array|null]
     */
    public function sendLink($accessToken, $title, $body, $url, $deviceIden = null) {
        $data = [
            'type' => 'link',
            'title' => $title,
            'body' => $body,
            'url' => $url
        ];
        
        if ($deviceIden) {
            $data['device_iden'] = $deviceIden;
        }
        
        return $this->sendPush($accessToken, $data);
    }
    
    /**
     * Send alert notification for price alerts
     * 
     * @param string $accessToken User's PushBullet access token
     * @param array $alert Alert data
     * @param float $currentPrice Current price that triggered the alert
     * @return array Result of the push
     */
    public function sendAlertNotification($accessToken, $alert, $currentPrice) {
        $pair = strtoupper($alert['pair']);
        $condition = $this->formatConditionType($alert['condition_type']);
        $targetValue = $alert['condition_value'];
        
        $title = "🚨 Alert Triggered: {$pair}";
        
        $body = "{$pair} has met your alert condition:\n";
        $body .= "Condition: {$condition}\n";
        $body .= "Target: {$targetValue}\n";
        $body .= "Current: {$currentPrice}\n";
        $body .= "Type: {$alert['pair_type']}";
        
        return $this->sendNote($accessToken, $title, $body);
    }
    
    /**
     * Send volume spike notification
     * 
     * @param string $accessToken User's PushBullet access token
     * @param array $spike Volume spike data
     * @return array Result of the push
     */
    public function sendVolumeSpikeNotification($accessToken, $spike) {
        $pair = strtoupper($spike['pair']);
        $increase = number_format($spike['volume_increase_percent'], 2);
        
        $title = "📊 Volume Spike: {$pair}";
        $body = "{$pair} experiencing significant volume spike!\n";
        $body .= "Volume Increase: {$increase}%\n";
        $body .= "Current Volume: " . number_format($spike['current_volume'], 2) . "\n";
        $body .= "Avg Volume: " . number_format($spike['avg_volume'], 2);
        
        return $this->sendNote($accessToken, $title, $body);
    }
    
    /**
     * Send trajectory alert notification
     * 
     * @param string $accessToken User's PushBullet access token
     * @param array $trajectory Trajectory data
     * @return array Result of the push
     */
    public function sendTrajectoryNotification($accessToken, $trajectory) {
        $pair = strtoupper($trajectory['pair']);
        $change = number_format($trajectory['price_change_percent'], 2);
        $direction = $trajectory['direction'] === 'up' ? '📈' : '📉';
        
        $title = "{$direction} Trajectory Alert: {$pair}";
        $body = "{$pair} showing {$trajectory['direction']}ward trajectory\n";
        $body .= "Change: {$change}%\n";
        $body .= "Period: {$trajectory['timeframe']}\n";
        $body .= "Strength: {$trajectory['strength']}";
        
        return $this->sendNote($accessToken, $title, $body);
    }
    
    /**
     * Test notification to verify PushBullet token
     * 
     * @param string $accessToken User's PushBullet access token
     * @return array Result of the push
     */
    public function sendTestNotification($accessToken) {
        $title = "✅ VestraNuvia - Connection Successful";
        $body = "Your PushBullet notifications are now configured correctly!\nYou'll receive alerts when your conditions are met.";
        
        return $this->sendNote($accessToken, $title, $body);
    }
    
    /**
     * Verify if an access token is valid
     * 
     * @param string $accessToken PushBullet access token
     * @return bool True if token is valid
     */
    public function verifyToken($accessToken) {
        $ch = curl_init('https://api.pushbullet.com/v2/users/me');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Access-Token: ' . $accessToken
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        return $httpCode === 200;
    }
    
    /**
     * Get user's devices
     * 
     * @param string $accessToken PushBullet access token
     * @return array|null Array of devices or null on failure
     */
    public function getDevices($accessToken) {
        $ch = curl_init('https://api.pushbullet.com/v2/devices');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Access-Token: ' . $accessToken
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode === 200) {
            $data = json_decode($response, true);
            return $data['devices'] ?? [];
        }
        
        return null;
    }
    
    /**
     * Send push notification (core method)
     * 
     * @param string $accessToken PushBullet access token
     * @param array $data Push data
     * @return array ['success' => bool, 'message' => string, 'response' => array|null]
     */
    private function sendPush($accessToken, $data) {
        if (empty($accessToken)) {
            return [
                'success' => false,
                'message' => 'No access token provided',
                'response' => null
            ];
        }
        
        $ch = curl_init(self::API_URL);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Access-Token: ' . $accessToken,
            'Content-Type: application/json'
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($httpCode === 200) {
            return [
                'success' => true,
                'message' => 'Notification sent successfully',
                'response' => json_decode($response, true)
            ];
        }
        
        $responseData = json_decode($response, true);
        $errorMessage = $responseData['error']['message'] ?? $error ?? 'Unknown error';
        
        return [
            'success' => false,
            'message' => "Failed to send notification: {$errorMessage}",
            'response' => $responseData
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
            'price_above' => 'Price Above',
            'price_below' => 'Price Below',
            '24h_rise' => '24h Rise',
            '24h_fall' => '24h Fall',
            '4h_rise' => '4h Rise',
            '4h_fall' => '4h Fall',
            '1h_rise' => '1h Rise',
            '1h_fall' => '1h Fall',
            '5m_rise' => '5m Rise',
            '5m_fall' => '5m Fall'
        ];
        
        return $map[$conditionType] ?? ucfirst(str_replace('_', ' ', $conditionType));
    }
}
