@extends('layouts.main')

@section('title')
Performance Analytics
@endsection

@section('styles')
<link rel="stylesheet" href="/css/palette.css">
<link rel="stylesheet" href="/css/design-system.css">
<link rel="stylesheet" href="/css/signals.css">
<style>
/* Performance Page Specific Styles */
.performance-hero {
    background: linear-gradient(135deg, #0A1628 0%, #0F1A2C 50%, #1a2942 100%);
    padding: var(--space-12) 0 var(--space-16);
    color: var(--white);
    border-bottom: 1px solid rgba(16, 185, 129, 0.15);
}

.performance-hero h1 {
    font-size: 3rem;
    font-weight: 700;
    letter-spacing: -0.03em;
    margin-bottom: var(--space-3);
}

.performance-hero p {
    font-size: var(--text-lg);
    color: rgba(255, 255, 255, 0.65);
    font-weight: 500;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: var(--space-8);
    margin-top: calc(var(--space-12) * -1);
    position: relative;
    z-index: 10;
    padding: 0 var(--space-2);
}

.stat-card {
    background: linear-gradient(135deg, #FFFFFF 0%, #FEFEFE 100%);
    border-radius: var(--radius-xl);
    padding: var(--space-8);
    box-shadow: 0 10px 40px rgba(15, 26, 44, 0.08), 0 2px 8px rgba(15, 26, 44, 0.04);
    border: 1px solid rgba(15, 26, 44, 0.06);
    transition: all var(--transition-base);
}

.stat-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 20px 50px rgba(15, 26, 44, 0.12), 0 4px 12px rgba(15, 26, 44, 0.06);
}

.stat-card.highlight {
    border-left: 4px solid var(--emerald-growth);
    background: linear-gradient(135deg, rgba(16, 185, 129, 0.03) 0%, #FFFFFF 100%);
}

.stat-label {
    font-size: 11px;
    color: #6B7280;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    font-weight: 600;
    margin-bottom: var(--space-4);
}

.stat-value {
    font-size: 2.5rem;
    font-family: var(--font-heading);
    font-weight: 700;
    color: var(--navy-deep);
    line-height: 1;
    letter-spacing: -0.03em;
    margin-bottom: var(--space-2);
}

.stat-value.success {
    color: var(--emerald-growth);
}

.stat-value.danger {
    color: #EF4444;
}

.stat-subtext {
    font-size: var(--text-xs);
    color: #9CA3AF;
    font-weight: 500;
}

.chart-section {
    background: var(--white);
    border-radius: var(--radius-xl);
    padding: var(--space-10);
    box-shadow: 0 4px 20px rgba(15, 26, 44, 0.06);
    border: 1px solid rgba(15, 26, 44, 0.05);
    margin-bottom: var(--space-8);
}

.chart-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: var(--space-8);
}

.chart-title {
    font-size: var(--text-2xl);
    font-weight: 700;
    color: var(--navy-deep);
    letter-spacing: -0.02em;
}

.chart-period {
    font-size: var(--text-sm);
    color: #6B7280;
    font-weight: 500;
}

.win-rate-chart {
    display: flex;
    align-items: flex-end;
    gap: var(--space-3);
    height: 300px;
    padding: var(--space-4) 0;
    border-bottom: 2px solid rgba(15, 26, 44, 0.08);
}

.chart-bar {
    flex: 1;
    background: linear-gradient(180deg, var(--emerald-growth) 0%, #059669 100%);
    border-radius: var(--radius-md) var(--radius-md) 0 0;
    position: relative;
    transition: all var(--transition-base);
    cursor: pointer;
    min-height: 20px;
}

.chart-bar:hover {
    opacity: 0.8;
    transform: translateY(-4px);
}

.chart-bar.low {
    background: linear-gradient(180deg, #F59E0B 0%, #D97706 100%);
}

.chart-bar.negative {
    background: linear-gradient(180deg, #EF4444 0%, #DC2626 100%);
}

.chart-bar-label {
    position: absolute;
    bottom: -28px;
    left: 50%;
    transform: translateX(-50%);
    font-size: 10px;
    color: #9CA3AF;
    font-weight: 600;
    white-space: nowrap;
}

.chart-bar-value {
    position: absolute;
    top: -24px;
    left: 50%;
    transform: translateX(-50%);
    font-size: 11px;
    font-weight: 700;
    color: var(--navy-deep);
    white-space: nowrap;
}

.metrics-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: var(--space-6);
}

.metric-box {
    padding: var(--space-6);
    background: linear-gradient(135deg, #FAFBFC 0%, #FFFFFF 100%);
    border-radius: var(--radius-lg);
    border: 1px solid rgba(15, 26, 44, 0.06);
}

.metric-box-label {
    font-size: 11px;
    color: #6B7280;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    margin-bottom: var(--space-3);
    font-weight: 600;
}

.metric-box-value {
    font-size: 1.75rem;
    font-family: var(--font-heading);
    font-weight: 700;
    color: var(--navy-deep);
    letter-spacing: -0.02em;
}
</style>
@endsection

@section('content')
<div class="signals-dashboard">
    <!-- Hero Section -->
    <div class="performance-hero">
        <div class="container">
            <a href="/signals" class="back-link">
                ← Back to Signals Dashboard
            </a>
            <h1>Performance Analytics</h1>
            <p>Comprehensive analysis of trading signal performance and win rates</p>
        </div>
    </div>
    
    <!-- Performance Stats Cards -->
    <div style="padding: var(--space-12) 0 var(--space-4);">
        <div class="container">
            <div class="stats-grid">
                <div class="stat-card highlight">
                    <div class="stat-label">Overall Win Rate</div>
                    <div class="stat-value success">
                        <?php echo number_format($overallStats['win_rate'] ?? 0, 1); ?>%
                    </div>
                    <div class="stat-subtext">
                        <?php echo $overallStats['targets_hit'] ?? 0; ?> of <?php echo $overallStats['total_signals'] ?? 0; ?> signals reached target
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-label">Average PnL</div>
                    <div class="stat-value <?php echo ($overallStats['avg_pnl'] ?? 0) >= 0 ? 'success' : 'danger'; ?>">
                        <?php echo ($overallStats['avg_pnl'] ?? 0) >= 0 ? '+' : ''; ?><?php echo number_format($overallStats['avg_pnl'] ?? 0, 2); ?>%
                    </div>
                    <div class="stat-subtext">
                        Per signal average return
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-label">Total Signals</div>
                    <div class="stat-value">
                        <?php echo $overallStats['total_signals'] ?? 0; ?>
                    </div>
                    <div class="stat-subtext">
                        <?php echo $overallStats['active_signals'] ?? 0; ?> currently active
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-label">Best Performer</div>
                    <div class="stat-value success">
                        +<?php echo number_format($overallStats['best_signal_pnl'] ?? 0, 2); ?>%
                    </div>
                    <div class="stat-subtext">
                        Highest single signal return
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Main Content -->
    <div style="padding: var(--space-8) 0 var(--space-12);">
        <div class="container">
            <!-- Daily Win Rates Chart -->
            <div class="chart-section">
                <div class="chart-header">
                    <h2 class="chart-title">Daily Win Rate Trend</h2>
                    <span class="chart-period">Last 30 Days</span>
                </div>
                
                <?php if (!empty($dailyWinRates) && count($dailyWinRates) > 0): ?>
                    <div class="win-rate-chart">
                        <?php foreach ($dailyWinRates as $day): ?>
                            <?php 
                            $winRate = $day['win_rate'] ?? 0;
                            $height = ($winRate / 100) * 100; // Scale to percentage of container
                            $class = '';
                            if ($winRate < 50) {
                                $class = 'negative';
                            } elseif ($winRate < 70) {
                                $class = 'low';
                            }
                            ?>
                            <div class="chart-bar <?php echo $class; ?>" style="height: <?php echo max($height, 5); ?>%;">
                                <span class="chart-bar-value"><?php echo number_format($winRate, 0); ?>%</span>
                                <span class="chart-bar-label">
                                    <?php echo date('M j', strtotime($day['date'])); ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div style="margin-top: var(--space-8); padding: var(--space-5); background: linear-gradient(135deg, rgba(16, 185, 129, 0.05) 0%, rgba(16, 185, 129, 0.02) 100%); border-radius: var(--radius-lg); border-left: 3px solid var(--emerald-growth);">
                        <div style="display: flex; gap: var(--space-8); flex-wrap: wrap;">
                            <div>
                                <span style="font-size: 11px; color: #6B7280; text-transform: uppercase; letter-spacing: 0.08em; font-weight: 600;">Avg Daily Signals:</span>
                                <span style="font-size: var(--text-lg); font-weight: 700; color: var(--navy-deep); margin-left: var(--space-2);">
                                    <?php echo number_format(array_sum(array_column($dailyWinRates, 'total_trades')) / count($dailyWinRates), 1); ?>
                                </span>
                            </div>
                            <div>
                                <span style="font-size: 11px; color: #6B7280; text-transform: uppercase; letter-spacing: 0.08em; font-weight: 600;">Best Day:</span>
                                <span style="font-size: var(--text-lg); font-weight: 700; color: var(--emerald-growth); margin-left: var(--space-2);">
                                    <?php 
                                    $bestDay = array_reduce($dailyWinRates, function($carry, $item) {
                                        return (!$carry || $item['win_rate'] > $carry['win_rate']) ? $item : $carry;
                                    });
                                    echo number_format($bestDay['win_rate'] ?? 0, 0); ?>%
                                </span>
                            </div>
                            <div>
                                <span style="font-size: 11px; color: #6B7280; text-transform: uppercase; letter-spacing: 0.08em; font-weight: 600;">Consistency:</span>
                                <span style="font-size: var(--text-lg); font-weight: 700; color: var(--navy-deep); margin-left: var(--space-2);">
                                    <?php 
                                    $consistentDays = count(array_filter($dailyWinRates, function($day) {
                                        return $day['win_rate'] >= 70;
                                    }));
                                    echo number_format(($consistentDays / count($dailyWinRates)) * 100, 0);
                                    ?>%
                                </span>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <div style="text-align: center; padding: var(--space-16) var(--space-4); color: #6B7280;">
                        <div style="font-size: 3rem; margin-bottom: var(--space-4);">📊</div>
                        <div style="font-size: var(--text-lg); font-weight: 600; margin-bottom: var(--space-2);">No Performance Data Yet</div>
                        <div style="font-size: var(--text-sm);">Win rate data will appear as signals are closed</div>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Performance Breakdown -->
            <div class="chart-section">
                <div class="chart-header">
                    <h2 class="chart-title">Performance Breakdown</h2>
                    <span class="chart-period">30-Day Period</span>
                </div>
                
                <div class="metrics-grid">
                    <div class="metric-box">
                        <div class="metric-box-label">Total Trades</div>
                        <div class="metric-box-value">
                            <?php echo $performanceSummary['total_trades'] ?? 0; ?>
                        </div>
                    </div>
                    
                    <div class="metric-box">
                        <div class="metric-box-label">Winning Trades</div>
                        <div class="metric-box-value" style="color: var(--emerald-growth);">
                            <?php echo $performanceSummary['winning_trades'] ?? 0; ?>
                        </div>
                    </div>
                    
                    <div class="metric-box">
                        <div class="metric-box-label">Losing Trades</div>
                        <div class="metric-box-value" style="color: #EF4444;">
                            <?php echo $performanceSummary['losing_trades'] ?? 0; ?>
                        </div>
                    </div>
                    
                    <div class="metric-box">
                        <div class="metric-box-label">Total PnL</div>
                        <div class="metric-box-value" style="color: <?php echo ($performanceSummary['total_pnl'] ?? 0) >= 0 ? 'var(--emerald-growth)' : '#EF4444'; ?>;">
                            <?php echo ($performanceSummary['total_pnl'] ?? 0) >= 0 ? '+' : ''; ?><?php echo number_format($performanceSummary['total_pnl'] ?? 0, 2); ?>%
                        </div>
                    </div>
                    
                    <div class="metric-box">
                        <div class="metric-box-label">Avg Win Size</div>
                        <div class="metric-box-value" style="color: var(--emerald-growth);">
                            +<?php echo number_format($performanceSummary['avg_win'] ?? 0, 2); ?>%
                        </div>
                    </div>
                    
                    <div class="metric-box">
                        <div class="metric-box-label">Avg Loss Size</div>
                        <div class="metric-box-value" style="color: #EF4444;">
                            <?php echo number_format($performanceSummary['avg_loss'] ?? 0, 2); ?>%
                        </div>
                    </div>
                    
                    <div class="metric-box">
                        <div class="metric-box-label">Win/Loss Ratio</div>
                        <div class="metric-box-value">
                            <?php echo number_format($performanceSummary['win_loss_ratio'] ?? 0, 2); ?>:1
                        </div>
                    </div>
                    
                    <div class="metric-box">
                        <div class="metric-box-label">Profit Factor</div>
                        <div class="metric-box-value">
                            <?php echo number_format($performanceSummary['profit_factor'] ?? 0, 2); ?>x
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
