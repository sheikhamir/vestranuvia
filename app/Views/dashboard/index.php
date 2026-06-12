@extends('layouts/main')

@section('title', 'Dashboard')

@section('styles')
<link rel="stylesheet" href="/css/dashboard.css">
@endsection

@section('content')
    <div class="container">
        {{-- Integrated Exchanges Section --}}
        <div class="exchanges-section">
            <div class="exchanges-section-header">
                <h2><i class="fa-solid fa-plug"></i> Integrated Exchanges</h2>
                <a href="/integrations"><i class="fa-solid fa-arrow-right"></i> Manage Integrations</a>
            </div>

            <?php if (empty($exchangesWithStats)): ?>
            <div class="exchanges-empty">
                <i class="fa-solid fa-plug" style="font-size:2rem; margin-bottom: 12px; display:block; opacity:0.4;"></i>
                No exchanges integrated yet. <a href="/integrations">Add one now</a> to see live analytics here.
            </div>
            <?php else: ?>
            <div class="exchanges-grid">
                <?php foreach ($exchangesWithStats as $exc): ?>
                <?php
                    $stats       = $exc['stats'];
                    $pnl         = (float)$stats['combined_pnl'];
                    $avgRoi      = (float)$stats['avg_roi'];
                    $pnlClass    = $pnl > 0 ? 'positive' : ($pnl < 0 ? 'negative' : '');
                    $roiClass    = $avgRoi > 0 ? 'positive' : ($avgRoi < 0 ? 'negative' : '');
                    $pnlFormatted = ($pnl >= 0 ? '+' : '') . number_format($pnl, 2) . ' USDT';
                    $roiFormatted = ($avgRoi >= 0 ? '+' : '') . number_format($avgRoi, 2) . '%';
                    $provider    = ucfirst($exc['exchange_name']);
                    $nickname    = $exc['nickname'] ?: $provider;
                    $envLabel    = match($exc['environment']) { 'TESTNET' => 'Testnet', 'DEMO' => 'Demo', default => 'Live' };
                    $envClass    = match($exc['environment']) { 'TESTNET' => 'badge-testnet', 'DEMO' => 'badge-demo', default => 'badge-live' };
                    $connStatus  = $exc['connection_status'] ?? 'untested';
                    $dotClass    = match($connStatus) { 'connected' => 'status-connected', 'failed' => 'status-failed', default => 'status-untested' };
                    $openTrades  = (int)$stats['open_trades'];
                    $totalTrades = (int)$stats['total_trades'];
                ?>
                <div class="exchange-card" data-exchange-id="<?php echo (int)$exc['id']; ?>">
                    <div class="exchange-card-header">
                        <div class="exchange-card-identity">
                            <span class="exchange-nickname"><?php echo htmlspecialchars($nickname); ?></span>
                            <div class="exchange-badges">
                                <span class="exchange-badge badge-provider"><?php echo htmlspecialchars($provider); ?></span>
                                <span class="exchange-badge <?php echo $envClass; ?>"><?php echo $envLabel; ?></span>
                            </div>
                        </div>
                        <div style="display:flex;flex-direction:column;align-items:flex-end;gap:6px;flex-shrink:0;">
                            <span class="exchange-status-dot <?php echo $dotClass; ?>" title="<?php echo htmlspecialchars(ucfirst($connStatus)); ?>"></span>
                            <a href="/portfolio?exchange_id=<?php echo (int)$exc['id']; ?>" style="font-size:11px;color:var(--emerald-growth);text-decoration:none;opacity:0.8;white-space:nowrap;">Portfolio &rarr;</a>
                        </div>
                    </div>

                    <div class="exchange-analytics">
                        <div class="analytics-metric">
                            <span class="analytics-metric-label">PnL</span>
                            <span class="analytics-metric-value <?php echo $pnlClass; ?>"><?php echo $totalTrades > 0 ? $pnlFormatted : '--'; ?></span>
                        </div>
                        <div class="analytics-metric">
                            <span class="analytics-metric-label">Balance</span>
                            <span class="analytics-metric-value muted wallet-balance-val" data-loading="1">
                                <i class="fa-solid fa-circle-notch fa-spin" style="font-size:11px;"></i>
                            </span>
                        </div>
                        <div class="analytics-metric">
                            <span class="analytics-metric-label">Avg ROI</span>
                            <span class="analytics-metric-value <?php echo $roiClass; ?>"><?php echo $totalTrades > 0 ? $roiFormatted : '--'; ?></span>
                        </div>
                    </div>

                    <div class="wallet-sparkline-wrap" data-exchange-id="<?php echo (int)$exc['id']; ?>">
                        <div class="sparkline-timeframes">
                            <button class="sparkline-tf-btn active" data-range="86400000" data-buckets="0">24H</button>
                            <button class="sparkline-tf-btn" data-range="172800000" data-buckets="48">48H</button>
                            <button class="sparkline-tf-btn" data-range="604800000" data-buckets="7">Week</button>
                            <button class="sparkline-tf-btn" data-range="month" data-buckets="month">Month</button>
                        </div>
                        <canvas class="wallet-sparkline"></canvas>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        {{-- Charts Section --}}
        <div class="charts-grid">
            <div class="chart-container">
                <h3><i class="fa-solid fa-chart-line"></i> Trading Signals - Last 7 Days</h3>
                <p class="chart-meta"><strong><?php echo isset($signalsStats['signals_24h']) ? number_format($signalsStats['signals_24h']) : '0'; ?></strong> signals in the last 24 hours</p>
                <div class="chart-wrapper">
                    <canvas id="signalsChart"></canvas>
                </div>
            </div>
            
            <div class="chart-container">
                <h3><i class="fa-solid fa-chart-simple"></i> Volume Spikes - Last 7 Days</h3>
                <p class="chart-meta"><strong><?php echo isset($spikesStats['total_spikes']) ? number_format($spikesStats['total_spikes']) : '0'; ?></strong> spikes in the last 24 hours</p>
                <div class="chart-wrapper">
                    <canvas id="spikesChart"></canvas>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    // Dashboard Charts v2.3 - Force reload: <?php echo time(); ?>
    // Chart.js defaults for dark theme
    Chart.defaults.color = '#8B92A0';
    Chart.defaults.borderColor = '#3A4557';
    
    // Crosshair plugin generator with custom color
    const createCrosshairPlugin = (color) => ({
        id: 'crosshair',
        afterDraw: (chart) => {
            if (chart.tooltip?._active?.length) {
                const ctx = chart.ctx;
                const activePoint = chart.tooltip._active[0];
                const x = activePoint.element.x;
                const topY = chart.scales.y.top;
                const bottomY = chart.scales.y.bottom;
                
                // Use the dataset color if available
                const lineColor = activePoint.element.options?.borderColor || color;
                
                // Draw vertical line
                ctx.save();
                ctx.beginPath();
                ctx.moveTo(x, topY);
                ctx.lineTo(x, bottomY);
                ctx.lineWidth = 2;
                ctx.strokeStyle = lineColor.replace(')', ', 0.5)').replace('rgb', 'rgba');
                ctx.setLineDash([5, 5]);
                ctx.stroke();
                ctx.restore();
            }
        },
        beforeTooltipDraw: (chart, args) => {
            if (args.tooltip?._active?.length) {
                const activePoint = args.tooltip._active[0];
                const borderColor = activePoint.element.options?.borderColor;
                if (borderColor) {
                    args.tooltip.options.borderColor = borderColor;
                }
            }
        }
    });
    
    const greenCrosshair = createCrosshairPlugin('rgba(16, 185, 129, 0.5)');
    const dynamicCrosshair = createCrosshairPlugin('rgba(74, 159, 255, 0.5)');
    
    // Prepare data
    const signalsData = <?php echo json_encode($signalsDailyStats); ?>;
    const spikesByTimeframe = <?php echo json_encode($spikesDailyStatsByTimeframe); ?>;
    
    console.log('=== PAGE GENERATED: <?php echo date("Y-m-d H:i:s"); ?> UTC ===');
    console.log('=== DEBUG: Raw PHP Data ===');
    console.log('PHP Version: <?php echo phpversion(); ?>');
    console.log('Timezone: <?php echo date_default_timezone_get(); ?>');
    console.log('signalsData:', signalsData);
    console.log('signalsData keys:', Object.keys(signalsData));
    console.log('signalsData values:', Object.values(signalsData));
    console.log('spikesByTimeframe:', spikesByTimeframe);
    
    // Parse dates properly to avoid timezone issues
    const dates = Object.keys(signalsData).map(date => {
        // Split date string to avoid UTC conversion issues
        const [year, month, day] = date.split('-');
        const d = new Date(year, month - 1, day); // month is 0-indexed
        return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
    });
    
    console.log('dates:', dates);
    
    const signalsCounts = Object.values(signalsData);
    console.log('signalsCounts:', signalsCounts);
    
    // Distinct blue color shades for different timeframes - high contrast
    const blueShades = [
        { border: '#1E3A8A', bg: 'rgba(30, 58, 138, 0.15)', width: 3 },     // Deep navy blue
        { border: '#3B82F6', bg: 'rgba(59, 130, 246, 0.15)', width: 3 },    // Bright blue  
        { border: '#06B6D4', bg: 'rgba(6, 182, 212, 0.15)', width: 3 },     // Cyan blue
        { border: '#8B5CF6', bg: 'rgba(139, 92, 246, 0.15)', width: 3 },    // Purple blue
        { border: '#0EA5E9', bg: 'rgba(14, 165, 233, 0.15)', width: 3 },    // Sky blue
        { border: '#6366F1', bg: 'rgba(99, 102, 241, 0.15)', width: 3 },    // Indigo
        { border: '#14B8A6', bg: 'rgba(20, 184, 166, 0.15)', width: 3 },    // Teal
        { border: '#2DD4BF', bg: 'rgba(45, 212, 191, 0.15)', width: 3 },    // Light teal
        { border: '#60A5FA', bg: 'rgba(96, 165, 250, 0.15)', width: 3 },    // Light blue
        { border: '#818CF8', bg: 'rgba(129, 140, 248, 0.15)', width: 3 },   // Periwinkle
        { border: '#38BDF8', bg: 'rgba(56, 189, 248, 0.15)', width: 3 }     // Bright sky
    ];
    
    // Prepare spike datasets (one line per timeframe)
    const spikeDatasets = [];
    let colorIndex = 0;
    
    console.log('=== DEBUG: Spikes Data ===');
    console.log('Raw spikesByTimeframe:', spikesByTimeframe);
    
    for (const [timeframe, data] of Object.entries(spikesByTimeframe)) {
        const counts = Object.values(data);
        console.log(`${timeframe}:`, data);
        console.log(`${timeframe} counts:`, counts);
        
        const colors = blueShades[colorIndex % blueShades.length];
        
        spikeDatasets.push({
            label: timeframe.toUpperCase(),
            data: counts,
            borderColor: colors.border,
            backgroundColor: colors.bg,
            borderWidth: colors.width,
            fill: true,
            tension: 0.4,
            pointRadius: 5,
            pointHoverRadius: 8,
            pointBackgroundColor: colors.border,
            pointBorderColor: '#141B28',
            pointBorderWidth: 2,
            pointHoverBackgroundColor: colors.border,
            pointHoverBorderColor: '#FFFFFF',
            pointHoverBorderWidth: 2
        });
        
        colorIndex++;
    }
    
    // Common chart options
    const commonOptions = {
        responsive: true,
        maintainAspectRatio: false,
        interaction: {
            mode: 'index',
            intersect: false
        },
        plugins: {
            legend: {
                display: false
            },
            tooltip: {
                enabled: true,
                mode: 'index',
                intersect: false,
                backgroundColor: '#1C2637',
                borderColor: '#10B981',
                borderWidth: 2,
                titleColor: '#FFFFFF',
                bodyColor: '#E5E7EB',
                padding: 12,
                cornerRadius: 8,
                displayColors: false,
                callbacks: {
                    title: function(context) {
                        return context[0].label;
                    },
                    label: function(context) {
                        return context.parsed.y + ' ' + context.dataset.label;
                    }
                }
            },
            crosshair: true
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    precision: 0,
                    color: '#8B92A0'
                },
                grid: {
                    color: '#2A3441',
                    drawBorder: false
                }
            },
            x: {
                ticks: {
                    color: '#8B92A0'
                },
                grid: {
                    display: false
                }
            }
        }
    };
    
    // Signals Chart
    const signalsCtx = document.getElementById('signalsChart').getContext('2d');
    const signalsChart = new Chart(signalsCtx, {
        type: 'line',
        data: {
            labels: dates,
            datasets: [{
                label: 'Signals',
                data: signalsCounts,
                borderColor: '#10B981',
                backgroundColor: 'rgba(16, 185, 129, 0.1)',
                borderWidth: 3,
                fill: true,
                tension: 0.4,
                pointRadius: 5,
                pointHoverRadius: 9,
                pointBackgroundColor: '#10B981',
                pointBorderColor: '#141B28',
                pointBorderWidth: 2,
                pointHoverBackgroundColor: '#10B981',
                pointHoverBorderColor: '#FFFFFF',
                pointHoverBorderWidth: 3
            }]
        },
        options: commonOptions,
        plugins: [greenCrosshair]
    });
    
    // Spikes Chart
    const spikesCtx = document.getElementById('spikesChart').getContext('2d');
    
    // Spikes chart options with blue tooltip and legend
    const spikesOptions = JSON.parse(JSON.stringify(commonOptions));
    spikesOptions.interaction = {
        mode: 'nearest',
        intersect: false,
        axis: 'xy'
    };
    spikesOptions.plugins.tooltip.mode = 'nearest';
    spikesOptions.plugins.tooltip.intersect = false;
    spikesOptions.plugins.tooltip.displayColors = true;
    spikesOptions.plugins.tooltip.callbacks = {
        title: function(context) {
            return context[0].label;
        },
        label: function(context) {
            return context.dataset.label + ': ' + context.parsed.y + ' spikes';
        }
    };
    spikesOptions.plugins.legend = {
        display: true,
        position: 'top',
        align: 'end',
        labels: {
            color: '#E5E7EB',
            font: {
                size: 13,
                weight: '600'
            },
            padding: 12,
            usePointStyle: false,
            boxWidth: 40,
            boxHeight: 3
        }
    };
    
    const spikesChart = new Chart(spikesCtx, {
        type: 'line',
        data: {
            labels: dates,
            datasets: spikeDatasets
        },
        options: spikesOptions,
        plugins: [dynamicCrosshair]
    });
    // Wallet balance fetching
    document.querySelectorAll('.exchange-card[data-exchange-id]').forEach(card => {
        const id  = card.dataset.exchangeId;
        const el  = card.querySelector('.wallet-balance-val');
        if (!el) return;
        fetch(`/api/dashboard/wallet-balance?exchange_id=${id}`)
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    const bal = parseFloat(data.balance).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                    el.textContent = bal + ' USDT';
                    el.classList.remove('muted');
                    el.classList.add('positive');
                } else {
                    el.textContent = 'N/A';
                }
                el.removeAttribute('data-loading');
            })
            .catch(() => {
                el.textContent = 'N/A';
                el.removeAttribute('data-loading');
            });
    });

    // Wallet sparkline rendering
    document.querySelectorAll('.wallet-sparkline-wrap[data-exchange-id]').forEach(wrap => {
        const id     = wrap.dataset.exchangeId;
        const canvas = wrap.querySelector('canvas.wallet-sparkline');
        if (!canvas) return;

        let allLabels = [];
        let allValues = [];
        let chartInst = null;

        const MONTHS = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];

        function fmtMs(ms) {
            const d = new Date(parseInt(ms));
            const h = String(d.getHours()).padStart(2,'0');
            const m = String(d.getMinutes()).padStart(2,'0');
            return MONTHS[d.getMonth()] + ' ' + d.getDate() + ' ' + h + ':' + m;
        }

        function buildChart(labels, values) {
            if (chartInst) { chartInst.destroy(); chartInst = null; }
            // Remove stale tooltip
            const old = wrap.querySelector('.wallet-tooltip-el');
            if (old) old.remove();

            if (labels.length < 2) {
                wrap.querySelector('canvas').style.display = 'none';
                if (!wrap.querySelector('.wallet-sparkline-empty')) {
                    const em = document.createElement('div');
                    em.className = 'wallet-sparkline-empty';
                    em.textContent = 'No data for this period';
                    wrap.appendChild(em);
                }
                return;
            }

            // Remove any empty notice
            const em = wrap.querySelector('.wallet-sparkline-empty');
            if (em) em.remove();
            canvas.style.display = '';

            const first  = values[0];
            const last   = values[values.length - 1];
            const rising = last >= first;
            const color  = rising ? '#10B981' : '#EF4444';
            const bgColor = rising ? 'rgba(16,185,129,0.1)' : 'rgba(239,68,68,0.08)';

            const walletCrosshair = {
                id: 'walletCrosshair_' + id,
                afterDraw: (chart) => {
                    if (chart.tooltip?._active?.length) {
                        const c2 = chart.ctx;
                        const pt = chart.tooltip._active[0];
                        c2.save();
                        c2.beginPath();
                        c2.moveTo(pt.element.x, chart.scales.y.top);
                        c2.lineTo(pt.element.x, chart.scales.y.bottom);
                        c2.lineWidth = 2;
                        c2.strokeStyle = rising ? 'rgba(16,185,129,0.5)' : 'rgba(239,68,68,0.5)';
                        c2.setLineDash([5, 5]);
                        c2.stroke();
                        c2.restore();
                    }
                }
            };

            chartInst = new Chart(canvas, {
                type: 'line',
                data: {
                    labels,
                    datasets: [{
                        label: 'Balance',
                        data: values,
                        borderColor: color,
                        backgroundColor: bgColor,
                        borderWidth: 2,
                        fill: true,
                        tension: 0.4,
                        pointRadius: 3,
                        pointHoverRadius: 7,
                        pointBackgroundColor: color,
                        pointBorderColor: '#141B28',
                        pointBorderWidth: 2,
                        pointHoverBackgroundColor: color,
                        pointHoverBorderColor: '#FFFFFF',
                        pointHoverBorderWidth: 2,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: { duration: 400 },
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            enabled: false,
                            external: function({ chart, tooltip }) {
                                let el = wrap.querySelector('.wallet-tooltip-el');
                                if (!el) {
                                    el = document.createElement('div');
                                    el.className = 'wallet-tooltip-el';
                                    wrap.appendChild(el);
                                }
                                el.style.borderColor = color;
                                if (tooltip.opacity === 0) { el.classList.remove('active'); return; }
                                const item = tooltip.dataPoints[0];
                                const curr = parseFloat(item.parsed.y);
                                const idx  = item.dataIndex;
                                const ds   = item.dataset.data;
                                const balStr = curr.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' USDT';
                                let deltaHTML = '';
                                if (idx > 0) {
                                    const prev  = parseFloat(ds[idx - 1]);
                                    const diff  = curr - prev;
                                    const pct   = prev !== 0 ? (diff / prev) * 100 : 0;
                                    const sign  = diff >= 0 ? '+' : '';
                                    const dColor = diff > 0 ? '#10B981' : diff < 0 ? '#EF4444' : '#E5E7EB';
                                    deltaHTML = `<div style="color:${dColor}">(${sign}${diff.toFixed(2)} USDT &nbsp;${sign}${pct.toFixed(2)}%)</div>`;
                                }
                                el.innerHTML = `<div class="wallet-tooltip-title">${fmtMs(item.label)}</div><div>${balStr}</div>${deltaHTML}`;
                                el.classList.add('active');
                                // Clamp position so tooltip never overflows the card on mobile
                                requestAnimationFrame(() => {
                                    const elW   = el.offsetWidth;
                                    const elH   = el.offsetHeight;
                                    const wrapW = wrap.offsetWidth;
                                    let left = tooltip.caretX - elW / 2;
                                    let top  = tooltip.caretY - elH - 12;
                                    // Clamp horizontally with 4px padding
                                    left = Math.max(4, Math.min(left, wrapW - elW - 4));
                                    // If not enough room above, flip below the point
                                    if (top < 4) top = tooltip.caretY + 12;
                                    el.style.left = left + 'px';
                                    el.style.top  = top  + 'px';
                                });
                            }
                        }
                    },
                    scales: {
                        y: {
                            ticks: { color: '#8B92A0', font: { size: 9 }, maxTicksLimit: 5,
                                callback: v => v >= 1000 ? (v/1000).toFixed(1)+'k' : parseFloat(v).toFixed(0) },
                            grid: { color: '#2A3441', drawBorder: false }
                        },
                        x: {
                            ticks: { color: '#8B92A0', font: { size: 9 }, maxTicksLimit: 5, maxRotation: 0,
                                callback: function(val) {
                                    const ms = this.getLabelForValue(val);
                                    return ms ? fmtMs(ms) : '';
                                }
                            },
                            grid: { display: false }
                        }
                    }
                },
                plugins: [walletCrosshair]
            });
        }

        // Snap to the ceiling of the current hour in UTC (e.g. 13:47 UTC → 14:00 UTC)
        function ceilHour() {
            const d = new Date();
            if (d.getUTCMinutes() === 0 && d.getUTCSeconds() === 0) return d.getTime();
            d.setUTCMinutes(0, 0, 0);
            d.setUTCHours(d.getUTCHours() + 1);
            return d.getTime();
        }

        // Resample allLabels/allValues into exactly bucketCount points over rangeMs
        function resample(rangeMs, bucketCount) {
            const now        = ceilHour();
            const start      = now - rangeMs;
            const bucketSize = rangeMs / bucketCount;
            const bucketVals = new Array(bucketCount).fill(null);

            for (let i = 0; i < allLabels.length; i++) {
                const ms = parseInt(allLabels[i]);
                if (ms < start) continue;
                const idx = Math.min(Math.floor((ms - start) / bucketSize), bucketCount - 1);
                bucketVals[idx] = allValues[i]; // last reading in bucket wins
            }

            // Seed forward-fill from the last known value before the range
            let lastKnown = null;
            for (let i = 0; i < allLabels.length; i++) {
                if (parseInt(allLabels[i]) < start) lastKnown = allValues[i];
            }

            const outLabels = [], outValues = [];
            for (let i = 0; i < bucketCount; i++) {
                if (bucketVals[i] !== null) lastKnown = bucketVals[i];
                if (lastKnown !== null) {
                    outLabels.push(String(Math.round(start + (i + 1) * bucketSize)));
                    outValues.push(lastKnown);
                }
            }
            return { labels: outLabels, values: outValues };
        }

        function applyRange(rangeMs, bucketCount) {
            let filtered;
            if (bucketCount === 0) {
                // Raw 24H — filter from ceil-hour-24h to ceil-hour
                const now    = ceilHour();
                const cutoff = now - rangeMs;
                filtered = allLabels.reduce((acc, ms, i) => {
                    if (parseInt(ms) >= cutoff) { acc.labels.push(ms); acc.values.push(allValues[i]); }
                    return acc;
                }, { labels: [], values: [] });
                // Add a synthetic endpoint at ceilHour() so the x-axis always ends on the hour
                if (filtered.labels.length > 0) {
                    const lastReal = parseInt(filtered.labels[filtered.labels.length - 1]);
                    if (lastReal < now) {
                        filtered.labels.push(String(now));
                        filtered.values.push(filtered.values[filtered.values.length - 1]);
                    }
                }
            } else {
                filtered = resample(rangeMs, bucketCount);
            }
            buildChart(filtered.labels, filtered.values);
        }

        // Timeframe button wiring
        wrap.querySelectorAll('.sparkline-tf-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                wrap.querySelectorAll('.sparkline-tf-btn').forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                let rangeMs = parseInt(btn.dataset.range);
                let buckets = parseInt(btn.dataset.buckets);
                if (btn.dataset.range === 'month') {
                    const n = new Date();
                    const days = new Date(n.getFullYear(), n.getMonth() + 1, 0).getDate();
                    rangeMs = days * 86400000;
                    buckets = days;
                }
                applyRange(rangeMs, buckets);
            });
        });

        fetch(`/api/dashboard/wallet-history?exchange_id=${id}`)
            .then(r => r.json())
            .then(data => {
                if (!data.success || data.values.length < 2) {
                    wrap.innerHTML = '<div class="wallet-sparkline-empty">No history yet</div>';
                    return;
                }
                allLabels = data.labels;
                allValues = data.values;
                applyRange(86400000, 0); // default 24H raw
            })
            .catch(() => {});
    });
</script>
@endsection

