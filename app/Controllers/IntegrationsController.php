<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\User;
use App\Models\ExchangeIntegration;

/**
 * Integrations Controller
 * Handles exchange integrations and API connections
 */
class IntegrationsController extends Controller {
    
    private $userModel;
    private $exchangeModel;
    
    public function __construct() {
        $this->userModel = new User();
        $this->exchangeModel = new ExchangeIntegration();
    }
    
    /**
     * Show integrations page
     */
    public function index() {
        
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('/login');
            return;
        }
        
        $userId = $_SESSION['user_id'];
        $user = $this->userModel->find($userId);
        $userExchanges = $this->exchangeModel->getUserExchanges($userId);
        $availableExchanges = $this->exchangeModel->getAvailableExchanges($userId);
        
        $this->view('integrations/index', [
            'user' => $user,
            'userExchanges' => $userExchanges,
            'availableExchanges' => $availableExchanges
        ]);
    }

    /**
     * Add new exchange integration.
     * Automatically tests connection, enables hedge mode, then creates the record.
     * The exchange row is only inserted if all steps succeed.
     */
    public function addExchange() {
        header('Content-Type: application/json');

        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            return;
        }

        $userId       = $_SESSION['user_id'];
        $exchangeName = trim($_POST['exchange_name'] ?? '');
        $nickname     = trim($_POST['nickname'] ?? '');
        $apiKey       = trim($_POST['api_key'] ?? '');
        $apiSecret    = trim($_POST['api_secret'] ?? '');
        $environment  = trim($_POST['environment'] ?? 'LIVE');

        // Validate environment value
        if (!in_array($environment, ['LIVE', 'TESTNET', 'DEMO'])) {
            echo json_encode(['success' => false, 'message' => 'Invalid environment value.']);
            return;
        }

        // Basic validation
        if (empty($exchangeName) || empty($apiKey) || empty($apiSecret)) {
            echo json_encode(['success' => false, 'message' => 'Exchange, API Key, and API Secret are all required.']);
            return;
        }

        if ($this->exchangeModel->hasExchange($userId, $exchangeName, $environment)) {
            echo json_encode(['success' => false, 'message' => 'You already have this exchange configured.']);
            return;
        }

        try {
            // ── Step 1: Auto connection test ─────────────────────────────────────
            $testResult = $this->testBybitConnection($apiKey, $apiSecret, $environment !== 'LIVE');

            if (!$testResult['connected']) {
                echo json_encode([
                    'success' => false,
                    'step'    => 'test',
                    'message' => 'Connection test failed: ' . $testResult['message'],
                ]);
                return;
            }

            // Derive verified environment value from the responding URL
            $detectedUrl         = $testResult['detected_url'];
            $detectedEnvironment = 'LIVE';
            if (strpos($detectedUrl, 'testnet') !== false) {
                $detectedEnvironment = 'TESTNET';
            } elseif (strpos($detectedUrl, 'demo') !== false) {
                $detectedEnvironment = 'DEMO';
            }

            // ── Step 2: Enable hedge mode ─────────────────────────────────────────
            $hedgeResult = $this->switchBybitToHedgeMode($apiKey, $apiSecret, $detectedUrl);

            if (!$hedgeResult['success']) {
                echo json_encode([
                    'success' => false,
                    'step'    => 'hedge',
                    'message' => $hedgeResult['message'],
                ]);
                return;
            }

            // ── Step 3: Save the exchange ─────────────────────────────────────────
            $newId = $this->exchangeModel->addExchange(
                $userId,
                $exchangeName,
                $apiKey,
                $apiSecret,
                $detectedEnvironment,
                $nickname,
                'connected',
                1 // hedge_mode_confirmed
            );

            if (!$newId) {
                echo json_encode(['success' => false, 'message' => 'Failed to save exchange. Please try again.']);
                return;
            }

            // ── Step 3b: Capture initial wallet snapshot (non-fatal) ──────────────
            try {
                $exchangeArr  = [
                    'id'          => $newId,
                    'api_key'     => $apiKey,
                    'api_secret'  => $apiSecret,
                    'environment' => $detectedEnvironment,
                ];
                $bybitService = new \App\Services\BybitPositionService();
                $snapshotId   = $bybitService->fetchAndSaveWalletSnapshot($exchangeArr, $userId);
                if ($snapshotId) {
                    $this->exchangeModel->setWalletSnapshotId($newId, $userId, $snapshotId);
                }
            } catch (\Exception $snapshotEx) {
                error_log("Wallet snapshot capture failed for new exchange #{$newId}: " . $snapshotEx->getMessage());
            }

            echo json_encode(['success' => true, 'message' => 'Exchange connected and verified successfully ✅']);

        } catch (\Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
    }

    /**
     * Update exchange keys
     */
    public function updateExchange() {

        if (!isset($_SESSION['user_id'])) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            return;
        }

        $userId = $_SESSION['user_id'];
        $exchangeId = intval($_POST['exchange_id'] ?? 0);
        $nickname = trim($_POST['nickname'] ?? '');
        $apiKey = trim($_POST['api_key'] ?? '');
        $apiSecret = trim($_POST['api_secret'] ?? '');
        $environment = trim($_POST['environment'] ?? 'LIVE');
        $stake = trim($_POST['stake'] ?? 'amount');
        $stakeAmount = floatval($_POST['stake_amount'] ?? 1.00);
        $stakePercent = floatval($_POST['stake_percent'] ?? 1.00);
        $leverage = floatval($_POST['leverage'] ?? 0.00);
        $margin = trim($_POST['margin'] ?? 'cross');
        $takeProfit = floatval($_POST['take_profit'] ?? 0.00);
        $stopLoss = floatval($_POST['stop_loss'] ?? 0.00);
        $triggerConfidence = floatval($_POST['trigger_confidence'] ?? 75.00);

        if (empty($exchangeId)) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Exchange ID is required']);
            return;
        }

        $exchange = $this->exchangeModel->getExchangeById($exchangeId, $userId);
        if (!$exchange) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Exchange not found']);
            return;
        }

        try {
            $updateCredentials = !empty($apiKey) && !empty($apiSecret);
            
            if ($updateCredentials) {
                $result = $this->exchangeModel->updateExchange(
                    $exchangeId, 
                    $userId, 
                    $apiKey, 
                    $apiSecret, 
                    $environment,
                    $nickname,
                    $stake,
                    $stakeAmount,
                    $stakePercent,
                    $leverage,
                    $margin,
                    $takeProfit,
                    $stopLoss,
                    $triggerConfidence
                );
            } else {
                $result = $this->exchangeModel->updateExchangeWithoutCredentials(
                    $exchangeId, 
                    $userId, 
                    $environment,
                    $nickname,
                    $stake,
                    $stakeAmount,
                    $stakePercent,
                    $leverage,
                    $margin,
                    $takeProfit,
                    $stopLoss,
                    $triggerConfidence
                );
            }
            
            if ($result) {
                header('Content-Type: application/json');
                echo json_encode(['success' => true, 'message' => 'Exchange updated successfully']);
            } else {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Failed to update exchange']);
            }
        } catch (\Exception $e) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
    }

    /**
     * Delete exchange integration
     */
    public function deleteExchange() {

        if (!isset($_SESSION['user_id'])) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            return;
        }

        $userId = $_SESSION['user_id'];
        $exchangeId = intval($_POST['exchange_id'] ?? 0);

        if (empty($exchangeId)) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Exchange ID required']);
            return;
        }

        $exchange = $this->exchangeModel->getExchangeById($exchangeId, $userId);
        if (!$exchange) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Exchange not found']);
            return;
        }

        $result = $this->exchangeModel->deleteExchange($exchangeId, $userId);
        
        header('Content-Type: application/json');
        if ($result) {
            echo json_encode(['success' => true, 'message' => 'Exchange deleted successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to delete exchange']);
        }
    }

    /**
     * Show exchange configuration page
     */
    public function configPage($exchangeId) {

        if (!isset($_SESSION['user_id'])) {
            $this->redirect('/login');
            return;
        }

        $userId = $_SESSION['user_id'];
        
        $exchange = $this->exchangeModel->getExchangeById($exchangeId, $userId);
        
        if (!$exchange) {
            $_SESSION['error'] = 'Exchange not found';
            $this->redirect('/integrations');
            return;
        }

        $this->view('integrations/exchange-config', [
            'exchange' => $exchange
        ]);
    }

    /**
     * Get or update exchange configuration
     */
    public function config() {

        if (!isset($_SESSION['user_id'])) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            return;
        }

        $userId = $_SESSION['user_id'];
        $exchangeId = intval($_GET['exchange_id'] ?? $_POST['exchange_id'] ?? 0);

        if (empty($exchangeId)) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Exchange ID required']);
            return;
        }

        $exchange = $this->exchangeModel->getExchangeById($exchangeId, $userId);
        if (!$exchange) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Exchange not found']);
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            $settings = $this->exchangeModel->getSettings($exchangeId, $userId);
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'settings' => $settings]);
            return;
        }

        $nickname = trim($_POST['nickname'] ?? '');
        $leverage = floatval($_POST['leverage'] ?? 0.00);
        $margin = trim($_POST['margin'] ?? 'cross');
        $stake = trim($_POST['stake'] ?? 'amount');
        $stakeAmount = floatval($_POST['stake_amount'] ?? 1.00);
        $stakePercent = floatval($_POST['stake_percent'] ?? 1.00);
        $takeProfit = floatval($_POST['take_profit'] ?? 0.00);
        $stopLoss = floatval($_POST['stop_loss'] ?? 0.00);
        $triggerConfidence = floatval($_POST['trigger_confidence'] ?? 75.00);
        $pendingOrderTimeout = isset($_POST['pending_order_timeout']) && $_POST['pending_order_timeout'] !== '' ? intval($_POST['pending_order_timeout']) : null;

        try {
            $result = $this->exchangeModel->updateExchangeSettings(
                $exchangeId,
                $userId,
                $nickname,
                $leverage,
                $margin,
                $stake,
                $stakeAmount,
                $stakePercent,
                $takeProfit,
                $stopLoss,
                $triggerConfidence,
                $pendingOrderTimeout
            );
            
            header('Content-Type: application/json');
            if ($result) {
                echo json_encode(['success' => true, 'message' => 'Settings saved successfully']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to save settings']);
            }
        } catch (\Exception $e) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
    }

    /**
     * Toggle exchange enabled/disabled
     */
    public function toggleExchange() {

        if (!isset($_SESSION['user_id'])) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            return;
        }

        $userId = $_SESSION['user_id'];
        $exchangeId = intval($_POST['exchange_id'] ?? 0);

        if (empty($exchangeId)) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Exchange ID required']);
            return;
        }

        $exchange = $this->exchangeModel->getExchangeById($exchangeId, $userId);
        if (!$exchange) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Exchange not found']);
            return;
        }

        $newActive = !$exchange['is_active'];
        $result = $this->exchangeModel->toggleExchange($exchangeId, $userId, $newActive);

        header('Content-Type: application/json');
        if ($result) {
            echo json_encode([
                'success' => true,
                'is_active' => (int) $newActive,
                'message' => $newActive ? 'Integration enabled' : 'Integration disabled'
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to update integration status']);
        }
    }

    /**
     * Test exchange connection
     */
    public function testExchange() {

        if (!isset($_SESSION['user_id'])) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            return;
        }

        $userId = $_SESSION['user_id'];
        $exchangeId = intval($_POST['exchange_id'] ?? 0);

        if (empty($exchangeId)) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Exchange ID required']);
            return;
        }

        $exchange = $this->exchangeModel->getExchangeWithKeys($exchangeId, $userId);
        if (!$exchange) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Exchange not found']);
            return;
        }

        try {
            $result = $this->testExchangeConnection($exchange);
            
            $status = $result['connected'] ? 'connected' : 'failed';
            $this->exchangeModel->updateConnectionStatus($exchangeId, $userId, $status);

            if (isset($result['detected_url']) && $result['connected']) {
                $detectedEnv = 'LIVE';
                if (strpos($result['detected_url'], 'testnet') !== false) {
                    $detectedEnv = 'TESTNET';
                } elseif (strpos($result['detected_url'], 'demo') !== false) {
                    $detectedEnv = 'DEMO';
                }
                
                if ($detectedEnv !== $exchange['environment']) {
                    $this->exchangeModel->updateEnvironment($exchangeId, $userId, $detectedEnv);
                }

                // Keep the local $exchange in sync so fetchAndSaveWalletSnapshot
                // uses the correct base URL (avoids 401 on the wrong environment)
                $exchange['environment'] = $detectedEnv;
                $result['environment'] = $detectedEnv;
            } else {
                $result['environment'] = $exchange['environment'];
            }

            // On first successful test: capture the initial wallet snapshot and link it
            if ($result['connected'] && empty($exchange['wallet_snapshot_id'])) {
                try {
                    $bybitService = new \App\Services\BybitPositionService();
                    $snapshotId   = $bybitService->fetchAndSaveWalletSnapshot($exchange, $userId);
                    if ($snapshotId) {
                        $this->exchangeModel->setWalletSnapshotId($exchangeId, $userId, $snapshotId);
                    }
                } catch (\Exception $snapshotEx) {
                    // Non-fatal — the connection test result is unaffected
                    error_log("Wallet snapshot capture failed for exchange #{$exchangeId}: " . $snapshotEx->getMessage());
                }
            }

            header('Content-Type: application/json');
            echo json_encode($result);
        } catch (\Exception $e) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
    }

    private function testExchangeConnection($exchange) {
        $exchangeName = $exchange['exchange_name'];
        $apiKey = $exchange['api_key'];
        $apiSecret = $exchange['api_secret'];
        $environment = $exchange['environment'];

        switch ($exchangeName) {
            case 'binance':
                return $this->testBinanceConnection($apiKey, $apiSecret, $environment);
            case 'bybit':
                return $this->testBybitConnection($apiKey, $apiSecret, $environment !== 'LIVE');
            default:
                return ['success' => false, 'connected' => false, 'message' => 'Unknown exchange'];
        }
    }

    private function testBinanceConnection($apiKey, $apiSecret, $environment = 'LIVE') {
        try {
            $configModel = new \App\Models\IntegrationConfig();
            $baseUrl = $configModel->getApiBaseUrl('binance', $environment);
            if (!$baseUrl) {
                // fallback for binance if not yet in integration_config
                $baseUrl = ($environment !== 'LIVE') ? 'https://testnet.binance.vision' : 'https://api.binance.com';
            }
            $endpoint = '/api/v3/account';
            $timestamp = time() * 1000;
            
            $queryString = "timestamp=$timestamp";
            $signature = hash_hmac('sha256', $queryString, $apiSecret);
            $url = "$baseUrl$endpoint?$queryString&signature=$signature";

            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'X-MBX-APIKEY: ' . $apiKey,
                'Content-Type: application/json'
            ]);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 5);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($httpCode === 200) {
                $data = json_decode($response, true);
                return [
                    'success' => true,
                    'connected' => true,
                    'message' => 'Connected successfully ✅',
                    'account_id' => $data['accountId'] ?? null
                ];
            } else {
                $data = json_decode($response, true);
                $errorMsg = $data['msg'] ?? 'Invalid API credentials';
                return [
                    'success' => false,
                    'connected' => false,
                    'message' => 'Connection failed: ' . $errorMsg . ' ❌'
                ];
            }
        } catch (\Exception $e) {
            return [
                'success' => false,
                'connected' => false,
                'message' => 'Error: ' . $e->getMessage()
            ];
        }
    }

    private function testBybitConnection($apiKey, $apiSecret, $testnet = false) {
        try {
            // Build URL list from integration_config
            $configModel = new \App\Models\IntegrationConfig();
            $bybitConfigs = $configModel->getByName('bybit');
            $apiUrls = [];
            foreach ($bybitConfigs as $cfg) {
                if (str_ends_with($cfg['key'], '_API_URL')) {
                    $apiUrls[$cfg['key']] = $cfg['value'];
                }
            }

            // Prioritise based on user-selected environment hint
            $urlsToTry = $testnet 
                ? [
                    $apiUrls['TESTNET_API_URL'] ?? 'https://api-testnet.bybit.com',
                    $apiUrls['DEMO_API_URL']    ?? 'https://api-demo.bybit.com',
                    $apiUrls['LIVE_API_URL']    ?? 'https://api.bybit.com',
                  ]
                : [
                    $apiUrls['LIVE_API_URL']    ?? 'https://api.bybit.com',
                    $apiUrls['DEMO_API_URL']    ?? 'https://api-demo.bybit.com',
                    $apiUrls['TESTNET_API_URL'] ?? 'https://api-testnet.bybit.com',
                  ];
            
            $lastError = '';
            
            foreach ($urlsToTry as $baseUrl) {
                $walletTest = $this->testBybitEndpoint($baseUrl, '/v5/account/wallet-balance', 'accountType=UNIFIED', $apiKey, $apiSecret);
                
                if (!$walletTest['success']) {
                    $lastError = $walletTest['error'];
                    continue;
                }
                
                $positionTest = $this->testBybitEndpoint($baseUrl, '/v5/position/list', 'category=linear&settleCoin=USDT', $apiKey, $apiSecret);
                
                if (!$positionTest['success']) {
                    $lastError = $positionTest['error'];
                    continue;
                }
                
                $envType = 'Live';
                if (strpos($baseUrl, 'testnet') !== false) {
                    $envType = 'Testnet';
                } elseif (strpos($baseUrl, 'demo') !== false) {
                    $envType = 'Demo';
                }
                
                return [
                    'success' => true,
                    'connected' => true,
                    'message' => "Connected ✅ ({$envType} - Wallet + Futures access verified)",
                    'detected_url' => $baseUrl
                ];
            }
            
            return [
                'success' => false,
                'connected' => false,
                'message' => 'Connection failed on all environments: ' . $lastError . ' ❌'
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'connected' => false,
                'message' => 'Error: ' . $e->getMessage()
            ];
        }
    }
    
    private function testBybitEndpoint($baseUrl, $endpoint, $params, $apiKey, $apiSecret) {
        $timestamp = intval(microtime(true) * 1000);
        $recvWindow = '5000';
        
        $queryString = $params ? "$params&timestamp=$timestamp&recvWindow=$recvWindow" : "timestamp=$timestamp&recvWindow=$recvWindow";
        
        $signaturePayload = $timestamp . $apiKey . $recvWindow . $queryString;
        $signature = hash_hmac('sha256', $signaturePayload, $apiSecret);
        
        $url = "$baseUrl$endpoint?$queryString";

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'X-BAPI-SIGN: ' . $signature,
            'X-BAPI-API-KEY: ' . $apiKey,
            'X-BAPI-TIMESTAMP: ' . $timestamp,
            'X-BAPI-RECV-WINDOW: ' . $recvWindow,
            'Content-Type: application/json'
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 5);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $data = json_decode($response, true);

        if (isset($data['retCode']) && $data['retCode'] == 0) {
            return ['success' => true];
        } else {
            $errorMsg = $data['retMsg'] ?? 'Invalid API credentials or insufficient permissions';
            return ['success' => false, 'error' => $errorMsg];
        }
    }

    /**
     * Switch a Bybit account to hedge mode (Both Sides / mode 3).
     *
     * retCode 0        → success (mode switched)
     * retCode 110025   → already in hedge mode → treated as success
     * retCode 110086   → account type does not support hedge mode
     * other retCodes   → surfaced as a user-friendly error
     */
    private function switchBybitToHedgeMode($apiKey, $apiSecret, $baseUrl) {
        $timestamp  = (string)round(microtime(true) * 1000);
        $recvWindow = '5000';
        $body       = json_encode(['category' => 'linear', 'coin' => 'USDT', 'mode' => 3]);
        $signStr    = $timestamp . $apiKey . $recvWindow . $body;
        $signature  = hash_hmac('sha256', $signStr, $apiSecret);

        $ch = curl_init("{$baseUrl}/v5/position/switch-mode");
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'X-BAPI-API-KEY: '     . $apiKey,
            'X-BAPI-TIMESTAMP: '   . $timestamp,
            'X-BAPI-SIGN: '        . $signature,
            'X-BAPI-RECV-WINDOW: ' . $recvWindow,
        ]);

        $response  = curl_exec($ch);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($curlError) {
            return ['success' => false, 'message' => 'Network error while switching to hedge mode.'];
        }

        $data    = json_decode($response, true);
        $retCode = $data['retCode'] ?? -1;
        $retMsg  = $data['retMsg']  ?? 'Unknown error';

        if ($retCode === 0) {
            return ['success' => true];
        }

        // Already in hedge mode
        if ($retCode === 110025) {
            return ['success' => true];
        }

        if ($retCode === 110086) {
            return ['success' => false, 'message' => 'Your Bybit account type does not support hedge mode.'];
        }

        $retMsgLower = strtolower($retMsg);
        if (strpos($retMsgLower, 'open order') !== false || strpos($retMsgLower, 'open position') !== false) {
            return [
                'success' => false,
                'message' => 'Cannot enable hedge mode: your Bybit account has open orders or positions. Please close them on Bybit first, then try adding the integration again.',
            ];
        }

        return ['success' => false, 'message' => 'Failed to enable hedge mode: ' . $retMsg];
    }
}
