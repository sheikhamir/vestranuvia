<?php
// Background worker to analyze a signal and update signal_analysis logs/result
// Usage: php analyze_worker.php {analysisId}

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../app/Core/Model.php';
require_once __DIR__ . '/../app/Models/VolumeAnomalySignal.php';
require_once __DIR__ . '/../app/Models/SignalAnalysis.php';

use App\Models\VolumeAnomalySignal;
use App\Models\SignalAnalysis;

// Basic curl helper
function http_get($url) {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 20);
    $res = curl_exec($ch);
    $err = curl_error($ch);
    curl_close($ch);
    if ($res === false) return null;
    return $res;
}

function appendLog($analysisModel, $analysisId, $message) {
    $analysisModel->appendLog($analysisId, $message);
}

// Get args
$analysisId = $argv[1] ?? null;
if (!$analysisId) exit(1);

$signalModel = new VolumeAnomalySignal();
$analysisModel = new SignalAnalysis();

// Mark running
$analysisModel->setStatus($analysisId, 'running');
appendLog($analysisModel, $analysisId, 'Starting analysis');

$analysisRow = $analysisModel->find($analysisId);
if (!$analysisRow) exit(1);

$signal = $signalModel->getSignalById($analysisRow['signal_id']);
if (!$signal) {
    appendLog($analysisModel, $analysisId, 'Signal not found');
    $analysisModel->setStatus($analysisId, 'error');
    exit(1);
}

// Check for custom TP/SL values, otherwise use signal defaults
$tp = !empty($analysisRow['custom_tp_price']) ? floatval($analysisRow['custom_tp_price']) : floatval($signal['take_profit']);
$sl = !empty($analysisRow['custom_sl_price']) ? floatval($analysisRow['custom_sl_price']) : floatval($signal['stop_loss']);

appendLog($analysisModel, $analysisId, 'Using TP: ' . $tp . ' | SL: ' . $sl);

// Prepare symbol for exchange
$pair = $signal['pair'];
$symbol = strtoupper(str_replace(['_','/'], '', $pair));
$exchange = strtolower($signal['exchange'] ?? '');

// Supported exchanges
$isBinance = (strpos($exchange, 'binance') !== false);
$isBybit = (strpos($exchange, 'bybit') !== false);

if (!$isBinance && !$isBybit) {
    appendLog($analysisModel, $analysisId, 'Exchange not supported for automated analysis: ' . $signal['exchange']);
    $analysisModel->setStatus($analysisId, 'unsupported');
    exit(0);
}

// Helper to fetch klines from Binance
function fetch_binance_klines($symbol, $interval, $startMs, $endMs, $limit = 1000) {
    $base = 'https://api.binance.com/api/v3/klines';
    $params = http_build_query([
        'symbol' => $symbol,
        'interval' => $interval,
        'startTime' => $startMs,
        'endTime' => $endMs,
        'limit' => $limit
    ]);
    $url = $base . '?' . $params;
    $raw = http_get($url);
    if (!$raw) return [];
    $data = json_decode($raw, true);
    return $data ?? [];
}

// Helper to fetch aggregated trades from Binance
function fetch_binance_agg_trades($symbol, $startMs, $endMs, $limit = 1000) {
    $base = 'https://api.binance.com/api/v3/aggTrades';
    $params = http_build_query([
        'symbol' => $symbol,
        'startTime' => $startMs,
        'endTime' => $endMs,
        'limit' => $limit
    ]);
    $url = $base . '?' . $params;
    $raw = http_get($url);
    if (!$raw) return [];
    $data = json_decode($raw, true);
    return $data ?? [];
}

// Helper to fetch klines from Bybit
function fetch_bybit_klines($symbol, $interval, $startMs, $endMs, $limit = 200) {
    $base = 'https://api.bybit.com/v5/market/kline';
    $params = http_build_query([
        'category' => 'linear',
        'symbol' => $symbol,
        'interval' => $interval,
        'start' => $startMs,
        'end' => $endMs,
        'limit' => $limit
    ]);
    $url = $base . '?' . $params;
    $raw = http_get($url);
    if (!$raw) return [];
    $data = json_decode($raw, true);
    
    // Bybit returns data in different format: {retCode, result: {list: [[startTime, open, high, low, close, volume, turnover]]}}
    if (!isset($data['result']['list'])) return [];
    
    // Convert to Binance-like format for consistency
    $klines = [];
    foreach ($data['result']['list'] as $k) {
        $klines[] = [
            intval($k[0]), // open time
            $k[1], // open
            $k[2], // high
            $k[3], // low
            $k[4], // close
            $k[5], // volume
            intval($k[0]) + (get_interval_ms($interval) - 1000) // close time (approximate)
        ];
    }
    return $klines;
}

