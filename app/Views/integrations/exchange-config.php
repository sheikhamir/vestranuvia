@extends('layouts.main')

@section('title', 'Configure Exchange')

@section('styles')
<link rel="stylesheet" href="/css/integrations.css">
@endsection

@section('content')
<div class="container mb-4 mt-4">
    <a href="/integrations" class="back-link"><i class="fas fa-arrow-left"></i> Back to Integrations</a>

    <div class="config-header">
        <h1>Configure Exchange</h1>
        <p>Customize trading parameters and bot behavior for this exchange connection</p>
    </div>

    <div class="exchange-info-card">
        <h2>
            <?= \App\Models\ExchangeIntegration::getExchange($exchange['exchange_name'])['name'] ?? $exchange['exchange_name'] ?>
            <span class="badge">
                <?php
                    if ($exchange['environment'] === 'DEMO') {
                        echo '<i class="fas fa-gamepad"></i> DEMO';
                    } elseif ($exchange['environment'] === 'TESTNET') {
                        echo '<i class="fas fa-flask"></i> TESTNET';
                    } else {
                        echo '<i class="fas fa-circle" style="color: #ef4444;"></i> LIVE';
                    }
                ?>
            </span>
        </h2>
        <?php if (!empty($exchange['nickname'])): ?>
            <p style="color: var(--color-text-secondary); margin: 0;">
                Nickname: <strong><?= htmlspecialchars($exchange['nickname']) ?></strong>
            </p>
        <?php endif; ?>
    </div>

    <div id="alert-container"></div>

    <form id="config-form">
        <input type="hidden" name="exchange_id" value="<?= $exchange['id'] ?>">

        <div class="config-sections-grid">
        <!-- Trading & Position Configuration -->
        <div class="config-section">
            <div class="form-group">
                <label class="form-label" for="nickname">Nickname (Optional)</label>
                <input 
                    type="text" 
                    id="nickname" 
                    name="nickname" 
                    class="form-input"
                    value="<?= htmlspecialchars($exchange['nickname'] ?? '') ?>"
                    placeholder="e.g., My Main Account, Trading Bot #1"
                >
                <div class="form-help">Give this exchange connection a friendly name</div>
            </div>

            <h4 class="subsection-title"><i class="fas fa-chart-line"></i> Trading Settings</h4>

            <div class="form-group">
                <label class="form-label" for="leverage">Leverage</label>
                <input 
                    type="number" 
                    id="leverage" 
                    name="leverage" 
                    class="form-input" 
                    value="<?= $exchange['leverage'] ?? 0.00 ?>"
                    placeholder="0 for max leverage" 
                    min="0" 
                    max="100"
                    step="0.01"
                >
                <div class="form-help">0 = max leverage, 1-100 = specific leverage value</div>
            </div>

            <div class="form-group">
                <label class="form-label" for="margin">Margin Mode</label>
                <select id="margin" name="margin" class="form-select">
                    <option value="cross" <?= ($exchange['margin'] ?? 'cross') === 'cross' ? 'selected' : '' ?>>Cross Margin</option>
                    <option value="isolated" <?= ($exchange['margin'] ?? 'cross') === 'isolated' ? 'selected' : '' ?>>Isolated Margin</option>
                </select>
                <div class="form-help">Cross shares margin across positions, Isolated risks only position margin</div>
            </div>

            <div class="form-group">
                <label class="form-label" for="reduce-by">Adjust When Trade Size Not Allowed</label>
                <select id="reduce-by" name="reduce_by" class="form-select">
                    <option value="margin" <?= ($exchange['reduce_by'] ?? 'margin') === 'margin' ? 'selected' : '' ?>>Reduce Margin</option>
                    <option value="leverage" <?= ($exchange['reduce_by'] ?? 'margin') === 'leverage' ? 'selected' : '' ?>>Reduce Leverage</option>
                </select>
                <div class="form-help">When the exchange rejects a trade size, choose whether to reduce the margin amount or the leverage to fit within limits</div>
            </div>

            <h4 class="subsection-title"><i class="fas fa-coins"></i> Position Sizing</h4>

            <div class="form-group">
                <label class="form-label" for="stake">Stake Type</label>
                <select id="stake" name="stake" class="form-select">
                    <option value="amount" <?= ($exchange['stake'] ?? 'amount') === 'amount' ? 'selected' : '' ?>>Fixed Amount</option>
                    <option value="percentage" <?= ($exchange['stake'] ?? 'amount') === 'percentage' ? 'selected' : '' ?>>Percentage</option>
                </select>
            </div>

            <div class="form-group" id="stake-amount-group" style="<?= ($exchange['stake'] ?? 'amount') === 'percentage' ? 'display: none;' : '' ?>">
                <label class="form-label" for="stake-amount">Stake Amount</label>
                <div style="display: flex; gap: var(--space-2);">
                    <input 
                        type="number" 
                        id="stake-amount" 
                        name="stake_amount" 
                        class="form-input" 
                        value="<?= $exchange['stake_amount'] ?? 1.00 ?>"
                        placeholder="e.g., 10.00" 
                        min="0.01"
                        step="0.01"
                        style="flex: 1;"
                    >
                    <span style="display: flex; align-items: center; padding: 0 var(--space-4); background: var(--navy-deep); border: 1px solid var(--gray-light); border-radius: var(--radius-md); color: var(--color-text-secondary); font-weight: var(--font-semibold); min-width: 60px; justify-content: center;">USDT</span>
                </div>
                <div class="form-help">Fixed USDT amount to stake per trade</div>
            </div>

            <div class="form-group" id="stake-percent-group" style="<?= ($exchange['stake'] ?? 'amount') === 'amount' ? 'display: none;' : '' ?>">
                <label class="form-label" for="stake-percent">Stake Percentage</label>
                <div style="display: flex; gap: var(--space-2);">
                    <input 
                        type="number" 
                        id="stake-percent" 
                        name="stake_percent" 
                        class="form-input" 
                        value="<?= $exchange['stake_percent'] ?? 1.00 ?>"
                        placeholder="e.g., 5.00" 
                        min="0.01"
                        max="100"
                        step="0.01"
                        style="flex: 1;"
                    >
                    <span style="display: flex; align-items: center; padding: 0 var(--space-4); background: var(--navy-deep); border: 1px solid var(--gray-light); border-radius: var(--radius-md); color: var(--color-text-secondary); font-weight: var(--font-semibold); min-width: 60px; justify-content: center;">%</span>
                </div>
                <div class="form-help">Percentage of balance to stake per trade</div>
            </div>
        </div>

        <!-- Risk Management -->
        <div class="config-section">
            <h3 class="section-title"><i class="fas fa-shield-alt"></i> Risk Management</h3>

            <div class="form-group">
                <label class="form-label" for="take-profit">Take Profit (%)</label>
                <div style="display: flex; gap: var(--space-2);">
                    <input 
                        type="number" 
                        id="take-profit" 
                        name="take_profit" 
                        class="form-input" 
                        value="<?= $exchange['take_profit'] ?? 0.00 ?>"
                        placeholder="e.g., 2.50" 
                        min="0"
                        step="0.01"
                        style="flex: 1;"
                    >
                    <span style="display: flex; align-items: center; padding: 0 var(--space-4); background: var(--navy-deep); border: 1px solid var(--gray-light); border-radius: var(--radius-md); color: var(--color-text-secondary); font-weight: var(--font-semibold); min-width: 60px; justify-content: center;">%</span>
                </div>
                <div class="form-help">Percentage gain to trigger take profit (0 = disabled)</div>
            </div>

            <div class="form-group">
                <label class="form-label" for="stop-loss">Stop Loss (%)</label>
                <div style="display: flex; gap: var(--space-2);">
                    <input 
                        type="number" 
                        id="stop-loss" 
                        name="stop_loss" 
                        class="form-input" 
                        value="<?= $exchange['stop_loss'] ?? 0.00 ?>"
                        placeholder="e.g., 1.00" 
                        min="0"
                        step="0.01"
                        style="flex: 1;"
                    >
                    <span style="display: flex; align-items: center; padding: 0 var(--space-4); background: var(--navy-deep); border: 1px solid var(--gray-light); border-radius: var(--radius-md); color: var(--color-text-secondary); font-weight: var(--font-semibold); min-width: 60px; justify-content: center;">%</span>
                </div>
                <div class="form-help">Percentage loss to trigger stop loss (0 = disabled)</div>
            </div>

            <div class="form-group">
                <label class="form-label" for="trigger-confidence">
                    Trigger Confidence: <span id="confidence-value" style="color: var(--blue-accent); font-weight: var(--font-semibold);"><?= round($exchange['trigger_confidence'] ?? 75) ?>%</span>
                </label>
                <input 
                    type="range" 
                    id="trigger-confidence" 
                    name="trigger_confidence" 
                    class="form-range" 
                    min="0" 
                    max="100" 
                    step="1" 
                    value="<?= $exchange['trigger_confidence'] ?? 75 ?>"
                    style="width: 100%; height: 8px; background: linear-gradient(to right, var(--blue-accent) 0%, var(--blue-accent) <?= $exchange['trigger_confidence'] ?? 75 ?>%, var(--gray-light) <?= $exchange['trigger_confidence'] ?? 75 ?>%, var(--gray-light) 100%); border-radius: var(--radius-md); appearance: none; cursor: pointer;"
                >
                <div style="display: flex; justify-content: space-between; margin-top: var(--space-2); color: var(--color-text-secondary); font-size: var(--text-xs);">
                    <span>0%</span>
                    <span>25%</span>
                    <span>50%</span>
                    <span>75%</span>
                    <span>100%</span>
                </div>
                <div class="form-help">
                    <strong>What this does:</strong> When the trading bot analyzes a signal, it calculates a confidence score. 
                    Only signals that meet or exceed your selected threshold will trigger limit orders automatically. 
                    Higher values mean the bot will only trade on high-confidence opportunities, making it more selective. 
                    Lower values allow more trades but with varying confidence levels.
                </div>
                <div style="margin-top: var(--space-3); padding: var(--space-3); background: rgba(74, 159, 255, 0.1); border-left: 3px solid var(--blue-accent); border-radius: var(--radius-md); font-size: var(--text-sm);">
                    <strong style="color: var(--blue-accent);"><i class="fas fa-info-circle"></i> Example:</strong> 
                    <span style="color: var(--color-text-secondary);">
                        Setting this to <strong id="example-confidence-value"><?= round($exchange['trigger_confidence'] ?? 75) ?></strong>% means the bot will only place limit orders when confidence is ≥<strong id="example-confidence-gte"><?= round($exchange['trigger_confidence'] ?? 75) ?></strong>%. 
                        Signals with confidence &lt;<strong id="example-confidence-lt"><?= round($exchange['trigger_confidence'] ?? 75) ?></strong>% will be ignored.
                    </span>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="pending-order-timeout">
                    <i class="fas fa-clock"></i> Pending Order Timeout
                </label>
                <div class="chip-group" id="timeout-chips">
                    <button type="button" class="chip" data-seconds="60">1 min</button>
                    <button type="button" class="chip" data-seconds="600">10 min</button>
                    <button type="button" class="chip" data-seconds="1800">30 min</button>
                    <button type="button" class="chip" data-seconds="3600">1 hr</button>
                    <button type="button" class="chip" data-seconds="7200">2 hrs</button>
                    <button type="button" class="chip" data-seconds="14400">4 hrs</button>
                    <button type="button" class="chip" data-seconds="21600">6 hrs</button>
                    <button type="button" class="chip" data-seconds="43200">12 hrs</button>
                    <button type="button" class="chip" data-seconds="86400">1 day</button>
                </div>
                <div style="display: flex; gap: var(--space-2);">
                    <input 
                        type="number" 
                        id="pending-order-timeout" 
                        name="pending_order_timeout" 
                        class="form-input" 
                        value="<?= $exchange['pending_order_timeout'] ?? '' ?>"
                        placeholder="Seconds (e.g., 3600)" 
                        min="0"
                        step="1"
                        style="flex: 1;"
                    >
                    <span id="timeout-human" style="display: flex; align-items: center; padding: 0 var(--space-4); background: var(--navy-deep); border: 1px solid var(--gray-light); border-radius: var(--radius-md); color: var(--color-text-secondary); font-weight: var(--font-semibold); min-width: 100px; justify-content: center; font-size: var(--text-sm);"><?php
                        $t = $exchange['pending_order_timeout'] ?? null;
                        if ($t === null || $t == 0) { echo 'Disabled'; }
                        elseif ($t < 60) { echo $t . 's'; }
                        elseif ($t < 3600) { echo round($t / 60) . ' min'; }
                        elseif ($t < 86400) { $h = floor($t / 3600); echo $h . ' hr' . ($h > 1 ? 's' : ''); }
                        else { $d = floor($t / 86400); echo $d . ' day' . ($d > 1 ? 's' : ''); }
                    ?></span>
                </div>
                <div class="form-help">Auto-cancel unfilled limit orders after this duration. Set to 0 or leave empty to disable.</div>
            </div>
        </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i> Save Configuration
            </button>
            <a href="/integrations" class="btn btn-secondary">
                <i class="fas fa-times"></i> Cancel
            </a>
        </div>
    </form>
