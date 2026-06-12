@extends('layouts/main')

@section('title', 'Subscription Plans')

@section('styles')
    <link rel="stylesheet" href="/public/css/subscription.css">
@endsection

@section('content')
<div class="subscription-page">
    <div class="subscription-container">
        <!-- Header Section -->
        <div class="subscription-header">
            <h1 class="subscription-title">Choose Your Plan</h1>
            <p class="subscription-subtitle">Select the perfect plan for your trading needs</p>
            
            <!-- Billing Toggle -->
            <div class="billing-toggle">
                <button class="billing-option active" data-billing="monthly">Monthly</button>
                <button class="billing-option" data-billing="annual">
                    Annual
                    <span class="savings-badge">SAVE 33% OFF</span>
                </button>
            </div>
        </div>

        <!-- Pricing Cards -->
        <div class="pricing-grid">
            <!-- Starter Plan -->
            <div class="pricing-card">
                <div class="card-header">
                    <h2 class="plan-name">Starter</h2>
                    <p class="plan-description">Core bots for spot trading at 1 exchange</p>
                </div>
                
                <div class="card-pricing">
                    <div class="price-display">
                        <span class="price-current">$15</span>
                        <span class="price-original">$20</span>
                        <span class="price-period">/ month</span>
                    </div>
                </div>
                
                <button class="upgrade-btn">Upgrade now</button>
                
                <div class="features-list">
                    <div class="feature-item new-feature">
                        <i class="fas fa-robot"></i>
                        <span>AI Assistant</span>
                        <span class="feature-badge">NEW FEATURE</span>
                    </div>
                    
                    <div class="feature-item">
                        <i class="fas fa-check"></i>
                        <span>Spot only</span>
                    </div>
                    
                    <div class="feature-item">
                        <i class="fas fa-key"></i>
                        <span><strong>1</strong> Active API Key</span>
                    </div>
                    
                    <div class="feature-item">
                        <i class="fas fa-robot"></i>
                        <span><strong>5</strong> Active DCA Bots</span>
                    </div>
                    
                    <div class="feature-item">
                        <i class="fas fa-signal"></i>
                        <span><strong>2</strong> Active Signal Bots</span>
                    </div>
                    
                    <div class="feature-item">
                        <i class="fas fa-grid"></i>
                        <span><strong>2</strong> Active GRID Bots</span>
                    </div>
                    
                    <div class="feature-item">
                        <i class="fas fa-chart-line"></i>
                        <span><strong>20</strong> Active DCA Trades</span>
                    </div>
                    
                    <div class="feature-item">
                        <i class="fas fa-chart-area"></i>
                        <span><strong>10</strong> Active Signal Trades</span>
                    </div>
                    
                    <div class="feature-item">
                        <i class="fas fa-exchange-alt"></i>
                        <span><strong>10</strong> Active SmartTrades</span>
                    </div>
                    
                    <div class="feature-item">
                        <i class="fas fa-history"></i>
                        <span><strong>100</strong> DCA Backtests <span class="period-label">1 YEAR PERIOD</span></span>
                    </div>
                    
                    <div class="feature-item">
                        <i class="fas fa-history"></i>
                        <span><strong>100</strong> GRID Backtests <span class="period-label">4 MONTHS PERIOD</span></span>
                    </div>
                    
                    <div class="feature-item">
                        <i class="fas fa-code"></i>
                        <span>Developers API <span class="read-only">READ ONLY</span></span>
                    </div>
                    
                    <div class="feature-item">
                        <i class="fas fa-code-branch"></i>
                        <span>Pine Script® execution</span>
                    </div>
                    
                    <div class="feature-item">
                        <i class="fas fa-comments"></i>
                        <span>Live Chat Support</span>
                    </div>
                </div>
            </div>

            <!-- Pro Plan -->
            <div class="pricing-card featured">
                <div class="popular-badge">MOST POPULAR</div>
                <div class="card-header">
                    <h2 class="plan-name">Pro</h2>
                    <p class="plan-description">Multi-account spot and futures trading</p>
                </div>
                
                <div class="card-pricing">
                    <div class="price-display">
                        <span class="price-current">$40</span>
                        <span class="price-original">$50</span>
                        <span class="price-period">/ month</span>
                    </div>
                </div>
                
                <button class="upgrade-btn">Upgrade now</button>
                
                <div class="features-list">
                    <div class="feature-item new-feature">
                        <i class="fas fa-robot"></i>
                        <span>AI Assistant</span>
                        <span class="feature-badge">NEW FEATURE</span>
                    </div>
                    
                    <div class="feature-item">
                        <i class="fas fa-check"></i>
                        <span>Spot & Futures</span>
                    </div>
                    
                    <div class="feature-item">
                        <i class="fas fa-key"></i>
                        <span><strong>3</strong> Active API Keys</span>
                    </div>
                    
                    <div class="feature-item">
                        <i class="fas fa-robot"></i>
                        <span><strong>20</strong> Active DCA Bots</span>
                    </div>
                    
                    <div class="feature-item">
                        <i class="fas fa-signal"></i>
                        <span><strong>20</strong> Active Signal Bots</span>
                    </div>
                    
                    <div class="feature-item">
                        <i class="fas fa-grid"></i>
                        <span><strong>10</strong> Active GRID Bots</span>
                    </div>
                    
                    <div class="feature-item">
                        <i class="fas fa-chart-line"></i>
                        <span><strong>100</strong> Active DCA Trades</span>
                    </div>
                    
                    <div class="feature-item">
                        <i class="fas fa-chart-area"></i>
                        <span><strong>100</strong> Active Signal Trades</span>
                    </div>
                    
                    <div class="feature-item">
                        <i class="fas fa-exchange-alt"></i>
                        <span><strong>50</strong> Active SmartTrades</span>
                    </div>
                    
                    <div class="feature-item">
                        <i class="fas fa-history"></i>
                        <span><strong>500</strong> DCA Backtests <span class="period-label">2 YEARS PERIOD</span></span>
                    </div>
                    
                    <div class="feature-item">
                        <i class="fas fa-history"></i>
                        <span><strong>500</strong> GRID Backtests <span class="period-label">6 MONTHS PERIOD</span></span>
                    </div>
                    
                    <div class="feature-item">
                        <i class="fas fa-code"></i>
                        <span>Developers API <span class="read-only">READ ONLY</span></span>
                    </div>
                    
                    <div class="feature-item">
                        <i class="fas fa-code-branch"></i>
                        <span>Pine Script® execution</span>
                    </div>
                    
                    <div class="feature-item">
                        <i class="fas fa-comments"></i>
                        <span>Live Chat Support</span>
                    </div>
                </div>
            </div>

            <!-- Expert Plan -->
            <div class="pricing-card premium">
                <div class="card-header">
                    <h2 class="plan-name">Expert</h2>
                    <p class="plan-description">Exceptional limits and API trading</p>
                </div>
                
                <div class="card-pricing">
                    <div class="price-display">
                        <span class="price-current">$110</span>
                        <span class="price-original">$140</span>
                        <span class="price-period">/ month</span>
                    </div>
                </div>
                
                <button class="upgrade-btn premium-btn">Upgrade now</button>
                
                <div class="features-list">
                    <div class="feature-item new-feature">
                        <i class="fas fa-robot"></i>
                        <span>AI Assistant</span>
                        <span class="feature-badge premium">NEW FEATURE</span>
                    </div>
                    
                    <div class="feature-item">
                        <i class="fas fa-check"></i>
                        <span>Spot & Futures</span>
                    </div>
                    
                    <div class="feature-item">
                        <i class="fas fa-key"></i>
                        <span><strong>15</strong> Active API Keys</span>
                    </div>
                    
                    <div class="feature-item">
                        <i class="fas fa-robot"></i>
                        <span><strong>1K</strong> Active DCA Bots</span>
                    </div>
                    
                    <div class="feature-item">
                        <i class="fas fa-signal"></i>
                        <span><strong>1K</strong> Active Signal Bots</span>
                    </div>
                    
                    <div class="feature-item">
                        <i class="fas fa-grid"></i>
                        <span><strong>1K</strong> Active GRID Bots</span>
                    </div>
                    
                    <div class="feature-item">
                        <i class="fas fa-chart-line"></i>
                        <span><strong>5K</strong> Active DCA Trades</span>
                    </div>
                    
                    <div class="feature-item">
                        <i class="fas fa-chart-area"></i>
                        <span><strong>5K</strong> Active Signal Trades</span>
                    </div>
                    
                    <div class="feature-item">
                        <i class="fas fa-exchange-alt"></i>
                        <span><strong>5K</strong> Active SmartTrades</span>
                    </div>
                    
                    <div class="feature-item">
                        <i class="fas fa-history"></i>
                        <span><strong>5K</strong> DCA Backtests <span class="period-label premium">FULL HISTORY</span></span>
                    </div>
                    
                    <div class="feature-item">
                        <i class="fas fa-history"></i>
                        <span><strong>5K</strong> GRID Backtests <span class="period-label premium">6 MONTHS PERIOD</span></span>
                    </div>
                    
                    <div class="feature-item">
                        <i class="fas fa-code"></i>
                        <span>Developers API <span class="read-write">READ & WRITE</span></span>
                    </div>
                    
                    <div class="feature-item">
                        <i class="fas fa-code-branch"></i>
                        <span>Pine Script® execution</span>
                    </div>
                    
                    <div class="feature-item">
                        <i class="fas fa-star"></i>
                        <span>Priority Live Chat Support</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Billing toggle functionality
document.addEventListener('DOMContentLoaded', function() {
    const billingOptions = document.querySelectorAll('.billing-option');
    const priceElements = document.querySelectorAll('.price-current');
    
    // Monthly prices
    const monthlyPrices = ['$15', '$40', '$110'];
    // Annual prices (with 33% discount)
    const annualPrices = ['$10', '$27', '$74'];
    
    billingOptions.forEach(option => {
        option.addEventListener('click', function() {
            // Remove active class from all options
            billingOptions.forEach(opt => opt.classList.remove('active'));
            // Add active class to clicked option
            this.classList.add('active');
            
            // Update prices based on selection
            const billing = this.getAttribute('data-billing');
            priceElements.forEach((element, index) => {
                if (billing === 'annual') {
                    element.textContent = annualPrices[index];
                } else {
                    element.textContent = monthlyPrices[index];
                }
            });
            
            // Update period text
            const periodElements = document.querySelectorAll('.price-period');
            periodElements.forEach(element => {
                element.textContent = billing === 'annual' ? ' / month' : ' / month';
            });
        });
    });
});
</script>
@endsection
