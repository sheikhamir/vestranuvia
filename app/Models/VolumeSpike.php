<?php

namespace App\Models;

use App\Core\Model;

/**
 * VolumeSpike Model
 * Handles volume spike detection data
 */
class VolumeSpike extends Model {
    
    protected $table = 'volume_spikes';
    
    /**
     * Get all active volume spikes
     */
    public function getActiveSpikes($limit = 100) {
        $sql = "SELECT * FROM {$this->table} 
                WHERE status = 'ACTIVE' 
                ORDER BY detected_at DESC 
                LIMIT :limit";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }
    
    /**
     * Get all spikes with filtering
     */
    public function getAllSpikes($filters = []) {
        $sql = "SELECT * FROM {$this->table} WHERE 1=1";
        $params = [];
        
        // Filter by status
        if (!empty($filters['status'])) {
            $sql .= " AND status = :status";
            $params[':status'] = $filters['status'];
        }
        
        // Filter by candle size
        if (!empty($filters['candle_size'])) {
            $sql .= " AND candle_size = :candle_size";
            $params[':candle_size'] = $filters['candle_size'];
        }
        
        // Filter by severity
        if (!empty($filters['severity'])) {
            $sql .= " AND severity = :severity";
            $params[':severity'] = $filters['severity'];
        }
        
        // Filter by exchange
        if (!empty($filters['exchange'])) {
            $sql .= " AND exchange = :exchange";
            $params[':exchange'] = $filters['exchange'];
        }
        
        $sql .= " ORDER BY detected_at DESC";
        
        $stmt = $this->db->prepare($sql);
        
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        
        $stmt->execute();
        
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }
    
    /**
     * Get spike by ID
     */
    public function getById($id) {
        $sql = "SELECT * FROM {$this->table} WHERE id = :id";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':id', $id, \PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetch(\PDO::FETCH_ASSOC);
    }
    
    /**
     * Get all spikes for a specific pair (for chart markers)
     */
    public function getAllSpikesForPair($pair) {
        $sql = "SELECT id, pair, exchange, candle_size, actual_spike_ratio, 
                       current_price, created_at, severity, status,
                       latest_volume, volume_24h_millions
                FROM {$this->table} 
                WHERE pair = :pair
                ORDER BY created_at ASC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':pair', $pair);
        
        $stmt->execute();
        
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }
    
    /**
     * Get price history for a specific pair
     */
    public function getPriceHistory($pairNormalized, $candleSize, $limit = 100) {
        $sql = "SELECT current_price, detected_at, actual_spike_ratio, severity 
                FROM {$this->table} 
                WHERE pair_normalized = :pair 
                AND candle_size = :candle_size 
                ORDER BY detected_at ASC 
                LIMIT :limit";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':pair', $pairNormalized);
        $stmt->bindValue(':candle_size', $candleSize);
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }
    
    /**
     * Get summary statistics
     */
    public function getSummaryStats() {
        $tableName = $this->table;
        $sql = "SELECT 
                    COUNT(*) as total_spikes,
                    COUNT(DISTINCT pair) as unique_pairs,
                    COUNT(CASE WHEN status = 'ACTIVE' THEN 1 END) as active_spikes,
                    COUNT(CASE WHEN severity = 'EXTREME' THEN 1 END) as extreme_spikes,
                    AVG(actual_spike_ratio) as avg_spike_ratio,
                    MAX(actual_spike_ratio) as max_spike_ratio,
                    (SELECT COUNT(*) FROM $tableName) as lifetime_total_spikes,
                    (SELECT COUNT(DISTINCT pair) FROM $tableName) as lifetime_unique_pairs
                FROM $tableName
                WHERE detected_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)";
        
        $stmt = $this->db->query($sql);
        
