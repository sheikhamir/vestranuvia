<?php
require_once 'config.php';
require_once 'app/Models/VolumeSpike.php';
require_once 'app/Models/VolumeAnomalySignal.php';

use App\Models\VolumeSpike;
use App\Models\VolumeAnomalySignal;

echo "=== DASHBOARD DATA VERIFICATION ===\n";
echo "Current UTC time: " . gmdate('Y-m-d H:i:s') . "\n\n";

$volumeSpike = new VolumeSpike();
$signalModel = new VolumeAnomalySignal();

echo "--- Volume Spikes (Daily Stats) ---\n";
$spikesDaily = $volumeSpike->getDailyStats();
echo "Dates: " . implode(', ', array_keys($spikesDaily)) . "\n";
echo "Counts: " . implode(', ', array_values($spikesDaily)) . "\n\n";

echo "--- Trading Signals (Daily Stats) ---\n";
$signalsDaily = $signalModel->getDailyStats();
echo "Dates: " . implode(', ', array_keys($signalsDaily)) . "\n";
echo "Counts: " . implode(', ', array_values($signalsDaily)) . "\n\n";

echo "--- Volume Spikes (By Timeframe) ---\n";
$spikesByTimeframe = $volumeSpike->getDailyStatsByTimeframe();
echo "Timeframes: " . implode(', ', array_keys($spikesByTimeframe)) . "\n";
if (!empty($spikesByTimeframe)) {
    $firstTimeframe = array_key_first($spikesByTimeframe);
    echo "Sample dates ($firstTimeframe): " . implode(', ', array_keys($spikesByTimeframe[$firstTimeframe])) . "\n";
}

echo "\n✓ Both charts should show dates: Feb 7-14\n";
