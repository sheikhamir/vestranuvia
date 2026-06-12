<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/config.php';

use App\Models\ExchangeIntegration;

// Simulate session
session_start();
$_SESSION['user_id'] = 1; // Replace with your user ID

$userId = 1;
$exchangeId = 4; // Your exchange ID

$exchangeModel = new ExchangeIntegration();
$exchange = $exchangeModel->getExchangeWithKeys($exchangeId, $userId);

if (!$exchange) {
    die("Exchange not found\n");
}

echo "=== Exchange Details ===\n";
echo "ID: {$exchange['id']}\n";
echo "Name: {$exchange['exchange_name']}\n";
echo "Environment: {$exchange['environment']}\n";
echo "API Key: " . substr($exchange['api_key'], 0, 15) . "...\n";
echo "API Secret: " . substr($exchange['api_secret'], 0, 15) . "...\n\n";

// Test with REST API using IntegrationsController method
function testBybitEndpoint($baseUrl, $endpoint, $params, $apiKey, $apiSecret) {
    $timestamp = intval(microtime(true) * 1000);
    $recvWindow = '5000';
    
    $queryString = $params ? "$params&timestamp=$timestamp&recvWindow=$recvWindow" : "timestamp=$timestamp&recvWindow=$recvWindow";
    
    $signaturePayload = $timestamp . $apiKey . $recvWindow . $queryString;
    $signature = hash_hmac('sha256', $signaturePayload, $apiSecret);
    
    $url = "$baseUrl$endpoint?$queryString";

    echo "Testing: $url\n";
    echo "Signature Payload: $signaturePayload\n";
    echo "Signature: $signature\n\n";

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

    echo "HTTP Code: $httpCode\n";
    echo "Response: " . json_encode($data, JSON_PRETTY_PRINT) . "\n\n";

    if (isset($data['retCode']) && $data['retCode'] == 0) {
        return ['success' => true];
    } else {
        $errorMsg = $data['retMsg'] ?? 'Invalid API credentials or insufficient permissions';
        return ['success' => false, 'error' => $errorMsg];
    }
}

require_once __DIR__ . '/app/Models/IntegrationConfig.php';
$cfgModel = new \App\Models\IntegrationConfig();
$baseUrl = $cfgModel->getApiBaseUrl('bybit', $exchange['environment']) ?: 'https://api.bybit.com';

echo "=== Testing REST API ===\n";
$result = testBybitEndpoint($baseUrl, '/v5/position/list', 'category=linear&settleCoin=USDT', $exchange['api_key'], $exchange['api_secret']);

if ($result['success']) {
    echo "✅ REST API works! Credentials are valid.\n\n";
    
    // Now test WebSocket signature
    echo "=== WebSocket Signature Test ===\n";
    $expires = time() * 1000 + 10000;
    $wsSignature = hash_hmac('sha256', 'GET/realtime' . $expires, $exchange['api_secret']);
    
    echo "Expires: $expires\n";
    echo "API Key: {$exchange['api_key']}\n";
    echo "Signature: $wsSignature\n";
    echo "WS URL: " . ($cfgModel->getWsUrl('bybit', $exchange['environment']) ?: 'wss://stream.bybit.com/v5/private') . "\n";
} else {
    echo "❌ REST API failed: {$result['error']}\n";
    echo "The credentials in the database are not valid!\n";
}
