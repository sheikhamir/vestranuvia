<?php

namespace App\Models;

use App\Core\Model;
use PDO;

class SignalAnalysis extends Model {
    protected $table = 'signal_analysis';
    
    /**
     * Get analysis history for a signal
     */
    public function getBySignalId($signalId, $limit = 50) {
        $query = "SELECT * FROM {$this->table} 
                  WHERE signal_id = ? 
                  ORDER BY check_time DESC 
                  LIMIT ?";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute([$signalId, $limit]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get latest analysis for a signal
     */
    public function getLatestBySignalId($signalId) {
        $query = "SELECT * FROM {$this->table} 
                  WHERE signal_id = ? 
                  ORDER BY check_time DESC 
                  LIMIT 1";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute([$signalId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get score trends for a signal
     */
    public function getScoreTrends($signalId) {
        $query = "SELECT 
            check_time,
            total_score,
            volume_score,
            price_action_score,
            trend_score,
            order_flow_score,
            liquidity_score,
            pnl_percent
        FROM {$this->table} 
        WHERE signal_id = ? 
        ORDER BY check_time ASC";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute([$signalId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get average scores across all signals
     */
    public function getAverageScores() {
        $query = "SELECT 
            AVG(total_score) as avg_total,
            AVG(volume_score) as avg_volume,
            AVG(price_action_score) as avg_price_action,
            AVG(trend_score) as avg_trend,
            AVG(order_flow_score) as avg_order_flow,
            AVG(liquidity_score) as avg_liquidity
        FROM (
            SELECT signal_id, MAX(id) as latest_id
            FROM {$this->table}
            GROUP BY signal_id
        ) latest
        JOIN {$this->table} sa ON sa.id = latest.latest_id";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Create a new analysis record (queued)
     */
    public function createAnalysis($signalId) {
        $data = [
            'signal_id' => $signalId,
            'status' => 'queued',
            'logs' => null,
            'result' => null
        ];

        return $this->create($data);
    }

    /**
     * Append a log entry (stores JSON array of {ts, message})
     */
    public function appendLog($id, $message) {
        $row = $this->find($id);
        $logs = [];
        if (!empty($row['logs'])) {
            $logs = json_decode($row['logs'], true) ?? [];
        }
        $logs[] = ['ts' => time(), 'message' => $message];
        $this->update($id, ['logs' => json_encode($logs)]);
    }

    /**
     * Store final result and mark completed
     */
    public function setResult($id, $resultArray) {
        $this->update($id, ['result' => json_encode($resultArray), 'status' => 'completed']);
    }

    /**
     * Update status
     */
    public function setStatus($id, $status) {
        $this->update($id, ['status' => $status]);
    }

    /**
     * Get or create analysis settings for a signal
     */
    public function getOrCreateSettings($signalId) {
        $query = "SELECT * FROM {$this->table} WHERE signal_id = ? ORDER BY created_at DESC LIMIT 1";
        $stmt = $this->db->prepare($query);
        $stmt->execute([$signalId]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        
        if ($row) {
            return $row;
        }
        
        // Create default entry
        $id = $this->create([
            'signal_id' => $signalId,
            'status' => 'settings',
            'logs' => null,
            'result' => null
        ]);
        
        return $this->find($id);
    }

    /**
     * Save custom TP/SL settings
     */
    public function saveCustomSettings($signalId, $tpPrice, $tpPercent, $slPrice, $slPercent) {
        $existing = $this->getOrCreateSettings($signalId);
        
        $this->update($existing['id'], [
            'custom_tp_price' => $tpPrice,
            'custom_tp_percent' => $tpPercent,
            'custom_sl_price' => $slPrice,
            'custom_sl_percent' => $slPercent
        ]);
        
        return $this->find($existing['id']);
    }
}
