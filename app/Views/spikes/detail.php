@extends('layouts.main')

<?php
// Extract currency from pair (e.g., BCHUSDT -> USDT)
function extractCurrency($pair) {
    if (preg_match('/(USDT|USDC|BTC|ETH|BNB|BUSD)$/i', $pair, $matches)) {
        return $matches[1];
    }
    return 'USDT'; // Default
}

// Format volume with appropriate suffix (K, M) and currency
function formatVolume($volume, $currency = 'USDT') {
    $vol = floatval($volume);
    if ($vol >= 1000000) {
        return number_format($vol / 1000000, 2) . 'M ' . $currency;
    } elseif ($vol >= 1000) {
        return number_format($vol / 1000, 1) . 'K ' . $currency;
    } else {
        return number_format($vol, 0) . ' ' . $currency;
    }
}
?>

@section('title')
<?php echo htmlspecialchars($spike['pair'] ?? 'Unknown'); ?> - Volume Spike Detail
@endsection

@section('styles')
<link rel="stylesheet" href="/css/palette.css">
<link rel="stylesheet" href="/css/design-system.css">
<link rel="stylesheet" href="/css/volume-spikes.css">
@endsection

@section('content')
<div class="spike-detail-page">

    <!-- Header with Key Metrics -->
    <div class="spike-header">
        <div class="container">
            <div class="header-content">
                <div class="spike-title-row">
                    <div class="spike-pair">
                        <?php echo htmlspecialchars($spike['pair'] ?? 'Unknown'); ?>
                        <span class="exchange-badge"><?php echo htmlspecialchars($spike['exchange'] ?? 'N/A'); ?></span>
                    </div>
                    <span class="status-badge <?php echo strtolower($spike['status'] ?? 'active'); ?>">
                        <?php echo htmlspecialchars($spike['status'] ?? 'Active'); ?>
                    </span>
                </div>

                <!-- Quick Stats -->
                <div class="quick-stats">
                    <div class="quick-stat">
                        <div class="quick-stat-label">Spike Ratio</div>
                        <div class="quick-stat-value highlight">
                            <?php echo number_format($spike['actual_spike_ratio'] ?? 0, 2); ?>x
                        </div>
                    </div>

                    <div class="quick-stat">
                        <div class="quick-stat-label">Current Price</div>
                        <div class="quick-stat-value">
                            $<?php echo number_format($spike['current_price'] ?? 0, 8); ?>
                        </div>
                    </div>

                    <div class="quick-stat">
                        <div class="quick-stat-label">24h Change</div>
                        <div class="quick-stat-value <?php echo ($spike['price_change_24h'] ?? 0) >= 0 ? 'highlight' : 'alert'; ?>">
                            <?php echo ($spike['price_change_24h'] ?? 0) >= 0 ? '+' : ''; ?>
                            <?php echo number_format($spike['price_change_24h'] ?? 0, 2); ?>%
                        </div>
                    </div>

                    <div class="quick-stat">
                        <div class="quick-stat-label">Timeframe</div>
                        <div class="quick-stat-value">
                            <?php echo htmlspecialchars($spike['candle_size'] ?? 'N/A'); ?>
                        </div>
                    </div>

                    <div class="quick-stat">
                        <div class="quick-stat-label">Volume 24h</div>
                        <div class="quick-stat-value" id="volume-24h">
                            <?php 
                            $vol24h = floatval($spike['volume_24h_millions'] ?? 0) * 1000000;
                            echo formatVolume($vol24h, extractCurrency($spike['pair'])); 
                            ?>
                        </div>
                        <div class="quick-stat-sublabel" style="font-size: 10px; color: #6c757d; margin-top: 2px;">
                            Live: <span id="live-volume-24h">Loading...</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="detail-content">
        <div class="container">
            <div class="content-layout">
                <!-- Left Column: Chart -->
                <div>
                    <div class="chart-section">
                        <div class="section-header">
                            <h2 class="section-title">Price Chart with Volume Spikes</h2>
                            <div class="timeframe-selector">
                                <button class="timeframe-btn" data-timeframe="1m">1m</button>
                                <button class="timeframe-btn" data-timeframe="3m">3m</button>
                                <button class="timeframe-btn" data-timeframe="5m">5m</button>
                                <button class="timeframe-btn" data-timeframe="15m">15m</button>
                                <button class="timeframe-btn" data-timeframe="30m">30m</button>
                                <button class="timeframe-btn active" data-timeframe="1h">1h</button>
                                <button class="timeframe-btn" data-timeframe="4h">4h</button>
                                <button class="timeframe-btn" data-timeframe="6h">6h</button>
                                <button class="timeframe-btn" data-timeframe="1d">1D</button>
                            </div>
                        </div>
                        <div id="tradingview-chart"></div>
                        
                        <div class="alert-box info">
                            <div class="alert-title">Volume Spike Analysis</div>
                            <div class="alert-text">
                                Current spike detected at <?php $dt = new DateTime($spike['created_at'] ?? 'now', new DateTimeZone('UTC')); echo $dt->format('M d, Y H:i'); ?> UTC
                                with <?php echo number_format($spike['actual_spike_ratio'] ?? 0, 2); ?>x normal volume.
                                <?php 
                                $totalSpikes = count($allPairSpikes ?? []);
                                if ($totalSpikes > 1): 
                                ?>
                                <br>Total of <strong><?php echo $totalSpikes; ?> spikes</strong> detected for this pair. Click any spike in the list to view it on the chart.
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Column: Spike List + Info Cards -->
                <div class="right-sidebar">
                    <!-- Quick Action Buttons -->
                    <div class="quick-actions">
                        <?php 
                        $pairFormatted = str_replace('_', '', $spike['pair']);
                        $exchangeLower = strtolower($spike['exchange']);
                        ?>
                        <a href="https://www.tradingview.com/chart/?symbol=<?php echo urlencode($spike['exchange'] . ':' . $pairFormatted); ?>" 
                           target="_blank" 
                           class="quick-action-btn tradingview">
                            📈 TradingView
                        </a>
                        <?php if ($exchangeLower === 'mexc'): ?>
                            <a href="https://www.mexc.com/exchange/<?php echo urlencode($spike['pair']); ?>" 
                               target="_blank" 
                               class="quick-action-btn exchange">
                                🔗 MEXC Futures
                            </a>
                        <?php elseif ($exchangeLower === 'bybit'): ?>
                            <a href="https://www.bybit.com/trade/usdt/<?php echo urlencode($spike['pair']); ?>" 
                               target="_blank" 
                               class="quick-action-btn exchange">
                                🔗 Bybit Futures
                            </a>
                        <?php else: ?>
                            <a href="https://www.<?php echo urlencode($exchangeLower); ?>.com" 
                               target="_blank" 
                               class="quick-action-btn exchange">
                                🔗 <?php echo htmlspecialchars($spike['exchange']); ?>
                            </a>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Spike List -->
                    <div class="spike-list-sidebar">
                        <div class="spike-list-header">
                            <h3 class="spike-list-title">All Detected Spikes</h3>
                            <p class="spike-count"><?php echo count($allPairSpikes ?? []); ?> total spikes</p>
                        </div>
                        
                        <div class="spike-list-items">
                            <?php if (!empty($allPairSpikes)): ?>
                                <?php foreach ($allPairSpikes as $index => $pairSpike): ?>
                                    <div class="spike-item <?php echo $pairSpike['id'] == $spike['id'] ? 'active' : ''; ?>">
                                        <span class="spike-item-candle"><?php echo htmlspecialchars($pairSpike['candle_size']); ?></span>
                                        <span class="spike-item-ratio"><?php echo number_format($pairSpike['actual_spike_ratio'], 2); ?>x</span>
                                        <span class="spike-item-time"><?php $dt = new DateTime($pairSpike['created_at'], new DateTimeZone('UTC')); echo $dt->format('M d, H:i'); ?></span>
                                        <span class="spike-item-volume"><?php echo formatVolume($pairSpike['latest_volume'], extractCurrency($pairSpike['pair'])); ?></span>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p style="color: #6B7280; text-align: center; padding: var(--space-8);">No spikes found</p>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Info Cards -->
                    <div class="info-cards">
                        <!-- Spike Details -->
                        <div class="info-card">
                            <h3 class="info-card-title">Spike Details</h3>
                        
                        <div class="info-row">
                            <span class="info-label">Detection Time</span>
                            <span class="info-value">
                                <?php $dt = new DateTime($spike['created_at'] ?? 'now', new DateTimeZone('UTC')); echo $dt->format('M d, H:i'); ?>
                            </span>
                        </div>

                        <div class="info-row">
                            <span class="info-label">Severity</span>
                            <span class="severity-badge <?php echo strtolower($spike['severity'] ?? 'moderate'); ?>">
                                <?php echo htmlspecialchars($spike['severity'] ?? 'Moderate'); ?>
                            </span>
                        </div>

                        <div class="info-row">
                            <span class="info-label">Initial Momentum</span>
                            <span class="momentum-indicator <?php echo strtolower($spike['initial_momentum'] ?? 'neutral'); ?>">
                                <?php echo htmlspecialchars($spike['initial_momentum'] ?? 'Neutral'); ?>
                            </span>
                        </div>

                        <div class="info-row">
                            <span class="info-label">Monitoring Duration</span>
                            <span class="info-value">
                                <?php echo number_format($spike['monitoring_duration_hours'] ?? 0, 1); ?>h
                            </span>
                        </div>

                        <div class="info-row">
                            <span class="info-label">Candle Change</span>
                            <span class="info-value <?php echo ($spike['candle_change_pct'] ?? 0) >= 0 ? 'positive' : 'negative'; ?>">
                                <?php echo ($spike['candle_change_pct'] ?? 0) >= 0 ? '+' : ''; ?>
                                <?php echo number_format($spike['candle_change_pct'] ?? 0, 2); ?>%
                            </span>
                        </div>
                    </div>

                    <!-- Price Information -->
                    <div class="info-card">
                        <h3 class="info-card-title">Price Information</h3>
                        
                        <div class="info-row">
                            <span class="info-label">Current Price</span>
                            <span class="info-value">
                                $<?php echo number_format($spike['current_price'] ?? 0, 8); ?>
                            </span>
                        </div>

                        <div class="info-row">
                            <span class="info-label">24h High</span>
                            <span class="info-value positive">
                                $<?php echo number_format($spike['high_24h'] ?? 0, 8); ?>
                            </span>
                        </div>

                        <div class="info-row">
                            <span class="info-label">24h Low</span>
                            <span class="info-value negative">
                                $<?php echo number_format($spike['low_24h'] ?? 0, 8); ?>
                            </span>
                        </div>

                        <div class="info-row">
                            <span class="info-label">24h Change</span>
                            <span class="info-value <?php echo ($spike['price_change_24h'] ?? 0) >= 0 ? 'positive' : 'negative'; ?>">
                                <?php echo ($spike['price_change_24h'] ?? 0) >= 0 ? '+' : ''; ?>
                                <?php echo number_format($spike['price_change_24h'] ?? 0, 2); ?>%
                            </span>
                        </div>
                    </div>

                    <!-- Volume Analysis -->
                    <div class="info-card">
                        <h3 class="info-card-title">Volume Analysis</h3>
                        
                        <div class="info-row">
                            <span class="info-label">Spike Ratio</span>
                            <span class="info-value highlight">
                                <?php echo number_format($spike['actual_spike_ratio'] ?? 0, 2); ?>x
                            </span>
                        </div>

                        <div class="info-row">
                            <span class="info-label">24h Volume</span>
                            <span class="info-value">
                                $<?php echo number_format($spike['volume_24h_millions'] ?? 0, 2); ?>M
                            </span>
                        </div>

                        <div class="info-row">
                            <span class="info-label">Timeframe</span>
                            <span class="info-value">
                                <?php echo htmlspecialchars($spike['candle_size'] ?? 'N/A'); ?>
                            </span>
                        </div>

                        <div class="info-row">
                            <span class="info-label">Severity</span>
                            <span class="info-value">
                                <span class="severity-badge <?php echo strtolower($spike['severity'] ?? 'moderate'); ?>">
                                    <?php echo htmlspecialchars($spike['severity'] ?? 'Moderate'); ?>
                                </span>
                            </span>
                        </div>

                        <div class="info-row">
                            <span class="info-label">Detected At</span>
                            <span class="info-value">
                                <?php $dt = new DateTime($spike['created_at'] ?? 'now', new DateTimeZone('UTC')); echo $dt->format('M d, Y H:i'); ?> UTC
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    </div>
</div>
@endsection