</div>
@endsection

@section('scripts')
<script>
    // Toggle stake fields based on selection
    const stakeSelect = document.getElementById('stake');
    const stakeAmountGroup = document.getElementById('stake-amount-group');
    const stakePercentGroup = document.getElementById('stake-percent-group');

    stakeSelect.addEventListener('change', (e) => {
        if (e.target.value === 'percentage') {
            stakeAmountGroup.style.display = 'none';
            stakePercentGroup.style.display = 'block';
        } else {
            stakeAmountGroup.style.display = 'block';
            stakePercentGroup.style.display = 'none';
        }
    });

    // Trigger confidence slider
    const confidenceSlider = document.getElementById('trigger-confidence');
    const confidenceDisplay = document.getElementById('confidence-value');
    const exampleValue = document.getElementById('example-confidence-value');
    const exampleGte = document.getElementById('example-confidence-gte');
    const exampleLt = document.getElementById('example-confidence-lt');

    function updateSliderBackground(slider) {
        const value = slider.value;
        const percentage = value;
        slider.style.background = `linear-gradient(to right, var(--blue-accent) 0%, var(--blue-accent) ${percentage}%, var(--gray-light) ${percentage}%, var(--gray-light) 100%)`;
    }

    confidenceSlider.addEventListener('input', (e) => {
        const value = e.target.value;
        confidenceDisplay.textContent = value + '%';
        exampleValue.textContent = value;
        exampleGte.textContent = value;
        exampleLt.textContent = value;
        updateSliderBackground(e.target);
    });

    // Initialize
    updateSliderBackground(confidenceSlider);

    // Pending Order Timeout - chips & human-readable display
    const timeoutInput = document.getElementById('pending-order-timeout');
    const timeoutHuman = document.getElementById('timeout-human');
    const timeoutChips = document.querySelectorAll('#timeout-chips .chip');

    function secondsToHuman(val) {
        const s = parseInt(val);
        if (!s || s <= 0) return 'Disabled';
        if (s < 60) return s + 's';
        if (s < 3600) return Math.round(s / 60) + ' min';
        if (s < 86400) { const h = Math.floor(s / 3600); return h + ' hr' + (h > 1 ? 's' : ''); }
        const d = Math.floor(s / 86400); return d + ' day' + (d > 1 ? 's' : '');
    }

    function syncTimeoutChips() {
        const val = timeoutInput.value;
        timeoutChips.forEach(chip => {
            chip.classList.toggle('active', chip.dataset.seconds === val);
        });
        timeoutHuman.textContent = secondsToHuman(val);
    }

    timeoutChips.forEach(chip => {
        chip.addEventListener('click', () => {
            timeoutInput.value = chip.dataset.seconds;
            syncTimeoutChips();
        });
    });

    timeoutInput.addEventListener('input', syncTimeoutChips);
    syncTimeoutChips();

    // Form submission
    document.getElementById('config-form').addEventListener('submit', async (e) => {
        e.preventDefault();

        const formData = new FormData(e.target);
        const alertContainer = document.getElementById('alert-container');
        const submitBtn = e.target.querySelector('button[type="submit"]');
        const originalText = submitBtn.innerHTML;

        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';

        try {
            const response = await fetch('/integrations/exchange/config', {
                method: 'POST',
                body: formData
            });

            const result = await response.json();

            if (result.success) {
                alertContainer.innerHTML = `<div class="alert alert-success"><i class="fas fa-check-circle"></i> ${result.message}</div>`;
                window.scrollTo({ top: 0, behavior: 'smooth' });
                
                setTimeout(() => {
                    window.location.href = '/integrations';
                }, 1500);
            } else {
                alertContainer.innerHTML = `<div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> ${result.message}</div>`;
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        } catch (error) {
            alertContainer.innerHTML = `<div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> Error: ${error.message}</div>`;
            window.scrollTo({ top: 0, behavior: 'smooth' });
        } finally {
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;
        }
    });
</script>
@endsection
