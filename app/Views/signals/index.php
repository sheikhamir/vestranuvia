@extends('layouts.main')

@section('title')
Volume Anomaly Signals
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
    
    /* Signals table header styling to match Dashboard */
    #signalsTable thead th {
        background: linear-gradient(135deg, var(--navy-deep) 0%, var(--navy-card) 100%) !important;
        color: var(--white) !important;
        font-weight: 700 !important;
        font-size: 11px !important;
        text-transform: uppercase !important;
        letter-spacing: 0.05em !important;
        padding: var(--space-4) var(--space-3) !important;
        border-bottom: 2px solid rgba(74, 159, 255, 0.2) !important;
        text-align: left !important;
    }
    
    #signalsTable tbody td {
        font-size: 14px;
    }
    
    #signalsTable tbody tr {
        cursor: pointer;
    }
    
    #signalsTable tbody tr:hover {
        background-color: rgba(74, 159, 255, 0.1) !important;
    }
    
    #signalsTable tbody tr.selected {
        background-color: rgba(74, 159, 255, 0.25) !important;
        border-left: 3px solid var(--color-primary);
    }
    
    #signalsTable tbody tr.selected:hover {
        background-color: rgba(74, 159, 255, 0.35) !important;
    }
    
    /* Copy button styling */
    .copy-btn {
        background: transparent;
        border: none;
        cursor: pointer;
        font-size: 10px;
        font-weight: 600;
        padding: 2px 6px;
        margin-left: 8px;
        opacity: 0;
        transition: all 0.2s ease;
        vertical-align: middle;
        color: var(--blue-accent);
        text-transform: uppercase;
    }
    
    #signalsTable tbody tr:hover .copy-btn {
        opacity: 0.7;
    }
    
    .copy-btn:hover {
        opacity: 1 !important;
        color: var(--blue-light);
    }
    
    .copy-btn.copied {
        opacity: 1 !important;
        color: var(--emerald-growth);
    }
    
    /* Timeframe Filter Dropdown */
    .timeframe-dropdown {
        position: relative;
        display: inline-block;
        margin-left: 15px;
    }
    
    .timeframe-dropdown-toggle {
        background: rgba(26, 41, 66, 0.95);
        color: var(--white);
        border: 1px solid rgba(74, 159, 255, 0.3);
        border-radius: 4px;
        padding: 6px 12px;
        font-size: 14px;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 0.2s;
    }
    
    .timeframe-dropdown-toggle:hover {
        background: rgba(26, 41, 66, 1);
        border-color: var(--emerald-growth);
    }
    
    .timeframe-dropdown-menu {
        position: absolute;
        top: 100%;
        left: 0;
        margin-top: 5px;
        background: rgba(26, 41, 66, 0.98);
        border: 1px solid rgba(74, 159, 255, 0.3);
        border-radius: 8px;
        padding: 12px;
        min-width: 200px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
        display: none;
        z-index: 1000;
        max-height: 350px;
        overflow-y: auto;
    }
    
    .timeframe-dropdown.active .timeframe-dropdown-menu {
        display: block;
    }
    
    .timeframe-option {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 8px 10px;
        cursor: pointer;
        border-radius: 4px;
        transition: background 0.2s;
    }
    
    .timeframe-option:hover {
        background: rgba(74, 159, 255, 0.1);
    }
    
    .timeframe-option input[type="checkbox"] {
        width: 16px;
        height: 16px;
        cursor: pointer;
    }
    
    .timeframe-option label {
        font-size: 14px;
        font-weight: var(--font-medium);
        color: rgba(255, 255, 255, 0.7);
        cursor: pointer;
        flex: 1;
    }
    
    .timeframe-option input[type="checkbox"]:checked + label {
        color: var(--emerald-growth);
        font-weight: var(--font-semibold);
    }
    
    .timeframe-dropdown-footer {
        margin-top: 10px;
        padding-top: 10px;
        border-top: 1px solid rgba(74, 159, 255, 0.2);
        display: flex;
        gap: 8px;
    }
    
    .timeframe-dropdown-footer button {
        flex: 1;
        padding: 6px 12px;
        font-size: 12px;
        border-radius: 4px;
        cursor: pointer;
        font-weight: 600;
        transition: all 0.2s;
    }
    
    .tf-select-all {
        background: rgba(16, 185, 129, 0.2);
        color: var(--emerald-growth);
        border: 1px solid rgba(16, 185, 129, 0.3);
    }
    
    .tf-select-all:hover {
        background: rgba(16, 185, 129, 0.3);
    }
    
    .tf-clear-all {
        background: rgba(239, 68, 68, 0.2);
        color: #EF4444;
        border: 1px solid rgba(239, 68, 68, 0.3);
    }
    
    .tf-clear-all:hover {
        background: rgba(239, 68, 68, 0.3);
    }
    
    /* Table controls layout */
    .dataTables_length {
        display: inline-flex;
        align-items: center;
    }
    
    .table-controls-wrapper {
        display: flex;
        align-items: center;
        margin-bottom: 15px;
    }

    /* Mobile: Signals page specific */
    @media (max-width: 768px) {
        .dashboard-stats-grid {
            grid-template-columns: repeat(3, 1fr) !important;
            gap: var(--space-3) !important;
        }

        .signals-dashboard > div:first-child {
            padding: var(--space-5) 0 !important;
        }

        .dataTables_processing {
            padding: 12px 20px !important;
            font-size: 13px !important;
        }

        .dataTables_processing::before {
            width: 16px !important;
            height: 16px !important;
            margin-right: 8px !important;
        }
    }

    /* Card-based table on mobile */
    @media (max-width: 640px) {
        .table-container {
            border-radius: 12px;
            padding: 8px;
            overflow: visible;
            background: transparent;
            border: none;
            box-shadow: none;
        }

        #signalsTable thead {
            display: none !important;
        }

        #signalsTable {
            border-spacing: 0 !important;
            border-collapse: separate !important;
            min-width: 0 !important;
            width: 100% !important;
        }

        #signalsTable tbody tr {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 0;
            margin-bottom: 12px;
            background: linear-gradient(145deg, rgba(15, 23, 42, 0.85) 0%, rgba(22, 33, 54, 0.9) 100%);
            border: 1px solid rgba(255, 255, 255, 0.07);
            border-radius: 14px;
            padding: 0;
            overflow: hidden;
            transform: none !important;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
        }

        #signalsTable tbody tr:hover {
            transform: none !important;
            background: linear-gradient(145deg, rgba(15, 23, 42, 0.85) 0%, rgba(22, 33, 54, 0.9) 100%);
        }

        #signalsTable tbody td {
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 10px 14px;
            border: none;
            text-align: left;
            font-size: 0.95rem !important;
            min-width: 0;
            color: var(--white);
        }

        #signalsTable tbody td:before {
            content: attr(data-label);
            font-weight: 500;
            color: rgba(255, 255, 255, 0.35);
            font-size: 0.55rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 3px;
            line-height: 1;
        }

        /* ROW 1: Pair + TF */
        /* Pair */
        #signalsTable tbody td:nth-child(1) {
            grid-column: 1 / 3;
            background: linear-gradient(135deg, rgba(74, 159, 255, 0.08) 0%, rgba(74, 159, 255, 0.02) 100%);
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            padding: 12px 14px;
        }
        #signalsTable tbody td:nth-child(1) .pair-link {
            font-size: 1.1rem !important;
            font-weight: 800;
            color: var(--color-accent, #4A9FFF) !important;
            text-decoration: none;
        }
        #signalsTable tbody td:nth-child(1) .pair-link:active {
            opacity: 0.7;
        }
        #signalsTable tbody td:nth-child(1) .copy-btn { display: none; }

        /* Exchange - hidden */
        #signalsTable tbody td:nth-child(2) { display: none !important; }

        /* TF */
        #signalsTable tbody td:nth-child(3) {
            grid-column: 3;
            background: linear-gradient(135deg, rgba(74, 159, 255, 0.08) 0%, rgba(74, 159, 255, 0.02) 100%);
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            padding: 12px 14px;
            align-items: flex-end;
            font-size: 0.9rem !important;
        }

        /* ROW 2: Entry + TP + SL */
        /* Direction — reordered to row 3 */
        #signalsTable tbody td:nth-child(4) {
            grid-column: 1;
            order: 10;
            background: rgba(0, 0, 0, 0.15);
            border-top: 1px solid rgba(255, 255, 255, 0.04);
            font-size: 1rem !important;
            font-weight: 700;
        }

        /* Entry */
        #signalsTable tbody td:nth-child(5) {
            grid-column: 1;
            order: 3;
            border-bottom: 1px solid rgba(255, 255, 255, 0.03);
            font-weight: 600;
            font-size: 0.9rem !important;
        }
        #signalsTable tbody td:nth-child(5) .copy-btn { display: none; }
        #signalsTable tbody td:nth-child(5) .copy-icon-btn { display: inline-flex; }

        /* TP */
        #signalsTable tbody td:nth-child(6) {
            grid-column: 2;
            order: 4;
            border-bottom: 1px solid rgba(255, 255, 255, 0.03);
            font-size: 0.9rem !important;
        }
        #signalsTable tbody td:nth-child(6) .copy-btn { display: none; }
        #signalsTable tbody td:nth-child(6) .copy-icon-btn { display: inline-flex; }

        /* ROW 3: Direction + Confidence + Detected */
        /* SL — reordered to end of row 2 */
        #signalsTable tbody td:nth-child(7) {
            grid-column: 3;
            order: 5;
            border-bottom: 1px solid rgba(255, 255, 255, 0.03);
            font-size: 0.9rem !important;
        }
        #signalsTable tbody td:nth-child(7) .copy-btn { display: none; }
        #signalsTable tbody td:nth-child(7) .copy-icon-btn { display: inline-flex; }

        /* Confidence — reordered to row 3 */
        #signalsTable tbody td:nth-child(8) {
            grid-column: 2;
            order: 11;
            background: rgba(0, 0, 0, 0.15);
            border-top: 1px solid rgba(255, 255, 255, 0.04);
        }

        /* Detected — reordered to row 3 */
        #signalsTable tbody td:nth-child(9) {
            grid-column: 3;
            order: 12;
            background: rgba(0, 0, 0, 0.15);
            border-top: 1px solid rgba(255, 255, 255, 0.04);
            font-size: 0.75rem !important;
        }
        #signalsTable tbody td:nth-child(9) .signal-time-utc {
            font-size: 0.72rem;
            font-weight: 600;
            color: var(--color-text-primary);
        }
        #signalsTable tbody td:nth-child(9) .signal-time-local {
            font-size: 0.62rem;
            color: var(--color-text-secondary);
            margin-top: 1px;
        }

        /* Actions - hidden on mobile (card is clickable) */
        #signalsTable tbody td:nth-child(10) { display: none !important; }

        .confidence-badge {
            font-size: 0.85rem !important;
            padding: 4px 10px !important;
            font-weight: 700;
        }

        /* DataTables controls */
        .dataTables_wrapper .dataTables_length,
        .dataTables_wrapper .dataTables_filter {
            float: none !important;
            text-align: left !important;
            margin-bottom: var(--space-3);
        }

        .dataTables_wrapper .dataTables_filter input {
            width: 100% !important;
            margin-left: 0 !important;
            margin-top: var(--space-2);
        }

        .dataTables_wrapper .dataTables_paginate {
            text-align: center !important;
            margin-top: var(--space-3) !important;
        }

        .dataTables_wrapper .dataTables_paginate .paginate_button {
            padding: 6px 10px !important;
            margin: 2px !important;
            font-size: 0.75rem;
        }

        .dataTables_wrapper .dataTables_info {
            text-align: center !important;
            float: none !important;
            font-size: 11px !important;
        }
    }

    @media (max-width: 480px) {
        .dashboard-stats-grid {
            grid-template-columns: repeat(2, 1fr) !important;
        }
    }
