<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\VolumeSpike;

/**
 * Spikes Controller
 * Handles Volume Spike Monitor
 */
class SpikesController extends Controller {
    
    private $volumeSpikeModel;
    
    public function __construct() {
        $this->volumeSpikeModel = new VolumeSpike();
    }
    
    /**
     * Show spikes dashboard with volume spikes
     */
    public function index() {
        
        // Require authentication
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('/login');
            return;
        }
        
        // Get summary statistics only (no spikes data)
        $stats = $this->volumeSpikeModel->getSummaryStats();
        
        // Get filter options
        $filterOptions = $this->volumeSpikeModel->getFilterOptions();
        
        $this->view('spikes/index', [
            'stats' => $stats,
            'filterOptions' => $filterOptions
        ]);
    }
    
    /**
     * Get spikes data for DataTables AJAX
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
            2 => 'candle_size',
            3 => 'actual_spike_ratio',
            4 => 'current_price',
            5 => 'price_change_24h',
            6 => 'detected_at',
            7 => 'initial_momentum',
            8 => 'pair'
        ];
        
        $orderColumnIndex = isset($_GET['order'][0]['column']) ? intval($_GET['order'][0]['column']) : 6;
        $orderColumn = $columns[$orderColumnIndex] ?? 'detected_at';
        $orderDir = isset($_GET['order'][0]['dir']) && $_GET['order'][0]['dir'] === 'asc' ? 'ASC' : 'DESC';
        
        // Get data from model with filters
        $result = $this->volumeSpikeModel->getSpikesForDataTable([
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
     * Show spike details with TradingView chart
     */
    public function show($pair) {
        
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('/login');
            return;
        }
        
        // Get ALL spikes for this pair
        $allPairSpikes = $this->volumeSpikeModel->getAllSpikesForPair($pair);
        
        if (empty($allPairSpikes)) {
            $this->redirect('/spikes');
            return;
        }
        
        // Use the most recent spike as the "current" one
        $spike = end($allPairSpikes);
        
        $this->view('spikes/detail', [
            'spike' => $spike,
            'allPairSpikes' => $allPairSpikes,
            'pair' => $pair
        ]);
    }
}
