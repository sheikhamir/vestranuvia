<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\VolumeAnomalySignal;
use App\Models\SignalAnalysis;

/**
 * Signals Controller
 * Handles volume anomaly signals dashboard
 */
class SignalsController extends Controller {
    
    private $signalModel;
    private $analysisModel;
    
    public function __construct() {
        $this->signalModel = new VolumeAnomalySignal();
        $this->analysisModel = new SignalAnalysis();
    }
    
    /**
     * Show volume anomaly signals dashboard
     */
    public function index() {
        
        // Require authentication
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('/login');
            return;
        }
        
        // Get summary statistics only (no signals data)
        $stats = $this->signalModel->getSummaryStats();
        
        // Get filter options
        $filterOptions = $this->signalModel->getFilterOptions();
        
        $this->view('signals/index', [
            'stats' => $stats,
            'filterOptions' => $filterOptions
        ]);
    }
    
    /**
     * Get signals data for DataTables AJAX
     */
    public function getData() {
        
        // Require authentication
        if (!isset($_SESSION['user_id'])) {
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Unauthorized']);
            return;
        }
        
        // Get DataTables parameters
        $draw = isset($_GET['draw']) ? intval($_GET['draw']) : 1;
        $start = isset($_GET['start']) ? intval($_GET['start']) : 0;
        $length = isset($_GET['length']) ? intval($_GET['length']) : 25;
        $searchValue = isset($_GET['search']['value']) ? $_GET['search']['value'] : '';
        
        // Get filters from GET parameters
        $timeframes = isset($_GET['timeframes']) ? $_GET['timeframes'] : [];
        if (is_string($timeframes)) {
            $timeframes = explode(',', $timeframes);
        }
        
        // Column mapping for sorting
        $columns = [
            0 => 'pair',
            1 => 'exchange',
            2 => 'timeframe',
            3 => 'signal',
            4 => 'entry_price',
            5 => 'take_profit',
            6 => 'stop_loss',
            7 => 'confidence',
            8 => 'detected_at',
            9 => 'id'
        ];
        
        $orderColumnIndex = isset($_GET['order'][0]['column']) ? intval($_GET['order'][0]['column']) : 8;
        $orderColumn = $columns[$orderColumnIndex] ?? 'detected_at';
        $orderDir = isset($_GET['order'][0]['dir']) && $_GET['order'][0]['dir'] === 'asc' ? 'ASC' : 'DESC';
        
        // Get data from model with filters
        $result = $this->signalModel->getSignalsForDataTable([
            'start' => $start,
            'length' => $length,
            'search' => $searchValue,
            'orderColumn' => $orderColumn,
            'orderDir' => $orderDir,
            'timeframes' => $timeframes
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
     * Show signal details for a specific signal ID or pair
     */
    public function show($signalId) {
        
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('/login');
            return;
        }
        
        // Check if it's a numeric ID (signal by ID) or a pair name (signal by pair)
        if (is_numeric($signalId)) {
            // Get signal by ID
            $signal = $this->signalModel->getSignalById($signalId);
            
            if (empty($signal)) {
                $this->redirect('/signals');
                return;
            }
            
            // Get next and previous signals for navigation
            $nextSignal = $this->signalModel->getNextSignal($signalId);
            $prevSignal = $this->signalModel->getPreviousSignal($signalId);
            
            // Display signal-specific detail page
            $this->view('signals/signal-detail', [
                'signal' => $signal,
                'nextSignal' => $nextSignal,
                'prevSignal' => $prevSignal
            ]);
        } else {
            // Legacy: Get by pair name
            $allPairSignals = $this->signalModel->getSignalsByPair($signalId);
            
            if (empty($allPairSignals)) {
                $this->redirect('/signals');
                return;
            }
            
            // Use the most recent signal as the "current" one
            $signal = $allPairSignals[0]; // First one is most recent due to ORDER BY
            
            $this->view('signals/detail', [
                'signal' => $signal,
                'allPairSignals' => $allPairSignals,
                'pair' => $signalId
            ]);
        }
    }
    
    /**
     * Show performance analytics
     */
    public function performance() {
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('/login');
            return;
        }
        
        // Get daily win rates
        $dailyWinRates = $this->botPerformanceModel->getDailyWinRates(30);
        
        // Get performance summary
        $performanceSummary = $this->botPerformanceModel->getPerformanceSummary(30);
        
        // Get overall stats
        $overallStats = $this->tradingSignalModel->getPerformanceStats();
        
        $this->view('signals/performance', [
            'dailyWinRates' => $dailyWinRates,
            'performanceSummary' => $performanceSummary,
            'overallStats' => $overallStats
        ]);
    }

    /**
     * Start analysis for a specific signal (creates analysis row and launches background worker)
     */
    public function startAnalysis($signalId) {

        if (!isset($_SESSION['user_id'])) {
            header('HTTP/1.1 401 Unauthorized');
            echo json_encode(['error' => 'Unauthorized']);
            return;
        }

        // Ensure signal exists
        $signal = $this->signalModel->getSignalById($signalId);
        if (empty($signal)) {
            header('HTTP/1.1 404 Not Found');
            echo json_encode(['error' => 'Signal not found']);
            return;
        }

        // Get POST data for custom TP/SL
        $json = file_get_contents('php://input');
        $data = json_decode($json, true) ?? [];

        // Create analysis record
        $analysisId = $this->analysisModel->createAnalysis($signalId);
        
        // Save custom settings if provided
        if (!empty($data['tp_price'])) {
            $this->analysisModel->update($analysisId, [
                'custom_tp_price' => floatval($data['tp_price']),
                'custom_tp_percent' => floatval($data['tp_percent'] ?? 0),
                'custom_sl_price' => floatval($data['sl_price']),
                'custom_sl_percent' => floatval($data['sl_percent'] ?? 0)
            ]);
        }

        // Launch background worker (non-blocking)
        $script = __DIR__ . '/../../scripts/analyze_worker.php';
        $cmd = 'php ' . escapeshellarg($script) . ' ' . escapeshellarg($analysisId) . ' > /dev/null 2>&1 &';
        @exec($cmd);

        header('Content-Type: application/json');
        echo json_encode(['analysis_id' => $analysisId]);
    }

    /**
     * Return status/logs/result for an analysis
     */
    public function analysisStatus($analysisId) {

        if (!isset($_SESSION['user_id'])) {
            header('HTTP/1.1 401 Unauthorized');
            echo json_encode(['error' => 'Unauthorized']);
            return;
        }

        $row = $this->analysisModel->find($analysisId);
        if (!$row) {
            header('HTTP/1.1 404 Not Found');
            echo json_encode(['error' => 'Analysis not found']);
            return;
        }

        header('Content-Type: application/json');
        echo json_encode([
            'id' => $row['id'],
            'signal_id' => $row['signal_id'],
            'status' => $row['status'],
            'logs' => json_decode($row['logs'] ?? '[]', true),
            'result' => json_decode($row['result'] ?? 'null', true),
            'created_at' => $row['created_at'],
            'updated_at' => $row['updated_at']
        ]);
    }

    /**
     * Save custom TP/SL analysis settings
     */
    public function saveAnalysisSettings($signalId) {

        if (!isset($_SESSION['user_id'])) {
            header('HTTP/1.1 401 Unauthorized');
            echo json_encode(['error' => 'Unauthorized']);
            return;
        }

        // Get POST data
        $json = file_get_contents('php://input');
        $data = json_decode($json, true);

        $tpPrice = floatval($data['tp_price'] ?? 0);
        $tpPercent = floatval($data['tp_percent'] ?? 0);
        $slPrice = floatval($data['sl_price'] ?? 0);
        $slPercent = floatval($data['sl_percent'] ?? 0);

        $settings = $this->analysisModel->saveCustomSettings($signalId, $tpPrice, $tpPercent, $slPrice, $slPercent);

        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'settings' => $settings
        ]);
    }
}