@section('scripts')
<!-- TradingView Lightweight Charts -->
<script src="https://unpkg.com/lightweight-charts@4.1.0/dist/lightweight-charts.standalone.production.js"></script>
<script>
let chart;
let candlestickSeries;
let volumeSeries;

document.addEventListener('DOMContentLoaded', function() {
    const chartContainer = document.getElementById('tradingview-chart');
    
    if (typeof LightweightCharts === 'undefined') {
        console.error('LightweightCharts library not loaded');
        chartContainer.innerHTML = '<div style="display:flex;align-items:center;justify-content:center;height:600px;color:#6B7280;">Chart library failed to load. Please refresh the page.</div>';
        return;
    }
    
    chart = LightweightCharts.createChart(chartContainer, {
        layout: {
            background: { type: 'solid', color: '#1C2637' },
            textColor: '#E5E7EB',
        },
        grid: {
            vertLines: { color: '#2A3441' },
            horzLines: { color: '#2A3441' },
        },
        width: chartContainer.clientWidth,
        height: 600,
        timeScale: {
            borderColor: '#3A4557',
            timeVisible: true,
            secondsVisible: false,
        },
        rightPriceScale: {
            borderColor: '#3A4557',
            scaleMargins: {
                top: 0.1,
                bottom: 0.3,
            },
        },
        crosshair: {
            mode: LightweightCharts.CrosshairMode.Normal,
            vertLine: {
                color: '#4A9FFF',
                width: 1,
                style: 2,
                labelBackgroundColor: '#4A9FFF',
            },
            horzLine: {
                color: '#4A9FFF',
                width: 1,
                style: 2,
                labelBackgroundColor: '#4A9FFF',
            },
        },
    });

    candlestickSeries = chart.addCandlestickSeries({
        upColor: '#10B981',
        downColor: '#EF4444',
        borderVisible: false,
        wickUpColor: '#10B981',
        wickDownColor: '#EF4444',
        priceFormat: {
            type: 'price',
            precision: 8,
            minMove: 0.00000001,
        },
    });
    
    // Add volume series on separate scale
    volumeSeries = chart.addHistogramSeries({
        priceFormat: {
            type: 'volume',
        },
        priceScaleId: 'volume',
    });
    
    chart.priceScale('volume').applyOptions({
        scaleMargins: {
            top: 0.8,
            bottom: 0,
        },
    });

    // Get current spike and all historical spikes for this pair
    const currentPrice = <?php echo $spike['current_price'] ?? 0; ?>;
    const currentSpikeId = <?php echo $spike['id'] ?? 0; ?>;
    
    // All spikes for this pair
    const allSpikes = <?php echo json_encode($allPairSpikes ?? []); ?>;
    
    const candleData = [];
    const volumeData = [];
    const now = Math.floor(Date.now() / 1000);
    
    // Find earliest spike to determine chart start time
    let earliestTime = now - (30 * 24 * 60 * 60); // Default 30 days ago
    if (allSpikes.length > 0) {
        const firstSpike = new Date(allSpikes[0].created_at).getTime() / 1000;
        earliestTime = Math.min(firstSpike - (7 * 24 * 60 * 60), earliestTime); // Start 7 days before first spike
    }
    
    // Generate sample candles and volume from earliest time to now
    for (let time = earliestTime; time <= now; time += 3600) {
        const randomChange = (Math.random() - 0.5) * currentPrice * 0.02;
        const open = currentPrice + randomChange;
        const close = open + (Math.random() - 0.5) * currentPrice * 0.01;
        const high = Math.max(open, close) + Math.random() * currentPrice * 0.005;
        const low = Math.min(open, close) - Math.random() * currentPrice * 0.005;
        
        candleData.push({
            time: time,
            open: open,
            high: high,
            low: low,
            close: close,
        });
        
        // Add volume data
        const baseVolume = currentPrice * 10000;
        const volume = baseVolume * (0.5 + Math.random());
        const volumeColor = close > open ? 'rgba(16, 185, 129, 0.5)' : 'rgba(239, 68, 68, 0.5)';
        
        volumeData.push({
            time: time,
            value: volume,
            color: volumeColor,
        });
    }
    
    candlestickSeries.setData(candleData);
    volumeSeries.setData(volumeData);

    // Create markers for ALL spikes of this pair
    const markers = [];
    
    allSpikes.forEach(spike => {
        const spikeTime = new Date(spike.created_at).getTime() / 1000;
        
        // Extract currency from pair
        const currencyMatch = spike.pair.match(/(USDT|USDC|BTC|ETH|BNB|BUSD)$/i);
        const currency = currencyMatch ? currencyMatch[1] : 'USDT';
        
        // Format volume: handle hundreds, thousands, and millions
        let volumeText = '';
        const volume = parseFloat(spike.latest_volume || 0);
        if (volume >= 1000000) {
            volumeText = (volume / 1000000).toFixed(2) + 'm ' + currency;
        } else if (volume >= 1000) {
            volumeText = (volume / 1000).toFixed(1) + 'k ' + currency;
        } else {
            volumeText = volume.toFixed(0) + ' ' + currency;
        }
        
        // Format price
        const price = parseFloat(spike.current_price || 0);
        const priceText = price >= 1 ? '$' + price.toFixed(2) : '$' + price.toFixed(8);
        
        // Marker text format: "[candle]-[volume] @ [price]"
        const markerText = spike.candle_size + '-' + volumeText + ' @ ' + priceText;
        
        // Highlight current spike differently
        const isCurrentSpike = parseInt(spike.id) === currentSpikeId;
        
        markers.push({
            time: spikeTime,
            position: 'aboveBar',
            color: isCurrentSpike ? '#10B981' : '#F97316',
            shape: isCurrentSpike ? 'arrowDown' : 'circle',
            text: markerText,
            size: isCurrentSpike ? 2 : 1.5,
        });
    });
    
    candlestickSeries.setMarkers(markers);

    // Auto-fit to show all data initially
    chart.timeScale().fitContent();

    // Timeframe selector functionality
    let currentTimeframe = '1h';
    const timeframeButtons = document.querySelectorAll('.timeframe-btn');
    
    timeframeButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            // Update active state
            timeframeButtons.forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            
            currentTimeframe = this.dataset.timeframe;
            
            // Regenerate chart data with new timeframe
            regenerateChartData(currentTimeframe);
        });
    });
    
    function regenerateChartData(timeframe) {
        // Convert timeframe to seconds
        const timeframeMap = {
            '1m': 60,
            '3m': 180,
            '5m': 300,
            '15m': 900,
            '30m': 1800,
            '1h': 3600,
            '4h': 14400,
            '6h': 21600,
            '1d': 86400
        };
        
        const intervalSeconds = timeframeMap[timeframe] || 3600;
        
        const newCandleData = [];
        const newVolumeData = [];
        
        // Find earliest spike to determine chart start time
        let earliestTime = now - (30 * 24 * 60 * 60); // Default 30 days ago
        if (allSpikes.length > 0) {
            const firstSpike = new Date(allSpikes[0].created_at).getTime() / 1000;
            earliestTime = Math.min(firstSpike - (7 * 24 * 60 * 60), earliestTime);
        }
        
        // Generate candles based on timeframe
        for (let time = earliestTime; time <= now; time += intervalSeconds) {
            const randomChange = (Math.random() - 0.5) * currentPrice * 0.02;
            const open = currentPrice + randomChange;
            const close = open + (Math.random() - 0.5) * currentPrice * 0.01;
            const high = Math.max(open, close) + Math.random() * currentPrice * 0.005;
            const low = Math.min(open, close) - Math.random() * currentPrice * 0.005;
            
            newCandleData.push({
                time: time,
                open: open,
                high: high,
                low: low,
                close: close,
            });
            
            const baseVolume = currentPrice * 10000;
            const volume = baseVolume * (0.5 + Math.random());
            const volumeColor = close > open ? 'rgba(16, 185, 129, 0.5)' : 'rgba(239, 68, 68, 0.5)';
            
            newVolumeData.push({
                time: time,
                value: volume,
                color: volumeColor,
            });
        }
        
        candlestickSeries.setData(newCandleData);
        volumeSeries.setData(newVolumeData);
        
        // Re-apply markers (they persist across data updates)
        candlestickSeries.setMarkers(markers);
        
        // Fit content to new timeframe
        chart.timeScale().fitContent();
    }

    // Handle window resize
    window.addEventListener('resize', () => {
        chart.applyOptions({ width: chartContainer.clientWidth });
    });
    
    // Fetch live 24h volume from Binance API
    async function fetchLive24hVolume() {
        const pair = '<?php echo $spike['pair']; ?>';
        const exchange = '<?php echo $spike['exchange']; ?>';
        
        try {
            let apiUrl = '';
            if (exchange.toLowerCase() === 'binance') {
                apiUrl = `https://api.binance.com/api/v3/ticker/24hr?symbol=${pair}`;
            } else if (exchange.toLowerCase() === 'binance_futures') {
                apiUrl = `https://fapi.binance.com/fapi/v1/ticker/24hr?symbol=${pair}`;
            } else {
                document.getElementById('live-volume-24h').textContent = 'N/A';
                return;
            }
            
            const response = await fetch(apiUrl);
            const data = await response.json();
            
            if (data.quoteVolume) {
                const volume = parseFloat(data.quoteVolume);
                const currency = pair.match(/(USDT|USDC|BTC|ETH|BNB|BUSD)$/i)?.[1] || 'USDT';
                
                let volumeText = '';
                if (volume >= 1000000) {
                    volumeText = (volume / 1000000).toFixed(2) + 'M ' + currency;
                } else if (volume >= 1000) {
                    volumeText = (volume / 1000).toFixed(1) + 'K ' + currency;
                } else {
                    volumeText = volume.toFixed(0) + ' ' + currency;
                }
                
                document.getElementById('live-volume-24h').textContent = volumeText;
            } else {
                document.getElementById('live-volume-24h').textContent = 'N/A';
            }
        } catch (error) {
            console.error('Error fetching live volume:', error);
            document.getElementById('live-volume-24h').textContent = 'Error';
        }
    }
    
    // Fetch live volume on page load
    fetchLive24hVolume();
    
    // Refresh live volume every 30 seconds
    setInterval(fetchLive24hVolume, 30000);
});
</script>
@endsection