// Helper to get interval in milliseconds
function get_interval_ms($interval) {
    $map = [
        '1' => 60000, '3' => 180000, '5' => 300000, '15' => 900000,
        '30' => 1800000, '60' => 3600000, '120' => 7200000, '240' => 14400000,
        '360' => 21600000, 'D' => 86400000,
        // Binance style
        '1m' => 60000, '3m' => 180000, '5m' => 300000, '15m' => 900000,
        '30m' => 1800000, '1h' => 3600000, '2h' => 7200000, '4h' => 14400000,
        '6h' => 21600000, '1d' => 86400000
    ];
    return $map[$interval] ?? 3600000;
}

// Unified fetch function
function fetch_klines($exchange, $symbol, $interval, $startMs, $endMs) {
    // Convert interval format for Bybit (1h -> 60, 6h -> 360, 1d -> D)
    if (strpos($exchange, 'bybit') !== false) {
        $intervalMap = [
            '1m' => '1', '3m' => '3', '5m' => '5', '15m' => '15', '30m' => '30',
            '1h' => '60', '2h' => '120', '4h' => '240', '6h' => '360', '1d' => 'D'
        ];
        $bybitInterval = $intervalMap[$interval] ?? '60';
        return fetch_bybit_klines($symbol, $bybitInterval, $startMs, $endMs);
    } else {
        return fetch_binance_klines($symbol, $interval, $startMs, $endMs);
    }
}

// Parse signal times
$detectedAt = strtotime($signal['detected_at']);
$startMs = $detectedAt * 1000;
$endMs = time() * 1000; // analyze from detection time up to latest available data
appendLog($analysisModel, $analysisId, 'Signal detected at: ' . gmdate('Y-m-d H:i:s', $detectedAt) . ' UTC');
appendLog($analysisModel, $analysisId, 'Analysis window: ' . gmdate('Y-m-d H:i:s', $detectedAt) . ' to ' . gmdate('Y-m-d H:i:s', intval($endMs/1000)) . ' (UTC)');
appendLog($analysisModel, $analysisId, 'Fetching 6h candles');

$klines6h = fetch_klines($exchange, $symbol, '6h', $startMs, $endMs);
appendLog($analysisModel, $analysisId, 'Fetched ' . count($klines6h) . ' 6h candles');

// Log the candle times we got
if (!empty($klines6h)) {
    $firstCandle = $klines6h[0];
    $lastCandle = $klines6h[count($klines6h) - 1];
    appendLog($analysisModel, $analysisId, 'First candle: ' . gmdate('Y-m-d H:i:s', intval($firstCandle[0])/1000) . ', Last candle: ' . gmdate('Y-m-d H:i:s', intval($lastCandle[6])/1000));
}

$signalType = strtoupper($signal['signal']);

$tpHit = null;
$slHit = null;

// Analyze 6h candles to find candidate candles containing hits
appendLog($analysisModel, $analysisId, 'Analyzing 6h candles for TP/SL');
foreach ($klines6h as $k) {
    // Binance kline: [0 openTime,1 open,2 high,3 low,4 close,5 volume,6 closeTime,...]
    $openTime = intval($k[0]);
    $high = floatval($k[2]);
    $low = floatval($k[3]);

    if ($signalType === 'LONG') {
        if ($high >= $tp && !$tpHit) {
            $tpHit = ['level' => '6h', 'open' => $openTime, 'close' => intval($k[6]), 'high' => $high, 'low' => $low];
            appendLog($analysisModel, $analysisId, 'TP candidate in 6h candle starting ' . gmdate('c', $openTime/1000));
        }
        if ($low <= $sl && !$slHit) {
            $slHit = ['level' => '6h', 'open' => $openTime, 'close' => intval($k[6]), 'high' => $high, 'low' => $low];
            appendLog($analysisModel, $analysisId, 'SL candidate in 6h candle starting ' . gmdate('c', $openTime/1000));
        }
    } else {
        // SHORT logic: TP is lower price, SL is higher
        if ($low <= $tp && !$tpHit) {
            $tpHit = ['level' => '6h', 'open' => $openTime, 'close' => intval($k[6]), 'high' => $high, 'low' => $low];
            appendLog($analysisModel, $analysisId, 'TP candidate in 6h candle starting ' . gmdate('c', $openTime/1000));
        }
        if ($high >= $sl && !$slHit) {
            $slHit = ['level' => '6h', 'open' => $openTime, 'close' => intval($k[6]), 'high' => $high, 'low' => $low];
            appendLog($analysisModel, $analysisId, 'SL candidate in 6h candle starting ' . gmdate('c', $openTime/1000));
        }
    }
}

// If neither detected in 6h range
if (!$tpHit && !$slHit) {
    appendLog($analysisModel, $analysisId, 'No TP or SL detected up to latest data. Marking as not hit yet.');
    $analysisModel->setResult($analysisId, ['tp' => null, 'sl' => null, 'winner' => null, 'note' => 'Not hit yet (through latest data)']);
    exit(0);
}

// We'll drill down on whichever candidates we have. For each of TP and SL, find earliest exact trade timestamp.
$drillIntervals = ['6h','1h','15m','5m','1m'];

$finalTp = null;
$finalSl = null;

