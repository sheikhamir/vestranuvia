<?php

namespace App\Models;

use App\Core\Model;
use PDO;

class TrajectoryAlert extends Model {
    protected $table = 'trajectory_alerts';
    
    /**
     * Get alerts for a signal
     */
    public function getBySignalId($signalId) {
        $query = "SELECT * FROM {$this->table} 
                  WHERE signal_id = ? 
                  ORDER BY alert_time DESC";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute([$signalId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get recent alerts
     */
    public function getRecentAlerts($limit = 20) {
        $query = "SELECT 
            ta.*,
            ts.symbol,
            ts.exchange,
            ts.direction
        FROM {$this->table} ta
        JOIN trading_signals ts ON ta.signal_id = ts.signal_id
        ORDER BY ta.alert_time DESC
        LIMIT ?";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute([$limit]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get critical alerts
     */
    public function getCriticalAlerts() {
        $query = "SELECT 
            ta.*,
            ts.symbol,
            ts.exchange,
            ts.direction,
            ts.current_price
        FROM {$this->table} ta
        JOIN trading_signals ts ON ta.signal_id = ts.signal_id
        WHERE ta.alert_type = 'CRITICAL'
        AND ts.status = 'active'
        ORDER BY ta.alert_time DESC";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get alert statistics
     */
    public function getAlertStats() {
        $query = "SELECT 
            COUNT(*) as total_alerts,
            SUM(CASE WHEN alert_type = 'CRITICAL' THEN 1 ELSE 0 END) as critical,
            SUM(CASE WHEN alert_type = 'WARNING' THEN 1 ELSE 0 END) as warnings,
            SUM(CASE WHEN alert_type = 'SUCCESS' THEN 1 ELSE 0 END) as success,
            SUM(CASE WHEN alert_type = 'STOPPED' THEN 1 ELSE 0 END) as stopped
        FROM {$this->table}
        WHERE DATE(alert_time) >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
