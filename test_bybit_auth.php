<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/app/Core/Model.php';
require_once __DIR__ . '/app/Models/ExchangeIntegration.php';

use App\Models\ExchangeIntegration;

// Get victor's Bybit exchange
$exchangeModel = new ExchangeIntegration();
$exchanges = $exchangeModel->getUserExchanges(3);

$bybitExchangeId = null;
foreach ($exchanges as $exchange) {
    if ($exchange['exchange_name'] === 'bybit') {
        $bybitExchangeId = $exchange['id'];
        break;
    }
}

$bybitExchange = $exchangeModel->getExchangeWithKeys($bybitExchangeId, 3);
$apiKey = $bybitExchange['api_key'];
$apiSecret = $bybitExchange['api_secret'];
$environment = $bybitExchange['environment'];
require_once __DIR__ . '/app/Models/IntegrationConfig.php';
$cfgModel = new \App\Models\IntegrationConfig();
$baseUrl = $cfgModel->getApiBaseUrl('bybit', $environment) ?: 'https://api.bybit.com';

echo "🔐 Testing Bybit API Authentication\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";
echo "Base URL: {$baseUrl}\n";
echo "API Key: " . substr($apiKey, 0, 10) . "..." . substr($apiKey, -6) . "\n";
echo "API Secret: " . substr($apiSecret, 0, 10) . "..." . substr($apiSecret, -6) . "\n\n";

// Test 1: Server time
echo "1️⃣  Checking Bybit Server Time (No Auth Required):\n";
$ch = curl_init("{$baseUrl}/v5/market/time");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "   HTTP Code: {$httpCode}\n";
echo "   Response: {$response}\n\n";

$serverTime = json_decode($response, true);
if (isset($serverTime['result']['timeNano'])) {
    $bybitTime = substr($serverTime['result']['timeNano'], 0, 13);
    $localTime = round(microtime(true) * 1000);
    $timeDiff = abs($bybitTime - $localTime);
    echo "   Bybit Time: {$bybitTime}\n";
    echo "   Local Time: {$localTime}\n";
    echo "   Difference: {$timeDiff} ms\n\n";
}

// Test 2: Get Wallet Balance (Requires Auth)
echo "2️⃣  Testing Authentication with Wallet Balance:\n";

$timestamp = (string)round(microtime(true) * 1000);
$recvWindow = '5000';

$params = [
    'accountType' => 'CONTRACT'
];

$queryString = http_build_query($params);
$signString = $timestamp . $apiKey . $recvWindow . $queryString;
$signature = hash_hmac('sha256', $signString, $apiSecret);

echo "   Timestamp: {$timestamp}\n";
echo "   Recv Window: {$recvWindow}\n";
echo "   Query String: {$queryString}\n";
echo "   Sign String: {$signString}\n";
echo "   Signature: {$signature}\n\n";

$url = "{$baseUrl}/v5/account/wallet-balance?{$queryString}&timestamp={$timestamp}&recv_window={$recvWindow}";

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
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

echo "   HTTP Code: {$httpCode}\n";
echo "   Response: " . json_encode(json_decode($response, true), JSON_PRETTY_PRINT) . "\n\n";

// Test 3: Get Order History (Simpler endpoint)
echo "3️⃣  Testing Order History Endpoint:\n";

$timestamp = (string)round(microtime(true) * 1000);
$params = [
    'category' => 'linear',
    'limit' => 10
];

$queryString = http_build_query($params);
$signString = $timestamp . $apiKey . $recvWindow . $queryString;
$signature = hash_hmac('sha256', $signString, $apiSecret);

$url = "{$baseUrl}/v5/order/history?{$queryString}&timestamp={$timestamp}&recv_window={$recvWindow}";

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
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

echo "   HTTP Code: {$httpCode}\n";
$data = json_decode($response, true);
echo "   Response: " . json_encode($data, JSON_PRETTY_PRINT) . "\n\n";

if ($data && $data['retCode'] == 0) {
    echo "   ✅ Authentication successful!\n";
    $orders = $data['result']['list'] ?? [];
    echo "   Found " . count($orders) . " orders\n";
} else {
    echo "   ❌ Authentication failed\n";
    if ($data) {
        echo "   Error Code: {$data['retCode']}\n";
        echo "   Error Message: {$data['retMsg']}\n";
    }
}
