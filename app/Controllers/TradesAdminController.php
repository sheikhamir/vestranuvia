<?php

namespace App\Controllers;

use App\Core\Controller;
use PDO;

class TradesAdminController extends Controller {

    /**
     * Verify the current user is admin, otherwise redirect.
     */
    private function requireAdmin() {
        if (!isAdmin()) {
            $this->redirect('/dashboard');
            exit;
        }
    }

    // ──────────────────────────────────────────────────────────────────────────
    //  Closed Trades page
    // ──────────────────────────────────────────────────────────────────────────

    public function closedIndex() {
        $this->requireAdmin();
        $this->view('trades-admin/closed', ['title' => 'Closed Trades']);
    }

    // ──────────────────────────────────────────────────────────────────────────
    //  User Exchanges (admin overview with live wallet balances)
    // ──────────────────────────────────────────────────────────────────────────

    public function exchangesIndex() {
        $this->requireAdmin();

        require_once __DIR__ . '/../Models/ExchangeIntegration.php';
        $model     = new \App\Models\ExchangeIntegration();
        $exchanges = $model->getAllExchangesForAdmin();

        $this->view('trades-admin/exchanges', [
            'title'     => 'User Exchanges',
            'exchanges' => $exchanges,
        ]);
    }

    /**
     * AJAX – fetch live wallet balance for one exchange (admin, any user).
     * GET /trades-admin/exchanges/balance?id=<exchange_id>
     */
    public function exchangeBalance() {
        $this->requireAdmin();

        $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
        if ($id <= 0) {
            $this->json(['success' => false, 'error' => 'Invalid exchange ID'], 400);
            return;
        }

        require_once __DIR__ . '/../Models/ExchangeIntegration.php';
        require_once __DIR__ . '/../Services/BybitPositionService.php';

        $model    = new \App\Models\ExchangeIntegration();
        $exchange = $model->getExchangeWithKeysAdmin($id);

        if (!$exchange) {
            $this->json(['success' => false, 'error' => 'Exchange not found'], 404);
            return;
        }

        // Delegate to the existing service – pass the exchange's own user_id
        $service = new \App\Services\BybitPositionService();
        $result  = $service->getWalletBalance($id, $exchange['user_id']);

        $this->json($result);
    }

    // ──────────────────────────────────────────────────────────────────────────
    //  AJAX – DataTables server-side data
    // ──────────────────────────────────────────────────────────────────────────

