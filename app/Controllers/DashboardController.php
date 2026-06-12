<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\VolumeSpike;
use App\Models\VolumeAnomalySignal;
use App\Models\ExchangeIntegration;
use App\Models\Trade;
use App\Models\WalletSnapshot;
use App\Services\BybitPositionService;

/**
 * Dashboard Controller
 * Handles main user dashboard
 */
class DashboardController extends Controller {
    
    private $volumeSpikeModel;
    private $signalModel;
    private $exchangeModel;
    private $tradeModel;
    private $walletSnapshotModel;
    
    public function __construct() {
        $this->volumeSpikeModel    = new VolumeSpike();
        $this->signalModel         = new VolumeAnomalySignal();
        $this->exchangeModel       = new ExchangeIntegration();
        $this->tradeModel          = new Trade();
        $this->walletSnapshotModel = new WalletSnapshot();
    }
    
    /**
     * Show main user dashboard
     */
    public function index() {
        // Prevent caching
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('Expires: 0');
        
        // Require authentication
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('/login');
            return;
        }
        
        // Get summary stats for spikes and signals
        $spikesStats = $this->volumeSpikeModel->getSummaryStats();
        $signalsStats = $this->signalModel->getSummaryStats();
        
        // Get daily stats for charts
        $spikesDailyStatsByTimeframe = $this->volumeSpikeModel->getDailyStatsByTimeframe();
        $signalsDailyStats = $this->signalModel->getDailyStats();
        
        // Get user's exchange integrations with per-exchange trade statistics
        $userId = (int)$_SESSION['user_id'];
        $userExchanges = $this->exchangeModel->getUserExchanges($userId);
        $exchangesWithStats = [];
        foreach ($userExchanges as $exchange) {
            $stats = $this->tradeModel->getTradeStatistics($exchange['id'], $userId);
            $exchangesWithStats[] = array_merge($exchange, ['stats' => $stats]);
        }

        $this->view('dashboard/index', [
            'spikesStats' => $spikesStats,
            'signalsStats' => $signalsStats,
            'spikesDailyStatsByTimeframe' => $spikesDailyStatsByTimeframe,
            'signalsDailyStats' => $signalsDailyStats,
            'exchangesWithStats' => $exchangesWithStats
        ]);
    }

    /**
     * AJAX: return wallet balance for a given exchange integration.
     * GET /api/dashboard/wallet-balance?exchange_id=X
     */
    public function walletBalance() {        header('Content-Type: application/json');

        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['success' => false, 'error' => 'Unauthenticated']);
            return;
        }

        $exchangeId = isset($_GET['exchange_id']) ? (int)$_GET['exchange_id'] : 0;
        if ($exchangeId <= 0) {
            echo json_encode(['success' => false, 'error' => 'Invalid exchange_id']);
            return;
        }

        $userId  = (int)$_SESSION['user_id'];
        $service = new BybitPositionService();
        $result  = $service->getWalletBalance($exchangeId, $userId);

        echo json_encode($result);
    }

    /**
     * AJAX: return wallet balance history for sparkline.
     * GET /api/dashboard/wallet-history?exchange_id=X
     */
    public function walletHistory() {
        header('Content-Type: application/json');

        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['success' => false, 'error' => 'Unauthenticated']);
            return;
        }

        $exchangeId = isset($_GET['exchange_id']) ? (int)$_GET['exchange_id'] : 0;
        if ($exchangeId <= 0) {
            echo json_encode(['success' => false, 'error' => 'Invalid exchange_id']);
            return;
        }

        $userId = (int)$_SESSION['user_id'];
        $rows   = $this->walletSnapshotModel->getHistory($exchangeId, $userId, 35);

        // Use DB snapshots if we have at least 2 points
        if (count($rows) >= 2) {
            $labels = [];
            $values = [];
            foreach ($rows as $row) {
                // Append ' UTC' so strtotime treats the DB datetime as UTC, not server local time
                $labels[] = strtotime($row['fetched_at'] . ' UTC') * 1000;
                $values[] = (float)$row['total_wallet_balance'];
            }
            echo json_encode(['success' => true, 'labels' => $labels, 'values' => $values, 'source' => 'snapshots']);
            return;
        }

        // Fall back to Bybit transaction log for richer / real-time history
        $service = new BybitPositionService();
        $result  = $service->getWalletBalanceHistory($exchangeId, $userId, 200);
        if ($result['success']) {
            $result['source'] = 'transaction_log';
        }
        echo json_encode($result);
    }
}