</style>
@endsection

@section('content')
<div class="signals-dashboard">
    
    <!-- Hero Section with Stats -->
    <div style="padding: var(--space-10) 0;">
        <div class="container">
            <div class="dashboard-hero" style="display: block;">
                <!-- Stats Cards in one row -->
                <div class="dashboard-stats-grid" style="display: grid; grid-template-columns: repeat(6, 1fr); gap: var(--space-4);">
                    <div class="stat-card">
                        <div class="stat-label">
                            <span style="font-size: 16px;">📈</span>
                            Total Signals
                        </div>
                        <div class="stat-value" style="color: var(--color-primary);"><?php echo number_format($stats['total_signals'] ?? 0); ?></div>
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
                            <?php echo number_format($stats['unique_pairs'] ?? 0); ?>
                        </div>
                        <div style="font-size: 11px; color: var(--color-text-secondary); margin-top: var(--space-1);">
                            Total distinct pairs
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-label">
                            <span style="font-size: 16px;">📊</span>
                            24h Signals
                        </div>
                        <div class="stat-value"><?php echo $stats['signals_24h'] ?? 0; ?></div>
                        <div style="font-size: 11px; color: var(--color-text-secondary); margin-top: var(--space-1);">
                            Recent detections
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-label">
                            <span style="font-size: 16px;">🟢</span>
                            Long
                        </div>
                        <div class="stat-value" style="color: var(--emerald-growth);">
                            <?php echo $stats['long_signals'] ?? 0; ?>
                        </div>
                        <div style="font-size: 11px; color: var(--emerald-growth); margin-top: var(--space-1);">
                            Buy signals
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-label">
                            <span style="font-size: 16px;">🔴</span>
                            Short
                        </div>
                        <div class="stat-value" style="color: #EF4444;">
                            <?php echo $stats['short_signals'] ?? 0; ?>
                        </div>
                        <div style="font-size: 11px; color: #EF4444; margin-top: var(--space-1);">
                            Sell signals
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-label">
                            <span style="font-size: 16px;">🎯</span>
                            Avg Confidence
                        </div>
                        <div class="stat-value">
                            <?php echo number_format($stats['avg_confidence'] ?? 0, 1); ?>%
                        </div>
                        <div style="font-size: 11px; color: var(--color-text-secondary); margin-top: var(--space-1);">
                            Signal accuracy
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
            <div class="table-controls-bar">
                <!-- Timeframe Filter Dropdown -->
                <div class="timeframe-dropdown" id="timeframeDropdown">
                    <button class="timeframe-dropdown-toggle" id="timeframeToggle">
                        <i class="fa-solid fa-clock"></i>
                        <span id="selectedTimeframesText">All Timeframes</span>
                        <i class="fa-solid fa-chevron-down" style="font-size: 10px;"></i>
                    </button>
                    <div class="timeframe-dropdown-menu">
                        <div class="timeframe-option">
                            <input type="checkbox" id="tf_1m" value="1m" checked>
                            <label for="tf_1m">1 Minute</label>
                        </div>
                        <div class="timeframe-option">
                            <input type="checkbox" id="tf_3m" value="3m" checked>
                            <label for="tf_3m">3 Minutes</label>
                        </div>
                        <div class="timeframe-option">
                            <input type="checkbox" id="tf_5m" value="5m" checked>
                            <label for="tf_5m">5 Minutes</label>
                        </div>
                        <div class="timeframe-option">
                            <input type="checkbox" id="tf_15m" value="15m" checked>
                            <label for="tf_15m">15 Minutes</label>
                        </div>
                        <div class="timeframe-option">
                            <input type="checkbox" id="tf_30m" value="30m" checked>
                            <label for="tf_30m">30 Minutes</label>
                        </div>
                        <div class="timeframe-option">
                            <input type="checkbox" id="tf_1h" value="1h" checked>
                            <label for="tf_1h">1 Hour</label>
                        </div>
                        <div class="timeframe-option">
                            <input type="checkbox" id="tf_2h" value="2h" checked>
                            <label for="tf_2h">2 Hours</label>
                        </div>
                        <div class="timeframe-option">
                            <input type="checkbox" id="tf_4h" value="4h" checked>
                            <label for="tf_4h">4 Hours</label>
                        </div>
                        <div class="timeframe-option">
                            <input type="checkbox" id="tf_6h" value="6h" checked>
                            <label for="tf_6h">6 Hours</label>
                        </div>
                        <div class="timeframe-option">
                            <input type="checkbox" id="tf_12h" value="12h" checked>
                            <label for="tf_12h">12 Hours</label>
                        </div>
                        <div class="timeframe-option">
                            <input type="checkbox" id="tf_1d" value="1d" checked>
                            <label for="tf_1d">1 Day</label>
                        </div>
                        <div class="timeframe-dropdown-footer">
                            <button class="tf-select-all" id="tfSelectAll">Select All</button>
                            <button class="tf-clear-all" id="tfClearAll">Clear All</button>
                        </div>
                    </div>
                </div>
                
                <label class="auto-refresh-toggle">
                    <span>Auto Refresh (30s)</span>
                    <input type="checkbox" id="autoRefreshToggle" checked>
                    <span class="toggle-slider"></span>
                </label>
            </div>
            
            <div class="table-container">
                <table id="signalsTable" class="display" style="width:100%">
                    <thead>
                        <tr>
                            <th>Pair</th>
                            <th>Exchange</th>
                            <th title="Timeframe">TF</th>
                            <th>Direction</th>
                            <th>Entry (USDT)</th>
                            <th title="Take Profit">TP (USDT)</th>
                            <th title="Stop Loss">SL (USDT)</th>
                            <th>Confidence</th>
                            <th>Detected</th>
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
// Copy price to clipboard
function copyPrice(price, button) {
    navigator.clipboard.writeText(price).then(function() {
        // Visual feedback
        const originalText = button.innerHTML;
        button.innerHTML = 'COPIED';
        button.classList.add('copied');
        
        setTimeout(function() {
            button.innerHTML = originalText;
            button.classList.remove('copied');
        }, 1500);
    }).catch(function(err) {
        console.error('Failed to copy:', err);
        alert('Failed to copy price');
    });
}

