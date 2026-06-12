@extends('layouts.main')

@section('title')
Volume Spike Monitor
@endsection

@section('styles')
<link rel="stylesheet" href="/css/palette.css">
<link rel="stylesheet" href="/css/design-system.css">
<link rel="stylesheet" href="/css/volume-spikes.css">
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/jquery.dataTables.min.css">
<style>
    /* Loading Spinner */
    .dataTables_processing {
        position: absolute !important;
        top: 50% !important;
        left: 50% !important;
        transform: translate(-50%, -50%) !important;
        width: auto !important;
        margin: 0 !important;
        padding: 20px 40px !important;
        background: rgba(26, 41, 66, 0.95) !important;
        border: 2px solid var(--emerald-growth) !important;
        border-radius: 12px !important;
        color: var(--white) !important;
        font-size: 16px !important;
        font-weight: 600 !important;
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.3) !important;
        z-index: 9999 !important;
    }
    
    .dataTables_processing::before {
        content: '' !important;
        display: inline-block !important;
        width: 20px !important;
        height: 20px !important;
        margin-right: 12px !important;
        border: 3px solid rgba(16, 185, 129, 0.3) !important;
        border-top-color: var(--emerald-growth) !important;
        border-radius: 50% !important;
        animation: spin 0.8s linear infinite !important;
        vertical-align: middle !important;
    }
    
    @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
</style>
@endsection

