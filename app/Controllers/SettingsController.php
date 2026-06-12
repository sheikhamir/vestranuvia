<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\User;
use App\Models\ExchangeIntegration;
use App\Services\PushBulletService;

/**
 * Settings Controller
 * Handles user settings including exchange integrations and profile management
 */
class SettingsController extends Controller {
    
    private $userModel;
    private $exchangeModel;
    private $pushBulletService;
    
    public function __construct() {
        $this->userModel = new User();
        $this->exchangeModel = new ExchangeIntegration();
        $this->pushBulletService = new PushBulletService();
    }
    
    /**
     * Show settings page
     */
    public function index() {
        
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('/login');
            return;
        }
        
        $userId = $_SESSION['user_id'];
        $user = $this->userModel->find($userId);
        $pbSettings = $this->userModel->getPushBulletSettings($userId);
        
        // Get devices if token exists
        $devices = null;
        if (!empty($pbSettings['token'])) {
            $devices = $this->pushBulletService->getDevices($pbSettings['token']);
        }
        
        $this->view('settings/index', [
            'user' => $user,
            'pushbullet' => $pbSettings,
            'devices' => $devices
        ]);
    }
    
    /**
     * Update PushBullet settings
     */
    public function updatePushBullet() {
        
        if (!isset($_SESSION['user_id'])) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            return;
        }
        
        $userId = $_SESSION['user_id'];
        $token = trim($_POST['pushbullet_token'] ?? '');
        $deviceIden = trim($_POST['pushbullet_device_iden'] ?? '');
        
        // If token is empty, remove PushBullet configuration
        if (empty($token)) {
            $this->userModel->removePushBulletToken($userId);
            header('Content-Type: application/json');
            echo json_encode([
                'success' => true, 
                'message' => 'PushBullet notifications disabled'
            ]);
            return;
        }
        
        // Verify token is valid
        if (!$this->pushBulletService->verifyToken($token)) {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false, 
                'message' => 'Invalid PushBullet access token'
            ]);
            return;
        }
        
        // Update token
        $result = $this->userModel->updatePushBulletToken(
            $userId, 
            $token, 
            !empty($deviceIden) ? $deviceIden : null
        );
        
        if ($result) {
            // Send test notification
            $testResult = $this->pushBulletService->sendTestNotification($token);
            
            header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'message' => 'PushBullet configured successfully! Check your device for a test notification.',
                'test_sent' => $testResult['success']
            ]);
        } else {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'message' => 'Failed to save settings'
            ]);
        }
    }
    
    /**
     * Toggle PushBullet notifications
     */
    public function togglePushBullet() {
        
        if (!isset($_SESSION['user_id'])) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            return;
        }
        
        $userId = $_SESSION['user_id'];
        $enabled = isset($_POST['enabled']) ? (bool)$_POST['enabled'] : false;
        
        $result = $this->userModel->togglePushBullet($userId, $enabled);
        
        header('Content-Type: application/json');
        echo json_encode([
            'success' => $result,
            'message' => $enabled ? 'Notifications enabled' : 'Notifications disabled'
        ]);
    }
    
    /**
     * Test PushBullet notification
     */
    public function testPushBullet() {
        
        if (!isset($_SESSION['user_id'])) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            return;
        }
        
        $userId = $_SESSION['user_id'];
        $pbSettings = $this->userModel->getPushBulletSettings($userId);
        
        if (empty($pbSettings['token'])) {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'message' => 'No PushBullet token configured'
            ]);
            return;
        }
        
        $result = $this->pushBulletService->sendTestNotification($pbSettings['token']);
        
        header('Content-Type: application/json');
        echo json_encode($result);
    }
    
    /**
     * Update user profile (email, name, etc.)
     */
    public function updateProfile() {
        
        if (!isset($_SESSION['user_id'])) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            return;
        }
        
        $userId = $_SESSION['user_id'];
        $email = trim($_POST['email'] ?? '');
        $username = trim($_POST['username'] ?? '');
        
        // Validate input
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Invalid email address']);
            return;
        }
        
        if (empty($username) || strlen($username) < 3) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Username must be at least 3 characters']);
            return;
        }
        
        // Check if email already exists (for another user)
        $existingEmail = $this->userModel->findByEmail($email);
        if ($existingEmail && $existingEmail['id'] != $userId) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Email is already in use']);
            return;
        }
        
        // Check if username already exists (for another user)
        $existingUsername = $this->userModel->findByUsername($username);
        if ($existingUsername && $existingUsername['id'] != $userId) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Username is already in use']);
            return;
        }
        
        // Update user
        $result = $this->userModel->update($userId, [
            'email' => $email,
            'username' => $username
        ]);
        
        if ($result) {
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'message' => 'Profile updated successfully']);
        } else {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Failed to update profile']);
        }
    }
    
    /**
     * Update user password
     */
    public function updatePassword() {
        
        if (!isset($_SESSION['user_id'])) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            return;
        }
        
        $userId = $_SESSION['user_id'];
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        
        // Validate input
        if (empty($currentPassword)) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Current password is required']);
            return;
        }
        
        if (empty($newPassword) || strlen($newPassword) < 8) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Password must be at least 8 characters']);
            return;
        }
        
        if ($newPassword !== $confirmPassword) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Passwords do not match']);
            return;
        }
        
        // Verify current password
        $user = $this->userModel->find($userId);
        if (!$user || !$this->userModel->verifyPassword($currentPassword, $user['password'])) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Current password is incorrect']);
            return;
        }
        
        // Update password
        $result = $this->userModel->updatePassword($userId, $newPassword);
        
        if ($result) {
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'message' => 'Password updated successfully']);
        } else {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Failed to update password']);
        }
    }

    /**
     * Add new exchange integration
     */
    public function addExchange() {

        if (!isset($_SESSION['user_id'])) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            return;
        }

        $userId = $_SESSION['user_id'];
        $exchangeName = trim($_POST['exchange_name'] ?? '');
        $nickname = trim($_POST['nickname'] ?? '');
        $apiKey = trim($_POST['api_key'] ?? '');
        $apiSecret = trim($_POST['api_secret'] ?? '');
        $environment = trim($_POST['environment'] ?? 'LIVE');
        if (!in_array($environment, ['LIVE', 'TESTNET', 'DEMO'])) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Invalid environment value']);
            return;
        }

        // Validate input
        if (empty($exchangeName) || empty($apiKey) || empty($apiSecret)) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'All fields are required']);
            return;
        }

        // Check if exchange already exists
        if ($this->exchangeModel->hasExchange($userId, $exchangeName, $environment)) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'You already have this exchange configured']);
            return;
        }

        try {
            $result = $this->exchangeModel->addExchange($userId, $exchangeName, $apiKey, $apiSecret, $environment, $nickname);
            
            if ($result) {
                header('Content-Type: application/json');
                echo json_encode(['success' => true, 'message' => 'Exchange added successfully']);
            } else {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Failed to add exchange']);
            }
        } catch (\Exception $e) {
            header('Content-Type: application/json');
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

        // Validate input - exchange ID is required, but API keys are optional (if blank, keep existing)
        if (empty($exchangeId)) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Exchange ID is required']);
            return;
        }

        // Verify ownership
        $exchange = $this->exchangeModel->getExchangeById($exchangeId, $userId);
        if (!$exchange) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Exchange not found']);
            return;
        }

        try {
            // Check if API credentials are provided
            $updateCredentials = !empty($apiKey) && !empty($apiSecret);
            
            if ($updateCredentials) {
                // Update everything including API credentials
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
                // Update only non-credential fields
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

        // Verify ownership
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
        
        // Get exchange details
        $exchange = $this->exchangeModel->getExchangeById($exchangeId, $userId);
        
        if (!$exchange) {
            $_SESSION['error'] = 'Exchange not found';
            $this->redirect('/settings');
            return;
        }

        $this->view('settings/exchange-config', [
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

        // Verify ownership
        $exchange = $this->exchangeModel->getExchangeById($exchangeId, $userId);
        if (!$exchange) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Exchange not found']);
            return;
        }

        // GET request - fetch settings
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            $settings = $this->exchangeModel->getSettings($exchangeId, $userId);
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'settings' => $settings]);
            return;
        }

        // POST request - update settings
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
            // Use the model's database connection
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

        // Get exchange with keys
        $exchange = $this->exchangeModel->getExchangeWithKeys($exchangeId, $userId);
        if (!$exchange) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Exchange not found']);
            return;
        }

        try {
            $result = $this->testExchangeConnection($exchange);
            
            // Update connection status
            $status = $result['connected'] ? 'connected' : 'failed';
            $this->exchangeModel->updateConnectionStatus($exchangeId, $userId, $status);

            // If we detected a different environment, update it in the database
            if (isset($result['detected_url']) && $result['connected']) {
                $detectedEnv = 'LIVE';
                if (strpos($result['detected_url'], 'testnet') !== false) {
                    $detectedEnv = 'TESTNET';
                } elseif (strpos($result['detected_url'], 'demo') !== false) {
                    $detectedEnv = 'DEMO';
                }
                
                // Update the environment type if it's different
                if ($detectedEnv !== $exchange['environment']) {
                    $this->exchangeModel->updateEnvironment($exchangeId, $userId, $detectedEnv);
                }
                
                $result['environment'] = $detectedEnv;
            } else {
                $result['environment'] = $exchange['environment'];
            }

            header('Content-Type: application/json');
            echo json_encode($result);
        } catch (\Exception $e) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
    }

    /**
     * Test connection with exchange API
     */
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

    /**
     * Test Binance connection
     */
    private function testBinanceConnection($apiKey, $apiSecret, $environment = 'LIVE') {
        try {
            $configModel = new \App\Models\IntegrationConfig();
            $baseUrl = $configModel->getApiBaseUrl('binance', $environment);
            if (!$baseUrl) {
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

    /**
     * Test ByBit connection - Tests Wallet and Futures trading API access
     * Automatically detects if API keys are for demo, testnet, or live
     */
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
                // Test 1: Wallet Balance (required for wallet operations)
                $walletTest = $this->testBybitEndpoint($baseUrl, '/v5/account/wallet-balance', 'accountType=UNIFIED', $apiKey, $apiSecret);
                
                if (!$walletTest['success']) {
                    $lastError = $walletTest['error'];
                    continue; // Try next URL
                }
                
                // Test 2: Position data (required for futures trading)
                $positionTest = $this->testBybitEndpoint($baseUrl, '/v5/position/list', 'category=linear&settleCoin=USDT', $apiKey, $apiSecret);
                
                if (!$positionTest['success']) {
                    $lastError = $positionTest['error'];
                    continue; // Try next URL
                }
                
                // Determine environment type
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
            
            // All URLs failed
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
    
    /**
     * Test a specific Bybit endpoint
     */
    private function testBybitEndpoint($baseUrl, $endpoint, $params, $apiKey, $apiSecret) {
        $timestamp = intval(microtime(true) * 1000);
        $recvWindow = '5000';
        
        // Build query string with all parameters
        $queryString = $params ? "$params&timestamp=$timestamp&recvWindow=$recvWindow" : "timestamp=$timestamp&recvWindow=$recvWindow";
        
        // Bybit v5 signature: timestamp + apiKey + recvWindow + queryString (with ALL parameters)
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
}
