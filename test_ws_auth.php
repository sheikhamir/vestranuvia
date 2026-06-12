<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "Starting WebSocket auth test...\n\n";

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/config.php';

echo "Config loaded\n";

// Get database connection
$pdo = Database::getInstance()->getConnection();

echo "Database connected\n";

// Get an exchange record
$stmt = $pdo->prepare("SELECT * FROM user_exchanges WHERE is_active = 1 LIMIT 1");
$stmt->execute();
$exchange = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$exchange) {
    die("No active exchange found\n");
}

echo "Exchange ID: {$exchange['id']}\n";
echo "Exchange Name: {$exchange['exchange_name']}\n";
echo "Environment: {$exchange['environment']}\n\n";

// Decrypt function
function decrypt($data) {
    $encryptionKey = getenv('ENCRYPTION_KEY') ?: $_ENV['ENCRYPTION_KEY'] ?? null;
    
    if (!$encryptionKey) {
        throw new Exception('Encryption key not configured');
    }
    
    $data = base64_decode($data);
    $iv = substr($data, 0, openssl_cipher_iv_length('AES-256-CBC'));
    $encrypted = substr($data, openssl_cipher_iv_length('AES-256-CBC'));
    
    return openssl_decrypt($encrypted, 'AES-256-CBC', $encryptionKey, 0, $iv);
}

// Decrypt credentials
$apiKey = decrypt($exchange['api_key']);
$apiSecret = decrypt($exchange['api_secret']);

echo "Decrypted API Key: " . substr($apiKey, 0, 10) . "..." . substr($apiKey, -5) . "\n";
echo "Decrypted API Secret: " . substr($apiSecret, 0, 10) . "..." . substr($apiSecret, -5) . "\n\n";

// Generate WebSocket authentication
$expires = time() * 1000 + 10000; // Current time + 10 seconds in milliseconds
$signatureString = 'GET/realtime' . $expires;
$signature = hash_hmac('sha256', $signatureString, $apiSecret);

echo "=== WebSocket Authentication ===\n";
echo "Expires: $expires\n";
echo "Signature String: $signatureString\n";
echo "Signature: $signature\n\n";

echo "=== Auth Message ===\n";
$authMessage = [
    "op" => "auth",
    "args" => [$apiKey, $expires, $signature]
];
echo json_encode($authMessage, JSON_PRETTY_PRINT) . "\n\n";

// Test with REST API first to verify credentials
require_once __DIR__ . '/app/Models/IntegrationConfig.php';
$cfgModel = new \App\Models\IntegrationConfig();
$baseUrl = $cfgModel->getApiBaseUrl('bybit', $exchange['environment']) ?: 'https://api.bybit.com';

$timestamp = round(microtime(true) * 1000);
$recvWindow = 5000;

$params = [
    'category' => 'linear'
];

$queryString = http_build_query($params);
$queryString .= "&timestamp={$timestamp}&recv_window={$recvWindow}";

$restSignature = hash_hmac('sha256', $queryString, $apiSecret);

$url = "{$baseUrl}/v5/position/list?{$queryString}&sign={$restSignature}";

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "X-BAPI-API-KEY: {$apiKey}",
    "X-BAPI-TIMESTAMP: {$timestamp}",
    "X-BAPI-SIGN: {$restSignature}",
    "Content-Type: application/json"
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "=== REST API Test ===\n";
echo "HTTP Status: {$httpCode}\n";
echo "Response: " . substr($response, 0, 200) . "...\n";

$data = json_decode($response, true);
if ($data['retCode'] == 0) {
    echo "✅ REST API credentials are valid!\n";
} else {
    echo "❌ REST API error: {$data['retMsg']}\n";
}
