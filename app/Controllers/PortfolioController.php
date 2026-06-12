<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Trade;
use App\Models\TradeEdit;

class PortfolioController extends Controller {
    
    public function index() {
        
        // Check if user is logged in
        if (!isset($_SESSION['user_id'])) {
            header('Location: /login');
            exit;
        }
        
        $userId = (int)$_SESSION['user_id'];
        $tradeModel = new Trade();
        
        // Get filter parameter if provided
        $filterExchangeId = isset($_GET['exchange_id']) && $_GET['exchange_id'] !== '' ? (int)$_GET['exchange_id'] : null;
        
        // Validate that the selected exchange belongs to the current user
        // Include archived exchanges so trades from deleted exchanges remain filterable
        if ($filterExchangeId !== null) {
            $userExchanges = $tradeModel->getAllUserExchanges($userId, true);
            $exchangeIds = array_column($userExchanges, 'id');
            
            // If the selected exchange doesn't belong to the user, ignore the filter
            if (!in_array($filterExchangeId, $exchangeIds)) {
                $filterExchangeId = null;
            }
        }
        
        // Get status filter
        $allowedStatusFilters = ['all', 'filled', 'pending', 'timedout', 'active', 'closed'];
        $selectedStatusFilter = isset($_GET['status_filter']) && in_array($_GET['status_filter'], $allowedStatusFilters)
            ? $_GET['status_filter'] : 'filled';

        // Get user's exchanges for the filter dropdown (include archived so their trades remain filterable)
        $exchanges = $tradeModel->getAllUserExchanges($userId, true);
        
        // Get trade statistics - filtered by user
        $statistics = $tradeModel->getTradeStatistics($filterExchangeId, $userId);
        
        $this->view('portfolio/index', [
            'title' => 'My Portfolio - Trades',
            'exchanges' => $exchanges,
            'statistics' => $statistics,
            'selectedExchangeId' => $filterExchangeId,
            'selectedStatusFilter' => $selectedStatusFilter
        ]);
    }
    
    /**
     * Get trades data for DataTables AJAX
     */
    public function getData() {
        
        // Require authentication
        if (!isset($_SESSION['user_id'])) {
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Unauthorized']);
            return;
        }
        
        $userId = (int)$_SESSION['user_id'];
        
        // Get DataTables parameters
        $draw = isset($_GET['draw']) ? intval($_GET['draw']) : 1;
        $start = isset($_GET['start']) ? intval($_GET['start']) : 0;
        $length = isset($_GET['length']) ? intval($_GET['length']) : 25;
        $searchValue = isset($_GET['search']['value']) ? $_GET['search']['value'] : '';
        
        // Get exchange filter
        $filterExchangeId = isset($_GET['exchange_id']) && $_GET['exchange_id'] !== '' ? (int)$_GET['exchange_id'] : null;
        
        // Validate that the selected exchange belongs to the current user
        // Include archived so trades from deleted exchanges can still be filtered
        if ($filterExchangeId !== null) {
            $tradeModel = new Trade();
            $userExchanges = $tradeModel->getAllUserExchanges($userId, true);
            $exchangeIds = array_column($userExchanges, 'id');
            
            // If the selected exchange doesn't belong to the user, ignore the filter
            if (!in_array($filterExchangeId, $exchangeIds)) {
                $filterExchangeId = null;
            }
        }
        
        // Column mapping for sorting (10 columns - Leverage & Status removed, shown in Symbol)
        $columns = [
            0 => 'id',
            1 => 'exchange_name',
            2 => 'symbol',
            3 => 'entry_price',
            4 => 'tp1_target_price',
            5 => 'current_sl_price',
            6 => 'pnl',
            7 => 'roi',
            8 => 'created_at',
            9 => 'closed_at'
        ];
        
        $orderColumnIndex = isset($_GET['order'][0]['column']) ? intval($_GET['order'][0]['column']) : 8;
        $orderColumn = $columns[$orderColumnIndex] ?? 'created_at';
        $orderDir = isset($_GET['order'][0]['dir']) && $_GET['order'][0]['dir'] === 'asc' ? 'ASC' : 'DESC';
        
        // Get status filter
        $allowedStatusFilters = ['all', 'filled', 'pending', 'timedout', 'active', 'closed'];
        $statusFilter = isset($_GET['status_filter']) && in_array($_GET['status_filter'], $allowedStatusFilters)
            ? $_GET['status_filter'] : 'filled';

        // Get data from model
        $tradeModel = new Trade();
        $result = $tradeModel->getTradesForDataTable([
            'userId' => $userId,
            'exchangeId' => $filterExchangeId,
            'statusFilter' => $statusFilter,
            'start' => $start,
            'length' => $length,
            'search' => $searchValue,
            'orderColumn' => $orderColumn,
            'orderDir' => $orderDir
        ]);
        
        // Return JSON response
        header('Content-Type: application/json');
        echo json_encode([
            'draw' => $draw,
            'recordsTotal' => $result['recordsTotal'],
            'recordsFiltered' => $result['recordsFiltered'],
            'data' => $result['data'],
            'stats' => $result['stats'] ?? null
        ]);
    }
    