@section('content')
<div class="signals-dashboard">
    
    <!-- Hero Section with Logo and Stats -->
    <div style="padding: var(--space-10) 0;">
        <div class="container">
            <div class="dashboard-hero" style="display: block;">
                <!-- Stats Cards in one row -->
                <div class="dashboard-stats-grid" style="display: grid; grid-template-columns: repeat(7, 1fr); gap: var(--space-4);">
                    <div class="stat-card">
                        <div class="stat-label">
                            <span style="font-size: 16px;">🏆</span>
                            Spikes
                        </div>
                        <div class="stat-value" style="color: var(--color-primary);"><?php echo number_format($stats['lifetime_total_spikes'] ?? 0); ?></div>
                        <div style="font-size: 11px; color: var(--color-text-secondary); margin-top: var(--space-1);">
                            All-time total
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-label">
                            <span style="font-size: 16px;">🔢</span>
                            Pairs
                        </div>
                        <div class="stat-value" style="color: var(--color-primary);">
                            <?php echo number_format($stats['lifetime_unique_pairs'] ?? 0); ?>
                        </div>
                        <div style="font-size: 11px; color: var(--color-text-secondary); margin-top: var(--space-1);">
                            Total distinct pairs
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-label">
                            <span style="font-size: 16px;">📊</span>
                            24h Spikes
                        </div>
                        <div class="stat-value"><?php echo $stats['total_spikes'] ?? 0; ?></div>
                        <div style="font-size: 11px; color: var(--color-text-secondary); margin-top: var(--space-1);">
                            Recent detections
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-label">
                            <span style="font-size: 16px;">📈</span>
                            24h Pairs
                        </div>
                        <div class="stat-value">
                            <?php echo $stats['unique_pairs'] ?? 0; ?>
                        </div>
                        <div style="font-size: 11px; color: var(--color-text-secondary); margin-top: var(--space-1);">
                            Recent distinct pairs
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-label">
                            <span style="font-size: 16px;">🟢</span>
                            Active
                        </div>
                        <div class="stat-value" style="color: var(--emerald-growth);">
                            <?php echo $stats['active_spikes'] ?? 0; ?>
                        </div>
                        <div style="font-size: 11px; color: var(--emerald-growth); margin-top: var(--space-1);">
                            Live tracking
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-label">
                            <span style="font-size: 16px;">⚠️</span>
                            Extreme
                        </div>
                        <div class="stat-value" style="color: #EF4444;">
                            <?php echo $stats['extreme_spikes'] ?? 0; ?>
                        </div>
                        <div style="font-size: 11px; color: #EF4444; margin-top: var(--space-1);">
                            High severity (24h)
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-label">
                            <span style="font-size: 16px;">🎯</span>
                            Avg Spike Ratio
                        </div>
                        <div class="stat-value">
                            <?php echo number_format($stats['avg_spike_ratio'] ?? 0, 1); ?>x
                        </div>
                        <div style="font-size: 11px; color: var(--color-text-secondary); margin-top: var(--space-1);">
                            Volume multiplier (24h)
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Main Table -->
    <div style="padding: 0 0 var(--space-8);">
        <div class="container">
            <!-- Auto Refresh Control -->
            <div style="margin-bottom: 20px; text-align: right;">
                <label class="auto-refresh-toggle">
                    <span>Auto Refresh (30s)</span>
                    <input type="checkbox" id="autoRefreshToggle" checked>
                    <span class="toggle-slider"></span>
                </label>
            </div>
            
            <div class="table-container">                
                <table id="spikesTable" class="display" style="width:100%">
                    <thead>
                        <tr>
                            <th>Pair</th>
                            <th>Exchange</th>
                            <th>Timeframe</th>
                            <th>Spike Ratio</th>
                            <th>Price (USDT)</th>
                            <th>24h Δ</th>
                            <th>Detected</th>
                            <th>Momentum</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Data loaded via AJAX -->
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
<script>
$(document).ready(function() {
    // Get URL parameters for state management
    const urlParams = new URLSearchParams(window.location.search);
    const urlPage = parseInt(urlParams.get('page')) || 0;
    const urlPageLength = parseInt(urlParams.get('pageLength')) || 25;
    const urlSearch = urlParams.get('search') || '';
    const urlSortCol = parseInt(urlParams.get('sortCol')) || 6;
    const urlSortDir = urlParams.get('sortDir') || 'desc';
    
    const table = $('#spikesTable').DataTable({
        processing: true,
        serverSide: true,
        ajax: '/dashboard/data',
        order: [[urlSortCol, urlSortDir]],
        pageLength: urlPageLength,
        lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
        scrollX: false,
        displayStart: urlPage * urlPageLength,
        searchDelay: 500,
        search: { search: urlSearch },
        columns: [
            {
                data: 'pair',
                render: function(data) {
                    return `<span class="pair-link" style="cursor: default; font-weight: 600;">${data}</span>`;
                }
            },
            { data: 'exchange' },
            {
                data: 'candle_size',
                render: function(data) {
                    return `<span class="candle-badge">${data}</span>`;
                }
            },
            {
                data: 'actual_spike_ratio',
                render: function(data) {
                    return `<span class="spike-ratio">${parseFloat(data).toFixed(1)}x</span>`;
                }
            },
            {
                data: 'current_price',
                render: function(data) {
                    return `<span style="font-family: var(--font-heading); font-weight: 600;">${parseFloat(data).toFixed(4)}</span>`;
                }
            },
            {
                data: 'price_change_24h',
                render: function(data) {
                    const val = parseFloat(data || 0);
                    const color = val >= 0 ? 'var(--emerald-growth)' : '#EF4444';
                    const sign = val >= 0 ? '+' : '';
                    return `<span style="color: ${color}; font-weight: 600;">${sign}${val.toFixed(2)}%</span>`;
                }
            },
            {
                data: 'detected_at',
                className: 'time-cell',
                render: function(data) {
                    if (!data) return '-';
                    const utcDate = new Date(data + 'Z');
                    const localDate = new Date(data + 'Z');
                    const utcStr = utcDate.toLocaleString('en-US', { 
                        month: 'short', day: 'numeric', 
                        hour: 'numeric', minute: '2-digit', hour12: true,
                        timeZone: 'UTC'
                    });
                    const localStr = localDate.toLocaleString('en-US', {
                        month: 'short', day: 'numeric',
                        hour: 'numeric', minute: '2-digit', hour12: true
                    });
                    const tzAbbr = new Date().toLocaleTimeString('en-US', { timeZoneName: 'short' }).split(' ').pop();
                    return `<div style="line-height: 1.4; font-size: var(--text-sm);">
                                <div style="color: var(--color-text-primary); font-weight: 600;">${utcStr} UTC</div>
                                <div style="color: var(--color-text-secondary); font-size: 10px; margin-top: 2px;">${localStr} ${tzAbbr}</div>
                            </div>`;
                }
            },
            {
                data: 'initial_momentum',
                render: function(data) {
                    if (!data) return '<span style="font-size: 11px; color: #9CA3AF;">-</span>';
                    const momentum = data.toLowerCase().trim();
                    const isBullish = ['up', 'bullish', 'positive', 'buy', 'long', 'rising'].includes(momentum);
                    const isBearish = ['down', 'bearish', 'negative', 'sell', 'short', 'falling'].includes(momentum);
                    if (isBullish) {
                        return '<span style="font-size: 11px; font-weight: 700; color: var(--emerald-growth);">🟢 Bullish</span>';
                    } else if (isBearish) {
                        return '<span style="font-size: 11px; font-weight: 700; color: #EF4444;">🔴 Bearish</span>';
                    } else {
                        return `<span style="font-size: 11px; font-weight: 600; color: #6B7280;">${data}</span>`;
                    }
                }
            },
            {
                data: 'pair',
                orderable: false,
                render: function(data) {
                    return `<a href="/dashboard/${encodeURIComponent(data)}" class="action-btn">📊 Details</a>`;
                }
            }
        ],
        columnDefs: [
            { width: "140px", targets: 0 },  // Pair
            { width: "100px", targets: 1 },  // Exchange
            { width: "80px", targets: 2 },   // Timeframe
            { width: "90px", targets: 3 },   // Spike Ratio
            { width: "120px", targets: 4 },  // Price
            { width: "90px", targets: 5 },   // 24h Δ
            { width: "180px", targets: 6 },  // Detected
            { width: "100px", targets: 7 },  // Momentum
            { width: "160px", targets: 8 }   // Actions
        ],
        language: {
            search: "Search:",
            lengthMenu: "Show _MENU_",
            info: "Showing _START_ to _END_ of _TOTAL_ spikes",
            infoEmpty: "No spikes to show",
            infoFiltered: "(filtered from _MAX_ total)",
            zeroRecords: "No matching spikes found",
            processing: "Loading spikes..."
        }
    });
    
    // Update URL when table state changes
    function updateURL() {
        const page = table.page();
        const info = table.page.info();
        const pageLength = info.length;
        const search = table.search();
        const order = table.order();
        const sortCol = order.length > 0 ? order[0][0] : 6;
        const sortDir = order.length > 0 ? order[0][1] : 'desc';
        
        const params = new URLSearchParams();
        if (page !== 0) params.set('page', page);
        if (pageLength !== 25) params.set('pageLength', pageLength);
        if (search !== '') params.set('search', search);
        if (sortCol !== 6 || sortDir !== 'desc') {
            params.set('sortCol', sortCol);
            params.set('sortDir', sortDir);
        }
        
        const queryString = params.toString();
        const newURL = queryString ? window.location.pathname + '?' + queryString : window.location.pathname;
        window.history.replaceState(null, '', newURL);
    }
    
    table.on('page.dt', updateURL);
    table.on('length.dt', updateURL);
    table.on('order.dt', updateURL);
    
    let searchTimeout;
    table.on('search.dt', function() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(updateURL, 500);
    });
    
    // Row selection functionality
    $('#spikesTable tbody').on('click', 'tr', function() {
        $(this).toggleClass('selected');
    });
    
    // Auto-refresh functionality with DataTables AJAX reload
    let autoRefreshInterval = null;
    const savedPref = localStorage.getItem('autoRefreshEnabled');
    if (savedPref === 'false') {
        $('#autoRefreshToggle').prop('checked', false);
    }
    
    function startAutoRefresh() {
        if (autoRefreshInterval) clearInterval(autoRefreshInterval);
        autoRefreshInterval = setInterval(() => {
            table.ajax.reload(null, false); // Reload without resetting pagination
        }, 30000);
    }
    
    function stopAutoRefresh() {
        if (autoRefreshInterval) {
            clearInterval(autoRefreshInterval);
            autoRefreshInterval = null;
        }
    }
    
    if ($('#autoRefreshToggle').is(':checked')) startAutoRefresh();
    
    $('#autoRefreshToggle').on('change', function() {
        const isChecked = $(this).is(':checked');
        localStorage.setItem('autoRefreshEnabled', isChecked);
        isChecked ? startAutoRefresh() : stopAutoRefresh();
    });
});
</script>
@endsection
