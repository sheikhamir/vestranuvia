<?php

namespace App\Models;

use App\Core\Model;
use PDO;

/**
 * Volume Anomaly Signal Model
 * Handles all operations for volume_anomaly_signals table
 */
class VolumeAnomalySignal extends Model {
    
    protected $table = 'volume_anomaly_signals';
    
    /**
     * Get all signals ordered by most recent
     */
    public function getAllSignals() {
        $query = "SELECT * FROM {$this->table} ORDER BY detected_at DESC, created_at DESC";
        $stmt = $this->db->query($query);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get signals with pagination
     */
    public function getSignalsPaginated($limit = 50, $offset = 0) {
        $query = "SELECT * FROM {$this->table} 
                  ORDER BY detected_at DESC, created_at DESC 
                  LIMIT ? OFFSET ?";
        $stmt = $this->db->prepare($query);
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->bindValue(2, $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get summary statistics
     */
    public function getSummaryStats() {
        $stats = [];
        
        // Total signals
        $query = "SELECT COUNT(*) as total FROM {$this->table}";
        $stmt = $this->db->query($query);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $stats['total_signals'] = $result['total'] ?? 0;
        
        // Unique pairs
        $query = "SELECT COUNT(DISTINCT pair) as unique_pairs FROM {$this->table}";
        $stmt = $this->db->query($query);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $stats['unique_pairs'] = $result['unique_pairs'] ?? 0;
        
        // Signal type breakdown
        $query = "SELECT `signal`, COUNT(*) as count FROM {$this->table} GROUP BY `signal`";
        $stmt = $this->db->query($query);
        $signalCounts = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stats['long_signals'] = 0;
        $stats['short_signals'] = 0;
        foreach ($signalCounts as $row) {
            if ($row['signal'] === 'LONG') {
                $stats['long_signals'] = $row['count'];
            } elseif ($row['signal'] === 'SHORT') {
                $stats['short_signals'] = $row['count'];
            }
        }
        
        // Average confidence
        $query = "SELECT AVG(confidence) as avg_confidence FROM {$this->table}";
        $stmt = $this->db->query($query);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $stats['avg_confidence'] = round($result['avg_confidence'] ?? 0, 2);
        
        // High confidence signals (>= 80)
        $query = "SELECT COUNT(*) as high_confidence FROM {$this->table} WHERE confidence >= 80";
        $stmt = $this->db->query($query);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $stats['high_confidence_signals'] = $result['high_confidence'] ?? 0;
        
        // Signals by exchange
        $query = "SELECT exchange, COUNT(*) as count FROM {$this->table} GROUP BY exchange";
        $stmt = $this->db->query($query);
        $stats['by_exchange'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Recent signals (last 24 hours)
        $query = "SELECT COUNT(*) as recent FROM {$this->table} 
                  WHERE detected_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)";
        $stmt = $this->db->query($query);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $stats['signals_24h'] = $result['recent'] ?? 0;
        
        // Recent signals (last 7 days)
        $query = "SELECT COUNT(*) as recent FROM {$this->table} 
                  WHERE detected_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
        $stmt = $this->db->query($query);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $stats['signals_7d'] = $result['recent'] ?? 0;
        
        return $stats;
    }
    
    /**
     * Get daily signal counts for the last 8 days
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
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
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
     * Get filter options for UI
     */
    public function getFilterOptions() {
        $options = [];
        
        // Get unique pairs
        $query = "SELECT DISTINCT pair FROM {$this->table} ORDER BY pair";
        $stmt = $this->db->query($query);
        $options['pairs'] = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        // Get unique exchanges
        $query = "SELECT DISTINCT exchange FROM {$this->table} ORDER BY exchange";
        $stmt = $this->db->query($query);
        $options['exchanges'] = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        // Get unique timeframes
        $query = "SELECT DISTINCT timeframe FROM {$this->table} ORDER BY timeframe";
        $stmt = $this->db->query($query);
        $options['timeframes'] = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        // Get unique signals
        $query = "SELECT DISTINCT `signal` FROM {$this->table} ORDER BY `signal`";
        $stmt = $this->db->query($query);
        $options['signals'] = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        return $options;
    }
    
    /**
     * Get a signal by ID
     */
    public function getSignalById($id) {
        $query = "SELECT * FROM {$this->table} WHERE id = ?";
        $stmt = $this->db->prepare($query);
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get signals for a specific pair
     */
    public function getSignalsByPair($pair) {
        $query = "SELECT * FROM {$this->table} WHERE pair = ? ORDER BY detected_at DESC";
        $stmt = $this->db->prepare($query);
        $stmt->execute([$pair]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get latest signal for each pair
     */
    public function getLatestSignalsByPair() {
        $query = "SELECT * FROM {$this->table} t1
                  WHERE detected_at = (
                      SELECT MAX(detected_at) 
                      FROM {$this->table} t2 
                      WHERE t2.pair = t1.pair
                  )
                  ORDER BY detected_at DESC";
        $stmt = $this->db->query($query);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Search signals by various criteria
     */
    public function searchSignals($filters = []) {
        $conditions = [];
        $params = [];
        
        if (!empty($filters['pair'])) {
            $conditions[] = "pair = ?";
            $params[] = $filters['pair'];
        }
        
        if (!empty($filters['exchange'])) {
            $conditions[] = "exchange = ?";
            $params[] = $filters['exchange'];
        }
        
        if (!empty($filters['signal'])) {
            $conditions[] = "`signal` = ?";
            $params[] = $filters['signal'];
        }
        
        if (!empty($filters['min_confidence'])) {
            $conditions[] = "confidence >= ?";
            $params[] = $filters['min_confidence'];
        }
        
        if (!empty($filters['timeframe'])) {
            $conditions[] = "timeframe = ?";
            $params[] = $filters['timeframe'];
        }
        
        $whereClause = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';
        
        $query = "SELECT * FROM {$this->table} {$whereClause} ORDER BY detected_at DESC";
        $stmt = $this->db->prepare($query);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get the next signal (newer) by ID
     */
    public function getNextSignal($currentId) {
        $currentSignal = $this->getSignalById($currentId);
        if (!$currentSignal) {
            return null;
        }
        
        $query = "SELECT * FROM {$this->table} 
                  WHERE (detected_at > ? OR (detected_at = ? AND id > ?))
                  ORDER BY detected_at ASC, id ASC 
                  LIMIT 1";
        $stmt = $this->db->prepare($query);
        $stmt->execute([
            $currentSignal['detected_at'],
            $currentSignal['detected_at'],
            $currentId
        ]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get the previous signal (older) by ID
     */
    public function getPreviousSignal($currentId) {
        $currentSignal = $this->getSignalById($currentId);
        if (!$currentSignal) {
            return null;
        }
        
        $query = "SELECT * FROM {$this->table} 
                  WHERE (detected_at < ? OR (detected_at = ? AND id < ?))
                  ORDER BY detected_at DESC, id DESC 
                  LIMIT 1";
        $stmt = $this->db->prepare($query);
        $stmt->execute([
            $currentSignal['detected_at'],
            $currentSignal['detected_at'],
            $currentId
        ]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get paginated signals for DataTables server-side processing
     */
    public function getSignalsForDataTable($params) {
        // Base query
        $baseQuery = "FROM {$this->table}";
        $countQuery = "SELECT COUNT(*) as total " . $baseQuery;
        $dataQuery = "SELECT * " . $baseQuery;
        
        $queryParams = [];
        $whereConditions = [];
        
        // Timeframe filtering
        if (!empty($params['timeframes']) && is_array($params['timeframes'])) {
            $placeholders = str_repeat('?,', count($params['timeframes']) - 1) . '?';
            $whereConditions[] = "timeframe IN ($placeholders)";
            $queryParams = array_merge($queryParams, $params['timeframes']);
        }
        
        // Search filtering
        if (!empty($params['search'])) {
            $searchTerm = '%' . $params['search'] . '%';
            $whereConditions[] = "(pair LIKE ? OR exchange LIKE ? OR `signal` LIKE ? OR timeframe LIKE ?)";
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
        $totalFiltered = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        // Get total count (unfiltered)
        $stmt = $this->db->query("SELECT COUNT(*) as total FROM {$this->table}");
        $totalRecords = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        // Sorting
        $orderColumn = $params['orderColumn'] ?? 'detected_at';
        $orderDir = $params['orderDir'] ?? 'DESC';
        $dataQuery .= " ORDER BY {$orderColumn} {$orderDir}, id DESC";
        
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
            'recordsFiltered' => $totalFiltered
        ];
    }
}