$(document).ready(function() {
    // Get URL parameters for state management
    const urlParams = new URLSearchParams(window.location.search);
    const urlPage = parseInt(urlParams.get('page')) || 0;
    const urlPageLength = parseInt(urlParams.get('pageLength')) || 25;
    const urlSearch = urlParams.get('search') || '';
    const urlSortCol = parseInt(urlParams.get('sortCol')) || 8;
    const urlSortDir = urlParams.get('sortDir') || 'desc';
    const urlTimeframes = urlParams.get('timeframes') ? urlParams.get('timeframes').split(',') : null;
    
    // Initialize timeframe checkboxes from URL
    if (urlTimeframes) {
        $('input[type="checkbox"][id^="tf_"]').prop('checked', false);
        urlTimeframes.forEach(tf => {
            $('#tf_' + tf.replace(/[^a-zA-Z0-9]/g, '')).prop('checked', true);
        });
    }
    
    // Get selected timeframes
    function getSelectedTimeframes() {
        const selected = [];
        $('input[type="checkbox"][id^="tf_"]:checked').each(function() {
            selected.push($(this).val());
        });
        return selected;
    }
    
    // Initialize DataTable with server-side processing
    var table = $('#signalsTable').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: '/signals/data',
            data: function(d) {
                d.timeframes = getSelectedTimeframes().join(',');
            }
        },
        order: [[urlSortCol, urlSortDir]],
        pageLength: urlPageLength,
        lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
        responsive: true,
        displayStart: urlPage * urlPageLength,
        searchDelay: 500,
        search: { search: urlSearch },
        columns: [
            {
                data: 'pair',
                render: function(data, type, row) {
                    return `<a href="/signals/${row.id}" class="pair-link" style="font-weight: 600; text-decoration: none; color: inherit;">${data}</a>
                            <button class="copy-btn" onclick="copyPrice('${data}', this)" title="Copy pair">COPY</button>`;
                }
            },
            { data: 'exchange' },
            {
                data: 'timeframe',
                render: function(data) {
                    return '<i class="fa-regular fa-clock" style="opacity:0.5;margin-right:4px;"></i>' + data;
                }
            },
            {
                data: 'signal',
                render: function(data) {
                    const isLong = data.toUpperCase() === 'LONG';
                    const arrow = isLong ? '↗' : '↘';
                    const color = isLong ? 'var(--emerald-growth)' : '#EF4444';
                    return `<span style="color: ${color}; font-weight: 600;">${arrow} ${data}</span>`;
                }
            },
            {
                data: 'entry_price',
                className: 'price-cell',
                render: function(data) {
                    const price = parseFloat(data).toFixed(8).replace(/\.?0+$/, '');
                    return `<span>${price}</span>
                            <button class="copy-btn" onclick="copyPrice('${price}', this)" title="Copy price">COPY</button>
                            <button class="copy-icon-btn" onclick="copyPrice('${price}', this)" title="Copy price"><i class="fa-regular fa-copy"></i></button>`;
                }
            },
            {
                data: 'take_profit',
                className: 'price-cell',
                render: function(data) {
                    const price = parseFloat(data).toFixed(8).replace(/\.?0+$/, '');
                    return `<span style="color: var(--emerald-growth);">${price}</span>
                            <button class="copy-btn" onclick="copyPrice('${price}', this)" title="Copy price">COPY</button>
                            <button class="copy-icon-btn" onclick="copyPrice('${price}', this)" title="Copy price"><i class="fa-regular fa-copy"></i></button>`;
                }
            },
            {
                data: 'stop_loss',
                className: 'price-cell',
                render: function(data) {
                    const price = parseFloat(data).toFixed(8).replace(/\.?0+$/, '');
                    return `<span style="color: #EF4444;">${price}</span>
                            <button class="copy-btn" onclick="copyPrice('${price}', this)" title="Copy price">COPY</button>
                            <button class="copy-icon-btn" onclick="copyPrice('${price}', this)" title="Copy price"><i class="fa-regular fa-copy"></i></button>`;
                }
            },
            {
                data: 'confidence',
                render: function(data) {
                    const conf = parseFloat(data);
                    const badgeClass = conf >= 80 ? 'high' : (conf >= 60 ? 'medium' : 'low');
                    return `<span class="confidence-badge ${badgeClass}">${conf.toFixed(1)}%</span>`;
                }
            },
            {
                data: 'detected_at',
                className: 'time-cell',
                render: function(data) {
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
                                <div class="signal-time-utc" style="color: var(--color-text-primary); font-weight: 600;">${utcStr} UTC</div>
                                <div class="signal-time-local" style="color: var(--color-text-secondary); font-size: 10px; margin-top: 2px;">${localStr} ${tzAbbr}</div>
                            </div>`;
                }
            },
            {
                data: 'id',
                orderable: false,
                render: function(data) {
                    return `<a href="/signals/${data}" class="action-btn">📊 Details</a>`;
                }
            }
        ],
        language: {
            search: "Search:",
            lengthMenu: "Show _MENU_",
            info: "Showing _START_ to _END_ of _TOTAL_ signals",
            infoEmpty: "No signals available",
            infoFiltered: "(filtered from _MAX_ total signals)",
            zeroRecords: "No matching signals found",
            processing: "Loading signals..."
        },
        createdRow: function(row, data, dataIndex) {
            var labels = ['Pair','Exchange','TF','Direction','Entry','TP','SL','Confidence','Detected','Actions'];
            $(row).find('td').each(function(i) {
                $(this).attr('data-label', labels[i]);
            });
        }
    });
    
    // Update URL when table state changes
    function updateURL() {
        const page = table.page();
        const info = table.page.info();
        const pageLength = info.length;
        const search = table.search();
        const order = table.order();
        const sortCol = order.length > 0 ? order[0][0] : 8;
        const sortDir = order.length > 0 ? order[0][1] : 'desc';
        const timeframes = getSelectedTimeframes();
        
        const params = new URLSearchParams();
        if (page !== 0) params.set('page', page);
        if (pageLength !== 25) params.set('pageLength', pageLength);
        if (search !== '') params.set('search', search);
        if (sortCol !== 8 || sortDir !== 'desc') {
            params.set('sortCol', sortCol);
            params.set('sortDir', sortDir);
        }
        if (timeframes.length > 0) params.set('timeframes', timeframes.join(','));
        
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
    
    // Timeframe filter change handler
    function updateSelectedText() {
        const selected = getSelectedTimeframes();
        const totalTimeframes = $('input[type="checkbox"][id^="tf_"]').length;
        
        if (selected.length === 0) {
            $('#selectedTimeframesText').text('No timeframes');
        } else if (selected.length === totalTimeframes) {
            $('#selectedTimeframesText').text('All Timeframes');
        } else if (selected.length === 1) {
            $('#selectedTimeframesText').text(selected[0].toUpperCase());
        } else {
            $('#selectedTimeframesText').text(`${selected.length} Selected`);
        }
    }
    
    $('input[type="checkbox"][id^="tf_"]').on('change', function() {
        updateSelectedText();
        updateURL();
        table.ajax.reload();
    });
    
    // Dropdown toggle
    $('#timeframeToggle').on('click', function(e) {
        e.stopPropagation();
        $('#timeframeDropdown').toggleClass('active');
    });
    
    // Close dropdown when clicking outside
    $(document).on('click', function(e) {
        if (!$(e.target).closest('#timeframeDropdown').length) {
            $('#timeframeDropdown').removeClass('active');
        }
    });
    
    // Prevent dropdown from closing when clicking inside
    $('.timeframe-dropdown-menu').on('click', function(e) {
        e.stopPropagation();
    });
    
    // Select All button
    $('#tfSelectAll').on('click', function() {
        $('input[type="checkbox"][id^="tf_"]').prop('checked', true);
        updateSelectedText();
        updateURL();
        table.ajax.reload();
    });
    
    // Clear All button
    $('#tfClearAll').on('click', function() {
        $('input[type="checkbox"][id^="tf_"]').prop('checked', false);
        updateSelectedText();
        updateURL();
        table.ajax.reload();
    });
    
    // Initialize selected text
    updateSelectedText();
    
    // Row selection functionality
    $('#signalsTable tbody').on('click', 'tr', function() {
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
