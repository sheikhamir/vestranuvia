<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\ExchangeIntegration;

class WebSocketAuthController extends Controller {
    
    private $exchangeModel;
    
    public function __construct() {
        $this->exchangeModel = new ExchangeIntegration();
    }
    
    /**
     * Get WebSocket authentication credentials for user's exchange
     */
    public function getCredentials() {
        ob_clean(); // Clear any previous output
        header('Content-Type: application/json');
        
        if (!isset($_SESSION['user_id'])) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'Unauthorized']);
            exit;
        }
        
        $userId = $_SESSION['user_id'];
        $exchangeId = $_GET['exchange_id'] ?? null;
        
        if (!$exchangeId) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Exchange ID required']);
            exit;
        }
        
        try {
            // Get exchange credentials with decrypted keys using the SAME method as integrations
            $exchange = $this->exchangeModel->getExchangeWithKeys($exchangeId, $userId);
            
            if (!$exchange) {
                http_response_code(403);
                echo json_encode(['success' => false, 'error' => 'Exchange not found or unauthorized']);
                exit;
            }
            
            // Keys are already decrypted by getExchangeWithKeys()
            $apiKey = $exchange['api_key'];
            $apiSecret = $exchange['api_secret'];
            
            // Resolve WebSocket URL from integration_config
            $configModel = new \App\Models\IntegrationConfig();
            $wsUrl = $configModel->getWsUrl($exchange['exchange_name'], $exchange['environment']);
            if (!$wsUrl) {
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => 'No WebSocket URL configured for ' . $exchange['exchange_name'] . '/' . $exchange['environment']]);
                exit;
            }
            
            // Generate WebSocket authentication for Bybit v5
            $expires = time() * 1000 + 10000; // Current time + 10 seconds in milliseconds
            $signature = hash_hmac('sha256', 'GET/realtime' . $expires, $apiSecret);
            
            echo json_encode([
                'success' => true,
                'apiKey' => $apiKey,
                'expires' => $expires,
                'signature' => $signature,
                'environment' => $exchange['environment'],
                'wsUrl' => $wsUrl
            ]);
            exit;
            
        } catch (\Exception $e) {
            error_log("WebSocket Auth Error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            exit;
        }
    }
}
