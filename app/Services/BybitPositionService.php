<?php

namespace App\Services;

use App\Models\Trade;
use PDO;

/**
 * Bybit Position Service
 * Handles syncing trade positions with Bybit exchange
 */
class BybitPositionService {
    
    private $db;
    private $tradeModel;
    
    public function __construct() {
        global $pdo;
        if (!isset($pdo) || $pdo === null) {
            $pdo = \Database::getInstance()->getConnection();
        }
        $this->db = $pdo;
        $this->tradeModel = new Trade();
    }
    
    /**
     * Decrypt sensitive data (API keys)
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
     * Check and sync positions for a specific user exchange
     * @param int $exchangeUserId User exchange ID
     * @return array Result with synced positions
     */
    public function syncPositions($exchangeUserId) {
        try {
            // Get exchange credentials using the SAME method as WebSocketAuthController
            // Load the ExchangeIntegration model
            require_once __DIR__ . '/../Models/ExchangeIntegration.php';
            $exchangeModel = new \App\Models\ExchangeIntegration();
            
            // Get user ID from session
            $userId = $_SESSION['user_id'] ?? null;
            
            error_log("Session check: userId={$userId}, session_id=" . session_id());
            
            if (!$userId) {
                return ['success' => false, 'error' => 'User not authenticated'];
            }
            
            // Use the SAME credential method that works for WebSocket
            $exchange = $exchangeModel->getExchangeWithKeys($exchangeUserId, $userId);
            
            if (!$exchange) {
                error_log("Exchange not found: exchangeUserId={$exchangeUserId}, userId={$userId}");
                return ['success' => false, 'error' => 'Exchange not found'];
            }
            
            error_log("Exchange found: ID={$exchange['id']}, environment={$exchange['environment']}, exchange={$exchange['exchange_name']}");
            error_log("API Key length: " . strlen($exchange['api_key']) . ", Secret length: " . strlen($exchange['api_secret']));
            
            // Get active trades for this user and exchange
            $activeTrades = $this->tradeModel->getTradesByStatus('OPEN', $userId, null);
            $activeTrades = array_merge($activeTrades, $this->tradeModel->getTradesByStatus('PENDING', $userId, null));
            $activeTrades = array_merge($activeTrades, $this->tradeModel->getTradesByStatus('PARTIAL_TP', $userId, null));

            // Filter by exchange_user_id for the current user
            $activeTrades = array_filter($activeTrades, function($trade) use ($exchangeUserId) {
                return $trade['exchange_user_id'] == $exchangeUserId;
            });

            $results = [];
            $tradesBySymbol = [];
            $processedTradeIds = [];

            foreach ($activeTrades as $trade) {
                $symbolKey = strtoupper(trim($trade['symbol']));
                $tradesBySymbol[$symbolKey][] = $trade;
            }

            $positionList = $this->getAllPositionsFromBybit($exchange);
            if (!empty($positionList)) {
                foreach ($positionList as $positionData) {
                    if (empty($positionData['symbol']) || floatval($positionData['size']) <= 0) {
                        continue;
                    }

                    $positionSymbol = strtoupper(trim($positionData['symbol']));
                    if (!isset($tradesBySymbol[$positionSymbol])) {
                        continue;
                    }

                    foreach ($tradesBySymbol[$positionSymbol] as $trade) {
                        error_log("Processing trade {$trade['id']} - Symbol: {$trade['symbol']}, Status: {$trade['status']}");
                        error_log("Found active position for trade {$trade['id']} - Size: {$positionData['size']}");
                        $updateResult = $this->updateTradeFromPosition($trade, $positionData);
                        $results[] = $updateResult;
                        $processedTradeIds[$trade['id']] = true;
                    }
                }
            }

            foreach ($activeTrades as $trade) {
                if (isset($processedTradeIds[$trade['id']])) {
                    continue;
                }

                error_log("Processing trade {$trade['id']} - Symbol: {$trade['symbol']}, Status: {$trade['status']}");
                if ($trade['status'] === 'PENDING') {
                    error_log("Trade {$trade['id']} is PENDING with no position - skipping (limit order not filled yet)");
                    $results[] = ['trade_id' => $trade['id'], 'status' => 'pending', 'symbol' => $trade['symbol']];
                } else {
                    error_log("No active position found for trade {$trade['id']} - checking if closed");
                    $closedResult = $this->checkClosedPosition($trade, $exchange);
                    error_log("Closed check result for trade {$trade['id']}: " . json_encode($closedResult));
                    $results[] = $closedResult;
                }
            }
            
            return [
                'success' => true,
                'synced' => count($results),
                'results' => $results
            ];
            
        } catch (\Exception $e) {
            error_log("BybitPositionService Error: " . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Get all open positions from Bybit for the exchange.
     * Returns the raw Bybit position list.
     */
    private function getAllPositionsFromBybit($exchange) {
        try {
            $apiKey = $exchange['api_key'];
            $apiSecret = $exchange['api_secret'];
            $baseUrl = $this->getApiBaseUrl($exchange['environment']);

            $timestamp = (string)round(microtime(true) * 1000);
            $recvWindow = '5000';

            $queryString = http_build_query([
                'category' => 'linear',
                'settleCoin' => 'USDT'
            ]);

            $signString = $timestamp . $apiKey . $recvWindow . $queryString;
            $signature = hash_hmac('sha256', $signString, $apiSecret);

            $url = "{$baseUrl}/v5/position/list?{$queryString}";

            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                "X-BAPI-API-KEY: {$apiKey}",
                "X-BAPI-TIMESTAMP: {$timestamp}",
                "X-BAPI-SIGN: {$signature}",
                "X-BAPI-RECV-WINDOW: {$recvWindow}",
                "Content-Type: application/json"
            ]);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError = curl_error($ch);
            curl_close($ch);

            if ($curlError) {
                error_log("Bybit API Error (position list): {$curlError}");
                return [];
            }

            if ($httpCode !== 200) {
                error_log("Bybit API Error: HTTP {$httpCode} - {$response}");
                return [];
            }

            $data = json_decode($response, true);
            if (!is_array($data) || ($data['retCode'] ?? -1) !== 0) {
                error_log("Bybit API retCode error: " . ($data['retMsg'] ?? 'unknown')); 
                return [];
            }

            return $data['result']['list'] ?? [];
        } catch (\Exception $e) {
            error_log("Bybit API Error (position list): " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get wallet balance history from Bybit transaction log.
     * Uses /v5/account/transaction-log — each entry has cashBalance (running balance after tx).
     * Returns points oldest→newest.
     *
     * @param int $exchangeUserId
     * @param int $userId
     * @param int $limit  max entries (Bybit max per page = 200)
     * @return array ['success' => bool, 'labels' => [...], 'values' => [...], 'error' => string|null]
     */
    public function getWalletBalanceHistory($exchangeUserId, $userId, $limit = 200) {
        try {
            require_once __DIR__ . '/../Models/ExchangeIntegration.php';
            $exchangeModel = new \App\Models\ExchangeIntegration();
            $exchange      = $exchangeModel->getExchangeWithKeys($exchangeUserId, $userId);

            if (!$exchange) {
                return ['success' => false, 'error' => 'Exchange not found'];
            }

            $apiKey    = $exchange['api_key'];
            $apiSecret = $exchange['api_secret'];
            $baseUrl   = $this->getApiBaseUrl($exchange['environment']);

            $timestamp  = (string)round(microtime(true) * 1000);
            $recvWindow = '5000';

            $queryString = http_build_query([
                'accountType' => 'UNIFIED',
                'currency'    => 'USDT',
                'limit'       => min((int)$limit, 200),
            ]);

            $signString = $timestamp . $apiKey . $recvWindow . $queryString;
            $signature  = hash_hmac('sha256', $signString, $apiSecret);

            $url = "{$baseUrl}/v5/account/transaction-log?{$queryString}";

            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                "X-BAPI-API-KEY: {$apiKey}",
                "X-BAPI-TIMESTAMP: {$timestamp}",
                "X-BAPI-SIGN: {$signature}",
                "X-BAPI-RECV-WINDOW: {$recvWindow}",
                "Content-Type: application/json"
            ]);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError = curl_error($ch);
            curl_close($ch);

            if ($curlError) {
                return ['success' => false, 'error' => 'Network error: ' . $curlError];
            }
            if ($httpCode !== 200) {
                return ['success' => false, 'error' => "API HTTP {$httpCode}"];
            }

            $data = json_decode($response, true);

            if (($data['retCode'] ?? -1) !== 0) {
                return ['success' => false, 'error' => $data['retMsg'] ?? 'API error'];
            }

            $list = $data['result']['list'] ?? [];
            if (empty($list)) {
                return ['success' => true, 'labels' => [], 'values' => []];
            }

            // API returns newest-first — reverse to oldest-first
            $list = array_reverse($list);

            $labels = [];
            $values = [];
            foreach ($list as $entry) {
                if (!isset($entry['cashBalance']) || $entry['cashBalance'] === '') continue;
                // transactionTime is ms timestamp — send as-is for JS to format in browser timezone
                $labels[] = isset($entry['transactionTime']) ? (int)$entry['transactionTime'] : 0;
                $values[] = (float)$entry['cashBalance'];
            }

            return ['success' => true, 'labels' => $labels, 'values' => $values];

        } catch (\Exception $e) {
            error_log("BybitPositionService::getWalletBalanceHistory error: " . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Get wallet balance for an exchange integration
     * Returns USDT unified wallet balance via Bybit V5 /v5/account/wallet-balance
     *
     * @param int $exchangeUserId
     * @param int $userId
     * @return array ['success' => bool, 'balance' => float|null, 'error' => string|null]
     */
    public function getWalletBalance($exchangeUserId, $userId) {
        try {
            require_once __DIR__ . '/../Models/ExchangeIntegration.php';
            $exchangeModel = new \App\Models\ExchangeIntegration();
            $exchange = $exchangeModel->getExchangeWithKeys($exchangeUserId, $userId);

            if (!$exchange) {
                return ['success' => false, 'error' => 'Exchange not found'];
            }

            $apiKey    = $exchange['api_key'];
            $apiSecret = $exchange['api_secret'];
            $baseUrl   = $this->getApiBaseUrl($exchange['environment']);

            $timestamp  = (string)round(microtime(true) * 1000);
            $recvWindow = '5000';

            $queryString = http_build_query(['accountType' => 'UNIFIED']);
            $signString  = $timestamp . $apiKey . $recvWindow . $queryString;
            $signature   = hash_hmac('sha256', $signString, $apiSecret);

            $url = "{$baseUrl}/v5/account/wallet-balance?{$queryString}";

            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                "X-BAPI-API-KEY: {$apiKey}",
                "X-BAPI-TIMESTAMP: {$timestamp}",
                "X-BAPI-SIGN: {$signature}",
                "X-BAPI-RECV-WINDOW: {$recvWindow}",
                "Content-Type: application/json"
            ]);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError = curl_error($ch);
            curl_close($ch);

            if ($curlError) {
                return ['success' => false, 'error' => 'Network error: ' . $curlError];
            }

            if ($httpCode !== 200) {
                return ['success' => false, 'error' => "API HTTP {$httpCode}"];
            }

            $data = json_decode($response, true);

            if (($data['retCode'] ?? -1) !== 0) {
                return ['success' => false, 'error' => $data['retMsg'] ?? 'API error'];
            }

            // totalEquity is margin + unrealized PnL — more meaningful than raw wallet balance
            $account = $data['result']['list'][0] ?? null;
            if (!$account) {
                return ['success' => false, 'error' => 'No account data returned'];
            }

            return [
                'success'        => true,
                'balance'        => (float)($account['totalWalletBalance'] ?? 0),
                'equity'         => (float)($account['totalEquity'] ?? 0),
                'available'      => (float)($account['totalAvailableBalance'] ?? 0),
            ];

        } catch (\Exception $e) {
            error_log("BybitPositionService::getWalletBalance error: " . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Fetch the current wallet balance from Bybit and persist it as a wallet_snapshot row.
     *
     * This is called once when an integration is first successfully tested.
     * The $exchange array must already have decrypted api_key / api_secret
     * (i.e. returned by ExchangeIntegration::getExchangeWithKeys()).
     *
     * @param array $exchange  Row from user_exchanges with decrypted keys
     * @param int   $userId    Authenticated user ID
     * @return int|null  The newly inserted wallet_snapshots.id, or null on failure
     */
    public function fetchAndSaveWalletSnapshot(array $exchange, int $userId): ?int {
        try {
            require_once __DIR__ . '/../Models/WalletSnapshot.php';

            $apiKey     = $exchange['api_key'];
            $apiSecret  = $exchange['api_secret'];
            $baseUrl    = $this->getApiBaseUrl($exchange['environment']);
            $exchangeId = (int)$exchange['id'];
            $environment = $exchange['environment'];

            // Map environment string to legacy testnet int for wallet_snapshots table
            $testnetInt = match($environment) {
                'TESTNET' => 1,
                'DEMO'    => 2,
                default   => 0,
            };

            $timestamp  = (string)round(microtime(true) * 1000);
            $recvWindow = '5000';

            $queryString = http_build_query(['accountType' => 'UNIFIED']);
            $signString  = $timestamp . $apiKey . $recvWindow . $queryString;
            $signature   = hash_hmac('sha256', $signString, $apiSecret);

            $url = "{$baseUrl}/v5/account/wallet-balance?{$queryString}";

            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                "X-BAPI-API-KEY: {$apiKey}",
                "X-BAPI-TIMESTAMP: {$timestamp}",
                "X-BAPI-SIGN: {$signature}",
                "X-BAPI-RECV-WINDOW: {$recvWindow}",
                "Content-Type: application/json",
            ]);

            $response  = curl_exec($ch);
            $httpCode  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError = curl_error($ch);
            curl_close($ch);

            if ($curlError || $httpCode !== 200) {
                error_log("BybitPositionService::fetchAndSaveWalletSnapshot HTTP {$httpCode} / {$curlError}");
                return null;
            }

            $data = json_decode($response, true);
            if (($data['retCode'] ?? -1) !== 0) {
                error_log("BybitPositionService::fetchAndSaveWalletSnapshot API error: " . ($data['retMsg'] ?? 'unknown'));
                return null;
            }

            $account = $data['result']['list'][0] ?? null;
            if (!$account) {
                error_log("BybitPositionService::fetchAndSaveWalletSnapshot: no account data in response");
                return null;
            }

            $snapshotData = [
                'user_id'                 => $userId,
                'exchange_user_id'        => $exchangeId,
                'account_type'            => $account['accountType'] ?? 'UNIFIED',
                'testnet'                 => $testnetInt,
                'total_wallet_balance'    => $account['totalWalletBalance']    ?? null,
                'total_equity'            => $account['totalEquity']           ?? null,
                'total_available_balance' => $account['totalAvailableBalance'] ?? null,
                'total_perp_upl'          => $account['totalPerpUPL']          ?? null,
                'coin_balances'           => json_encode($account['coin']      ?? []),
                'fetched_at'              => gmdate('Y-m-d H:i:s'),
            ];

            $walletModel = new \App\Models\WalletSnapshot();
            $snapshotId  = $walletModel->saveSnapshot($snapshotData);

            if ($snapshotId) {
                error_log("BybitPositionService::fetchAndSaveWalletSnapshot: snapshot #{$snapshotId} saved for exchange #{$exchangeId}");
            }

            return $snapshotId;

        } catch (\Exception $e) {
            error_log("BybitPositionService::fetchAndSaveWalletSnapshot error: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Get the correct API base URL based on environment value.
     * Looks up the URL from integration_config table.
     */
    private function getApiBaseUrl($environment) {
        require_once __DIR__ . '/../Models/IntegrationConfig.php';
        $configModel = new \App\Models\IntegrationConfig();
        $url = $configModel->getApiBaseUrl('bybit', $environment);
        if (!$url) {
            throw new \Exception("No API URL configured for bybit/{$environment} in integration_config");
        }
        return $url;
    }
    
    /**
     * Get exchange credentials
     */
    private function getExchangeCredentials($exchangeUserId) {
        $stmt = $this->db->prepare("
            SELECT * FROM user_exchanges 
            WHERE id = ? AND is_active = 1
        ");
        $stmt->execute([$exchangeUserId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get position data from Bybit
     */
    private function getPositionFromBybit($exchange, $symbol) {
        try {
            // Use already-decrypted API credentials
            $apiKey = $exchange['api_key'];
            $apiSecret = $exchange['api_secret'];
            
            // Map environment to correct API URL
            $baseUrl = $this->getApiBaseUrl($exchange['environment']);
            
            $timestamp = (string)round(microtime(true) * 1000);
            $recvWindow = '5000';
            
            // Query params only (no auth params in query string)
            $queryString = http_build_query([
                'category' => 'linear',
                'symbol' => $symbol,
                'settleCoin' => 'USDT'
            ]);
            
            // Bybit V5 signature: timestamp + apiKey + recvWindow + queryString
            $signString = $timestamp . $apiKey . $recvWindow . $queryString;
            $signature = hash_hmac('sha256', $signString, $apiSecret);
            
            // URL has only query params, auth goes in headers
            $url = "{$baseUrl}/v5/position/list?{$queryString}";
            
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                "X-BAPI-API-KEY: {$apiKey}",
                "X-BAPI-TIMESTAMP: {$timestamp}",
                "X-BAPI-SIGN: {$signature}",
                "X-BAPI-RECV-WINDOW: {$recvWindow}",
                "Content-Type: application/json"
            ]);
            
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            
            if ($httpCode !== 200) {
                error_log("Bybit API Error: HTTP {$httpCode} - {$response}");
                return null;
            }
            
            $data = json_decode($response, true);
            
            if ($data['retCode'] != 0) {
                error_log("Bybit API retCode error: {$data['retCode']} - {$data['retMsg']}");
                return null;
            }
            
            if (!empty($data['result']['list'])) {
                foreach ($data['result']['list'] as $position) {
                    // Check if position has size (is active)
                    if (floatval($position['size']) > 0) {
                        return $position;
                    }
                }
            }
            
            return null;
            
        } catch (\Exception $e) {
            error_log("Bybit API Error: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Update trade from Bybit position data
     */
    private function updateTradeFromPosition($trade, $positionData) {
        try {
            $unrealizedPnl = floatval($positionData['unrealisedPnl']);
            $currentPrice = floatval($positionData['markPrice']);
            $apiEntryPrice = floatval($positionData['avgPrice']); // Entry price from Bybit
            $leverage = floatval($trade['leverage']);
            
            // Use Bybit's entry price (most accurate)
            $entryPrice = $apiEntryPrice > 0 ? $apiEntryPrice : floatval($trade['entry_price']);
            
            // Calculate ROI (case-insensitive direction check)
            $priceDiff = strtoupper($trade['direction']) === 'LONG' 
                ? ($currentPrice - $entryPrice) 
                : ($entryPrice - $currentPrice);
            
            $roi = ($priceDiff / $entryPrice) * $leverage * 100;
            
            // Update trade in database (including entry price from Bybit)
            $updateData = [
                'unrealized_pnl' => $unrealizedPnl,
                'current_roi' => $roi,
                'entry_price' => $entryPrice
            ];
            
            // If trade was PENDING but has an active position, it means the limit order was filled
            if ($trade['status'] === 'PENDING') {
                $updateData['status'] = 'OPEN';
                $updateData['order_filled_at'] = date('Y-m-d H:i:s');
                error_log("Trade {$trade['id']} PENDING -> OPEN (limit order filled on Bybit)");
            }
            
            $this->tradeModel->updateTrade($trade['id'], $updateData);
            
            return [
                'trade_id' => $trade['id'],
                'symbol' => $trade['symbol'],
                'status' => 'updated',
                'unrealized_pnl' => $unrealizedPnl,
                'current_roi' => $roi,
                'current_price' => $currentPrice,
                'entry_price' => $entryPrice
            ];
            
        } catch (\Exception $e) {
            error_log("Update Trade Error: " . $e->getMessage());
            return ['trade_id' => $trade['id'], 'status' => 'error', 'error' => $e->getMessage()];
        }
    }
    
    /**
     * Check if position was closed and update accordingly
     */
    private function checkClosedPosition($trade, $exchange) {
        try {
            // Query closed PnL from Bybit
            $closedPnl = $this->getClosedPnlFromBybit($exchange, $trade['symbol'], $trade['order_id']);
            
            if ($closedPnl !== null) {
                // Position was closed - update trade status
                // Use Bybit's close time if available, otherwise use current time
                $closedAt = isset($closedPnl['updatedTime']) 
                    ? date('Y-m-d H:i:s', intval($closedPnl['updatedTime']) / 1000)
                    : date('Y-m-d H:i:s');
                
                // Calculate ROI = (realized_pnl / initial_margin) * 100
                // initial_margin = (entry_price * quantity) / leverage
                // IMPORTANT: Always use database quantity, NOT Bybit's qty (they can differ)
                $realizedPnl = floatval($closedPnl['closedPnl']);
                $entryPrice = floatval($closedPnl['avgEntryPrice'] ?? $trade['entry_price']);
                $qty = floatval($trade['quantity']); // Use DB quantity for consistent margin calculation
                $leverage = floatval($trade['leverage'] ?? 1);
                
                $roi = 0;
                if ($entryPrice > 0 && $qty > 0 && $leverage > 0) {
                    $initialMargin = ($entryPrice * $qty) / $leverage;
                    if ($initialMargin > 0) {
                        $roi = round(($realizedPnl / $initialMargin) * 100, 2);
                    }
                }
                
                $updateData = [
                    'status' => 'CLOSED_MANUAL',
                    'realized_pnl' => $realizedPnl,
                    'current_roi' => $roi,
                    'closed_at' => $closedAt,
                    'quantity_closed' => $trade['quantity'],
                    'quantity_remaining' => 0
                ];
                
                $this->tradeModel->updateTrade($trade['id'], $updateData);
                
                return [
                    'trade_id' => $trade['id'],
                    'status' => 'closed',
                    'realized_pnl' => $realizedPnl,
                    'current_roi' => $roi,
                    'closed_at' => $closedAt
                ];
            }
            
            return ['trade_id' => $trade['id'], 'status' => 'still_open'];
            
        } catch (\Exception $e) {
            error_log("Check Closed Position Error: " . $e->getMessage());
            return ['trade_id' => $trade['id'], 'status' => 'error'];
        }
    }
    
    /**
     * Get closed PnL data from Bybit
     */
    private function getClosedPnlFromBybit($exchange, $symbol, $orderId = null) {
        try {
            $apiKey = $exchange['api_key'];
            $apiSecret = $exchange['api_secret'];
            
            $baseUrl = $this->getApiBaseUrl($exchange['environment']);
            
            $timestamp = (string)round(microtime(true) * 1000);
            $recvWindow = '5000';
            
            // Query params only
            $queryString = http_build_query([
                'category' => 'linear',
                'symbol' => $symbol,
                'limit' => 50
            ]);
            
            // Bybit V5 signature: timestamp + apiKey + recvWindow + queryString
            $signString = $timestamp . $apiKey . $recvWindow . $queryString;
            $signature = hash_hmac('sha256', $signString, $apiSecret);
            
            $url = "{$baseUrl}/v5/position/closed-pnl?{$queryString}";
            
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                "X-BAPI-API-KEY: {$apiKey}",
                "X-BAPI-TIMESTAMP: {$timestamp}",
                "X-BAPI-SIGN: {$signature}",
                "X-BAPI-RECV-WINDOW: {$recvWindow}",
                "Content-Type: application/json"
            ]);
            
            $response = curl_exec($ch);
            curl_close($ch);
            
            $data = json_decode($response, true);
            
            if ($data['retCode'] == 0 && !empty($data['result']['list'])) {
                // Return the most recent closed position
                return $data['result']['list'][0];
            }
            
            return null;
            
        } catch (\Exception $e) {
            error_log("Get Closed PnL Error: " . $e->getMessage());
            return null;
        }
    }
}
