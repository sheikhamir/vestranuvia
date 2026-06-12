@extends('layouts.main')

@section('title')
<?php echo htmlspecialchars($signal['pair'] ?? 'Unknown'); ?> - Signal Analysis
@endsection

@section('styles')
<link rel="stylesheet" href="/css/palette.css">
<link rel="stylesheet" href="/css/design-system.css">
<style>
    .signal-detail-container {
        padding: var(--space-8) 0;
    }

    .signal-header {
        background: linear-gradient(135deg, var(--navy-deep) 0%, var(--navy-card) 100%);
        padding: var(--space-8);
        border-radius: var(--border-radius-lg);
        margin-bottom: var(--space-8);
    }

    .signal-title {
        font-size: 32px;
        font-weight: 700;
        color: var(--white);
        margin-bottom: var(--space-4);
        display: flex;
        align-items: center;
        gap: var(--space-4);
    }

    .signal-badge {
        display: inline-block;
        padding: var(--space-2) var(--space-3);
        background: rgba(74, 159, 255, 0.2);
        color: var(--blue-accent);
        border-radius: var(--border-radius-md);
        font-size: 12px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }

    .signal-badge.long {
        background: rgba(16, 185, 129, 0.2);
        color: var(--emerald-growth);
    }

    .signal-badge.short {
        background: rgba(239, 68, 68, 0.2);
        color: #EF4444;
    }

    .signal-details-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: var(--space-6);
    }

    .detail-card {
        background: var(--navy-card);
        border: 1px solid rgba(74, 159, 255, 0.1);
        border-radius: var(--border-radius-lg);
        padding: var(--space-6);
    }

    .detail-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: var(--space-3) 0;
        border-bottom: 1px solid rgba(74, 159, 255, 0.05);
    }

    .detail-row:last-child {
        border-bottom: none;
    }

    .detail-label {
        font-size: 12px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: var(--color-text-secondary);
    }

    .detail-value {
        font-size: 16px;
        font-weight: 600;
        color: var(--white);
    }

    .detail-value.positive {
        color: var(--emerald-growth);
    }

    .detail-value.negative {
        color: #EF4444;
    }

    .detail-value.secondary {
        color: var(--color-text-secondary);
        font-size: 14px;
    }

    .price-display {
        font-family: 'Monaco', 'Courier New', monospace;
        font-size: 18px;
        font-weight: 700;
    }

    .confidence-badge {
        display: inline-block;
        padding: var(--space-2) var(--space-4);
        border-radius: var(--border-radius-md);
        font-weight: 600;
        font-size: 14px;
    }

    .confidence-badge.high {
        background: rgba(16, 185, 129, 0.2);
        color: var(--emerald-growth);
    }

    .confidence-badge.medium {
        background: rgba(249, 115, 22, 0.2);
        color: #F97316;
    }

    .confidence-badge.low {
        background: rgba(239, 68, 68, 0.2);
        color: #EF4444;
    }

    .section-title {
        font-size: 18px;
        font-weight: 700;
        color: var(--white);
        margin: var(--space-8) 0 var(--space-4);
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }

    .action-buttons {
        display: flex;
        gap: var(--space-4);
        margin-top: var(--space-6);
    }

    .btn-primary {
        flex: 1;
        padding: var(--space-3) var(--space-6);
        background: var(--color-primary);
        color: var(--white);
        border: none;
        border-radius: var(--border-radius-md);
        font-weight: 600;
        cursor: pointer;
        text-decoration: none;
        text-align: center;
        transition: all 0.2s ease;
    }

    .btn-primary:hover {
        background: var(--blue-light);
        transform: translateY(-2px);
    }

    .btn-secondary {
        flex: 1;
        padding: var(--space-3) var(--space-6);
        background: transparent;
        color: var(--color-primary);
        border: 2px solid var(--color-primary);
        border-radius: var(--border-radius-md);
        font-weight: 600;
        cursor: pointer;
        text-decoration: none;
        text-align: center;
        transition: all 0.2s ease;
    }

    .btn-secondary:hover {
        background: rgba(74, 159, 255, 0.1);
    }

    .copy-button {
        background: none;
        border: none;
        color: var(--blue-accent);
        cursor: pointer;
        font-size: 12px;
        font-weight: 600;
        padding: var(--space-1) var(--space-2);
        border-radius: var(--border-radius-sm);
        transition: all 0.2s ease;
        margin-left: var(--space-2);
    }

    .copy-button:hover {
        background: rgba(74, 159, 255, 0.2);
    }

    .copy-button.copied {
        color: var(--emerald-growth);
    }

    .alert-box {
        background: rgba(74, 159, 255, 0.1);
        border: 1px solid rgba(74, 159, 255, 0.2);
        border-radius: var(--border-radius-lg);
        padding: var(--space-6);
        margin: var(--space-6) 0;
        color: var(--color-text-secondary);
    }

    .alert-box.info {
        background: rgba(74, 159, 255, 0.05);
    }

    .back-link {
        display: inline-flex;
        align-items: center;
        gap: var(--space-2);
        color: var(--blue-accent);
        text-decoration: none;
        font-weight: 600;
        margin-bottom: var(--space-6);
        transition: all 0.2s ease;
    }

    .back-link:hover {
        color: var(--blue-light);
    }

    .navigation-container {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: var(--space-6);
        gap: var(--space-4);
    }

    .nav-buttons {
        display: flex;
        gap: var(--space-3);
    }

    .nav-btn {
        display: inline-flex;
        align-items: center;
        gap: var(--space-2);
        padding: var(--space-2) var(--space-4);
        background: var(--navy-card);
        border: 1px solid rgba(74, 159, 255, 0.3);
        color: var(--blue-accent);
        text-decoration: none;
        border-radius: var(--border-radius-md);
        font-weight: 600;
        font-size: 14px;
        transition: all 0.2s ease;
    }

    .nav-btn:hover {
        background: rgba(74, 159, 255, 0.1);
        border-color: var(--blue-accent);
        transform: translateY(-1px);
    }

    .nav-btn:disabled,
    .nav-btn.disabled {
        opacity: 0.4;
        cursor: not-allowed;
        pointer-events: none;
    }

    .nav-btn svg {
        width: 16px;
        height: 16px;
    }
