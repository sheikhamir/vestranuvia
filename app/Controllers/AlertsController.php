<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\PriceAlert;

/**
 * Alerts Controller
 * Handles price alert management
 */
class AlertsController extends Controller {
    
    private $alertModel;
    
    public function __construct() {
        $this->alertModel = new PriceAlert();
    }
    
    /**
     * Show alerts dashboard
     */
    public function index() {
        
        // Require authentication
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('/login');
            return;
        }
        
        $userId = $_SESSION['user_id'];
        
        // Get statistics only (no alerts data)
        $stats = $this->alertModel->getUserStats($userId);
        
        $this->view('alerts/index', [
            'stats' => $stats
        ]);
    }
    
    /**
     * Get alerts data for DataTables AJAX
     */
    public function getData() {
        
        // Require authentication
        if (!isset($_SESSION['user_id'])) {
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Unauthorized']);
            return;
        }
        
        $userId = $_SESSION['user_id'];
        
        // Get DataTables parameters
        $draw = isset($_GET['draw']) ? intval($_GET['draw']) : 1;
        $start = isset($_GET['start']) ? intval($_GET['start']) : 0;
        $length = isset($_GET['length']) ? intval($_GET['length']) : 25;
        $searchValue = isset($_GET['search']['value']) ? $_GET['search']['value'] : '';
        
        // Column mapping for sorting
        $columns = [
            0 => 'is_active',
            1 => 'pair',
            2 => 'pair_type',
            3 => 'condition_type',
            4 => 'condition_value',
            5 => 'frequency',
            6 => 'trigger_count',
            7 => 'last_triggered_at',
            8 => 'created_at'
        ];
        
        $orderColumnIndex = isset($_GET['order'][0]['column']) ? intval($_GET['order'][0]['column']) : 8;
        $orderColumn = $columns[$orderColumnIndex] ?? 'created_at';
        $orderDir = isset($_GET['order'][0]['dir']) && $_GET['order'][0]['dir'] === 'asc' ? 'ASC' : 'DESC';
        
        // Get data from model
        $result = $this->alertModel->getAlertsForDataTable($userId, [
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
            'data' => $result['data']
        ]);
    }
    
    /**
     * Show create alert form
     */
    public function create() {
        
        // Require authentication
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('/login');
            return;
        }
        
        $this->view('alerts/create');
    }
    
    /**
     * Store new alert
     */
    public function store() {
        
        // Require authentication
        if (!isset($_SESSION['user_id'])) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            return;
        }
        
        // Validate input
        $pair = $_POST['pair'] ?? '';
        $pairType = $_POST['pair_type'] ?? 'spot';
        $conditionType = $_POST['condition_type'] ?? '';
        $conditionValue = $_POST['condition_value'] ?? '';
        $frequency = $_POST['frequency'] ?? 'repeat';
        
        if (empty($pair) || empty($conditionType) || empty($conditionValue)) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'All fields are required']);
            return;
        }
        
        // Validate condition value is numeric
        if (!is_numeric($conditionValue)) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Condition value must be numeric']);
            return;
        }
        
        // Create alert
        $alertId = $this->alertModel->createAlert([
            'user_id' => $_SESSION['user_id'],
            'pair' => $pair,
            'pair_type' => $pairType,
            'condition_type' => $conditionType,
            'condition_value' => $conditionValue,
            'frequency' => $frequency
        ]);
        
        if ($alertId) {
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'message' => 'Alert created successfully', 'alert_id' => $alertId]);
        } else {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Failed to create alert']);
        }
    }
    
    /**
     * Show edit alert form
     */
    public function edit() {
        
        // Require authentication
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('/login');
            return;
        }
        
        $alertId = $_GET['id'] ?? 0;
        $alert = $this->alertModel->getByIdAndUser($alertId, $_SESSION['user_id']);
        
        if (!$alert) {
            $_SESSION['error'] = 'Alert not found';
            $this->redirect('/alerts');
            return;
        }
        
        $this->view('alerts/edit', ['alert' => $alert]);
    }
    
    /**
     * Update alert
     */
    public function update() {
        
        // Require authentication
        if (!isset($_SESSION['user_id'])) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            return;
        }
        
        $alertId = $_POST['alert_id'] ?? 0;
        $pair = $_POST['pair'] ?? '';
        $pairType = $_POST['pair_type'] ?? 'spot';
        $conditionType = $_POST['condition_type'] ?? '';
        $conditionValue = $_POST['condition_value'] ?? '';
        $frequency = $_POST['frequency'] ?? 'repeat';
        
        if (empty($alertId) || empty($pair) || empty($conditionType) || empty($conditionValue)) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'All fields are required']);
            return;
        }
        
        // Validate condition value is numeric
        if (!is_numeric($conditionValue)) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Condition value must be numeric']);
            return;
        }
        
        // Update alert
        $success = $this->alertModel->updateAlert($alertId, $_SESSION['user_id'], [
            'pair' => $pair,
            'pair_type' => $pairType,
            'condition_type' => $conditionType,
            'condition_value' => $conditionValue,
            'frequency' => $frequency
        ]);
        
        if ($success) {
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'message' => 'Alert updated successfully']);
        } else {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Failed to update alert']);
        }
    }
    
    /**
     * Toggle alert active status
     */
    public function toggle() {
        
        // Require authentication
        if (!isset($_SESSION['user_id'])) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            return;
        }
        
        $alertId = $_POST['alert_id'] ?? 0;
        
        if (empty($alertId)) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Alert ID is required']);
            return;
        }
        
        $success = $this->alertModel->toggleActive($alertId, $_SESSION['user_id']);
        
        if ($success) {
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'message' => 'Alert status updated']);
        } else {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Failed to update alert status']);
        }
    }
    
    /**
     * Delete alert
     */
    public function delete() {
        
        // Require authentication
        if (!isset($_SESSION['user_id'])) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            return;
        }
        
        $alertId = $_POST['alert_id'] ?? 0;
        
        if (empty($alertId)) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Alert ID is required']);
            return;
        }
        
        $success = $this->alertModel->deleteAlert($alertId, $_SESSION['user_id']);
        
        if ($success) {
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'message' => 'Alert deleted successfully']);
        } else {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Failed to delete alert']);
        }
    }
}
