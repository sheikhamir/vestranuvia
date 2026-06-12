<?php
require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/app/Models/VolumeSpike.php';
require_once __DIR__ . '/app/Models/VolumeAnomalySignal.php';

echo "<h2>Current Dashboard Data Check - " . date('Y-m-d H:i:s') . "</h2>";

$volumeSpike = new VolumeSpike();
$signalModel = new VolumeAnomalySignal();

echo "<h3>Volume Spikes Data:</h3>";
$spikesData = $volumeSpike->getDailyStatsByTimeframe();
echo "<pre>";
print_r($spikesData);
echo "</pre>";

echo "<h3>Signals Data:</h3>";
$signalsData = $signalModel->getDailyStats();
echo "<pre>";
print_r($signalsData);
echo "</pre>";

echo "<h3>JSON Encoded (as sent to view):</h3>";
echo "<pre>";
echo "spikesData = " . json_encode($spikesData) . "\n\n";
echo "signalsData = " . json_encode($signalsData) . "\n";
echo "</pre>";

echo "<h3>Server Timezone Info:</h3>";
echo "date_default_timezone_get(): " . date_default_timezone_get() . "<br>";
echo "Current time: " . date('Y-m-d H:i:s') . "<br>";
echo "UTC time: " . gmdate('Y-m-d H:i:s') . "<br>";