</style>
@endsection

@section('content')
<div class="container signal-detail-container">
    
    <!-- Navigation -->
    <div class="navigation-container">
        <a href="#" class="back-link" id="backLink">← Back to Signals</a>
        
        <div class="nav-buttons">
            <?php if (!empty($nextSignal)): ?>
                <a href="/signals/<?php echo $nextSignal['id']; ?>" class="nav-btn" title="Previous Signal">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                    </svg>
                    Prev
                </a>
            <?php else: ?>
                <span class="nav-btn disabled">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                    </svg>
                    Prev
                </span>
            <?php endif; ?>
            
            <?php if (!empty($prevSignal)): ?>
                <a href="/signals/<?php echo $prevSignal['id']; ?>" class="nav-btn" title="Next Signal">
                    Next
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                    </svg>
                </a>
            <?php else: ?>
                <span class="nav-btn disabled">
                    Next
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                    </svg>
                </span>
            <?php endif; ?>
        </div>
    </div>

    <!-- Signal Header -->
    <div class="signal-header">
        <div class="signal-title">
            <?php echo htmlspecialchars($signal['pair']); ?>
            <span class="signal-badge <?php echo strtolower($signal['signal']); ?>">
                <?php 
                $isLong = strtoupper($signal['signal']) === 'LONG';
                echo $isLong ? '↗ Long' : '↘ Short';
                ?>
            </span>
        </div>
        
        <!-- Main Details Grid -->
        <div class="signal-details-grid">
            <div class="detail-card">
                <div class="detail-row">
                    <span class="detail-label">Exchange</span>
                    <span class="detail-value"><?php echo htmlspecialchars($signal['exchange']); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Timeframe</span>
                    <span class="detail-value"><?php echo htmlspecialchars($signal['timeframe']); ?></span>
                </div>
            </div>

            <div class="detail-card">
                <div class="detail-row">
                    <span class="detail-label">Confidence</span>
                    <span class="confidence-badge <?php 
                        $conf = $signal['confidence'];
                        echo ($conf >= 80) ? 'high' : (($conf >= 60) ? 'medium' : 'low');
                    ?>">
                        <?php echo number_format($signal['confidence'], 1); ?>%
                    </span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Detection Time</span>
                    <span class="detail-value secondary">
                        <?php $dt = new DateTime($signal['detected_at'], new DateTimeZone('UTC')); echo $dt->format('M j, g:i A UTC'); ?>
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- Price Levels Section -->
    <div style="margin-bottom: var(--space-8);">
        <h2 class="section-title">Trading Levels</h2>
        
        <div class="signal-details-grid">
            <!-- Entry Price -->
            <div class="detail-card">
                <div style="text-align: center; padding: var(--space-4) 0;">
                    <div class="detail-label" style="margin-bottom: var(--space-2);">Entry Price</div>
                    <div class="price-display">
                        <?php 
                        $entryPrice = rtrim(rtrim(number_format($signal['entry_price'], 8, '.', ''), '0'), '.');
                        echo $entryPrice;
                        ?>
                        <button class="copy-button" onclick="copyToClipboard('<?php echo $entryPrice; ?>', this)">COPY</button>
                    </div>
                    <div class="detail-label" style="margin-top: var(--space-2); font-size: 10px;">Target entry price (USDT)</div>
                </div>
            </div>

            <!-- Take Profit -->
            <div class="detail-card">
                <div style="text-align: center; padding: var(--space-4) 0;">
                    <div class="detail-label" style="margin-bottom: var(--space-2);">Take Profit</div>
                    <div class="price-display" style="color: var(--emerald-growth);">
                        <?php 
                        $tpPrice = rtrim(rtrim(number_format($signal['take_profit'], 8, '.', ''), '0'), '.');
                        echo $tpPrice;
                        ?>
                        <button class="copy-button" onclick="copyToClipboard('<?php echo $tpPrice; ?>', this)">COPY</button>
                    </div>
                    <div class="detail-label" style="margin-top: var(--space-2); font-size: 10px;">Profit target (USDT)</div>
                </div>
            </div>

            <!-- Stop Loss -->
            <div class="detail-card">
                <div style="text-align: center; padding: var(--space-4) 0;">
                    <div class="detail-label" style="margin-bottom: var(--space-2);">Stop Loss</div>
                    <div class="price-display" style="color: #EF4444;">
                        <?php 
                        $slPrice = rtrim(rtrim(number_format($signal['stop_loss'], 8, '.', ''), '0'), '.');
                        echo $slPrice;
                        ?>
                        <button class="copy-button" onclick="copyToClipboard('<?php echo $slPrice; ?>', this)">COPY</button>
                    </div>
                    <div class="detail-label" style="margin-top: var(--space-2); font-size: 10px;">Risk limit (USDT)</div>
                </div>
            </div>
        </div>

        <!-- Calculate Risk/Reward -->
        <?php 
        $entry = floatval($signal['entry_price']);
        $tp = floatval($signal['take_profit']);
        $sl = floatval($signal['stop_loss']);
        
        $profit = abs($tp - $entry);
        $loss = abs($entry - $sl);
        $riskReward = $loss > 0 ? ($profit / $loss) : 0;
        $profitPercent = $entry > 0 ? (($profit / $entry) * 100) : 0;
        $lossPercent = $entry > 0 ? (($loss / $entry) * 100) : 0;
        ?>

        <div class="alert-box info" style="margin-top: var(--space-6);">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: var(--space-4);">
                <div>
                    <div class="detail-label" style="margin-bottom: var(--space-1);">Risk/Reward Ratio</div>
                    <div class="detail-value"><?php echo number_format($riskReward, 2); ?>:1</div>
                </div>
                <div>
                    <div class="detail-label" style="margin-bottom: var(--space-1);">Potential Profit</div>
                    <div class="detail-value positive">+<?php echo number_format($profitPercent, 2); ?>%</div>
                </div>
                <div>
                    <div class="detail-label" style="margin-bottom: var(--space-1);">Max Risk</div>
                    <div class="detail-value negative">-<?php echo number_format($lossPercent, 2); ?>%</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Signal Details Section -->
    <div style="margin-bottom: var(--space-8);">
        <h2 class="section-title">Signal Information</h2>
        
        <div class="detail-card">
            <div class="detail-row">
                <span class="detail-label">Signal Type</span>
                <span class="detail-value">
                    <?php 
                    $isLong = strtoupper($signal['signal']) === 'LONG';
                    echo $isLong ? '↗ Long (Buy)' : '↘ Short (Sell)';
                    ?>
                </span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Confidence Level</span>
                <span class="confidence-badge <?php 
                    $conf = $signal['confidence'];
                    echo ($conf >= 80) ? 'high' : (($conf >= 60) ? 'medium' : 'low');
                ?>">
                    <?php echo number_format($signal['confidence'], 1); ?>%
                </span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Detection Time</span>
                <span class="detail-value secondary">
                    <?php $dt = new DateTime($signal['detected_at'], new DateTimeZone('UTC')); echo $dt->format('M j, Y • g:i A UTC'); ?>
                </span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Exchange</span>
                <span class="detail-value"><?php echo htmlspecialchars($signal['exchange']); ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Timeframe</span>
                <span class="detail-value"><?php echo htmlspecialchars($signal['timeframe']); ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Signal ID</span>
                <span class="detail-value secondary" style="font-family: monospace; font-size: 12px;">
                    <?php echo $signal['id']; ?>
                </span>
            </div>
        </div>
    </div>

    <!-- Analysis Settings Section -->
    <div style="margin-bottom: var(--space-8);">
        <h2 class="section-title">Analysis Settings</h2>
        
        <div class="detail-card">
            <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: var(--space-6);">
                <!-- TP Settings -->
                <div>
                    <div style="margin-bottom: var(--space-4);">
                        <label class="detail-label" style="display: block; margin-bottom: var(--space-2);">Take Profit Price (USDT)</label>
                        <input type="number" id="tpPrice" step="0.00000001" 
                               value="<?php echo rtrim(rtrim(number_format($signal['take_profit'], 8, '.', ''), '0'), '.'); ?>"
                               style="width: 100%; padding: var(--space-3); background: var(--navy-deep); border: 1px solid rgba(74, 159, 255, 0.2); border-radius: var(--border-radius-md); color: var(--white); font-size: 16px; font-family: monospace;">
                    </div>
                    <div>
                        <label class="detail-label" style="display: block; margin-bottom: var(--space-2);">Take Profit %</label>
                        <input type="number" id="tpPercent" step="0.01"
                               value="<?php 
                                   $entry = floatval($signal['entry_price']);
                                   $tp = floatval($signal['take_profit']);
                                   $isShort = strtoupper($signal['signal']) === 'SHORT';
                                   if ($isShort) {
                                       echo number_format((($entry - $tp) / $entry) * 100, 2);
                                   } else {
                                       echo number_format((($tp - $entry) / $entry) * 100, 2);
                                   }
                               ?>"
                               style="width: 100%; padding: var(--space-3); background: var(--navy-deep); border: 1px solid rgba(74, 159, 255, 0.2); border-radius: var(--border-radius-md); color: var(--emerald-growth); font-size: 16px; font-weight: 600;">
                    </div>
                </div>

                <!-- SL Settings -->
                <div>
                    <div style="margin-bottom: var(--space-4);">
                        <label class="detail-label" style="display: block; margin-bottom: var(--space-2);">Stop Loss Price (USDT)</label>
                        <input type="number" id="slPrice" step="0.00000001"
                               value="<?php echo rtrim(rtrim(number_format($signal['stop_loss'], 8, '.', ''), '0'), '.'); ?>"
                               style="width: 100%; padding: var(--space-3); background: var(--navy-deep); border: 1px solid rgba(74, 159, 255, 0.2); border-radius: var(--border-radius-md); color: var(--white); font-size: 16px; font-family: monospace;">
                    </div>
                    <div>
                        <label class="detail-label" style="display: block; margin-bottom: var(--space-2);">Stop Loss %</label>
                        <input type="number" id="slPercent" step="0.01"
                               value="<?php 
                                   $entry = floatval($signal['entry_price']);
                                   $sl = floatval($signal['stop_loss']);
                                   $isShort = strtoupper($signal['signal']) === 'SHORT';
                                   if ($isShort) {
                                       echo number_format((($sl - $entry) / $entry) * 100, 2);
                                   } else {
                                       echo number_format((($entry - $sl) / $entry) * 100, 2);
                                   }
                               ?>"
                               style="width: 100%; padding: var(--space-3); background: var(--navy-deep); border: 1px solid rgba(74, 159, 255, 0.2); border-radius: var(--border-radius-md); color: #EF4444; font-size: 16px; font-weight: 600;">
                    </div>
                </div>
            </div>

            <div style="margin-top: var(--space-6); display: flex; gap: var(--space-4);">
                <button id="saveSettingsBtn" class="btn-primary" style="flex: 1;">
                    💾 Save Settings
                </button>
                <button id="analyzeBtn" class="btn-primary" style="flex: 1;">
                    🔍 Analyze Signal
                </button>
            </div>
            
            <div id="saveStatus" style="margin-top: var(--space-3); text-align: center; font-size: 14px; color: var(--emerald-growth); display: none;">
                ✓ Settings saved successfully
            </div>
        </div>
    </div>

    <!-- Analysis Progress Section -->
    <div id="analysisArea" style="margin-bottom: var(--space-8); display: none;">
        <h3 class="section-title">Analysis Progress</h3>
        <div id="analysisLogs" class="alert-box info" style="min-height: 120px; overflow:auto; white-space:pre-wrap;">
            <em>Click Analyze to start...</em>
        </div>
    </div>

    <!-- Action Buttons -->
    <div class="action-buttons">
        <a href="/signals" class="btn-secondary">← Back to All Signals</a>
    </div>
