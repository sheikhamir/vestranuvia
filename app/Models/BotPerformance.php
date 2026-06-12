<?php

namespace App\Models;

use App\Core\Model;
use PDO;

class BotPerformance extends Model {
    protected $table = 'bot_performance';
    
    /**
     * Get performance by date range
     */
    public function getByDateRange($startDate, $endDate) {
        $query = "SELECT * FROM {$this->table} 
                  WHERE date BETWEEN ? AND ? 
                  ORDER BY date DESC";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute([$startDate, $endDate]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get latest performance
     */
    public function getLatestPerformance() {
        $query = "SELECT * FROM {$this->table} 
                  ORDER BY date DESC 
                  LIMIT 1";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get performance summary
     */
    public function getPerformanceSummary($days = 30) {
        $query = "SELECT 
            SUM(signals_generated) as total_signals,
            SUM(targets_hit) as total_targets_hit,
            SUM(stopped_out) as total_stopped_out,
            AVG(win_rate) as avg_win_rate,
            AVG(avg_pnl_percent) as overall_avg_pnl,
            MAX(best_trade_pnl) as best_trade,
            MIN(worst_trade_pnl) as worst_trade,
            AVG(avg_signal_score) as avg_score
        FROM {$this->table}
        WHERE date >= DATE_SUB(CURDATE(), INTERVAL ? DAY)";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute([$days]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get daily win rates
     */
    public function getDailyWinRates($days = 30) {
        $query = "SELECT 
            date,
            win_rate,
            signals_generated,
            targets_hit,
            stopped_out
        FROM {$this->table}
        WHERE date >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
        ORDER BY date ASC";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute([$days]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