    public function closedData() {
        $this->requireAdmin();

        $draw   = isset($_GET['draw'])   ? intval($_GET['draw'])   : 1;
        $start  = isset($_GET['start'])  ? intval($_GET['start'])  : 0;
        $length = isset($_GET['length']) ? intval($_GET['length']) : 25;
        $search = isset($_GET['search']['value']) ? trim($_GET['search']['value']) : '';

        // Map DataTable column index → DB column
        $columns = [
            0  => 't.symbol',
            1  => 'u.username',
            2  => 'ue.nickname',
            3  => 't.status',
            4  => 't.direction',
            5  => 't.entry_price',
            6  => 't.realized_pnl',
            7  => 't.current_roi',
            8  => 't.closed_at',
        ];

        $orderColIdx = isset($_GET['order'][0]['column']) ? intval($_GET['order'][0]['column']) : 8;
        $orderCol    = $columns[$orderColIdx] ?? 't.closed_at';
        $orderDir    = (isset($_GET['order'][0]['dir']) && $_GET['order'][0]['dir'] === 'asc') ? 'ASC' : 'DESC';

        // Only closed/terminal statuses
        $baseWhere = "t.status NOT IN ('OPEN','PENDING','PARTIAL_TP')";

        try {
            $db = \Database::getInstance()->getConnection();

            $fromClause = "FROM trades t
                INNER JOIN user_exchanges ue ON t.exchange_user_id = ue.id
                INNER JOIN users u ON t.user_id = u.id";

            $params = [];
            $searchWhere = '';
            if ($search !== '') {
                $searchWhere = " AND (t.symbol LIKE ? OR u.username LIKE ? OR ue.nickname LIKE ? OR t.status LIKE ? OR t.direction LIKE ? OR t.close_reason LIKE ?)";
                $like = '%' . $search . '%';
                $params = [$like, $like, $like, $like, $like, $like];
            }

            // Total closed trades
            $totalStmt = $db->query("SELECT COUNT(*) FROM trades t WHERE {$baseWhere}");
            $recordsTotal = (int) $totalStmt->fetchColumn();

            // Filtered count
            $filteredSql = "SELECT COUNT(*) {$fromClause} WHERE {$baseWhere}{$searchWhere}";
            $filteredStmt = $db->prepare($filteredSql);
            $filteredStmt->execute($params);
            $recordsFiltered = (int) $filteredStmt->fetchColumn();

            // Data rows
            $dataSql = "SELECT
                            t.id,
                            t.symbol,
                            t.status,
                            t.direction,
                            t.close_reason,
                            t.entry_price,
                            t.actual_entry_price,
                            t.realized_pnl,
                            t.unrealized_pnl,
                            t.current_roi,
                            t.highest_roi,
                            t.lowest_roi,
                            t.leverage,
                            t.quantity,
                            t.closed_at,
                            t.created_at,
                            ue.nickname AS exchange_nickname,
                            ue.environment,
                            u.username
                        {$fromClause}
                        WHERE {$baseWhere}{$searchWhere}
                        ORDER BY {$orderCol} {$orderDir}
                        LIMIT " . (int)$length . " OFFSET " . (int)$start;

            $dataStmt = $db->prepare($dataSql);
            $dataStmt->execute($params);
            $data = $dataStmt->fetchAll(PDO::FETCH_ASSOC);

            $this->json([
                'draw'            => $draw,
                'recordsTotal'    => $recordsTotal,
                'recordsFiltered' => $recordsFiltered,
                'data'            => $data,
            ]);

        } catch (\Exception $e) {
            error_log("TradesAdminController closedData error: " . $e->getMessage());
            $this->json([
                'draw'            => $draw,
                'recordsTotal'    => 0,
                'recordsFiltered' => 0,
                'data'            => [],
                'error'           => 'Database error',
            ]);
        }
    }

    // ──────────────────────────────────────────────────────────────────────────
    //  AJAX – Fetch single trade (all fields) for the edit modal
    // ──────────────────────────────────────────────────────────────────────────

