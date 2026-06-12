<?php

namespace App\Models;

use App\Core\Model;

/**
 * ExchangeIntegration Model
 * Handles user exchange API integrations with encryption
 */
class ExchangeIntegration extends Model {
    
    protected $table = 'user_exchanges';

    // Supported exchanges
    const EXCHANGES = [
        'bybit' => [
            'name' => 'ByBit',
            'icon' => '⚡',
            'testnet_support' => true,
            'demo_support' => true,
        ]
    ];

    /**
     * Get all supported exchanges
     */
    public static function getSupportedExchanges() {
        return self::EXCHANGES;
    }

    /**
     * Get exchange by key
     */
    public static function getExchange($key) {
        return self::EXCHANGES[$key] ?? null;
    }

    /**
     * Encrypt sensitive data
     */
    private function encrypt($data) {
        $encryptionKey = getenv('ENCRYPTION_KEY') ?: $_ENV['ENCRYPTION_KEY'] ?? null;
        
        if (!$encryptionKey) {
            throw new \Exception('Encryption key not configured');
        }

        $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length('AES-256-CBC'));
        $encrypted = openssl_encrypt($data, 'AES-256-CBC', $encryptionKey, 0, $iv);
        
        return base64_encode($iv . $encrypted);
    }

    /**
     * Decrypt sensitive data
     */
    private function decrypt($data) {
        $encryptionKey = getenv('ENCRYPTION_KEY') ?: $_ENV['ENCRYPTION_KEY'] ?? null;
        
        if (!$encryptionKey) {
            throw new \Exception('Encryption key not configured');
        }

        $data = base64_decode($data);
        $iv = substr($data, 0, openssl_cipher_iv_length('AES-256-CBC'));
        $encrypted = substr($data, openssl_cipher_iv_length('AES-256-CBC'));
        
        return openssl_decrypt($encrypted, 'AES-256-CBC', $encryptionKey, 0, $iv);
    }

    /**
     * Add new exchange integration
     */
    public function addExchange($userId, $exchangeName, $apiKey, $apiSecret, $environment = 'LIVE', $nickname = null, $connectionStatus = 'untested', $hedgeModeConfirmed = 0) {
        if (!isset(self::EXCHANGES[$exchangeName])) {
            throw new \Exception('Invalid exchange');
        }

        $encryptedKey    = $this->encrypt($apiKey);
        $encryptedSecret = $this->encrypt($apiSecret);

        $stmt = $this->db->prepare(
            "INSERT INTO user_exchanges (user_id, exchange_name, nickname, api_key, api_secret, environment, is_active, connection_status, hedge_mode_confirmed)
             VALUES (?, ?, ?, ?, ?, ?, 1, ?, ?)"
        );

        $ok = $stmt->execute([
            $userId,
            $exchangeName,
            $nickname ?: null,
            $encryptedKey,
            $encryptedSecret,
            $environment,
            $connectionStatus,
            $hedgeModeConfirmed ? 1 : 0,
        ]);

        return $ok ? (int)$this->db->lastInsertId() : false;
    }

    /**
     * Get user's exchanges (excludes archived / soft-deleted entries)
     */
    public function getUserExchanges($userId) {
        $stmt = $this->db->prepare(
            "SELECT id, user_id, exchange_name, nickname, environment, is_active, connection_status, 
                    stake, stake_amount, stake_percent, leverage, margin, take_profit, stop_loss, trigger_confidence, last_tested_at, created_at 
             FROM user_exchanges WHERE user_id = ? AND archived = 0 AND is_active = 1 ORDER BY created_at DESC"
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    /**
     * Get single exchange (without decrypting keys, excludes archived)
     */
    public function getExchangeById($id, $userId) {
        $stmt = $this->db->prepare(
            "SELECT id, user_id, exchange_name, nickname, environment, is_active, connection_status, 
                    stake, stake_amount, stake_percent, leverage, margin, take_profit, stop_loss, trigger_confidence, 
                    pending_order_timeout, last_tested_at, created_at 
             FROM user_exchanges WHERE id = ? AND user_id = ? AND archived = 0"
        );
        $stmt->execute([$id, $userId]);
        return $stmt->fetch();
    }

    /**
     * Get exchange with decrypted keys (for API calls only, excludes archived)
     */
    public function getExchangeWithKeys($id, $userId) {
        $stmt = $this->db->prepare(
            "SELECT id, user_id, exchange_name, api_key, api_secret, environment, is_active, connection_status, wallet_snapshot_id 
             FROM user_exchanges WHERE id = ? AND user_id = ? AND archived = 0"
        );
        $stmt->execute([$id, $userId]);
        $exchange = $stmt->fetch();

        if ($exchange) {
            $exchange['api_key'] = $this->decrypt($exchange['api_key']);
            $exchange['api_secret'] = $this->decrypt($exchange['api_secret']);
        }

        return $exchange;
    }

    /**
     * Update exchange keys and environment setting
     */
    public function updateExchange($id, $userId, $apiKey, $apiSecret, $environment, $nickname = null, $stake = null, $stakeAmount = null, $stakePercent = null, $leverage = null, $margin = null, $takeProfit = null, $stopLoss = null, $triggerConfidence = null) {
        $encryptedKey = $this->encrypt($apiKey);
        $encryptedSecret = $this->encrypt($apiSecret);

        $stmt = $this->db->prepare(
            "UPDATE user_exchanges 
             SET api_key = ?, api_secret = ?, environment = ?, nickname = ?, 
                 stake = ?, stake_amount = ?, stake_percent = ?, leverage = ?, margin = ?, take_profit = ?, stop_loss = ?, trigger_confidence = ?, connection_status = 'untested' 
             WHERE id = ? AND user_id = ?"
        );

        return $stmt->execute([
            $encryptedKey,
            $encryptedSecret,
            $environment,
            $nickname,
            $stake,
            $stakeAmount,
            $stakePercent,
            $leverage,
            $margin,
            $takeProfit,
            $stopLoss,
            $triggerConfidence,
            $id,
            $userId
        ]);
    }

    /**
     * Update exchange without changing API credentials
     */
    public function updateExchangeWithoutCredentials($id, $userId, $environment, $nickname = null, $stake = null, $stakeAmount = null, $stakePercent = null, $leverage = null, $margin = null, $takeProfit = null, $stopLoss = null, $triggerConfidence = null) {
        $stmt = $this->db->prepare(
            "UPDATE user_exchanges 
             SET environment = ?, nickname = ?, 
                 stake = ?, stake_amount = ?, stake_percent = ?, leverage = ?, margin = ?, take_profit = ?, stop_loss = ?, trigger_confidence = ?
             WHERE id = ? AND user_id = ?"
        );

        return $stmt->execute([
            $environment,
            $nickname,
            $stake,
            $stakeAmount,
            $stakePercent,
            $leverage,
            $margin,
            $takeProfit,
            $stopLoss,
            $triggerConfidence,
            $id,
            $userId
        ]);
    }

    /**
     * Set the initial wallet snapshot ID (write-once: only updates when the column is NULL).
     *
     * @param int $id          user_exchanges.id
     * @param int $userId
     * @param int $snapshotId  wallet_snapshots.id
     * @return bool
     */
    public function setWalletSnapshotId(int $id, int $userId, int $snapshotId): bool {
        $stmt = $this->db->prepare(
            "UPDATE user_exchanges
             SET wallet_snapshot_id = ?
             WHERE id = ? AND user_id = ? AND wallet_snapshot_id IS NULL"
        );
        return $stmt->execute([$snapshotId, $id, $userId]);
    }

    /**
     * Update exchange keys (legacy method - use updateExchange instead)
     */
    public function updateExchangeKeys($id, $userId, $apiKey, $apiSecret) {
        $encryptedKey = $this->encrypt($apiKey);
        $encryptedSecret = $this->encrypt($apiSecret);

        $stmt = $this->db->prepare(
            "UPDATE user_exchanges SET api_key = ?, api_secret = ?, connection_status = 'untested' 
             WHERE id = ? AND user_id = ?"
        );

        return $stmt->execute([
            $encryptedKey,
            $encryptedSecret,
            $id,
            $userId
        ]);
    }

    /**
     * Archive (soft-delete) an exchange.
     * The row and all linked trades are preserved; the exchange is simply hidden
     * from the active integrations UI.
     */
    public function deleteExchange($id, $userId) {
        $stmt = $this->db->prepare(
            "UPDATE user_exchanges SET archived = 1, archived_at = UTC_TIMESTAMP() 
             WHERE id = ? AND user_id = ? AND archived = 0"
        );
        return $stmt->execute([$id, $userId]);
    }

    /**
     * Toggle exchange active status
     */
    public function toggleExchange($id, $userId, $active) {
        $stmt = $this->db->prepare(
            "UPDATE user_exchanges SET is_active = ? WHERE id = ? AND user_id = ?"
        );
        return $stmt->execute([$active ? 1 : 0, $id, $userId]);
    }

    /**
     * Update connection status
     */
    public function updateConnectionStatus($id, $userId, $status) {
        $stmt = $this->db->prepare(
            "UPDATE user_exchanges SET connection_status = ?, last_tested_at = NOW() 
             WHERE id = ? AND user_id = ?"
        );
        return $stmt->execute([$status, $id, $userId]);
    }

    /**
     * Update environment type ('LIVE', 'TESTNET', 'DEMO')
     */
    public function updateEnvironment($id, $userId, $environment) {
        $stmt = $this->db->prepare(
            "UPDATE user_exchanges SET environment = ? WHERE id = ? AND user_id = ?"
        );
        return $stmt->execute([$environment, $id, $userId]);
    }

    /**
     * Get exchange settings
     */
    public function getSettings($id, $userId) {
        $stmt = $this->db->prepare(
            "SELECT settings FROM user_exchanges WHERE id = ? AND user_id = ?"
        );
        $stmt->execute([$id, $userId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result && !empty($result['settings'])) {
            return json_decode($result['settings'], true);
        }
        
        return null;
    }

    /**
     * Update exchange settings
     */
    public function updateSettings($id, $userId, $settings) {
        $settingsJson = json_encode($settings);
        
        $stmt = $this->db->prepare(
            "UPDATE user_exchanges SET settings = ? WHERE id = ? AND user_id = ?"
        );
        return $stmt->execute([$settingsJson, $id, $userId]);
    }

    /**
     * Update exchange settings (nickname, leverage, margin, stake)
     */
    public function updateExchangeSettings($id, $userId, $nickname, $leverage, $margin, $stake, $stakeAmount, $stakePercent, $takeProfit, $stopLoss, $triggerConfidence, $pendingOrderTimeout = null) {
        $stmt = $this->db->prepare(
            "UPDATE user_exchanges 
             SET nickname = ?, leverage = ?, margin = ?, stake = ?, stake_amount = ?, stake_percent = ?, take_profit = ?, stop_loss = ?, trigger_confidence = ?, pending_order_timeout = ?
             WHERE id = ? AND user_id = ?"
        );
        
        return $stmt->execute([
            $nickname,
            $leverage,
            $margin,
            $stake,
            $stakeAmount,
            $stakePercent,
            $takeProfit,
            $stopLoss,
            $triggerConfidence,
            $pendingOrderTimeout,
            $id,
            $userId
        ]);
    }

    /**
     * Check if user already has this exchange
     */
    public function hasExchange($userId, $exchangeName, $environment = 'LIVE') {
        // Archived exchanges do not count — the user can re-add a previously deleted exchange
        $stmt = $this->db->prepare(
            "SELECT id FROM user_exchanges WHERE user_id = ? AND exchange_name = ? AND environment = ? AND archived = 0"
        );
        $stmt->execute([$userId, $exchangeName, $environment]);
        return $stmt->fetch() !== false;
    }

    /**
     * Get all active exchanges across all users (admin use only).
     * Does NOT decrypt API keys — use getExchangeWithKeysAdmin() for that.
     */
    public function getAllExchangesForAdmin() {
        $stmt = $this->db->prepare(
            "SELECT ue.id, ue.user_id, u.username, ue.exchange_name, ue.nickname,
                    ue.environment, ue.is_active, ue.connection_status,
                    ue.leverage, ue.stake, ue.stake_amount, ue.stake_percent, ue.created_at
             FROM user_exchanges ue
             INNER JOIN users u ON ue.user_id = u.id
             WHERE ue.archived = 0 AND ue.is_active = 1
             ORDER BY u.username ASC, ue.created_at ASC"
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Get a single exchange with decrypted API keys — no user_id restriction (admin only).
     */
    public function getExchangeWithKeysAdmin($id) {
        $stmt = $this->db->prepare(
            "SELECT id, user_id, exchange_name, api_key, api_secret, environment, is_active, connection_status
             FROM user_exchanges WHERE id = ? AND archived = 0"
        );
        $stmt->execute([$id]);
        $exchange = $stmt->fetch();

        if ($exchange) {
            $exchange['api_key']    = $this->decrypt($exchange['api_key']);
            $exchange['api_secret'] = $this->decrypt($exchange['api_secret']);
        }

        return $exchange;
    }

    /**
     * Get available exchanges for user (not already added)
     */
    public function getAvailableExchanges($userId) {
        $available = [];
        
        foreach (self::EXCHANGES as $key => $exchange) {
            $hasLive    = $this->hasExchange($userId, $key, 'LIVE');
            $hasTestnet = $this->hasExchange($userId, $key, 'TESTNET');
            $hasDemo    = $this->hasExchange($userId, $key, 'DEMO');

            $available[$key] = [
                ...self::EXCHANGES[$key],
                'has_live'    => $hasLive,
                'has_testnet' => $hasTestnet,
                'has_demo'    => $hasDemo,
                'can_add'     => !$hasLive || !$hasTestnet || !$hasDemo
            ];
        }

        return $available;
    }
}
