@extends('layouts.main')

@section('title')
Create Price Alert
@endsection

@section('styles')
<link rel="stylesheet" href="/css/palette.css">
<link rel="stylesheet" href="/css/design-system.css">
<link rel="stylesheet" href="/css/alerts.css">
@endsection

@section('content')
<div class="alerts-dashboard">
    <div class="container" style="padding: var(--space-8) 0; max-width: 900px;">
        
        <!-- Back Button -->
        <!-- <div style="margin-bottom: var(--space-8);">
            <a href="/alerts" class="back-button">
                <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 8px;">
                    <path d="M19 12H5M12 19l-7-7 7-7"/>
                </svg>
                Back to Alerts
            </a>
        </div> -->
        
        <!-- Form Container -->
        <div class="form-container">
            <div class="form-header">
                <h1 style="font-size: var(--text-3xl); font-weight: 800; color: var(--white); margin: 0 0 var(--space-2) 0;">
                    🔔 Create New Alert
                </h1>
                <p style="color: var(--color-text-secondary); font-size: var(--text-base); margin: 0;">
                    Set up a custom price alert for your crypto assets
                </p>
            </div>
            
            <form id="alertForm" class="alert-form">
                
                <!-- Pair Selection -->
                <div class="form-group">
                    <label for="pair" class="form-label">Trading Pair *</label>
                    <input 
                        type="text" 
                        id="pair" 
                        name="pair" 
                        class="form-input" 
                        placeholder="e.g., BTCUSDT, ETHUSDT" 
                        required
                        list="popular-pairs"
                    >
                    <datalist id="popular-pairs">
                        <option value="BTCUSDT">
                        <option value="ETHUSDT">
                        <option value="BNBUSDT">
                        <option value="SOLUSDT">
                        <option value="XRPUSDT">
                        <option value="ADAUSDT">
                        <option value="DOGEUSDT">
                        <option value="MATICUSDT">
                        <option value="DOTUSDT">
                        <option value="AVAXUSDT">
                    </datalist>
                    <small class="form-hint">Enter the trading pair symbol (e.g., BTCUSDT)</small>
                </div>
                
                <!-- Pair Type -->
                <div class="form-group">
                    <label for="pair_type" class="form-label">Pair Type *</label>
                    <div class="radio-group">
                        <label class="radio-label">
                            <input type="radio" name="pair_type" value="spot" checked>
                            <span class="radio-custom"></span>
                            <span>Spot</span>
                        </label>
                        <label class="radio-label">
                            <input type="radio" name="pair_type" value="futures">
                            <span class="radio-custom"></span>
                            <span>Futures</span>
                        </label>
                    </div>
                </div>
                
                <!-- Condition Type -->
                <div class="form-group">
                    <label for="condition_type" class="form-label">Alert Condition *</label>
                    <select id="condition_type" name="condition_type" class="form-select" required>
                        <optgroup label="Price Levels">
                            <option value="price_above">📈 Price rises above</option>
                            <option value="price_below">📉 Price drops to</option>
                        </optgroup>
                        <optgroup label="24-Hour Changes">
                            <option value="24h_rise">🔥 24-hour rise reaches</option>
                            <option value="24h_fall">❄️ 24-hour fall reaches</option>
                        </optgroup>
                        <optgroup label="4-Hour Changes">
                            <option value="4h_rise">⬆️ 4-hour rise reaches</option>
                            <option value="4h_fall">⬇️ 4-hour fall reaches</option>
                        </optgroup>
                        <optgroup label="1-Hour Changes">
                            <option value="1h_rise">↗️ 1-hour rise reaches</option>
                            <option value="1h_fall">↘️ 1-hour fall reaches</option>
                        </optgroup>
                        <optgroup label="5-Minute Changes">
                            <option value="5m_rise">⚡ 5-minute rise reaches</option>
                            <option value="5m_fall">💨 5-minute fall reaches</option>
                        </optgroup>
                    </select>
                    <small class="form-hint">Choose the condition that will trigger this alert</small>
                </div>
                
                <!-- Condition Value -->
                <div class="form-group">
                    <label for="condition_value" class="form-label">Target Value *</label>
                    <div style="position: relative;">
                        <input 
                            type="number" 
                            id="condition_value" 
                            name="condition_value" 
                            class="form-input" 
                            placeholder="Enter value" 
                            step="0.01"
                            required
                        >
                        <span id="value_unit" class="input-suffix">$</span>
                    </div>
                    <small class="form-hint" id="value_hint">Enter the price threshold</small>
                </div>
                
                <!-- Frequency -->
                <div class="form-group">
                    <label for="frequency" class="form-label">Alert Frequency *</label>
                    <div class="radio-group-vertical">
                        <label class="radio-label">
                            <input type="radio" name="frequency" value="repeat" checked>
                            <span class="radio-custom"></span>
                            <div>
                                <strong>🔁 Repeat</strong>
                                <small style="display: block; color: var(--color-text-secondary); margin-top: 4px;">
                                    Alert every time the condition is met
                                </small>
                            </div>
                        </label>
                        <label class="radio-label">
                            <input type="radio" name="frequency" value="one-time">
                            <span class="radio-custom"></span>
                            <div>
                                <strong>1️⃣ One-time</strong>
                                <small style="display: block; color: var(--color-text-secondary); margin-top: 4px;">
                                    Alert once, then automatically disable
                                </small>
                            </div>
                        </label>
                        <label class="radio-label">
                            <input type="radio" name="frequency" value="once-daily">
                            <span class="radio-custom"></span>
                            <div>
                                <strong>📅 Once a day</strong>
                                <small style="display: block; color: var(--color-text-secondary); margin-top: 4px;">
                                    Alert once per day maximum
                                </small>
                            </div>
                        </label>
                    </div>
                </div>
                
                <!-- Submit Button -->
                <div class="form-actions">
                    <button type="button" onclick="window.location.href='/alerts'" class="btn-secondary">
                        Cancel
                    </button>
                    <button type="submit" class="btn-primary">
                        Create Alert
                    </button>
                </div>
                
            </form>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script>
// Update value unit and hint based on condition type
document.getElementById('condition_type').addEventListener('change', function() {
    const conditionType = this.value;
    const valueUnit = document.getElementById('value_unit');
    const valueHint = document.getElementById('value_hint');
    
    if (conditionType.startsWith('price_')) {
        valueUnit.textContent = '$';
        valueHint.textContent = 'Enter the price threshold';
    } else {
        valueUnit.textContent = '%';
        valueHint.textContent = 'Enter the percentage change threshold';
    }
});

// Form submission
document.getElementById('alertForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    
    // Show loading state
    const submitBtn = this.querySelector('button[type="submit"]');
    const originalText = submitBtn.textContent;
    submitBtn.textContent = 'Creating...';
    submitBtn.disabled = true;
    
    fetch('/alerts/store', {
        method: 'POST',
        body: new URLSearchParams(formData)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Alert created successfully!');
            window.location.href = '/alerts';
        } else {
            alert('Error: ' + data.message);
            submitBtn.textContent = originalText;
            submitBtn.disabled = false;
        }
    })
    .catch(error => {
        alert('Error creating alert');
        console.error('Error:', error);
        submitBtn.textContent = originalText;
        submitBtn.disabled = false;
    });
});
</script>
@endsection
