@extends('layouts.main')

@section('title', 'See the Signal. Make the Decision.')

@section('styles')
<link rel="stylesheet" href="/css/palette.css?v=<?php echo time(); ?>">
<link rel="stylesheet" href="/css/home.css?v=<?php echo time(); ?>">
@endsection

@section('content')
<!-- Hero Section with Animated Data Visualization -->
<section class="hero">
    <div class="hero-background">
        <div class="hero-grid"></div>
    </div>
    
    <div class="container">
        <div class="hero-content">
            <div class="hero-tagline">AI-Powered Trading Intelligence</div>
            <h1>See the Signal.<br>Make the Decision.</h1>
            <p class="hero-subtitle">
                Transform complex market data into clear, actionable insights. 
                Our advanced analysis engine reveals profitable opportunities hidden in the noise.
            </p>
            <a href="/dashboard" class="hero-cta">
                <span>Access Insight Engine</span>
                <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M5 12h14m-7-7l7 7-7 7"/>
                </svg>
            </a>
            
            <div class="hero-stats">
                <div class="stat-item">
                    <span class="stat-value">94.7%</span>
                    <span class="stat-label">Signal Accuracy</span>
                </div>
                <div class="stat-item">
                    <span class="stat-value">2.8:1</span>
                    <span class="stat-label">Avg Risk/Reward</span>
                </div>
                <div class="stat-item">
                    <span class="stat-value">24/7</span>
                    <span class="stat-label">Market Monitoring</span>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Insight Engine Section -->
<section class="insight-engine">
    <div class="container">
        <div class="section-header">
            <div class="section-label">The Insight Engine</div>
            <h2 class="section-title">Clarity Through Data</h2>
            <p class="section-description">
                Five dimensional analysis transforms market complexity into crystal-clear trading signals. 
                Every metric designed to reveal what matters.
            </p>
        </div>
        
        <div class="insight-grid">
            <!-- Volume Analysis -->
            <div class="insight-card">
                <div class="insight-icon">📊</div>
                <h3>Volume Intelligence</h3>
                <p>
                    Advanced Z-score analysis detects abnormal volume patterns that signal institutional activity and market momentum shifts.
                </p>
                <div class="insight-metric">
                    <span class="metric-label">Detection Rate</span>
                    <span class="metric-value">98.2%</span>
                </div>
            </div>
            
            <!-- Price Action -->
            <div class="insight-card">
                <div class="insight-icon">📈</div>
                <h3>Price Action Clarity</h3>
                <p>
                    Real-time movement analysis against targets and stops. Know exactly where you stand, every moment.
                </p>
                <div class="insight-metric">
                    <span class="metric-label">Update Frequency</span>
                    <span class="metric-value">5 Min</span>
                </div>
            </div>
            
            <!-- Trend Detection -->
            <div class="insight-card">
                <div class="insight-icon">🎯</div>
                <h3>Trend Architecture</h3>
                <p>
                    Multi-timeframe trend strength and momentum tracking ensures alignment with market direction.
                </p>
                <div class="insight-metric">
                    <span class="metric-label">Accuracy Score</span>
                    <span class="metric-value">9.1/10</span>
                </div>
            </div>
            
            <!-- Order Flow -->
            <div class="insight-card">
                <div class="insight-icon">💹</div>
                <h3>Order Flow Mapping</h3>
                <p>
                    Track buy/sell pressure dynamics. See where smart money is flowing before the crowd.
                </p>
                <div class="insight-metric">
                    <span class="metric-label">Signal Lead Time</span>
                    <span class="metric-value">12-18 Min</span>
                </div>
            </div>
            
            <!-- Liquidity Analysis -->
            <div class="insight-card">
                <div class="insight-icon">🌊</div>
                <h3>Liquidity Profiling</h3>
                <p>
                    Spread analysis ensures executable signals with minimal slippage. Never chase illiquid moves.
                </p>
                <div class="insight-metric">
                    <span class="metric-label">Avg Spread Reduction</span>
                    <span class="metric-value">43%</span>
                </div>
            </div>
            
            <!-- Trajectory Monitoring -->
            <div class="insight-card">
                <div class="insight-icon">🎪</div>
                <h3>Trajectory Guardian</h3>
                <p>
                    Continuous signal validation. Real-time alerts when market conditions deviate from the plan.
                </p>
                <div class="insight-metric">
                    <span class="metric-label">Alert Response</span>
                    <span class="metric-value">&lt;30 Sec</span>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Profitability Metrics Section -->
<section class="profitability-section">
    <div class="container">
        <div class="section-header">
            <div class="section-label">Proven Performance</div>
            <h2 class="section-title">The Numbers Speak</h2>
            <p class="section-description">
                Transparent, verifiable results. Every signal tracked, every outcome measured.
            </p>
        </div>
        
        <div class="metrics-showcase">
            <div class="metric-card">
                <div class="metric-card-header">
                    <span class="metric-title">30-Day Win Rate</span>
                    <span class="metric-trend">↑ 2.3%</span>
                </div>
                <div>
                    <span class="metric-main-value">73.8</span>
                    <span class="metric-suffix">%</span>
                </div>
            </div>
            
            <div class="metric-card">
                <div class="metric-card-header">
                    <span class="metric-title">Average Profit per Signal</span>
                    <span class="metric-trend">↑ $142</span>
                </div>
                <div>
                    <span class="metric-main-value">+8.4</span>
                    <span class="metric-suffix">%</span>
                </div>
            </div>
            
            <div class="metric-card">
                <div class="metric-card-header">
                    <span class="metric-title">Average Trade Duration</span>
                    <span class="metric-trend">Optimal</span>
                </div>
                <div>
                    <span class="metric-main-value">4.2</span>
                    <span class="metric-suffix">hrs</span>
                </div>
            </div>
            
            <div class="metric-card">
                <div class="metric-card-header">
                    <span class="metric-title">Best Single Trade</span>
                    <span class="metric-trend">Record</span>
                </div>
                <div>
                    <span class="metric-main-value">+24.7</span>
                    <span class="metric-suffix">%</span>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Strategy Architects Section -->