        return $stmt->fetch(\PDO::FETCH_ASSOC);
    }
    
    /**
     * Get daily spike counts for the last 8 days
     * Version: 2.4 - Fixed timezone mismatch between PHP and MySQL
     */
    public function getDailyStats() {
        // Use UTC for consistency between PHP and MySQL
        $endDate = gmdate('Y-m-d'); // Today in UTC
        $startDate = gmdate('Y-m-d', strtotime('-8 days')); // 8 days ago in UTC
        
        $sql = "SELECT 
                    DATE(detected_at) as date,
                    COUNT(*) as count
                FROM {$this->table}
                WHERE DATE(detected_at) >= :start_date
                  AND DATE(detected_at) < :end_date
                GROUP BY DATE(detected_at)
                ORDER BY date ASC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':start_date', $startDate);
        $stmt->bindValue(':end_date', $endDate);
        $stmt->execute();
        $results = $stmt->fetchAll(\PDO::FETCH_ASSOC);
        
        // Fill in missing days with zero counts for the last 8 complete days
        $dailyData = [];
        for ($i = 8; $i >= 1; $i--) {
            $date = gmdate('Y-m-d', strtotime("-$i days"));
            $dailyData[$date] = 0;
        }
        
        // Only update dates that exist in our pre-filled array
        foreach ($results as $row) {
            if (isset($dailyData[$row['date']])) {
                $dailyData[$row['date']] = (int)$row['count'];
            }
        }
        
        return $dailyData;
    }
    
    /**
     * Get daily spike counts per timeframe for the last 8 days
     * Updated: 2026-02-15 08:10 - Fixed timezone mismatch
     */
    public function getDailyStatsByTimeframe() {
        $tableName = $this->table;
        
        // Use UTC for consistency
        $endDate = gmdate('Y-m-d'); // Today in UTC
        $startDate = gmdate('Y-m-d', strtotime('-8 days')); // 8 days ago in UTC
        
        // Get the last 8 COMPLETE days (excluding today)
        $sql = "SELECT 
                    DATE(detected_at) as date,
                    candle_size,
                    COUNT(*) as count
                FROM {$tableName}
                WHERE DATE(detected_at) >= :start_date
                  AND DATE(detected_at) < :end_date
                GROUP BY DATE(detected_at), candle_size
                ORDER BY date ASC, candle_size ASC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':start_date', $startDate);
        $stmt->bindValue(':end_date', $endDate);
        $stmt->execute();
        $results = $stmt->fetchAll(\PDO::FETCH_ASSOC);
    
        // Build exactly 8 dates using UTC
        $dateRange = [];
        for ($i = 8; $i >= 1; $i--) {
            $dateRange[] = gmdate('Y-m-d', strtotime("-{$i} days"));
        }
        
        // Initialize timeframe data structure
        $timeframeData = [];
        
        // Process database results
        foreach ($results as $row) {
            $timeframe = $row['candle_size'];
            $date = $row['date'];
            $count = (int)$row['count'];
            
            // Initialize timeframe array if not exists
            if (!isset($timeframeData[$timeframe])) {
                $timeframeData[$timeframe] = [];
                // Pre-fill all dates with 0
                foreach ($dateRange as $d) {
                    $timeframeData[$timeframe][$d] = 0;
                }
            }
            
            // Update with actual count if date is in our range
            if (in_array($date, $dateRange)) {
                $timeframeData[$timeframe][$date] = $count;
            }
        }
        
        return $timeframeData;
    }
    
    /**
     * Get available filters data
     */
    public function getFilterOptions() {
        $sql = "SELECT 
                    DISTINCT candle_size,
                    DISTINCT severity,
                    DISTINCT exchange,
                    DISTINCT status
                FROM {$this->table}";
        
        return [
            'candle_sizes' => ['3m', '5m', '15m', '1d'],
            'severities' => ['MODERATE', 'HIGH', 'VERY HIGH', 'EXTREME'],
            'statuses' => ['ACTIVE', 'STOPPED', 'ARCHIVED']
        ];
    }
    
    /**
     * Get paginated spikes for DataTables server-side processing
     */
    public function getSpikesForDataTable($params) {
        // Base query
        $baseQuery = "FROM {$this->table}";
        $countQuery = "SELECT COUNT(*) as total " . $baseQuery;
        $dataQuery = "SELECT * " . $baseQuery;
        
        $queryParams = [];
        $whereConditions = [];
        
        // Timeframe filtering
        if (!empty($params['timeframes']) && is_array($params['timeframes'])) {
            $placeholders = str_repeat('?,', count($params['timeframes']) - 1) . '?';
            $whereConditions[] = "candle_size IN ($placeholders)";
            $queryParams = array_merge($queryParams, $params['timeframes']);
        }
        
        // Search filtering
        if (!empty($params['search'])) {
            $searchTerm = '%' . $params['search'] . '%';
            $whereConditions[] = "(pair LIKE ? OR exchange LIKE ? OR candle_size LIKE ? OR severity LIKE ?)";
            $queryParams = array_merge($queryParams, [$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
        }
        
        // Apply WHERE conditions
        if (!empty($whereConditions)) {
            $whereClause = " WHERE " . implode(" AND ", $whereConditions);
            $countQuery .= $whereClause;
            $dataQuery .= $whereClause;
        }
        
        // Get total count (filtered)
        $stmt = $this->db->prepare($countQuery);
        $stmt->execute($queryParams);
        $totalFiltered = $stmt->fetch(\PDO::FETCH_ASSOC)['total'];
        
        // Get total count (unfiltered)
        $stmt = $this->db->query("SELECT COUNT(*) as total FROM {$this->table}");
        $totalRecords = $stmt->fetch(\PDO::FETCH_ASSOC)['total'];
        
        // Sorting
        $orderColumn = $params['orderColumn'] ?? 'detected_at';
        $orderDir = $params['orderDir'] ?? 'DESC';
        $dataQuery .= " ORDER BY {$orderColumn} {$orderDir}";
        
        // Pagination
        $dataQuery .= " LIMIT ? OFFSET ?";
        $queryParams[] = (int)$params['length'];
        $queryParams[] = (int)$params['start'];
        
        // Get data
        $stmt = $this->db->prepare($dataQuery);
        $stmt->execute($queryParams);
        $data = $stmt->fetchAll(\PDO::FETCH_ASSOC);
        
        return [
            'data' => $data,
            'recordsTotal' => $totalRecords,
            'recordsFiltered' => $totalFiltered
        ];
    }
}
