@extends('layouts/main')

@section('title')
Trade Override
@endsection

@section('styles')
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/jquery.dataTables.min.css">
<style>
    .override-dashboard {
        min-height: 100vh;
        padding: var(--space-6) 0;
        background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
    }

    .container {
        max-width: 1400px;
        margin: 0 auto;
        padding: 0 var(--space-4);
    }

    .dashboard-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: var(--space-6);
        flex-wrap: wrap;
        gap: var(--space-4);
    }

    .header-title h1 {
        font-size: clamp(1.75rem, 4vw, 2.5rem);
        font-weight: 800;
        color: var(--white);
        margin: 0 0 var(--space-2) 0;
        display: flex;
        align-items: center;
        gap: var(--space-3);
    }

    .header-title p {
        color: var(--color-text-secondary);
        font-size: var(--text-sm);
    }

    .controls-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: var(--space-3);
        margin-bottom: var(--space-4);
    }

    .bulk-actions {
        display: flex;
        gap: var(--space-3);
        flex-wrap: wrap;
    }

    .btn-bulk {
        padding: 8px 16px;
        border: none;
        border-radius: 8px;
        font-size: 0.85rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s;
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .btn-bulk-highest {
        background: rgba(234, 179, 8, 0.15);
        color: #eab308;
        border: 1px solid rgba(234, 179, 8, 0.3);
    }
    .btn-bulk-highest:hover { background: rgba(234, 179, 8, 0.25); }

    .btn-bulk-lowest {
        background: rgba(239, 68, 68, 0.15);
        color: #ef4444;
        border: 1px solid rgba(239, 68, 68, 0.3);
    }
    .btn-bulk-lowest:hover { background: rgba(239, 68, 68, 0.25); }

    .btn-bulk-drawdown {
        background: rgba(168, 85, 247, 0.15);
        color: #a855f7;
        border: 1px solid rgba(168, 85, 247, 0.3);
    }
    .btn-bulk-drawdown:hover { background: rgba(168, 85, 247, 0.25); }

    /* Auto-refresh toggle */
    .auto-refresh-toggle {
        display: flex;
        align-items: center;
        gap: 10px;
        cursor: pointer;
        font-size: 0.85rem;
        color: var(--color-text-secondary);
        user-select: none;
    }
    .auto-refresh-toggle input { display: none; }
    .toggle-slider {
        position: relative;
        width: 44px;
        height: 24px;
        background: rgba(100, 116, 139, 0.4);
        border-radius: 12px;
        transition: background 0.3s;
    }
    .toggle-slider::after {
        content: '';
        position: absolute;
        top: 3px;
        left: 3px;
        width: 18px;
        height: 18px;
        background: #fff;
        border-radius: 50%;
        transition: transform 0.3s;
    }
    .auto-refresh-toggle input:checked + .toggle-slider {
        background: rgba(34, 197, 94, 0.6);
    }
    .auto-refresh-toggle input:checked + .toggle-slider::after {
        transform: translateX(20px);
    }

    /* DataTables customization */
    .dataTables_processing {
        position: absolute !important;
        top: 50% !important;
        left: 50% !important;
        transform: translate(-50%, -50%) !important;
        width: auto !important;
        margin: 0 !important;
        padding: 20px 40px !important;
        background: rgba(26, 41, 66, 0.95) !important;
        border: 2px solid var(--emerald-growth, #22c55e) !important;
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
        border: 3px solid rgba(34, 197, 94, 0.3) !important;
        border-top-color: #22c55e !important;
        border-radius: 50% !important;
        animation: spin 0.8s linear infinite !important;
        vertical-align: middle !important;
    }

    @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }

    .table-container {
        background: rgba(30, 41, 59, 0.95);
        border: 1px solid rgba(99, 102, 241, 0.15);
        border-radius: 16px;
        padding: 20px;
        backdrop-filter: blur(20px);
    }

    /* Value classes */
    .val-positive { color: #22c55e; font-weight: 600; }
    .val-negative { color: #ef4444; font-weight: 600; }
    .val-neutral  { color: var(--color-text-secondary); }

    .pair-cell { display: flex; flex-direction: column; gap: 2px; }
    .pair-symbol { font-weight: 700; font-size: 0.9rem; }
    .pair-username { font-size: 0.7rem; color: var(--color-text-secondary); }

    .exchange-cell { display: flex; flex-direction: column; gap: 3px; }
    .exchange-nickname { font-weight: 600; font-size: 0.85rem; }
    .exchange-type {
        display: inline-block;
        padding: 2px 8px;
        border-radius: 12px;
        font-size: 0.65rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        width: fit-content;
    }
    .type-live    { background: rgba(34, 197, 94, 0.15); color: #22c55e; }
    .type-testnet { background: rgba(234, 179, 8, 0.15); color: #eab308; }
    .type-demo    { background: rgba(59, 130, 246, 0.15); color: #3b82f6; }

    .status-badge {
        display: inline-block;
        padding: 3px 10px;
        border-radius: 20px;
        font-size: 0.7rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
    }
    .status-OPEN       { background: rgba(34, 197, 94, 0.15); color: #22c55e; }
    .status-PENDING    { background: rgba(234, 179, 8, 0.15); color: #eab308; }
    .status-PARTIAL_TP { background: rgba(59, 130, 246, 0.15); color: #3b82f6; }

    .actions-cell { display: flex; gap: 6px; flex-wrap: wrap; }

    .btn-reset {
        padding: 5px 12px;
        border: none;
        border-radius: 6px;
        font-size: 0.75rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s;
    }
    .btn-reset:hover { transform: translateY(-1px); }
    .btn-reset:disabled { opacity: 0.4; cursor: not-allowed; transform: none; }
    .btn-reset.done {
        background: rgba(34, 197, 94, 0.12) !important;
        color: #22c55e !important;
        border-color: rgba(34, 197, 94, 0.2) !important;
    }
    .btn-reset-highest {
        background: rgba(234, 179, 8, 0.12);
        color: #eab308;
        border: 1px solid rgba(234, 179, 8, 0.25);
    }
    .btn-reset-highest:hover { background: rgba(234, 179, 8, 0.25); }
    .btn-reset-lowest {
        background: rgba(239, 68, 68, 0.12);
        color: #ef4444;
        border: 1px solid rgba(239, 68, 68, 0.25);
    }
    .btn-reset-lowest:hover { background: rgba(239, 68, 68, 0.25); }
    .btn-reset-drawdown {
        background: rgba(168, 85, 247, 0.12);
        color: #a855f7;
        border: 1px solid rgba(168, 85, 247, 0.25);
    }
    .btn-reset-drawdown:hover { background: rgba(168, 85, 247, 0.25); }

    /* Toast */
    .toast {
        position: fixed;
        bottom: 24px;
        right: 24px;
        padding: 12px 20px;
        border-radius: 10px;
        font-size: 0.85rem;
        font-weight: 600;
        color: #fff;
        z-index: 9999;
        transform: translateY(100px);
        opacity: 0;
        transition: all 0.3s ease;
    }
    .toast.show { transform: translateY(0); opacity: 1; }
    .toast-success { background: rgba(34, 197, 94, 0.9); }
    .toast-error   { background: rgba(239, 68, 68, 0.9); }

    /* Responsive */
    @media (max-width: 768px) {
        .table-container { overflow-x: auto; padding: 12px; }
        .bulk-actions { width: 100%; }
        .btn-bulk { flex: 1; justify-content: center; font-size: 0.75rem; }
        .controls-bar { flex-direction: column; align-items: stretch; }
    }
</style>
@endsection

@section('content')
<div class="override-dashboard">
    <div class="container">
        <div class="dashboard-header">
            <div class="header-title">
                <h1><i class="fas fa-tools"></i> Trade Override</h1>
                <p>All active trades across all users &mdash; reset ROI and drawdown values</p>
            </div>
        </div>

        <div class="controls-bar">
            <div class="bulk-actions">
                <button class="btn-bulk btn-bulk-highest" onclick="resetAllField('highest_roi')">
                    <i class="fas fa-arrow-up"></i> Reset All Highest ROI
                </button>
                <button class="btn-bulk btn-bulk-lowest" onclick="resetAllField('lowest_roi')">
                    <i class="fas fa-arrow-down"></i> Reset All Lowest ROI
                </button>
                <button class="btn-bulk btn-bulk-drawdown" onclick="resetAllField('max_drawdown')">
                    <i class="fas fa-chart-line"></i> Reset All Drawdown
                </button>
            </div>
            <label class="auto-refresh-toggle">
                <span>Auto Refresh (5s)</span>
                <input type="checkbox" id="autoRefreshToggle" checked>
                <span class="toggle-slider"></span>
            </label>
        </div>

        <div class="table-container">
            <table id="overrideTable" class="display" style="width:100%">
                <thead>
                    <tr>
                        <th>Pair</th>
                        <th>Exchange</th>
                        <th>Status</th>
                        <th>Direction</th>
                        <th>Current ROI</th>
                        <th>Highest ROI</th>
                        <th>Lowest ROI</th>
                        <th>Max Drawdown</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<div id="toast" class="toast"></div>
@endsection

@section('scripts')
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
<script>
/* ── Helpers ─────────────────────────────────────── */
function showToast(message, type) {
    var t = document.getElementById('toast');
    t.textContent = message;
    t.className = 'toast toast-' + type + ' show';
    setTimeout(function(){ t.classList.remove('show'); }, 3000);
}

function roiClass(v) {
    v = parseFloat(v);
    if (v > 0) return 'val-positive';
    if (v < 0) return 'val-negative';
    return 'val-neutral';
}

function exchangeType(env) {
    env = (env || 'LIVE').toUpperCase();
    if (env === 'TESTNET') return '<span class="exchange-type type-testnet">Testnet</span>';
    if (env === 'DEMO') return '<span class="exchange-type type-demo">Demo</span>';
    return '<span class="exchange-type type-live">Live</span>';
}

/* ── Reset single field ────────────────────────────── */
function resetField(tradeId, field, btn) {
    if (!confirm('Reset ' + field.replace(/_/g, ' ') + ' to 0 for this trade?')) return;
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

    $.post('/trade-override/reset', { trade_id: tradeId, field: field }, function(data) {
        if (data.success) {
            btn.innerHTML = '<i class="fas fa-check"></i>';
            btn.classList.add('done');
            showToast(field.replace(/_/g, ' ') + ' reset to 0', 'success');
            // DataTables will auto-refresh and pick up the new value
        } else {
            btn.disabled = false;
            btn.innerHTML = 'Retry';
            showToast('Failed: ' + (data.message || 'Unknown error'), 'error');
        }
    }, 'json').fail(function() {
        btn.disabled = false;
        btn.innerHTML = 'Retry';
        showToast('Network error', 'error');
    });
}

/* ── Reset all active trades ───────────────────────── */
function resetAllField(field) {
    var label = field.replace(/_/g, ' ');
    if (!confirm('Reset ' + label + ' to 0 for ALL active trades?')) return;

    $.post('/trade-override/reset-all', { field: field }, function(data) {
        if (data.success) {
            showToast('All ' + label + ' values reset to 0', 'success');
            if (window.overrideTable) window.overrideTable.ajax.reload(null, false);
        } else {
            showToast('Failed: ' + (data.message || 'Unknown error'), 'error');
        }
    }, 'json').fail(function() {
        showToast('Network error', 'error');
    });
}

/* ── DataTables init ───────────────────────────────── */
$(document).ready(function() {
    // Restore URL state
    var urlParams = new URLSearchParams(window.location.search);
    var urlPage      = parseInt(urlParams.get('page')) || 0;
    var urlPageLen   = parseInt(urlParams.get('pageLength')) || 25;
    var urlSearch    = urlParams.get('search') || '';
    var urlSortCol   = parseInt(urlParams.get('sortCol'));
    if (isNaN(urlSortCol)) urlSortCol = 4;
    var urlSortDir   = urlParams.get('sortDir') || 'desc';

    var table = $('#overrideTable').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: '/trade-override/data',
            type: 'GET'
        },
        order: [[urlSortCol, urlSortDir]],
        pageLength: urlPageLen,
        displayStart: urlPage * urlPageLen,
        lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
        searchDelay: 400,
        search: { search: urlSearch },
        columns: [
            {
                data: null,
                render: function(data) {
                    return '<div class="pair-cell">'
                         + '<span class="pair-symbol">' + $('<span>').text(data.symbol).html() + '</span>'
                         + '<span class="pair-username">' + $('<span>').text(data.username).html() + '</span>'
                         + '</div>';
                }
            },
            {
                data: null,
                render: function(data) {
                    return '<div class="exchange-cell">'
                         + '<span class="exchange-nickname">' + $('<span>').text(data.exchange_nickname || '—').html() + '</span>'
                         + exchangeType(data.environment)
                         + '</div>';
                }
            },
            {
                data: 'status',
                render: function(data) {
                    return '<span class="status-badge status-' + data + '">' + data.replace(/_/g, ' ') + '</span>';
                }
            },
            {
                data: 'direction',
                render: function(data) {
                    return $('<span>').text(data || '—').html();
                }
            },
            {
                data: 'current_roi',
                render: function(data) {
                    var v = parseFloat(data || 0);
                    return '<span class="' + roiClass(v) + '">' + v.toFixed(2) + '%</span>';
                }
            },
            {
                data: 'highest_roi',
                render: function(data) {
                    var v = parseFloat(data || 0);
                    return '<span class="' + (v > 0 ? 'val-positive' : 'val-neutral') + '">' + v.toFixed(2) + '%</span>';
                }
            },
            {
                data: 'lowest_roi',
                render: function(data) {
                    var v = parseFloat(data || 0);
                    return '<span class="' + (v < 0 ? 'val-negative' : 'val-neutral') + '">' + v.toFixed(2) + '%</span>';
                }
            },
            {
                data: 'max_drawdown',
                render: function(data) {
                    var v = parseFloat(data || 0);
                    return '<span class="' + (v !== 0 ? 'val-negative' : 'val-neutral') + '">' + v.toFixed(2) + '%</span>';
                }
            },
            {
                data: 'id',
                orderable: false,
                render: function(id) {
                    return '<div class="actions-cell">'
                        + '<button class="btn-reset btn-reset-highest" onclick="resetField(' + id + ',\'highest_roi\',this)" title="Reset Highest ROI"><i class="fas fa-arrow-up"></i> H</button>'
                        + '<button class="btn-reset btn-reset-lowest"  onclick="resetField(' + id + ',\'lowest_roi\',this)"  title="Reset Lowest ROI"><i class="fas fa-arrow-down"></i> L</button>'
                        + '<button class="btn-reset btn-reset-drawdown" onclick="resetField(' + id + ',\'max_drawdown\',this)" title="Reset Max Drawdown"><i class="fas fa-chart-line"></i> DD</button>'
                        + '</div>';
                }
            }
        ],
        language: {
            search: "Search:",
            lengthMenu: "Show _MENU_",
            info: "Showing _START_ to _END_ of _TOTAL_ trades",
            infoEmpty: "No active trades",
            infoFiltered: "(filtered from _MAX_ total)",
            zeroRecords: "No matching trades found",
            processing: "Loading trades..."
        },
        createdRow: function(row, data, idx) {
            var labels = ['Pair','Exchange','Status','Direction','Current ROI','Highest ROI','Lowest ROI','Max Drawdown','Actions'];
            $(row).find('td').each(function(i) {
                $(this).attr('data-label', labels[i]);
            });
        }
    });

    // Expose globally for resetAllField
    window.overrideTable = table;

    /* ── URL state persistence ───────────────────── */
    function updateURL() {
        var page     = table.page();
        var info     = table.page.info();
        var search   = table.search();
        var order    = table.order();
        var sortCol  = order.length ? order[0][0] : 4;
        var sortDir  = order.length ? order[0][1] : 'desc';

        var p = new URLSearchParams();
        if (page !== 0)                       p.set('page', page);
        if (info.length !== 25)               p.set('pageLength', info.length);
        if (search !== '')                    p.set('search', search);
        if (sortCol !== 4 || sortDir !== 'desc') {
            p.set('sortCol', sortCol);
            p.set('sortDir', sortDir);
        }

        var qs  = p.toString();
        var url = qs ? window.location.pathname + '?' + qs : window.location.pathname;
        window.history.replaceState(null, '', url);
    }

    table.on('page.dt length.dt order.dt', updateURL);
    var searchTO;
    table.on('search.dt', function() {
        clearTimeout(searchTO);
        searchTO = setTimeout(updateURL, 500);
    });

    /* ── Auto-refresh (5 s) ──────────────────────── */
    var autoRefreshInterval = null;
    var savedPref = localStorage.getItem('tradeOverrideAutoRefresh');
    if (savedPref === 'false') {
        $('#autoRefreshToggle').prop('checked', false);
    }

    function startAutoRefresh() {
        if (autoRefreshInterval) clearInterval(autoRefreshInterval);
        autoRefreshInterval = setInterval(function() {
            table.ajax.reload(null, false); // keep current page
        }, 5000);
    }
    function stopAutoRefresh() {
        if (autoRefreshInterval) { clearInterval(autoRefreshInterval); autoRefreshInterval = null; }
    }

    if ($('#autoRefreshToggle').is(':checked')) startAutoRefresh();

    $('#autoRefreshToggle').on('change', function() {
        var on = $(this).is(':checked');
        localStorage.setItem('tradeOverrideAutoRefresh', on);
        on ? startAutoRefresh() : stopAutoRefresh();
    });
});
</script>
@endsection
