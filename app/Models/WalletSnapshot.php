<?php

namespace App\Models;

use App\Core\Model;
use PDO;

/**
 * WalletSnapshot Model
 * Handles wallet balance history snapshots
 */
class WalletSnapshot extends Model {

    protected $table = 'wallet_snapshots';

    /**
     * Insert a new wallet snapshot and return its ID.
     *
     * @param array $data  Keys: user_id, exchange_user_id, account_type, testnet,
     *                           total_wallet_balance, total_equity,
     *                           total_available_balance, total_perp_upl,
     *                           coin_balances (JSON string), fetched_at (datetime)
     * @return int|null  Inserted row ID, or null on failure
     */
    public function saveSnapshot(array $data): ?int {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO wallet_snapshots
                    (user_id, exchange_user_id, account_type, testnet,
                     total_equity, total_wallet_balance, total_available_balance,
                     total_perp_upl, coin_balances, fetched_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                (int)$data['user_id'],
                (int)$data['exchange_user_id'],
                $data['account_type']           ?? 'UNIFIED',
                (int)($data['testnet']           ?? 0),
                $data['total_equity']            ?? null,
                $data['total_wallet_balance']    ?? null,
                $data['total_available_balance'] ?? null,
                $data['total_perp_upl']          ?? null,
                $data['coin_balances']           ?? null,
                $data['fetched_at']              ?? gmdate('Y-m-d H:i:s'),
            ]);
            return (int)$this->db->lastInsertId();
        } catch (\Exception $e) {
            error_log('WalletSnapshot::saveSnapshot error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Get balance history for a specific exchange integration, oldest first.
     *
     * @param int $exchangeUserId
     * @param int $userId          Ownership check
     * @param int $days            Days of history to return (default 35 — covers Month + buffer)
     * @return array  [['fetched_at' => ..., 'total_wallet_balance' => ..., 'total_equity' => ...], ...]
     */
    public function getHistory($exchangeUserId, $userId, $days = 35) {
        try {
            $stmt = $this->db->prepare("
                SELECT fetched_at, total_wallet_balance, total_equity
                FROM wallet_snapshots
                WHERE exchange_user_id = ? AND user_id = ?
                  AND fetched_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL ? DAY)
                ORDER BY fetched_at ASC
            ");
            $stmt->bindValue(1, (int)$exchangeUserId, PDO::PARAM_INT);
            $stmt->bindValue(2, (int)$userId,         PDO::PARAM_INT);
            $stmt->bindValue(3, (int)$days,           PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (\Exception $e) {
            error_log("WalletSnapshot::getHistory error: " . $e->getMessage());
            return [];
        }
    }
}