    public function show($id) {
        if (!isset($_SESSION['user_id'])) {
            header('Location: /login');
            exit;
        }
        
        $userId = (int)$_SESSION['user_id'];
        $tradeModel = new Trade();
        
        $trade = $tradeModel->getTradeById((int)$id);
        
        if (!$trade || $trade['user_id'] != $userId) {
            header('Location: /portfolio');
            exit;
        }
        
        // Calculate duration (force UTC timezone for accurate calculation)
        $start = new \DateTime($trade['created_at'], new \DateTimeZone('UTC'));
        $end = $trade['closed_at'] 
            ? new \DateTime($trade['closed_at'], new \DateTimeZone('UTC')) 
            : new \DateTime('now', new \DateTimeZone('UTC'));
        $duration = $start->diff($end);
        
        // Calculate margin
        $entryPrice = floatval($trade['actual_entry_price'] ?: $trade['entry_price']);
        $margin = $entryPrice * floatval($trade['quantity']) / intval($trade['leverage']);
        
        // Determine PnL-based ROI
        $isClosed = strpos($trade['status'], 'CLOSED') === 0 || $trade['status'] === 'FAILED';
        $pnl = $isClosed ? floatval($trade['realized_pnl']) : floatval($trade['unrealized_pnl']);
        $pnlRoi = $margin > 0 ? ($pnl / $margin) * 100 : 0;
        
        // Fetch edit history for this trade
        $tradeEditModel = new TradeEdit();
        $editHistory = $tradeEditModel->getEditHistory((int)$id);
        
        $this->view('portfolio/show', [
            'title' => $trade['symbol'] . ' Trade #' . $trade['id'],
            'trade' => $trade,
            'duration' => $duration,
            'margin' => $margin,
            'pnl' => $pnl,
            'pnlRoi' => $pnlRoi,
            'isClosed' => $isClosed,
            'isLive' => in_array($trade['status'], ['OPEN', 'PARTIAL_TP']),
            'editHistory' => $editHistory,
        ]);
    }

    /**
     * Update a single trade field (API endpoint)
     * 
     * POST /api/portfolio/trade/update
     * Params: trade_id, field_name, new_value
     * 
     * Allowed fields: realized_pnl, current_roi, closed_at
     * Access: Trade owner or admin
     */
    public function updateTradeField()
    {
        // Ensure POST request
        if (!$this->isPost()) {
            $this->json(['success' => false, 'error' => 'Method not allowed'], 405);
            return;
        }

        // Validate session
        if (!isset($_SESSION['user_id'])) {
            $this->json(['success' => false, 'error' => 'Unauthorized'], 401);
            return;
        }

        $userId = (int)$_SESSION['user_id'];
        $isAdmin = isset($_SESSION['username']) && $_SESSION['username'] === 'admin';

        // Get POST parameters
        $tradeId = (int)$this->post('trade_id');
        $fieldName = $this->post('field_name');
        $newValue = $this->post('new_value');

        // Validate parameters
        if (!$tradeId || !$fieldName || $newValue === null || $newValue === '') {
            $this->json(['success' => false, 'error' => 'Missing required parameters'], 400);
            return;
        }

        // Validate field name
        $allowedFields = ['realized_pnl', 'current_roi', 'closed_at'];
        if (!in_array($fieldName, $allowedFields)) {
            $this->json(['success' => false, 'error' => 'Invalid field name'], 400);
            return;
        }

        // Fetch trade
        $tradeModel = new Trade();
        $trade = $tradeModel->getTradeById($tradeId);

        if (!$trade) {
            $this->json(['success' => false, 'error' => 'Trade not found'], 404);
            return;
        }

        // Authorization: Must be trade owner or admin
        if ($trade['user_id'] != $userId && !$isAdmin) {
            $this->json(['success' => false, 'error' => 'Access denied'], 403);
            return;
        }

        // Validate trade is closed (only closed trades can be manually edited)
        $isClosed = strpos($trade['status'], 'CLOSED') === 0 || $trade['status'] === 'FAILED';
        if (!$isClosed) {
            $this->json(['success' => false, 'error' => 'Only closed trades can be manually edited'], 400);
            return;
        }

        // Get old value and type cast new value
        $oldValue = $trade[$fieldName];
        $typedNewValue = $newValue;

        switch ($fieldName) {
            case 'realized_pnl':
            case 'current_roi':
                $typedNewValue = floatval($newValue);
                $oldValue = floatval($oldValue);
                break;
            
            case 'closed_at':
                // Validate datetime format (accept both HTML5 datetime-local and MySQL datetime)
                $datetime = \DateTime::createFromFormat('Y-m-d\TH:i', $newValue);
                if (!$datetime) {
                    $datetime = \DateTime::createFromFormat('Y-m-d H:i:s', $newValue);
                }
                if (!$datetime) {
                    $this->json(['success' => false, 'error' => 'Invalid datetime format'], 400);
                    return;
                }
                $typedNewValue = $datetime->format('Y-m-d H:i:s');
                break;
        }

        // Check if value actually changed
        if ($oldValue == $typedNewValue) {
            $this->json(['success' => false, 'error' => 'No change detected'], 400);
            return;
        }

        // Update the trade
        $updateResult = $tradeModel->update($tradeId, [$fieldName => $typedNewValue]);

        if (!$updateResult) {
            $this->json(['success' => false, 'error' => 'Failed to update trade'], 500);
            return;
        }

        // Record the edit in audit log
        $tradeEditModel = new TradeEdit();
        $tradeEditModel->recordEdit([
            'trade_id' => $tradeId,
            'field_name' => $fieldName,
            'old_value' => (string)$oldValue,
            'new_value' => (string)$typedNewValue,
            'edited_by' => $userId
        ]);

        // Return success with new value
        $this->json([
            'success' => true,
            'field' => $fieldName,
            'value' => $typedNewValue,
            'formatted_value' => $this->formatFieldValue($fieldName, $typedNewValue)
        ]);
    }

    /**
     * Format field value for display
     */
    private function formatFieldValue($fieldName, $value)
    {
        switch ($fieldName) {
            case 'realized_pnl':
                return number_format(floatval($value), 2);
            case 'current_roi':
                return number_format(floatval($value), 2);
            case 'closed_at':
                $dt = new \DateTime($value);
                return $dt->format('M d, Y  H:i:s');
            default:
                return $value;
        }
    }
}
