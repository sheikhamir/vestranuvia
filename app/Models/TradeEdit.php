<?php

namespace App\Models;

use App\Core\Model;

/**
 * TradeEdit Model
 * 
 * Manages the audit trail for manual edits to trade fields.
 * Tracks changes to: realized_pnl, current_roi, closed_at
 */
class TradeEdit extends Model
{
    protected $table = 'trade_edits';

    /**
     * Get complete edit history for a trade
     * 
     * @param int $tradeId
     * @return array All edits ordered by most recent first
     */
    public function getEditHistory($tradeId)
    {
        $sql = "SELECT te.*, u.username 
                FROM {$this->table} te
                LEFT JOIN users u ON te.edited_by = u.id
                WHERE te.trade_id = ?
                ORDER BY te.edited_at DESC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$tradeId]);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Get edit history for a specific field
     * 
     * @param int $tradeId
     * @param string $fieldName
     * @return array Edits for the specified field
     */
    public function getFieldHistory($tradeId, $fieldName)
    {
        $sql = "SELECT te.*, u.username 
                FROM {$this->table} te
                LEFT JOIN users u ON te.edited_by = u.id
                WHERE te.trade_id = ? AND te.field_name = ?
                ORDER BY te.edited_at DESC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$tradeId, $fieldName]);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Record a field edit
     * 
     * @param array $data ['trade_id', 'field_name', 'old_value', 'new_value', 'edited_by']
     * @return int|false Last insert ID or false on failure
     */
    public function recordEdit($data)
    {
        $required = ['trade_id', 'field_name', 'old_value', 'new_value', 'edited_by'];
        foreach ($required as $field) {
            if (!isset($data[$field])) {
                return false;
            }
        }

        return $this->create($data);
    }

    /**
     * Check if a field has been manually edited
     * 
     * @param int $tradeId
     * @param string $fieldName
     * @return bool
     */
    public function hasBeenEdited($tradeId, $fieldName)
    {
        $sql = "SELECT COUNT(*) as count 
                FROM {$this->table} 
                WHERE trade_id = ? AND field_name = ?";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$tradeId, $fieldName]);
        $result = $stmt->fetch(\PDO::FETCH_ASSOC);
        
        return $result['count'] > 0;
    }

    /**
     * Get the original value of a field (before any edits)
     * 
     * @param int $tradeId
     * @param string $fieldName
     * @return string|null The original value or null if never edited
     */
    public function getOriginalValue($tradeId, $fieldName)
    {
        $sql = "SELECT old_value 
                FROM {$this->table} 
                WHERE trade_id = ? AND field_name = ?
                ORDER BY edited_at ASC
                LIMIT 1";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$tradeId, $fieldName]);
        $result = $stmt->fetch(\PDO::FETCH_ASSOC);
        
        return $result ? $result['old_value'] : null;
    }
}