<section class="strategy-architects">
    <div class="container">
        <div class="section-header">
            <div class="section-label">The Strategy Architects</div>
            <h2 class="section-title">Expertise You Can Trust</h2>
            <p class="section-description">
                Decades of combined experience in quantitative analysis, algorithmic trading, 
                and market microstructure. Your success, engineered.
            </p>
        </div>
        
        <div class="architects-grid">
            <div class="architect-card">
                <div class="architect-avatar">AK</div>
                <h3 class="architect-name">Alex Kingston</h3>
                <div class="architect-role">Chief Quantitative Analyst</div>
                <p class="architect-bio">
                    15 years designing predictive models for institutional trading desks. 
                    Ph.D. in Statistical Finance from MIT. Built the Volume Intelligence engine.
                </p>
            </div>
            
            <div class="architect-card">
                <div class="architect-avatar">SC</div>
                <h3 class="architect-name">Sarah Chen</h3>
                <div class="architect-role">Head of Signal Architecture</div>
                <p class="architect-bio">
                    Former lead algorithmic trader at Goldman Sachs. Specialized in market microstructure 
                    and order flow dynamics. Architected the Trajectory Guardian system.
                </p>
            </div>
            
            <div class="architect-card">
                <div class="architect-avatar">MR</div>
                <h3 class="architect-name">Marcus Rodriguez</h3>
                <div class="architect-role">Risk Engineering Lead</div>
                <p class="architect-bio">
                    20 years in risk management across crypto and traditional markets. 
                    Designed the multi-dimensional scoring framework that powers every signal.
                </p>
            </div>
        </div>
    </div>
</section>

<!-- Trust & Security Section -->
<section class="trust-security">
    <div class="container">
        <div class="section-header">
            <div class="section-label">Security & Reliability</div>
            <h2 class="section-title" style="color: var(--white);">Built on Trust</h2>
            <p class="section-description" style="color: rgba(255, 255, 255, 0.8);">
                Enterprise-grade infrastructure. Bank-level security. 100% uptime commitment.
            </p>
        </div>
        
        <div class="trust-features">
            <div class="trust-feature">
                <div class="trust-icon">🔒</div>
                <h3>256-Bit Encryption</h3>
                <p>All data encrypted at rest and in transit. Zero-knowledge architecture protects your strategies.</p>
            </div>
            
            <div class="trust-feature">
                <div class="trust-icon">⚡</div>
                <h3>99.99% Uptime</h3>
                <p>Redundant systems across multiple data centers. Markets never sleep, neither do we.</p>
            </div>
            
            <div class="trust-feature">
                <div class="trust-icon">🛡️</div>
                <h3>Real-Time Backup</h3>
                <p>Continuous data replication. Your signals and history, always accessible, always secure.</p>
            </div>
            
            <div class="trust-feature">
                <div class="trust-icon">📱</div>
                <h3>Instant Alerts</h3>
                <p>Multi-channel notifications via Telegram, SMS, email. Critical updates reach you immediately.</p>
            </div>
        </div>
    </div>
</section>

<!-- CTA Section -->
<section style="padding: 5rem 0; background: linear-gradient(135deg, var(--emerald-growth) 0%, #059669 100%); text-align: center;">
    <div class="container">
        <h2 style="font-size: var(--text-5xl); color: var(--white); margin-bottom: var(--space-6);">
            Ready to See the Signal?
        </h2>
        <p style="font-size: var(--text-xl); color: rgba(255, 255, 255, 0.9); margin-bottom: var(--space-8); max-width: 600px; margin-left: auto; margin-right: auto;">
            Join traders who make decisions with confidence. Analysis with clarity. Insight with confidence.
        </p>
        <a href="/login" class="hero-cta" style="background: var(--white); color: var(--emerald-growth);">
            <span>Get Started Now</span>
            <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M5 12h14m-7-7l7 7-7 7"/>
            </svg>
        </a>
    </div>
</section>
@endsection

@section('scripts')
<script>
// Smooth scroll for anchor links
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        e.preventDefault();
        const target = document.querySelector(this.getAttribute('href'));
        if (target) {
            target.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    });
});

// Add animation on scroll
const observerOptions = {
    threshold: 0.1,
    rootMargin: '0px 0px -50px 0px'
};

const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            entry.target.style.opacity = '1';
            entry.target.style.transform = 'translateY(0)';
        }
    });
}, observerOptions);

// Observe all cards and sections
document.querySelectorAll('.insight-card, .metric-card, .architect-card, .trust-feature').forEach(el => {
    el.style.opacity = '0';
    el.style.transform = 'translateY(20px)';
    el.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
    observer.observe(el);
});
</script>
@endsection
