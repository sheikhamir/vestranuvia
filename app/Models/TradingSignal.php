<?php

namespace App\Models;

use App\Core\Model;
use PDO;

class TradingSignal extends Model {
    protected $table = 'trading_signals';
    
    /**
     * Get all active signals
     */
    public function getActiveSignals() {
        $query = "SELECT * FROM {$this->table} WHERE status = 'active' ORDER BY signal_time DESC";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get signal by signal_id
     */
    public function getBySignalId($signalId) {
        $query = "SELECT * FROM {$this->table} WHERE signal_id = ?";
        $stmt = $this->db->prepare($query);
        $stmt->execute([$signalId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get signals with latest analysis
     */
    public function getSignalsWithLatestAnalysis() {
        $query = "SELECT 
            ts.*,
            sa.total_score as latest_score,
            sa.pnl_percent as latest_pnl,
            sa.volume_zscore,
            sa.trend_direction,
            sa.momentum
        FROM {$this->table} ts
        LEFT JOIN signal_analysis sa ON ts.signal_id = sa.signal_id
        WHERE ts.status = 'active'
        AND sa.id = (
            SELECT MAX(id) FROM signal_analysis WHERE signal_id = ts.signal_id
        )
        ORDER BY ts.signal_time DESC";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get performance statistics
     */
    public function getPerformanceStats() {
        $query = "SELECT 
            COUNT(*) as total_signals,
            SUM(CASE WHEN status = 'target_hit' THEN 1 ELSE 0 END) as targets_hit,
            SUM(CASE WHEN status = 'stopped_out' THEN 1 ELSE 0 END) as stopped_out,
            SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active,
            AVG(CASE WHEN status = 'target_hit' THEN pnl_percent END) as avg_win_pnl,
            AVG(CASE WHEN status = 'stopped_out' THEN pnl_percent END) as avg_loss_pnl,
            ROUND((SUM(CASE WHEN status = 'target_hit' THEN 1 ELSE 0 END) / 
                   NULLIF(SUM(CASE WHEN status IN ('target_hit', 'stopped_out') THEN 1 ELSE 0 END), 0)) * 100, 2) as win_rate
        FROM {$this->table}";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get summary statistics for dashboard
     */
    public function getSummaryStats() {
        $query = "SELECT 
            COUNT(*) as total_signals,
            COUNT(DISTINCT symbol) as unique_pairs,
            SUM(CASE WHEN signal_time >= NOW() - INTERVAL 24 HOUR THEN 1 ELSE 0 END) as signals_24h,
            SUM(CASE WHEN signal_type = 'LONG' THEN 1 ELSE 0 END) as long_signals,
            SUM(CASE WHEN signal_type = 'SHORT' THEN 1 ELSE 0 END) as short_signals,
            AVG(confidence) as avg_confidence
        FROM {$this->table}";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get top performing signals
     */
    public function getTopPerformers($limit = 10) {
        $query = "SELECT * FROM {$this->table} 
                  WHERE status IN ('target_hit', 'stopped_out', 'trajectory_changed')
                  AND pnl_percent IS NOT NULL
                  ORDER BY pnl_percent DESC
                  LIMIT ?";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute([$limit]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get signals by exchange
     */
    public function getByExchange($exchange) {
        $query = "SELECT * FROM {$this->table} WHERE exchange = ? ORDER BY signal_time DESC";
        $stmt = $this->db->prepare($query);
        $stmt->execute([$exchange]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get signals by symbol
     */
    public function getBySymbol($symbol) {
        $query = "SELECT * FROM {$this->table} WHERE symbol = ? ORDER BY signal_time DESC";
        $stmt = $this->db->prepare($query);
        $stmt->execute([$symbol]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
