<?php

namespace App\Models;

use App\Core\Model;
use PDO;

class PriceAlert extends Model {
    protected $table = 'price_alerts';
    
    /**
     * Get all alerts for a specific user
     */
    public function getByUserId($userId) {
        $query = "SELECT * FROM {$this->table} WHERE user_id = ? ORDER BY created_at DESC";
        $stmt = $this->db->prepare($query);
        $stmt->execute([$userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get active alerts for a specific user
     */
    public function getActiveByUserId($userId) {
        $query = "SELECT * FROM {$this->table} 
                  WHERE user_id = ? AND is_active = 1 
                  ORDER BY created_at DESC";
        $stmt = $this->db->prepare($query);
        $stmt->execute([$userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get alert by ID and user ID (for security)
     */
    public function getByIdAndUser($alertId, $userId) {
        $query = "SELECT * FROM {$this->table} WHERE id = ? AND user_id = ?";
        $stmt = $this->db->prepare($query);
        $stmt->execute([$alertId, $userId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Create a new alert
     */
    public function createAlert($data) {
        $query = "INSERT INTO {$this->table} 
                  (user_id, pair, pair_type, condition_type, condition_value, frequency, is_active, created_at) 
                  VALUES (?, ?, ?, ?, ?, ?, 1, NOW())";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute([
            $data['user_id'],
            $data['pair'],
            $data['pair_type'],
            $data['condition_type'],
            $data['condition_value'],
            $data['frequency']
        ]);
        
        return $this->db->lastInsertId();
    }
    
    /**
     * Update alert
     */
    public function updateAlert($alertId, $userId, $data) {
        $query = "UPDATE {$this->table} 
                  SET pair = ?, pair_type = ?, condition_type = ?, condition_value = ?, frequency = ?, updated_at = NOW()
                  WHERE id = ? AND user_id = ?";
        
        $stmt = $this->db->prepare($query);
        return $stmt->execute([
            $data['pair'],
            $data['pair_type'],
            $data['condition_type'],
            $data['condition_value'],
            $data['frequency'],
            $alertId,
            $userId
        ]);
    }
    
    /**
     * Toggle alert active status
     */
    public function toggleActive($alertId, $userId) {
        $query = "UPDATE {$this->table} 
                  SET is_active = NOT is_active, updated_at = NOW()
                  WHERE id = ? AND user_id = ?";
        
        $stmt = $this->db->prepare($query);
        return $stmt->execute([$alertId, $userId]);
    }
    
    /**
     * Delete alert (only if it belongs to the user)
     */
    public function deleteAlert($alertId, $userId) {
        $query = "DELETE FROM {$this->table} WHERE id = ? AND user_id = ?";
        $stmt = $this->db->prepare($query);
        return $stmt->execute([$alertId, $userId]);
    }
    
    /**
     * Get alerts ready to be checked (active alerts)
     */
    public function getAlertsForProcessing() {
        $query = "SELECT * FROM {$this->table} WHERE is_active = 1";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get alert statistics for a user
     */
    public function getUserStats($userId) {
        $query = "SELECT 
                    COUNT(*) as total_alerts,
                    SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active_alerts,
                    SUM(trigger_count) as total_triggers,
                    MAX(last_triggered_at) as last_trigger_time
                  FROM {$this->table} 
                  WHERE user_id = ?";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute([$userId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Disable one-time alert after trigger
     */
    public function disableOneTimeAlert($alertId) {
        $query = "UPDATE {$this->table} 
                  SET is_active = 0, updated_at = NOW()
                  WHERE id = ? AND frequency = 'one-time'";
        
        $stmt = $this->db->prepare($query);
        return $stmt->execute([$alertId]);
    }
    
    /**
     * Get all active alerts across all users
     */
    public function getAllActive() {
        $query = "SELECT * FROM {$this->table} WHERE is_active = 1 ORDER BY created_at ASC";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Record alert trigger with price
     */
    public function recordTrigger($alertId, $triggeredPrice = null) {
        $query = "UPDATE {$this->table} 
                  SET last_triggered_at = NOW(), 
                      trigger_count = trigger_count + 1" .
                      ($triggeredPrice ? ", last_triggered_price = ?" : "") .
                  " WHERE id = ?";
        
        $stmt = $this->db->prepare($query);
        
        if ($triggeredPrice) {
            return $stmt->execute([$triggeredPrice, $alertId]);
        } else {
            return $stmt->execute([$alertId]);
        }
    }
    
    /**
     * Deactivate alert
     */
    public function deactivateAlert($alertId) {
        $query = "UPDATE {$this->table} SET is_active = 0, updated_at = NOW() WHERE id = ?";
        $stmt = $this->db->prepare($query);
        return $stmt->execute([$alertId]);
    }
    
    /**
     * Get paginated alerts for DataTables server-side processing
     */
    public function getAlertsForDataTable($userId, $params) {
        // Base query
        $baseQuery = "FROM {$this->table} WHERE user_id = ?";
        $countQuery = "SELECT COUNT(*) as total " . $baseQuery;
        $dataQuery = "SELECT * " . $baseQuery;
        
        $queryParams = [$userId];
        
        // Search filtering
        if (!empty($params['search'])) {
            $searchTerm = '%' . $params['search'] . '%';
            $searchCondition = " AND (pair LIKE ? OR condition_type LIKE ? OR frequency LIKE ?)";
            $countQuery .= $searchCondition;
            $dataQuery .= $searchCondition;
            $queryParams[] = $searchTerm;
            $queryParams[] = $searchTerm;
            $queryParams[] = $searchTerm;
        }
        
        // Get total count (filtered)
        $stmt = $this->db->prepare($countQuery);
        $stmt->execute($queryParams);
        $totalFiltered = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        // Get total count (unfiltered)
        $stmt = $this->db->prepare("SELECT COUNT(*) as total FROM {$this->table} WHERE user_id = ?");
        $stmt->execute([$userId]);
        $totalRecords = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        // Sorting
        $orderColumn = $params['orderColumn'] ?? 'created_at';
        $orderDir = $params['orderDir'] ?? 'DESC';
        $dataQuery .= " ORDER BY {$orderColumn} {$orderDir}";
        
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
