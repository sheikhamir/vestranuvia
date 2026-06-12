<?php

namespace App\Models;

use App\Core\Model;
use PDO;

/**
 * Trade Model
 * Handles all trade-related database operations
 * Updated to match actual database schema
 */
class Trade extends Model {
    
    protected $table = 'trades';
    
    /**
     * Get all trades with exchange information
     * @param int|null $exchangeUserId Filter by specific exchange
     * @param int|null $userId Filter by specific user
     * @return array Array of trades with exchange details
     */
    public function getAllTradesWithExchange($exchangeUserId = null, $userId = null) {
        try {
            $sql = "
                SELECT 
                    t.id,
                    t.user_id,
                    t.exchange_user_id,
                    t.symbol,
                    t.side,
                    t.direction,
                    t.order_id,
                    t.quantity,
                    t.entry_price,
                    t.leverage,
                    t.tp1_target_roi,
                    t.tp1_target_price,
                    t.tp2_target_roi,
                    t.tp2_target_price,
                    t.sl_target_roi,
                    t.sl_target_price,
                    t.current_sl_price,
                    t.quantity_remaining,
                    t.quantity_closed,
                    t.status,
                    t.created_at,
                    t.order_placed_at,
                    t.order_filled_at,
                    t.tp1_hit_at,
                    t.tp2_hit_at,
                    t.closed_at,
                    t.updated_at,
                    t.realized_pnl,
                    t.unrealized_pnl,
                    t.current_roi,
                    t.confidence,
                    t.signal_source,
                    t.actual_entry_price,
                    t.position_opened_at,
                    t.close_reason,
                    ue.exchange_name,
                    ue.nickname as exchange_nickname,
                    ue.environment,
                    u.username
                FROM trades t
                INNER JOIN user_exchanges ue ON t.exchange_user_id = ue.id
                INNER JOIN users u ON t.user_id = u.id
            ";
            
            $conditions = [];
            $params = [];
            
            if ($exchangeUserId !== null) {
                $conditions[] = "t.exchange_user_id = ?";
                $params[] = (int)$exchangeUserId;
            }
            
            if ($userId !== null) {
                $conditions[] = "t.user_id = ?";
                $params[] = (int)$userId;
            }
            
            if (!empty($conditions)) {
                $sql .= " WHERE " . implode(" AND ", $conditions);
            }
            
            $sql .= " ORDER BY t.created_at DESC";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (\Exception $e) {
            error_log("Trade Model Error (getAllTradesWithExchange): " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get all user exchanges for filter dropdown / ownership validation.
     *
     * @param int  $userId          User ID to filter exchanges
     * @param bool $includeArchived When true, archived (soft-deleted) exchanges are
     *                              included so that trades from deleted exchanges remain
     *                              visible and filterable in the Portfolio page.
     * @return array Array of unique exchanges
     */
    public function getAllUserExchanges($userId, $includeArchived = false) {
        try {
            $archivedFilter = $includeArchived ? '' : 'AND ue.archived = 0';
            $sql = "
                SELECT DISTINCT
                    ue.id,
                    ue.exchange_name,
                    ue.nickname,
                    ue.environment,
                    ue.archived,
                    u.username
                FROM user_exchanges ue
                INNER JOIN users u ON ue.user_id = u.id
                WHERE ue.user_id = ? {$archivedFilter}
                ORDER BY ue.archived ASC, ue.exchange_name, ue.nickname
            ";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([(int)$userId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (\Exception $e) {
            error_log("Trade Model Error (getAllUserExchanges): " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get trade by ID
     * @param int $id Trade ID
     * @return array|null Trade data or null if not found
     */
    public function getTradeById($id) {
        try {
            $sql = "
                SELECT 
                    t.*,
                    ue.exchange_name,
                    ue.nickname as exchange_nickname,
                    ue.environment,
                    u.username
                FROM trades t
                INNER JOIN user_exchanges ue ON t.exchange_user_id = ue.id
                INNER JOIN users u ON t.user_id = u.id
                WHERE t.id = ?
            ";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([(int)$id]);
            
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result ?: null;
        } catch (\Exception $e) {
            error_log("Trade Model Error (getTradeById): " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Get trades statistics
     * @param int|null $exchangeUserId Filter by specific exchange
     * @param int|null $userId Filter by specific user
     * @return array Statistics summary
     */
    public function getTradeStatistics($exchangeUserId = null, $userId = null) {
        try {
            $sql = "
                SELECT 
                    COUNT(*) as total_trades,
                    SUM(CASE WHEN t.status = 'OPEN' OR t.status = 'PENDING' THEN 1 ELSE 0 END) as open_trades,
                    SUM(CASE WHEN t.status = 'PARTIAL_TP' THEN 1 ELSE 0 END) as partial_tp_trades,
                    SUM(CASE WHEN t.status = 'CLOSED_TP' OR t.status = 'CLOSED_TP2' THEN 1 ELSE 0 END) as tp_trades,
                    SUM(CASE WHEN t.status = 'CLOSED_SL' THEN 1 ELSE 0 END) as sl_trades,
                    SUM(CASE WHEN t.status = 'CLOSED_MANUAL' THEN 1 ELSE 0 END) as manual_closed_trades,
                    SUM(CASE WHEN t.status = 'FAILED' THEN 1 ELSE 0 END) as failed_trades,
                    SUM(CASE WHEN t.realized_pnl > 0 THEN 1 ELSE 0 END) as winning_trades,
                    SUM(CASE WHEN t.realized_pnl < 0 THEN 1 ELSE 0 END) as losing_trades,
                    COALESCE(SUM(t.realized_pnl), 0) as total_pnl,
                    COALESCE(SUM(
                        CASE 
                            WHEN t.status LIKE 'CLOSED%' OR t.status = 'FAILED' THEN t.realized_pnl
                            ELSE t.unrealized_pnl
                        END
                    ), 0) as combined_pnl,
                    COALESCE(SUM(t.unrealized_pnl), 0) as total_unrealized_pnl,
                    COALESCE(
                        SUM(
                            CASE 
                                WHEN t.status LIKE 'CLOSED%' OR t.status = 'FAILED' THEN t.realized_pnl
                                ELSE t.unrealized_pnl
                            END
                        ) / NULLIF(SUM(COALESCE(t.actual_entry_price, t.entry_price) * t.quantity / t.leverage), 0) * 100
                    , 0) as total_roi,
                    COALESCE(
                        AVG(
                            CASE 
                                WHEN t.status LIKE 'CLOSED%' OR t.status = 'FAILED' THEN t.realized_pnl
                                ELSE t.unrealized_pnl
                            END
                            / NULLIF(COALESCE(t.actual_entry_price, t.entry_price) * t.quantity / t.leverage, 0) * 100
                        )
                    , 0) as avg_roi
                FROM trades t
            ";
            
            $conditions = [];
            $params = [];
            
            // Add exchange filter if provided
            if ($exchangeUserId !== null) {
                $conditions[] = "t.exchange_user_id = ?";
                $params[] = (int)$exchangeUserId;
            }
            
            // Add user filter if provided
            if ($userId !== null) {
                $conditions[] = "t.user_id = ?";
                $params[] = (int)$userId;
            }
            
            if (!empty($conditions)) {
                $sql .= " WHERE " . implode(" AND ", $conditions);
            }
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Ensure all fields have default values
            return [
                'total_trades' => (int)($result['total_trades'] ?? 0),
                'open_trades' => (int)($result['open_trades'] ?? 0),
                'partial_tp_trades' => (int)($result['partial_tp_trades'] ?? 0),
                'tp_trades' => (int)($result['tp_trades'] ?? 0),
                'sl_trades' => (int)($result['sl_trades'] ?? 0),
                'manual_closed_trades' => (int)($result['manual_closed_trades'] ?? 0),
                'failed_trades' => (int)($result['failed_trades'] ?? 0),
                'winning_trades' => (int)($result['winning_trades'] ?? 0),
                'losing_trades' => (int)($result['losing_trades'] ?? 0),
                'total_pnl' => (float)($result['total_pnl'] ?? 0),
                'combined_pnl' => (float)($result['combined_pnl'] ?? 0),
                'total_unrealized_pnl' => (float)($result['total_unrealized_pnl'] ?? 0),
                'avg_roi' => (float)($result['avg_roi'] ?? 0),
                'total_roi' => (float)($result['total_roi'] ?? 0)
            ];
        } catch (\Exception $e) {
            error_log("Trade Model Error (getTradeStatistics): " . $e->getMessage());
            return [
                'total_trades' => 0,
                'open_trades' => 0,
                'partial_tp_trades' => 0,
                'tp_trades' => 0,
                'sl_trades' => 0,
                'manual_closed_trades' => 0,
                'failed_trades' => 0,
                'winning_trades' => 0,
                'losing_trades' => 0,
                'total_pnl' => 0,
                'combined_pnl' => 0,
                'avg_roi' => 0,
                'total_roi' => 0
            ];
        }
    }
    
    /**
     * Get trades by status
     * @param string $status Trade status
     * @param int|null $userId Filter by user ID
     * @param int|null $limit Limit number of results
     * @return array Array of trades
     */
    public function getTradesByStatus($status, $userId = null, $limit = null) {
        try {
            $sql = "
                SELECT 
                    t.*,
                    ue.exchange_name,
                    ue.nickname as exchange_nickname,
                    ue.environment,
                    u.username
                FROM trades t
                INNER JOIN user_exchanges ue ON t.exchange_user_id = ue.id
                INNER JOIN users u ON t.user_id = u.id
                WHERE t.status = ?
            ";
            
            $params = [$status];
            
            if ($userId !== null) {
                $sql .= " AND t.user_id = ?";
                $params[] = (int)$userId;
            }
            
            $sql .= " ORDER BY t.created_at DESC";
            
            if ($limit !== null) {
                $sql .= " LIMIT " . (int)$limit;
            }
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (\Exception $e) {
            error_log("Trade Model Error (getTradesByStatus): " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get trades by exchange user ID
     * @param int $exchangeUserId Exchange user ID
     * @param int|null $limit Limit number of results
     * @return array Array of trades
     */
    public function getTradesByUserExchange($exchangeUserId, $limit = null) {
        try {
            $sql = "
                SELECT 
                    t.*,
                    ue.exchange_name,
                    ue.nickname as exchange_nickname,
                    ue.environment,
                    u.username
                FROM trades t
                INNER JOIN user_exchanges ue ON t.exchange_user_id = ue.id
                INNER JOIN users u ON t.user_id = u.id
                WHERE t.exchange_user_id = ?
                ORDER BY t.created_at DESC
            ";
            
            if ($limit !== null) {
                $sql .= " LIMIT " . (int)$limit;
            }
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([(int)$exchangeUserId]);
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (\Exception $e) {
            error_log("Trade Model Error (getTradesByUserExchange): " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Create a new trade
     * @param array $data Trade data
     * @return int|bool Trade ID on success, false on failure
     */
    public function createTrade($data) {
        try {
            $fields = [
                'user_id',
                'exchange_user_id',
                'symbol',
                'side',
                'direction',
                'order_id',
                'quantity',
                'entry_price',
                'leverage',
                'tp1_target_roi',
                'tp1_target_price',
                'tp2_target_roi',
                'tp2_target_price',
                'sl_target_roi',
                'sl_target_price',
                'current_sl_price',
                'status',
                'confidence',
                'signal_source'
            ];
            
            $values = [];
            $insertFields = [];
            
            foreach ($fields as $field) {
                if (isset($data[$field])) {
                    $insertFields[] = $field;
                    $values[] = $data[$field];
                }
            }
            
            $placeholders = str_repeat('?,', count($insertFields) - 1) . '?';
            
            $sql = "INSERT INTO trades (" . implode(',', $insertFields) . ") VALUES ({$placeholders})";
            $stmt = $this->db->prepare($sql);
            $stmt->execute($values);
            
            return $this->db->lastInsertId();
        } catch (\Exception $e) {
            error_log("Trade Model Error (createTrade): " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Update trade
     * @param int $id Trade ID
     * @param array $data Trade data to update
     * @return bool Success status
     */
    public function updateTrade($id, $data) {
        try {
            $fields = [];
            $values = [];
            
            $allowedFields = [
                'status',
                'quantity_remaining',
                'quantity_closed',
                'realized_pnl',
                'unrealized_pnl',
                'current_roi',
                'current_sl_price',
                'tp1_hit_at',
                'tp2_hit_at',
                'closed_at',
                'order_filled_at',
                'actual_entry_price',
                'position_opened_at',
                'close_reason'
            ];
            
            foreach ($allowedFields as $field) {
                if (isset($data[$field])) {
                    $fields[] = "{$field} = ?";
                    $values[] = $data[$field];
                }
            }
            
            if (empty($fields)) {
                return false;
            }
            
            // Always update updated_at
            $fields[] = "updated_at = NOW()";
            $values[] = (int)$id;
            
            $sql = "UPDATE trades SET " . implode(', ', $fields) . " WHERE id = ?";
            $stmt = $this->db->prepare($sql);
            
            return $stmt->execute($values);
        } catch (\Exception $e) {
            error_log("Trade Model Error (updateTrade): " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get active trades (OPEN or PENDING status)
     * @param int|null $userId Filter by user ID
     * @return array Array of active trades
     */
    public function getActiveTrades($userId = null) {
        try {
            $sql = "
                SELECT 
                    t.*,
                    ue.exchange_name,
                    ue.nickname as exchange_nickname,
                    ue.environment,
                    u.username
                FROM trades t
                INNER JOIN user_exchanges ue ON t.exchange_user_id = ue.id
                INNER JOIN users u ON t.user_id = u.id
                WHERE t.status IN ('OPEN', 'PENDING', 'PARTIAL_TP')
            ";
            
            $params = [];
            
            if ($userId !== null) {
                $sql .= " AND t.user_id = ?";
                $params[] = (int)$userId;
            }
            
            $sql .= " ORDER BY t.created_at DESC";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (\Exception $e) {
            error_log("Trade Model Error (getActiveTrades): " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get closed trades
     * @param int|null $userId Filter by user ID
     * @param int|null $limit Limit number of results
     * @return array Array of closed trades
     */
    public function getClosedTrades($userId = null, $limit = null) {
        try {
            $sql = "
                SELECT 
                    t.*,
                    ue.exchange_name,
                    ue.nickname as exchange_nickname,
                    ue.environment,
                    u.username
                FROM trades t
                INNER JOIN user_exchanges ue ON t.exchange_user_id = ue.id
                INNER JOIN users u ON t.user_id = u.id
                WHERE t.status IN ('CLOSED_TP', 'CLOSED_TP2', 'CLOSED_SL', 'CLOSED_TRAILING', 'CLOSED_MANUAL', 'FAILED')
            ";
            
            $params = [];
            
            if ($userId !== null) {
                $sql .= " AND t.user_id = ?";
                $params[] = (int)$userId;
            }
            
            $sql .= " ORDER BY t.closed_at DESC";
            
            if ($limit !== null) {
                $sql .= " LIMIT " . (int)$limit;
            }
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (\Exception $e) {
            error_log("Trade Model Error (getClosedTrades): " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get pending/limit orders
     * @param int|null $userId Filter by user ID
     * @return array Array of pending orders
     */
    public function getPendingOrders($userId = null) {
        try {
            $sql = "
                SELECT 
                    t.*,
                    ue.exchange_name,
                    ue.nickname as exchange_nickname,
                    ue.environment,
                    u.username
                FROM trades t
                INNER JOIN user_exchanges ue ON t.exchange_user_id = ue.id
                INNER JOIN users u ON t.user_id = u.id
                WHERE t.status = 'PENDING' AND t.order_filled_at IS NULL
            ";
            
            $params = [];
            
            if ($userId !== null) {
                $sql .= " AND t.user_id = ?";
                $params[] = (int)$userId;
            }
            
            $sql .= " ORDER BY t.created_at DESC";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (\Exception $e) {
            error_log("Trade Model Error (getPendingOrders): " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get trades for DataTables AJAX with pagination, search, and sorting
     */
    public function getTradesForDataTable($params) {
        try {
            // Base query with JOIN to user_exchanges for exchange name
            $baseQuery = "FROM trades t 
                         INNER JOIN user_exchanges ue ON t.exchange_user_id = ue.id";
            
            $queryParams = [];
            $whereConditions = [];
            
            // User filter (required)
            $whereConditions[] = "t.user_id = ?";
            $queryParams[] = (int)$params['userId'];
            
            // Exchange filter (optional)
            if (isset($params['exchangeId']) && $params['exchangeId'] !== null) {
                $whereConditions[] = "t.exchange_user_id = ?";
                $queryParams[] = (int)$params['exchangeId'];
            }

            // Status filter (optional)
            $statusFilter = $params['statusFilter'] ?? 'filled';
            if ($statusFilter === 'filled') {
                $whereConditions[] = "t.status NOT IN ('PENDING', 'CANCELLED_TIMEOUT')";
            } elseif ($statusFilter === 'active') {
                $whereConditions[] = "t.status IN ('OPEN', 'PARTIAL_TP')";
            } elseif ($statusFilter === 'closed') {
                $whereConditions[] = "(t.status LIKE 'CLOSED%' OR t.status = 'FAILED')";
            } elseif ($statusFilter === 'pending') {
                $whereConditions[] = "t.status = 'PENDING'";
            } elseif ($statusFilter === 'timedout') {
                $whereConditions[] = "t.status = 'CANCELLED_TIMEOUT'";
            }

            // Search filtering
            if (!empty($params['search'])) {
                $searchTerm = '%' . $params['search'] . '%';
                $whereConditions[] = "(t.symbol LIKE ? OR t.direction LIKE ? OR t.status LIKE ? OR ue.exchange_name LIKE ?)";
                $queryParams = array_merge($queryParams, [$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
            }
            
            // Apply WHERE conditions
            $whereClause = !empty($whereConditions) ? " WHERE " . implode(" AND ", $whereConditions) : "";
            
            // Count query for filtered results
            $countQuery = "SELECT COUNT(*) as total " . $baseQuery . $whereClause;
            $stmt = $this->db->prepare($countQuery);
            $stmt->execute($queryParams);
            $totalFiltered = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

            // Aggregate stats for ALL filtered records (used by frontend stat cards)
            $statsQuery = "SELECT
                    SUM(CASE
                        WHEN t.status LIKE 'CLOSED%' OR t.status = 'FAILED'
                            THEN COALESCE(t.realized_pnl, 0)
                        ELSE COALESCE(t.unrealized_pnl, 0)
                    END) as total_pnl,
                    SUM(
                        CASE WHEN t.leverage > 0 AND t.entry_price > 0
                            THEN t.entry_price * t.quantity / t.leverage
                            ELSE 0
                        END
                    ) as total_margin,
                    AVG(t.current_roi) as avg_roi,
                    COUNT(*) as trade_count
                " . $baseQuery . $whereClause;
            $stmt = $this->db->prepare($statsQuery);
            $stmt->execute($queryParams);
            $aggregateStats = $stmt->fetch(PDO::FETCH_ASSOC);

            // Count query for total results (with user filter only)
            $totalCountQuery = "SELECT COUNT(*) as total FROM trades t WHERE t.user_id = ?";
            $stmt = $this->db->prepare($totalCountQuery);
            $stmt->execute([(int)$params['userId']]);
            $totalRecords = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
            
            // Data query with all columns
            $dataQuery = "SELECT t.*, 
                                ue.exchange_name,
                                ue.nickname as exchange_nickname,
                                ue.environment
                         " . $baseQuery . $whereClause;
            
            // Sorting
            $orderColumn = $params['orderColumn'] ?? 'created_at';
            $orderDir = $params['orderDir'] ?? 'DESC';
            
            // Map column names to table aliases
            $columnMap = [
                'exchange_name' => 'ue.exchange_name',
                'pnl' => 't.realized_pnl',
                'roi' => 't.current_roi'
            ];
            
            $sortColumn = $columnMap[$orderColumn] ?? "t.{$orderColumn}";
            $dataQuery .= " ORDER BY {$sortColumn} {$orderDir}, t.id DESC";
            
            // Pagination
            $dataQuery .= " LIMIT ? OFFSET ?";
            $queryParams[] = (int)$params['length'];
            $queryParams[] = (int)$params['start'];
            
            // Get data
            $stmt = $this->db->prepare($dataQuery);
            $stmt->execute($queryParams);
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            return [
                'data' => $data,
                'recordsTotal' => $totalRecords,
                'recordsFiltered' => $totalFiltered,
                'stats' => [
                    'total_pnl'    => floatval($aggregateStats['total_pnl'] ?? 0),
                    'total_margin' => floatval($aggregateStats['total_margin'] ?? 0),
                    'avg_roi'      => floatval($aggregateStats['avg_roi'] ?? 0),
                    'trade_count'  => intval($aggregateStats['trade_count'] ?? 0),
                ]
            ];
        } catch (\Exception $e) {
            error_log("Trade Model Error (getTradesForDataTable): " . $e->getMessage());
            return [
                'data' => [],
                'recordsTotal' => 0,
                'recordsFiltered' => 0
            ];
        }
    }

    /**
     * Get analytics data for the Analytics page
     *
     * @param int         $userId  The user to scope all queries to
     * @param string      $groupBy 'day' | 'week' | 'month'
     * @param string|null $from    Date string (Y-m-d). Defaults to 12 months ago.
     * @param string|null $to      Date string (Y-m-d). Defaults to today.
     * @return array
     */
    public function getAnalyticsData(int $userId, string $groupBy = 'month', ?string $from = null, ?string $to = null): array {
        // Sanitize & default date range
        $to   = $to   ? date('Y-m-d', strtotime($to))   : date('Y-m-d');
        $from = $from ? date('Y-m-d', strtotime($from))  : date('Y-m-d', strtotime('-12 months', strtotime($to)));

        // Build the period grouping expression
        switch ($groupBy) {
            case '1hour':
                $periodExpr  = "DATE_FORMAT(closed_at, '%Y-%m-%d %H:00')";
                $labelExpr   = "DATE_FORMAT(MIN(closed_at), '%d %b %H:00')";
                break;
            case '2hour':
                $periodExpr  = "CONCAT(DATE(closed_at), ' ', LPAD(FLOOR(HOUR(closed_at)/2)*2,2,'0'), ':00')";
                $labelExpr   = "CONCAT(DATE_FORMAT(MIN(closed_at), '%d %b '), LPAD(FLOOR(HOUR(MIN(closed_at))/2)*2,2,'0'), ':00')";
                break;
            case '4hour':
                $periodExpr  = "CONCAT(DATE(closed_at), ' ', LPAD(FLOOR(HOUR(closed_at)/4)*4,2,'0'), ':00')";
                $labelExpr   = "CONCAT(DATE_FORMAT(MIN(closed_at), '%d %b '), LPAD(FLOOR(HOUR(MIN(closed_at))/4)*4,2,'0'), ':00')";
                break;
            case '6hour':
                $periodExpr  = "CONCAT(DATE(closed_at), ' ', LPAD(FLOOR(HOUR(closed_at)/6)*6,2,'0'), ':00')";
                $labelExpr   = "CONCAT(DATE_FORMAT(MIN(closed_at), '%d %b '), LPAD(FLOOR(HOUR(MIN(closed_at))/6)*6,2,'0'), ':00')";
                break;
            case 'day':
                $periodExpr  = "DATE(closed_at)";
                $labelExpr   = "DATE_FORMAT(closed_at, '%d %b %Y')";
                break;
            case 'week':
                $periodExpr  = "DATE_FORMAT(closed_at, '%x-%v')";   // ISO year-week
                $labelExpr   = "DATE_FORMAT(MIN(closed_at), 'Wk %v %Y')";
                break;
            default: // month
                $periodExpr  = "DATE_FORMAT(closed_at, '%Y-%m')";
                $labelExpr   = "DATE_FORMAT(MIN(closed_at), '%b %Y')";
                break;
        }

        $baseWhere = "user_id = ? AND status LIKE 'CLOSED%' AND closed_at BETWEEN ? AND ?";
        $baseParams = [$userId, $from . ' 00:00:00', $to . ' 23:59:59'];

        $result = [];

        try {
            // -------------------------------------------------------
            // G1 – Max PnL per period
            // -------------------------------------------------------
            $rows = $this->db->prepare("
                SELECT {$labelExpr} AS label, {$periodExpr} AS period_key,
                       MAX(realized_pnl) AS max_pnl
                FROM trades
                WHERE {$baseWhere}
                GROUP BY period_key
                ORDER BY period_key ASC
            ");
            $rows->execute($baseParams);
            $result['g1_max_pnl'] = $rows->fetchAll(PDO::FETCH_ASSOC);

            // -------------------------------------------------------
            // G2 – Max PnL per pair (top 20)
            // -------------------------------------------------------
            $rows = $this->db->prepare("
                SELECT symbol, MAX(realized_pnl) AS max_pnl
                FROM trades
                WHERE {$baseWhere}
                GROUP BY symbol
                ORDER BY max_pnl DESC
                LIMIT 20
            ");
            $rows->execute($baseParams);
            $result['g2_max_pnl_pair'] = $rows->fetchAll(PDO::FETCH_ASSOC);

            // -------------------------------------------------------
            // G3 – Avg PnL per period
            // -------------------------------------------------------
            $rows = $this->db->prepare("
                SELECT {$labelExpr} AS label, {$periodExpr} AS period_key,
                       AVG(realized_pnl) AS avg_pnl
                FROM trades
                WHERE {$baseWhere}
                GROUP BY period_key
                ORDER BY period_key ASC
            ");
            $rows->execute($baseParams);
            $result['g3_avg_pnl'] = $rows->fetchAll(PDO::FETCH_ASSOC);

            // -------------------------------------------------------
            // G4 – Avg ROI per period
            // -------------------------------------------------------
            $rows = $this->db->prepare("
                SELECT {$labelExpr} AS label, {$periodExpr} AS period_key,
                       AVG(current_roi) AS avg_roi
                FROM trades
                WHERE {$baseWhere}
                GROUP BY period_key
                ORDER BY period_key ASC
            ");
            $rows->execute($baseParams);
            $result['g4_avg_roi'] = $rows->fetchAll(PDO::FETCH_ASSOC);

            // -------------------------------------------------------
            // G5 – Max ROI per period
            // -------------------------------------------------------
            $rows = $this->db->prepare("
                SELECT {$labelExpr} AS label, {$periodExpr} AS period_key,
                       MAX(current_roi) AS max_roi
                FROM trades
                WHERE {$baseWhere}
                GROUP BY period_key
                ORDER BY period_key ASC
            ");
            $rows->execute($baseParams);
            $result['g5_max_roi'] = $rows->fetchAll(PDO::FETCH_ASSOC);

            // -------------------------------------------------------
            // G6 – Max ROI per pair (top 20)
            // -------------------------------------------------------
            $rows = $this->db->prepare("
                SELECT symbol, MAX(current_roi) AS max_roi
                FROM trades
                WHERE {$baseWhere}
                GROUP BY symbol
                ORDER BY max_roi DESC
                LIMIT 20
            ");
            $rows->execute($baseParams);
            $result['g6_max_roi_pair'] = $rows->fetchAll(PDO::FETCH_ASSOC);

            // -------------------------------------------------------
            // G7 – Avg ROI per period (custom-range emphasis)
            //      Same query as G4; returned separately for chart independence
            // -------------------------------------------------------
            $rows = $this->db->prepare("
                SELECT {$labelExpr} AS label, {$periodExpr} AS period_key,
                       AVG(current_roi) AS avg_roi,
                       COUNT(*) AS trade_count
                FROM trades
                WHERE {$baseWhere}
                GROUP BY period_key
                ORDER BY period_key ASC
            ");
            $rows->execute($baseParams);
            $result['g7_avg_roi_filtered'] = $rows->fetchAll(PDO::FETCH_ASSOC);

            // -------------------------------------------------------
            // D1 – Max Drawdown per period (most negative = worst)
            // -------------------------------------------------------
            $rows = $this->db->prepare("
                SELECT {$labelExpr} AS label, {$periodExpr} AS period_key,
                       MIN(max_drawdown) AS worst_drawdown
                FROM trades
                WHERE {$baseWhere} AND max_drawdown IS NOT NULL
                GROUP BY period_key
                ORDER BY period_key ASC
            ");
            $rows->execute($baseParams);
            $result['d1_max_drawdown'] = $rows->fetchAll(PDO::FETCH_ASSOC);

            // -------------------------------------------------------
            // D2 – Average Drawdown per period
            // -------------------------------------------------------
            $rows = $this->db->prepare("
                SELECT {$labelExpr} AS label, {$periodExpr} AS period_key,
                       AVG(max_drawdown) AS avg_drawdown
                FROM trades
                WHERE {$baseWhere} AND max_drawdown IS NOT NULL
                GROUP BY period_key
                ORDER BY period_key ASC
            ");
            $rows->execute($baseParams);
            $result['d2_avg_drawdown'] = $rows->fetchAll(PDO::FETCH_ASSOC);

            // -------------------------------------------------------
            // D3 – Best Max Drawdown per period (nearest to 0)
            // -------------------------------------------------------
            $rows = $this->db->prepare("
                SELECT {$labelExpr} AS label, {$periodExpr} AS period_key,
                       MAX(max_drawdown) AS best_drawdown
                FROM trades
                WHERE {$baseWhere} AND max_drawdown IS NOT NULL
                GROUP BY period_key
                ORDER BY period_key ASC
            ");
            $rows->execute($baseParams);
            $result['d3_best_drawdown'] = $rows->fetchAll(PDO::FETCH_ASSOC);

            // -------------------------------------------------------
            // L1 – Best Lowest ROI per period (MAX = nearest to 0)
            // -------------------------------------------------------
            $rows = $this->db->prepare("
                SELECT {$labelExpr} AS label, {$periodExpr} AS period_key,
                       MAX(lowest_roi) AS best_lowest_roi
                FROM trades
                WHERE {$baseWhere} AND lowest_roi IS NOT NULL
                GROUP BY period_key
                ORDER BY period_key ASC
            ");
            $rows->execute($baseParams);
            $result['l1_best_lowest_roi'] = $rows->fetchAll(PDO::FETCH_ASSOC);

            // -------------------------------------------------------
            // L2 – Avg Lowest ROI per period
            // -------------------------------------------------------
            $rows = $this->db->prepare("
                SELECT {$labelExpr} AS label, {$periodExpr} AS period_key,
                       AVG(lowest_roi) AS avg_lowest_roi
                FROM trades
                WHERE {$baseWhere} AND lowest_roi IS NOT NULL
                GROUP BY period_key
                ORDER BY period_key ASC
            ");
            $rows->execute($baseParams);
            $result['l2_avg_lowest_roi'] = $rows->fetchAll(PDO::FETCH_ASSOC);

            // -------------------------------------------------------
            // L3 – Worst Lowest ROI per period (MIN = most negative)
            // -------------------------------------------------------
            $rows = $this->db->prepare("
                SELECT {$labelExpr} AS label, {$periodExpr} AS period_key,
                       MIN(lowest_roi) AS worst_lowest_roi
                FROM trades
                WHERE {$baseWhere} AND lowest_roi IS NOT NULL
                GROUP BY period_key
                ORDER BY period_key ASC
            ");
            $rows->execute($baseParams);
            $result['l3_worst_lowest_roi'] = $rows->fetchAll(PDO::FETCH_ASSOC);

            // -------------------------------------------------------
            // D4 – Worst Drawdown per pair (most negative, top 20)
            // -------------------------------------------------------
            $rows = $this->db->prepare("
                SELECT symbol, MIN(max_drawdown) AS worst_drawdown
                FROM trades
                WHERE {$baseWhere} AND max_drawdown IS NOT NULL
                GROUP BY symbol
                ORDER BY worst_drawdown ASC
                LIMIT 20
            ");
            $rows->execute($baseParams);
            $result['d4_worst_drawdown_pair'] = $rows->fetchAll(PDO::FETCH_ASSOC);

            // -------------------------------------------------------
            // D5 – Avg Drawdown per pair
            // -------------------------------------------------------
            $rows = $this->db->prepare("
                SELECT symbol, AVG(max_drawdown) AS avg_drawdown
                FROM trades
                WHERE {$baseWhere} AND max_drawdown IS NOT NULL
                GROUP BY symbol
                ORDER BY avg_drawdown ASC
                LIMIT 20
            ");
            $rows->execute($baseParams);
            $result['d5_avg_drawdown_pair'] = $rows->fetchAll(PDO::FETCH_ASSOC);

            // -------------------------------------------------------
            // D6 – Best Drawdown per pair (nearest to 0)
            // -------------------------------------------------------
            $rows = $this->db->prepare("
                SELECT symbol, MAX(max_drawdown) AS best_drawdown
                FROM trades
                WHERE {$baseWhere} AND max_drawdown IS NOT NULL
                GROUP BY symbol
                ORDER BY best_drawdown DESC
                LIMIT 20
            ");
            $rows->execute($baseParams);
            $result['d6_best_drawdown_pair'] = $rows->fetchAll(PDO::FETCH_ASSOC);

            // -------------------------------------------------------
            // L4 – Worst Lowest ROI per pair (most negative)
            // -------------------------------------------------------
            $rows = $this->db->prepare("
                SELECT symbol, MIN(lowest_roi) AS worst_lowest_roi
                FROM trades
                WHERE {$baseWhere} AND lowest_roi IS NOT NULL
                GROUP BY symbol
                ORDER BY worst_lowest_roi ASC
                LIMIT 20
            ");
            $rows->execute($baseParams);
            $result['l4_worst_lowest_roi_pair'] = $rows->fetchAll(PDO::FETCH_ASSOC);

            // -------------------------------------------------------
            // L5 – Avg Lowest ROI per pair
            // -------------------------------------------------------
            $rows = $this->db->prepare("
                SELECT symbol, AVG(lowest_roi) AS avg_lowest_roi
                FROM trades
                WHERE {$baseWhere} AND lowest_roi IS NOT NULL
                GROUP BY symbol
                ORDER BY avg_lowest_roi ASC
                LIMIT 20
            ");
            $rows->execute($baseParams);
            $result['l5_avg_lowest_roi_pair'] = $rows->fetchAll(PDO::FETCH_ASSOC);

            // -------------------------------------------------------
            // L6 – Best Lowest ROI per pair (nearest to 0)
            // -------------------------------------------------------
            $rows = $this->db->prepare("
                SELECT symbol, MAX(lowest_roi) AS best_lowest_roi
                FROM trades
                WHERE {$baseWhere} AND lowest_roi IS NOT NULL
                GROUP BY symbol
                ORDER BY best_lowest_roi DESC
                LIMIT 20
            ");
            $rows->execute($baseParams);
            $result['l6_best_lowest_roi_pair'] = $rows->fetchAll(PDO::FETCH_ASSOC);

            // -------------------------------------------------------
            // TD1 – Top 20 trades by worst max_drawdown (chart labels)
            // -------------------------------------------------------
            $rows = $this->db->prepare("
                SELECT id, symbol, direction,
                       DATE_FORMAT(closed_at, '%d %b %y') AS trade_date,
                       max_drawdown, lowest_roi,
                       realized_pnl, current_roi
                FROM trades
                WHERE {$baseWhere} AND max_drawdown IS NOT NULL
                ORDER BY max_drawdown ASC
                LIMIT 20
            ");
            $rows->execute($baseParams);
            $result['td1_worst_drawdown_trades'] = $rows->fetchAll(PDO::FETCH_ASSOC);

            // -------------------------------------------------------
            // TD2 – Top 20 trades by worst lowest_roi (chart labels)
            // -------------------------------------------------------
            $rows = $this->db->prepare("
                SELECT id, symbol, direction,
                       DATE_FORMAT(closed_at, '%d %b %y') AS trade_date,
                       max_drawdown, lowest_roi,
                       realized_pnl, current_roi
                FROM trades
                WHERE {$baseWhere} AND lowest_roi IS NOT NULL
                ORDER BY lowest_roi ASC
                LIMIT 20
            ");
            $rows->execute($baseParams);
            $result['td2_worst_lowest_roi_trades'] = $rows->fetchAll(PDO::FETCH_ASSOC);

            // -------------------------------------------------------
            // TD3 – All trades detail table (closed, full range)
            // -------------------------------------------------------
            $rows = $this->db->prepare("
                SELECT id, symbol, direction, status,
                       DATE_FORMAT(closed_at, '%Y-%m-%d') AS closed_date,
                       realized_pnl, current_roi,
                       max_drawdown, lowest_roi
                FROM trades
                WHERE {$baseWhere}
                ORDER BY closed_at DESC
            ");
            $rows->execute($baseParams);
            $result['td3_all_trades'] = $rows->fetchAll(PDO::FETCH_ASSOC);

        } catch (\Exception $e) {
            error_log("Trade Model Error (getAnalyticsData): " . $e->getMessage());
        }

        return $result;
    }
}