    public function getById() {
        $this->requireAdmin();

        $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
        if (!$id) {
            $this->json(['success' => false, 'message' => 'Missing id'], 400);
            return;
        }

        try {
            $db = \Database::getInstance()->getConnection();
            $sql = "SELECT t.*, ue.nickname AS exchange_nickname, ue.environment, u.username
                    FROM trades t
                    INNER JOIN user_exchanges ue ON t.exchange_user_id = ue.id
                    INNER JOIN users u ON t.user_id = u.id
                    WHERE t.id = ? LIMIT 1";
            $stmt = $db->prepare($sql);
            $stmt->execute([$id]);
            $trade = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$trade) {
                $this->json(['success' => false, 'message' => 'Trade not found'], 404);
                return;
            }

            $this->json(['success' => true, 'trade' => $trade]);

        } catch (\Exception $e) {
            error_log("TradesAdminController getById error: " . $e->getMessage());
            $this->json(['success' => false, 'message' => 'Database error'], 500);
        }
    }

    // ──────────────────────────────────────────────────────────────────────────
    //  AJAX – Update only the fields that actually changed
    //  Client sends: id + only the fields whose value differs from the original
    // ──────────────────────────────────────────────────────────────────────────

    public function updateTrade() {
        $this->requireAdmin();

        if (!$this->isPost()) {
            $this->json(['success' => false, 'message' => 'POST required'], 405);
            return;
        }

        $id = intval($this->post('id'));
        if (!$id) {
            $this->json(['success' => false, 'message' => 'Missing id'], 400);
            return;
        }

        // Every editable column with its casting rule
        $allowedFields = [
            'symbol'             => 'string',
            'side'               => 'string',
            'direction'          => 'string',
            'status'             => 'string',
            'order_id'           => 'string_nullable',
            'signal_source'      => 'string_nullable',
            'confidence'         => 'decimal_nullable',
            'close_reason'       => 'string_nullable',
            'entry_price'        => 'decimal',
            'actual_entry_price' => 'decimal_nullable',
            'tp1_target_price'   => 'decimal',
            'tp2_target_price'   => 'decimal',
            'sl_target_price'    => 'decimal',
            'current_sl_price'   => 'decimal',
            'tp1_target_roi'     => 'decimal_nullable',
            'tp2_target_roi'     => 'decimal_nullable',
            'sl_target_roi'      => 'decimal_nullable',
            'trailing_sl_roi'    => 'decimal_nullable',
            'quantity'           => 'decimal',
            'quantity_remaining' => 'decimal',
            'quantity_closed'    => 'decimal_nullable',
            'leverage'           => 'int',
            'current_roi'        => 'decimal_nullable',
            'highest_roi'        => 'decimal_nullable',
            'lowest_roi'         => 'decimal_nullable',
            'max_drawdown'       => 'decimal_nullable',
            'realized_pnl'       => 'decimal_nullable',
            'unrealized_pnl'     => 'decimal_nullable',
            'trailing_sl_active' => 'int_nullable',
            'pnl_synced'         => 'int_nullable',
            'order_placed_at'    => 'datetime_nullable',
            'order_filled_at'    => 'datetime_nullable',
            'tp1_hit_at'         => 'datetime_nullable',
            'tp2_hit_at'         => 'datetime_nullable',
            'closed_at'          => 'datetime_nullable',
            'position_opened_at' => 'datetime_nullable',
        ];

        $setClauses = [];
        $params     = [];

        foreach ($allowedFields as $field => $type) {
            // The client only POSTs fields that changed — skip anything not submitted
            $raw = $this->post($field);
            if ($raw === null) continue;

            switch ($type) {
                case 'int':
                    $params[] = (int)$raw;
                    break;
                case 'int_nullable':
                    $params[] = ($raw === '' || $raw === null) ? null : (int)$raw;
                    break;
                case 'decimal':
                    $params[] = $raw;
                    break;
                case 'decimal_nullable':
                    $params[] = ($raw === '' || $raw === null) ? null : $raw;
                    break;
                case 'string':
                    $params[] = trim($raw);
                    break;
                case 'string_nullable':
                    $params[] = ($raw === '') ? null : trim($raw);
                    break;
                case 'datetime_nullable':
                    $params[] = ($raw === '' || $raw === null) ? null : $raw;
                    break;
                default:
                    $params[] = $raw;
            }

            $setClauses[] = "`{$field}` = ?";
        }

        if (empty($setClauses)) {
            // Nothing actually changed
            $this->json(['success' => true, 'unchanged' => true, 'message' => 'No fields changed']);
            return;
        }

        $setClauses[] = '`updated_at` = NOW()';
        $sql = 'UPDATE trades SET ' . implode(', ', $setClauses) . ' WHERE id = ?';
        $params[] = $id;

        try {
            $db = \Database::getInstance()->getConnection();
            $stmt = $db->prepare($sql);
            $result = $stmt->execute($params);

            $this->json([
                'success'       => $result,
                'fields_updated' => count($setClauses) - 1, // exclude updated_at
            ]);

        } catch (\Exception $e) {
            error_log("TradesAdminController updateTrade error: " . $e->getMessage());
            $this->json(['success' => false, 'message' => 'Database error: ' . $e->getMessage()], 500);
        }
    }
}