</div>
@endsection

@section('scripts')
<script>
// Store entry price for calculations
const entryPrice = <?php echo floatval($signal['entry_price']); ?>;
const signalId = <?php echo intval($signal['id']); ?>;

function copyToClipboard(text, button) {
    navigator.clipboard.writeText(text).then(function() {
        const originalText = button.innerHTML;
        button.innerHTML = 'COPIED';
        button.classList.add('copied');
        
        setTimeout(function() {
            button.innerHTML = originalText;
            button.classList.remove('copied');
        }, 1500);
    }).catch(function(err) {
        console.error('Failed to copy:', err);
        alert('Failed to copy to clipboard');
    });
}
</script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const tpPriceInput = document.getElementById('tpPrice');
    const tpPercentInput = document.getElementById('tpPercent');
    const slPriceInput = document.getElementById('slPrice');
    const slPercentInput = document.getElementById('slPercent');
    const saveBtn = document.getElementById('saveSettingsBtn');
    const analyzeBtn = document.getElementById('analyzeBtn');
    const saveStatus = document.getElementById('saveStatus');
    const logsEl = document.getElementById('analysisLogs');
    const analysisArea = document.getElementById('analysisArea');
    
    let analysisId = null;
    let pollInterval = null;
    
    // Determine signal type from page
    const isShort = '<?php echo strtoupper($signal['signal']); ?>' === 'SHORT';

    // Interlink TP Price and Percent
    tpPriceInput.addEventListener('input', function() {
        const tpPrice = parseFloat(this.value) || 0;
        let tpPercent;
        if (isShort) {
            // For SHORT: TP is lower, so % is how much lower than entry
            tpPercent = ((entryPrice - tpPrice) / entryPrice) * 100;
        } else {
            // For LONG: TP is higher
            tpPercent = ((tpPrice - entryPrice) / entryPrice) * 100;
        }
        tpPercentInput.value = tpPercent.toFixed(2);
    });

    tpPercentInput.addEventListener('input', function() {
        const tpPercent = parseFloat(this.value) || 0;
        let tpPrice;
        if (isShort) {
            // For SHORT: lower price = entry * (1 - percent)
            tpPrice = entryPrice * (1 - tpPercent / 100);
        } else {
            // For LONG: higher price = entry * (1 + percent)
            tpPrice = entryPrice * (1 + tpPercent / 100);
        }
        tpPriceInput.value = tpPrice.toFixed(8).replace(/\.?0+$/, '');
    });

    // Interlink SL Price and Percent
    slPriceInput.addEventListener('input', function() {
        const slPrice = parseFloat(this.value) || 0;
        let slPercent;
        if (isShort) {
            // For SHORT: SL is higher, so % is how much higher than entry
            slPercent = ((slPrice - entryPrice) / entryPrice) * 100;
        } else {
            // For LONG: SL is lower
            slPercent = ((entryPrice - slPrice) / entryPrice) * 100;
        }
        slPercentInput.value = slPercent.toFixed(2);
    });

    slPercentInput.addEventListener('input', function() {
        const slPercent = parseFloat(this.value) || 0;
        let slPrice;
        if (isShort) {
            // For SHORT: higher price = entry * (1 + percent)
            slPrice = entryPrice * (1 + slPercent / 100);
        } else {
            // For LONG: lower price = entry * (1 - percent)
            slPrice = entryPrice * (1 - slPercent / 100);
        }
        slPriceInput.value = slPrice.toFixed(8).replace(/\.?0+$/, '');
    });

    // Save Settings
    saveBtn.addEventListener('click', function() {
        saveBtn.disabled = true;
        saveBtn.textContent = 'Saving...';
        
        const settings = {
            tp_price: parseFloat(tpPriceInput.value),
            tp_percent: parseFloat(tpPercentInput.value),
            sl_price: parseFloat(slPriceInput.value),
            sl_percent: parseFloat(slPercentInput.value)
        };

        fetch(`/api/signals/analyze/save-settings/${signalId}`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(settings)
        })
        .then(r => r.json())
        .then(data => {
            saveStatus.style.display = 'block';
            saveBtn.textContent = '💾 Save Settings';
            saveBtn.disabled = false;
            
            setTimeout(() => {
                saveStatus.style.display = 'none';
            }, 3000);
        })
        .catch(err => {
            alert('Failed to save settings');
            saveBtn.textContent = '💾 Save Settings';
            saveBtn.disabled = false;
        });
    });

    function appendLog(msg) {
        const now = new Date().toLocaleString();
        logsEl.textContent = logsEl.textContent.replace(/^<em>.*<\/em>\n?/, '');
        logsEl.textContent += `[${now}] ${msg}\n`;
        logsEl.scrollTop = logsEl.scrollHeight;
    }

    function formatUtc(ms) {
        const d = new Date(ms);
        const datePart = d.toLocaleDateString('en-US', {
            timeZone: 'UTC',
            month: 'short',
            day: 'numeric',
            year: 'numeric'
        });
        const timePart = d.toLocaleTimeString('en-US', {
            timeZone: 'UTC',
            hour: 'numeric',
            minute: '2-digit',
            hour12: true
        });
        return `${datePart} • ${timePart} UTC`;
    }

    function pollStatus() {
        if (!analysisId) return;
        fetch(`/api/signals/analyze/status/${analysisId}`)
            .then(r => r.json())
            .then(data => {
                // render logs
                const logs = data.logs || [];
                logsEl.textContent = '';
                logs.forEach(l => {
                    const d = new Date(l.ts * 1000).toLocaleString();
                    logsEl.textContent += `[${d}] ${l.message}\n`;
                });

                if (data.status === 'completed' || data.status === 'unsupported' || data.status === 'error') {
                    clearInterval(pollInterval);
                    if (data.result) {
                        const res = data.result;
                        logsEl.textContent += '\n=== Final Result ===\n';
                        
                        if (res.tp && res.sl) {
                            const tpTime = formatUtc(res.tp.ts);
                            const slTime = formatUtc(res.sl.ts);
                            logsEl.textContent += `TP Hit: ${tpTime} at $${res.tp.price}\n`;
                            logsEl.textContent += `SL Hit: ${slTime} at $${res.sl.price}\n`;
                            logsEl.textContent += `Winner: ${res.winner.toUpperCase()}\n`;
                        } else if (res.tp) {
                            const tpTime = formatUtc(res.tp.ts);
                            logsEl.textContent += `TP Hit: ${tpTime} at $${res.tp.price}\n`;
                            logsEl.textContent += `SL: Not hit\n`;
                            logsEl.textContent += `Winner: TP\n`;
                        } else if (res.sl) {
                            const slTime = formatUtc(res.sl.ts);
                            logsEl.textContent += `TP: Not hit\n`;
                            logsEl.textContent += `SL Hit: ${slTime} at $${res.sl.price}\n`;
                            logsEl.textContent += `Winner: SL\n`;
                        } else {
                            logsEl.textContent += res.note || 'Analysis complete\n';
                        }
                    }
                    analyzeBtn.disabled = false;
                    analyzeBtn.textContent = '🔍 Analyze Signal';
                }
            }).catch(err => {
                appendLog('Error fetching status');
            });
    }

    analyzeBtn.addEventListener('click', function() {
        analyzeBtn.disabled = true;
        analyzeBtn.textContent = 'Analyzing...';
        analysisArea.style.display = 'block';
        logsEl.textContent = 'Starting analysis...\n';

        // Prepare analysis data with current field values
        const analysisData = {
            tp_price: parseFloat(tpPriceInput.value),
            tp_percent: parseFloat(tpPercentInput.value),
            sl_price: parseFloat(slPriceInput.value),
            sl_percent: parseFloat(slPercentInput.value)
        };

        // Start analysis with custom TP/SL values
        fetch(`/api/signals/analyze/start/${signalId}`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(analysisData)
        })
            .then(r => r.json())
            .then(resp => {
                analysisId = resp.analysis_id;
                appendLog('Analysis queued (id: ' + analysisId + ')');
                appendLog('Using TP: ' + analysisData.tp_price.toFixed(8) + ' | SL: ' + analysisData.sl_price.toFixed(8));
                // start polling
                pollStatus();
                pollInterval = setInterval(pollStatus, 2000);
            }).catch(err => {
                appendLog('Failed to start analysis');
                analyzeBtn.disabled = false;
                analyzeBtn.textContent = '🔍 Analyze Signal';
            });
    });
});
</script>
<script>
// Build back link with URL parameters from referrer
document.addEventListener('DOMContentLoaded', function() {
    const backLink = document.getElementById('backLink');
    
    // Function to get referrer query parameters or from session storage
    function getBackURL() {
        // Try to get stored parameters
        let params = sessionStorage.getItem('signalsTableParams');
        
        if (params) {
            return '/signals?' + params;
        }
        
        // Fallback to /signals if no parameters stored
        return '/signals';
    }
    
    // Set the back link
    backLink.href = getBackURL();
    
    // Store parameters when navigating away from signals page
    // This will be handled by the signals page itself
    
    // Get the prev/next URLs from the buttons
    const prevBtn = document.querySelector('a[href*="/signals/"][title="Previous Signal"]');
    const nextBtn = document.querySelector('a[href*="/signals/"][title="Next Signal"]');
    
    // Get stored parameters to append to prev/next navigation
    const storedParams = sessionStorage.getItem('signalsTableParams');
    const paramString = storedParams ? '?' + storedParams : '';
    
    if (prevBtn) {
        const baseHref = prevBtn.href;
        prevBtn.href = baseHref + paramString;
    }
    
    if (nextBtn) {
        const baseHref = nextBtn.href;
        nextBtn.href = baseHref + paramString;
    }
    
    document.addEventListener('keydown', function(e) {
        // Check if Left Arrow (37) or Right Arrow (39) was pressed
        if (e.keyCode !== 37 && e.keyCode !== 39) {
            return;
        }
        
        // Don't navigate if user is in an input field
        const activeElement = document.activeElement;
        const isInputFocused = activeElement && (
            activeElement.tagName === 'INPUT' ||
            activeElement.tagName === 'TEXTAREA' ||
            activeElement.tagName === 'SELECT' ||
            activeElement.isContentEditable
        );
        
        if (isInputFocused) {
            return;
        }
        
        // Don't navigate if user has text selected
        const selection = window.getSelection();
        if (selection && selection.toString().length > 0) {
            return;
        }
        
        // Navigate based on arrow key
        if (e.keyCode === 37 && prevBtn) { // Left Arrow - Previous
            e.preventDefault();
            window.location.href = prevBtn.href;
        } else if (e.keyCode === 39 && nextBtn) { // Right Arrow - Next
            e.preventDefault();
            window.location.href = nextBtn.href;
        }
    });
});
</script>
@endsection