function drill_down($symbol, $intervals, $candidate, $targetPrice, $signalType, $isTp) {
    global $analysisModel, $analysisId, $signal, $exchange;

    $current = $candidate; // array with open and close ms
    appendLog($analysisModel, $analysisId, 'Drilling into ' . $current['level'] . ' candle starting ' . gmdate('c', $current['open']/1000));

    // For smaller intervals
    $levels = $intervals;
    // Start from index of candidate level
    $startIndex = array_search($current['level'], $levels);
    if ($startIndex === false) $startIndex = 0;

    for ($i = $startIndex+1; $i < count($levels); $i++) {
        $lvl = $levels[$i];
        appendLog($analysisModel, $analysisId, "Fetching $lvl candles for drill down");
        $klines = fetch_klines($exchange, $symbol, $lvl, $current['open'], $current['close']);
        appendLog($analysisModel, $analysisId, "Fetched " . count($klines) . " $lvl candles");

        $found = null;
        foreach ($klines as $k) {
            $openTime = intval($k[0]);
            $high = floatval($k[2]);
            $low = floatval($k[3]);
            $closeTime = intval($k[6]);

            if ($signalType === 'LONG') {
                if ($isTp && $high >= $targetPrice) { $found = ['level'=>$lvl,'open'=>$openTime,'close'=>$closeTime,'high'=>$high,'low'=>$low]; break; }
                if (!$isTp && $low <= $targetPrice) { $found = ['level'=>$lvl,'open'=>$openTime,'close'=>$closeTime,'high'=>$high,'low'=>$low]; break; }
            } else {
                if ($isTp && $low <= $targetPrice) { $found = ['level'=>$lvl,'open'=>$openTime,'close'=>$closeTime,'high'=>$high,'low'=>$low]; break; }
                if (!$isTp && $high >= $targetPrice) { $found = ['level'=>$lvl,'open'=>$openTime,'close'=>$closeTime,'high'=>$high,'low'=>$low]; break; }
            }
        }

        if ($found) {
            appendLog($analysisModel, $analysisId, ucfirst($isTp? 'TP':'SL') . " found in $lvl candle starting " . gmdate('c', $found['open']/1000));
            $current = $found;
            // continue to next smaller interval
        } else {
            appendLog($analysisModel, $analysisId, ucfirst($isTp? 'TP':'SL') . " not found in $lvl level");
            // Not found further
            break;
        }
    }

    // At the smallest level (1m) - try to fetch agg trades to get exact timestamp (Binance only)
    if (($current['level'] === '1m' || $current['level'] === end($levels)) && strpos($exchange, 'binance') !== false) {
        appendLog($analysisModel, $analysisId, 'Fetching aggTrades for precise timestamp');
        $trades = fetch_binance_agg_trades($symbol, $current['open'], $current['close']);
        appendLog($analysisModel, $analysisId, 'Fetched ' . count($trades) . ' trades');
        foreach ($trades as $t) {
            // aggTrade fields: a, p (price), q, f, l, T (timestamp), m, M
            $price = floatval($t['p']);
            $ts = intval($t['T']);
            if ($signalType === 'LONG') {
                if ($isTp && $price >= $targetPrice) return ['ts'=>$ts,'price'=>$price];
                if (!$isTp && $price <= $targetPrice) return ['ts'=>$ts,'price'=>$price];
            } else {
                if ($isTp && $price <= $targetPrice) return ['ts'=>$ts,'price'=>$price];
                if (!$isTp && $price >= $targetPrice) return ['ts'=>$ts,'price'=>$price];
            }
        }
    }

    // If no precise trade found, return approximate using candle open time
    return ['ts'=>$current['open'],'price'=>($isTp? $targetPrice : $targetPrice)];
}

// Drill TP and SL if candidates exist
if ($tpHit) {
    appendLog($analysisModel, $analysisId, 'Drilling down for TP');
    $finalTp = drill_down($symbol, $drillIntervals, $tpHit, $tp, $signalType, true);
    appendLog($analysisModel, $analysisId, 'TP resolved: ' . json_encode($finalTp));
}

if ($slHit) {
    appendLog($analysisModel, $analysisId, 'Drilling down for SL');
    $finalSl = drill_down($symbol, $drillIntervals, $slHit, $sl, $signalType, false);
    appendLog($analysisModel, $analysisId, 'SL resolved: ' . json_encode($finalSl));
}

// Determine which occurred first
$winner = null;
if ($finalTp && $finalSl) {
    if ($finalTp['ts'] < $finalSl['ts']) $winner = 'tp';
    elseif ($finalSl['ts'] < $finalTp['ts']) $winner = 'sl';
    else $winner = 'tie';
} elseif ($finalTp) {
    $winner = 'tp';
} elseif ($finalSl) {
    $winner = 'sl';
} else {
    $winner = null;
}

$result = [
    'tp' => $finalTp,
    'sl' => $finalSl,
    'winner' => $winner
];

$analysisModel->setResult($analysisId, $result);
appendLog($analysisModel, $analysisId, 'Analysis completed');

exit(0);
