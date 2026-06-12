<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\User;
use App\Services\OneSignalService;

/**
 * API Controller
 * Handles AJAX/API requests for OneSignal and other features
 */
class ApiController extends Controller {
    
    private $userModel;
    private $oneSignalService;
    
    public function __construct() {
        $this->userModel = new User();
        $this->oneSignalService = new OneSignalService();
    }
    
    /**
     * Save OneSignal player ID for logged-in user
     */
    public function saveOneSignalPlayer() {
        
        header('Content-Type: application/json');
        
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            return;
        }
        
        $input = json_decode(file_get_contents('php://input'), true);
        $playerId = $input['player_id'] ?? null;
        
        if (empty($playerId)) {
            echo json_encode(['success' => false, 'message' => 'Player ID is required']);
            return;
        }
        
        $userId = $_SESSION['user_id'];
        $result = $this->userModel->updateOneSignalPlayerId($userId, $playerId);
        
        if ($result) {
            echo json_encode([
                'success' => true,
                'message' => 'Notifications enabled successfully'
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Failed to save player ID'
            ]);
        }
    }
    
    /**
     * Remove OneSignal player ID for logged-in user
     */
    public function removeOneSignalPlayer() {
        
        header('Content-Type: application/json');
        
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            return;
        }
        
        $userId = $_SESSION['user_id'];
        $result = $this->userModel->removeOneSignalPlayerId($userId);
        
        if ($result) {
            echo json_encode([
                'success' => true,
                'message' => 'Notifications disabled'
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Failed to remove player ID'
            ]);
        }
    }
    
    /**
     * Send test notification to logged-in user
     */
    public function testNotification() {
        
        header('Content-Type: application/json');
        
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            return;
        }
        
        $userId = $_SESSION['user_id'];
        $playerId = $this->userModel->getOneSignalPlayerId($userId);
        
        if (empty($playerId)) {
            echo json_encode([
                'success' => false,
                'message' => 'No notification subscription found. Please enable notifications first.'
            ]);
            return;
        }
        
        $result = $this->oneSignalService->sendTestNotification($playerId);
        echo json_encode($result);
    }
    
    /**
     * Get notification status for logged-in user
     */
    public function notificationStatus() {
        
        header('Content-Type: application/json');
        
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            return;
        }
        
        $userId = $_SESSION['user_id'];
        $playerId = $this->userModel->getOneSignalPlayerId($userId);
        $enabled = $this->userModel->hasNotificationsEnabled($userId);
        
        echo json_encode([
            'success' => true,
            'enabled' => $enabled,
            'has_player_id' => !empty($playerId)
        ]);
    }
    
    /**
     * Toggle notification preference
     */
    public function toggleNotifications() {
        
        header('Content-Type: application/json');
        
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            return;
        }
        
        $input = json_decode(file_get_contents('php://input'), true);
        $enabled = $input['enabled'] ?? false;
        
        $userId = $_SESSION['user_id'];
        $result = $this->userModel->toggleNotifications($userId, $enabled);
        
        echo json_encode([
            'success' => $result,
            'message' => $enabled ? 'Notifications enabled' : 'Notifications disabled'
        ]);
    }
}
