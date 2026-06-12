<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Trade;
use PDO;

class TradeOverrideController extends Controller {

    /**
     * Display the trade override page shell (no inline data — loaded via AJAX)
     */
    public function index() {
        $this->view('trade-override/index', [
            'title' => 'Trade Override'
        ]);
    }

    /**
     * AJAX endpoint for DataTables server-side processing
     * Returns active trades across all users as JSON
     */
    public function getData() {
        $draw   = isset($_GET['draw']) ? intval($_GET['draw']) : 1;
        $start  = isset($_GET['start']) ? intval($_GET['start']) : 0;
        $length = isset($_GET['length']) ? intval($_GET['length']) : 25;
        $search = isset($_GET['search']['value']) ? $_GET['search']['value'] : '';

        // Column mapping for sorting
        $columns = [
            0 => 't.symbol',
            1 => 'ue.nickname',
            2 => 't.status',
            3 => 't.direction',
            4 => 't.current_roi',
            5 => 't.highest_roi',
            6 => 't.lowest_roi',
            7 => 't.max_drawdown'
        ];

        $orderColIdx = isset($_GET['order'][0]['column']) ? intval($_GET['order'][0]['column']) : 4;
        $orderCol    = $columns[$orderColIdx] ?? 't.current_roi';
        $orderDir    = isset($_GET['order'][0]['dir']) && $_GET['order'][0]['dir'] === 'asc' ? 'ASC' : 'DESC';

        try {
            $db = \Database::getInstance()->getConnection();

            // Base conditions — active trades only
            $baseWhere = "t.status IN ('OPEN', 'PENDING', 'PARTIAL_TP')";
            $params = [];

            // Search filter
            $searchWhere = '';
            if ($search !== '') {
                $searchWhere = " AND (t.symbol LIKE ? OR u.username LIKE ? OR ue.nickname LIKE ? OR t.direction LIKE ? OR t.status LIKE ?)";
                $like = '%' . $search . '%';
                $params = array_merge($params, [$like, $like, $like, $like, $like]);
            }

            $fromClause = "FROM trades t
                INNER JOIN user_exchanges ue ON t.exchange_user_id = ue.id
                INNER JOIN users u ON t.user_id = u.id";

            // Total records (no search filter)
            $totalStmt = $db->query("SELECT COUNT(*) FROM trades t WHERE {$baseWhere}");
            $recordsTotal = (int) $totalStmt->fetchColumn();

            // Filtered count
            $filteredSql = "SELECT COUNT(*) {$fromClause} WHERE {$baseWhere}{$searchWhere}";
            $filteredStmt = $db->prepare($filteredSql);
            $filteredStmt->execute($params);
            $recordsFiltered = (int) $filteredStmt->fetchColumn();

            // Data query
            $dataSql = "SELECT t.id, t.symbol, t.status, t.direction, t.current_roi,
                               t.highest_roi, t.lowest_roi, t.max_drawdown,
                               ue.nickname AS exchange_nickname, ue.environment,
                               u.username
                        {$fromClause}
                        WHERE {$baseWhere}{$searchWhere}
                        ORDER BY {$orderCol} {$orderDir}
                        LIMIT " . (int)$length . " OFFSET " . (int)$start;

            $dataStmt = $db->prepare($dataSql);
            $dataStmt->execute($params);
            $data = $dataStmt->fetchAll(\PDO::FETCH_ASSOC);

            $this->json([
                'draw'            => $draw,
                'recordsTotal'    => $recordsTotal,
                'recordsFiltered' => $recordsFiltered,
                'data'            => $data
            ]);
        } catch (\Exception $e) {
            error_log("TradeOverrideController getData error: " . $e->getMessage());
            $this->json([
                'draw'            => $draw,
                'recordsTotal'    => 0,
                'recordsFiltered' => 0,
                'data'            => [],
                'error'           => $e->getMessage()
            ]);
        }
    }

    /**
     * Reset highest_roi, lowest_roi, or max_drawdown for a trade
     * Expects POST with trade_id and field
     */
    public function reset() {
        if (!$this->isPost()) {
            $this->json(['success' => false, 'message' => 'POST required'], 405);
        }

        $tradeId = $this->post('trade_id');
        $field = $this->post('field');

        if (!$tradeId || !$field) {
            $this->json(['success' => false, 'message' => 'Missing trade_id or field'], 400);
        }

        $allowedFields = ['highest_roi', 'lowest_roi', 'max_drawdown'];
        if (!in_array($field, $allowedFields)) {
            $this->json(['success' => false, 'message' => 'Invalid field'], 400);
        }

        try {
            $db = \Database::getInstance()->getConnection();
            $sql = "UPDATE trades SET {$field} = 0, updated_at = NOW() WHERE id = ?";
            $stmt = $db->prepare($sql);
            $result = $stmt->execute([(int)$tradeId]);

            $this->json(['success' => $result]);
        } catch (\Exception $e) {
            error_log("TradeOverrideController reset error: " . $e->getMessage());
            $this->json(['success' => false, 'message' => 'Database error'], 500);
        }
    }

    /**
     * Bulk reset a field for all active trades
     * Expects POST with field
     */
    public function resetAll() {
        if (!$this->isPost()) {
            $this->json(['success' => false, 'message' => 'POST required'], 405);
        }

        $field = $this->post('field');

        $allowedFields = ['highest_roi', 'lowest_roi', 'max_drawdown'];
        if (!$field || !in_array($field, $allowedFields)) {
            $this->json(['success' => false, 'message' => 'Invalid field'], 400);
        }

        try {
            $db = \Database::getInstance()->getConnection();
            $sql = "UPDATE trades SET {$field} = 0, updated_at = NOW() WHERE status IN ('OPEN', 'PENDING', 'PARTIAL_TP')";
            $stmt = $db->prepare($sql);
            $result = $stmt->execute();

            $this->json(['success' => $result]);
        } catch (\Exception $e) {
            error_log("TradeOverrideController resetAll error: " . $e->getMessage());
            $this->json(['success' => false, 'message' => 'Database error'], 500);
        }
    }
}
