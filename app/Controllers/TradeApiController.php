<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Services\BybitPositionService;
use App\Models\Trade;

class TradeApiController extends Controller {
    
    /**
     * Sync positions with Bybit
     * GET/POST /api/trades/sync-positions
     */
    public function syncPositions() {
        header('Content-Type: application/json');
        
        // Check if user is logged in
        if (!isset($_SESSION['user_id'])) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'Unauthorized']);
            exit;
        }
        
        $userId = (int)$_SESSION['user_id'];
        
        // Get exchange_user_id from request
        $exchangeUserId = isset($_GET['exchange_user_id']) ? (int)$_GET['exchange_user_id'] : null;
        
        if (!$exchangeUserId && isset($_POST['exchange_user_id'])) {
            $exchangeUserId = (int)$_POST['exchange_user_id'];
        }
        
        // If no specific exchange, get all user's exchanges
        if (!$exchangeUserId) {
            $tradeModel = new Trade();
            $exchanges = $tradeModel->getAllUserExchanges($userId);
            
            $results = [];
            foreach ($exchanges as $exchange) {
                $service = new BybitPositionService();
                $result = $service->syncPositions($exchange['id']);
                $results[] = [
                    'exchange_id' => $exchange['id'],
                    'exchange_name' => $exchange['exchange_name'],
                    'nickname' => $exchange['nickname'],
                    'result' => $result
                ];
            }
            
            echo json_encode([
                'success' => true,
                'synced_exchanges' => count($results),
                'results' => $results
            ]);
            exit;
        }
        
        // Verify exchange belongs to user
        $tradeModel = new Trade();
        $exchanges = $tradeModel->getAllUserExchanges($userId);
        $exchangeIds = array_column($exchanges, 'id');
        
        if (!in_array($exchangeUserId, $exchangeIds)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Access denied']);
            exit;
        }
        
        // Sync positions for this exchange
        $service = new BybitPositionService();
        $result = $service->syncPositions($exchangeUserId);
        
        echo json_encode($result);
    }
    
    /**
     * Get active trades with real-time data
     * GET /api/trades/active
     */
    public function getActiveTrades() {
        header('Content-Type: application/json');
        
        if (!isset($_SESSION['user_id'])) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'Unauthorized']);
            exit;
        }
        
        $userId = (int)$_SESSION['user_id'];
        $tradeModel = new Trade();
        
        $activeTrades = $tradeModel->getActiveTrades($userId);
        
        echo json_encode([
            'success' => true,
            'trades' => $activeTrades,
            'count' => count($activeTrades)
        ]);
    }
}
