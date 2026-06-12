@extends('layouts/main')

@section('title')
Closed Trades
@endsection

@section('styles')
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/jquery.dataTables.min.css">
<style>
    .admin-page {
        min-height: 100vh;
        padding: var(--space-6) 0;
        background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
    }

    .container {
        max-width: 1500px;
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

    .table-container {
        background: rgba(30, 41, 59, 0.95);
        border: 1px solid rgba(99, 102, 241, 0.15);
        border-radius: 16px;
        padding: 20px;
        backdrop-filter: blur(20px);
    }

    /* DataTables processing indicator */
    .dataTables_processing {
        position: absolute !important;
        top: 50% !important;
        left: 50% !important;
        transform: translate(-50%, -50%) !important;
        width: auto !important;
        margin: 0 !important;
        padding: 20px 40px !important;
        background: rgba(26, 41, 66, 0.95) !important;
        border: 2px solid #6366f1 !important;
        border-radius: 12px !important;
        color: #fff !important;
        font-size: 16px !important;
        font-weight: 600 !important;
        box-shadow: 0 8px 24px rgba(0,0,0,0.3) !important;
        z-index: 9999 !important;
    }
    .dataTables_processing::before {
        content: '' !important;
        display: inline-block !important;
        width: 20px !important;
        height: 20px !important;
        margin-right: 12px !important;
        border: 3px solid rgba(99,102,241,0.3) !important;
        border-top-color: #6366f1 !important;
        border-radius: 50% !important;
        animation: spin 0.8s linear infinite !important;
        vertical-align: middle !important;
    }
    @keyframes spin { to { transform: rotate(360deg); } }

    /* Value helpers */
    .val-positive { color: #22c55e; font-weight: 600; }
    .val-negative { color: #ef4444; font-weight: 600; }
    .val-neutral   { color: var(--color-text-secondary, #94a3b8); }

    .pair-cell { display: flex; flex-direction: column; gap: 2px; }
    .pair-symbol { font-weight: 700; font-size: 0.9rem; color: #f1f5f9; }
    .pair-sub { font-size: 0.7rem; color: var(--color-text-secondary, #94a3b8); }

    .exchange-cell { display: flex; flex-direction: column; gap: 3px; }
    .exchange-nickname { font-weight: 600; font-size: 0.85rem; color: #f1f5f9; }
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
    .type-live    { background: rgba(34,197,94,0.15);  color: #22c55e; }
    .type-testnet { background: rgba(234,179,8,0.15);  color: #eab308; }
    .type-demo    { background: rgba(59,130,246,0.15); color: #3b82f6; }

    .status-badge {
        display: inline-block;
        padding: 3px 10px;
        border-radius: 20px;
        font-size: 0.68rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        white-space: nowrap;
    }
    .status-CLOSED_TP2      { background: rgba(34,197,94,0.15);   color: #22c55e; }
    .status-CLOSED_TP       { background: rgba(34,197,94,0.12);   color: #4ade80; }
    .status-CLOSED_SL       { background: rgba(239,68,68,0.15);   color: #ef4444; }
    .status-CLOSED_TRAILING { background: rgba(168,85,247,0.15);  color: #a855f7; }
    .status-CLOSED_MANUAL   { background: rgba(59,130,246,0.15);  color: #3b82f6; }
    .status-FAILED          { background: rgba(239,68,68,0.12);   color: #f87171; }
    .status-CANCELLED_TIMEOUT { background: rgba(234,179,8,0.15); color: #eab308; }

    .btn-edit {
        padding: 5px 14px;
        border: none;
        border-radius: 6px;
        font-size: 0.78rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s;
        background: rgba(99,102,241,0.15);
        color: #818cf8;
        border: 1px solid rgba(99,102,241,0.25);
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }
    .btn-edit:hover { background: rgba(99,102,241,0.28); transform: translateY(-1px); }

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
        z-index: 99999;
        transform: translateY(100px);
        opacity: 0;
        transition: all 0.3s ease;
    }
    .toast.show { transform: translateY(0); opacity: 1; }
    .toast-success { background: rgba(34,197,94,0.9); }
    .toast-error   { background: rgba(239,68,68,0.9); }
    .toast-info    { background: rgba(99,102,241,0.9); }

    /* ── Edit Modal ─────────────────────────────────────────────────────────── */
    .edit-overlay {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(0,0,0,0.75);
        z-index: 50000;
        overflow-y: auto;
        padding: 40px 16px;
        backdrop-filter: blur(4px);
    }
    .edit-overlay.open { display: flex; align-items: flex-start; justify-content: center; }

    .edit-modal {
        background: #1e293b;
        border: 1px solid rgba(99,102,241,0.25);
        border-radius: 18px;
        width: 100%;
        max-width: 940px;
        box-shadow: 0 24px 64px rgba(0,0,0,0.55);
        overflow: hidden;
    }

    .edit-modal-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 20px 28px;
        border-bottom: 1px solid rgba(99,102,241,0.15);
        background: rgba(15,23,42,0.5);
        position: sticky;
        top: 0;
        z-index: 1;
    }
    .edit-modal-header h2 {
        font-size: 1.1rem;
        font-weight: 700;
        color: #f1f5f9;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }
    .trade-id-badge {
        font-size: 0.72rem;
        background: rgba(99,102,241,0.2);
        color: #818cf8;
        border: 1px solid rgba(99,102,241,0.3);
        border-radius: 6px;
        padding: 2px 8px;
        font-weight: 600;
    }
    .changed-badge {
        font-size: 0.7rem;
        background: rgba(234,179,8,0.15);
        color: #eab308;
        border: 1px solid rgba(234,179,8,0.3);
        border-radius: 6px;
        padding: 2px 8px;
        font-weight: 600;
        display: none;
    }
    .btn-close-modal {
        background: none;
        border: none;
        color: #94a3b8;
        font-size: 1.3rem;
        cursor: pointer;
        padding: 4px 8px;
        border-radius: 6px;
        transition: background 0.2s, color 0.2s;
    }
    .btn-close-modal:hover { background: rgba(239,68,68,0.15); color: #ef4444; }

    .edit-modal-body { padding: 24px 28px; }

    .edit-modal-footer {
        padding: 16px 28px;
        border-top: 1px solid rgba(99,102,241,0.1);
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        background: rgba(15,23,42,0.4);
        flex-wrap: wrap;
    }
    .footer-changes-info {
        font-size: 0.78rem;
        color: #64748b;
    }
    .footer-changes-info span {
        color: #eab308;
        font-weight: 600;
    }
    .footer-btns { display: flex; gap: 10px; }

    .btn-save {
        padding: 10px 28px;
        background: linear-gradient(135deg, #6366f1, #8b5cf6);
        border: none;
        border-radius: 10px;
        color: #fff;
        font-size: 0.9rem;
        font-weight: 700;
        cursor: pointer;
        transition: opacity 0.2s, transform 0.2s;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .btn-save:hover:not(:disabled)  { opacity: 0.88; transform: translateY(-1px); }
    .btn-save:disabled { opacity: 0.45; cursor: not-allowed; }

    .btn-cancel {
        padding: 10px 20px;
        background: rgba(100,116,139,0.15);
        border: 1px solid rgba(100,116,139,0.25);
        border-radius: 10px;
        color: #94a3b8;
        font-size: 0.9rem;
        font-weight: 600;
        cursor: pointer;
        transition: background 0.2s;
    }
    .btn-cancel:hover { background: rgba(100,116,139,0.28); }

    /* Form sections */
    .field-section { margin-bottom: 28px; }
    .field-section-title {
        font-size: 0.7rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        color: #818cf8;
        margin: 0 0 14px;
        padding-bottom: 8px;
        border-bottom: 1px solid rgba(99,102,241,0.15);
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .field-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(185px, 1fr));
        gap: 14px;
    }
    .field-group { display: flex; flex-direction: column; gap: 5px; }
    .field-group.field-wide { grid-column: span 2; }
    .field-group label {
        font-size: 0.7rem;
        font-weight: 600;
        color: #94a3b8;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .field-group label .changed-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: #eab308;
        display: none;
        flex-shrink: 0;
    }
    .field-group.is-changed label .changed-dot { display: inline-block; }
    .field-group.is-changed input,
    .field-group.is-changed select {
        border-color: rgba(234,179,8,0.5) !important;
        background: rgba(234,179,8,0.04) !important;
    }

    .field-group input,
    .field-group select {
        background: rgba(15,23,42,0.6);
        border: 1px solid rgba(99,102,241,0.2);
        border-radius: 8px;
        color: #f1f5f9;
        padding: 8px 12px;
        font-size: 0.85rem;
        width: 100%;
        outline: none;
        transition: border-color 0.2s, background 0.2s;
        -moz-appearance: textfield;
    }
    .field-group input::-webkit-outer-spin-button,
    .field-group input::-webkit-inner-spin-button { -webkit-appearance: none; }
    .field-group input:focus,
    .field-group select:focus { border-color: rgba(99,102,241,0.6); box-shadow: 0 0 0 3px rgba(99,102,241,0.1); }
    .field-group select option { background: #1e293b; }

    .check-wrapper { display: flex; align-items: center; gap: 8px; margin-top: 4px; }
    .check-wrapper input[type=checkbox] {
        width: 18px; height: 18px; cursor: pointer;
        accent-color: #818cf8;
    }
    .check-wrapper label { text-transform: none; font-size: 0.82rem; color: #f1f5f9; font-weight: 500; }

    .info-strip {
        margin-top: 8px;
        padding: 12px 16px;
        background: rgba(15,23,42,0.4);
        border-radius: 10px;
        font-size: 0.78rem;
        color: #64748b;
        display: flex;
        gap: 20px;
        flex-wrap: wrap;
    }
    .info-strip b { color: #475569; }

    .modal-spinner {
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 60px;
        color: #818cf8;
        font-size: 0.9rem;
        gap: 12px;
    }
    .modal-spinner i { animation: spin 0.8s linear infinite; font-size: 1.4rem; }

    @media (max-width: 768px) {
        .table-container { overflow-x: auto; padding: 12px; }
        .edit-modal-body { padding: 16px; }
        .field-grid { grid-template-columns: 1fr 1fr; }
        .field-group.field-wide { grid-column: span 2; }
    }
    @media (max-width: 480px) {
        .field-grid { grid-template-columns: 1fr; }
        .field-group.field-wide { grid-column: span 1; }
    }
</style>
@endsection

@section('content')
<div class="admin-page">
    <div class="container">
        <div class="dashboard-header">
            <div class="header-title">
                <h1><i class="fas fa-box-archive"></i> Closed Trades</h1>
                <p>All closed, failed and cancelled trades across all users</p>
            </div>
        </div>

        <div class="table-container">
            <table id="closedTradesTable" class="display" style="width:100%">
                <thead>
                    <tr>
                        <th>Symbol</th>
                        <th>User</th>
                        <th>Exchange</th>
                        <th>Status</th>
                        <th>Direction</th>
                        <th>Entry Price</th>
                        <th>Realized PnL</th>
                        <th>ROI</th>
                        <th>Closed At</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<div id="toastEl" class="toast"></div>

<!-- ─── Full Edit Modal ─────────────────────────────────────────────────────── -->
<div id="editOverlay" class="edit-overlay" onclick="closeOnBackdrop(event)">
    <div class="edit-modal" id="editModalBox">
        <div class="edit-modal-header">
            <h2>
                <i class="fas fa-edit"></i>
                Edit Trade
                <span class="trade-id-badge" id="editTradeIdBadge"></span>
                <span class="changed-badge" id="changedBadge">Unsaved changes</span>
            </h2>
            <button class="btn-close-modal" onclick="closeModal()" title="Close"><i class="fas fa-times"></i></button>
        </div>
        <div class="edit-modal-body" id="editModalBody">
            <div class="modal-spinner"><i class="fas fa-circle-notch"></i> Loading…</div>
        </div>
        <div class="edit-modal-footer">
            <div class="footer-changes-info" id="footerChangesInfo">No changes yet</div>
            <div class="footer-btns">
                <button class="btn-cancel" onclick="closeModal()">Cancel</button>
                <button class="btn-save" id="btnSave" onclick="saveTrade()" disabled>
                    <i class="fas fa-save"></i> Save Changes
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
<script>
/* ── Toast ──────────────────────────────────────────────────────────────────── */
function showToast(msg, type) {
    var t = document.getElementById('toastEl');
    t.textContent = msg;
    t.className = 'toast toast-' + type + ' show';
    clearTimeout(t._to);
    t._to = setTimeout(function() { t.classList.remove('show'); }, 3500);
}

/* ── Formatting helpers ─────────────────────────────────────────────────────── */
function roiClass(v) {
    v = parseFloat(v);
    return v > 0 ? 'val-positive' : v < 0 ? 'val-negative' : 'val-neutral';
}
function pnlStr(v) {
    v = parseFloat(v || 0);
    return (v >= 0 ? '+' : '') + v.toFixed(4);
}
function exchangeTypeBadge(env) {
    env = (env || 'LIVE').toUpperCase();
    if (env === 'TESTNET') return '<span class="exchange-type type-testnet">Testnet</span>';
    if (env === 'DEMO') return '<span class="exchange-type type-demo">Demo</span>';
    return '<span class="exchange-type type-live">Live</span>';
}
function esc(s) {
    return $('<span>').text(s === null || s === undefined ? '' : String(s)).html();
}

/* ── DataTable ──────────────────────────────────────────────────────────────── */
$(document).ready(function() {
    var urlParams  = new URLSearchParams(window.location.search);
    var urlPage    = parseInt(urlParams.get('page')) || 0;
    var urlLen     = parseInt(urlParams.get('len')) || 25;
    var urlSearch  = urlParams.get('q') || '';
    var urlSortCol = parseInt(urlParams.get('sc')); if (isNaN(urlSortCol)) urlSortCol = 8;
    var urlSortDir = urlParams.get('sd') || 'desc';

    var table = $('#closedTradesTable').DataTable({
        processing: true,
        serverSide: true,
        ajax: { url: '/trades-admin/closed/data', type: 'GET' },
        order: [[urlSortCol, urlSortDir]],
        pageLength: urlLen,
        displayStart: urlPage * urlLen,
        lengthMenu: [[10, 25, 50, 100, 250], [10, 25, 50, 100, 250]],
        searchDelay: 400,
        search: { search: urlSearch },
        columns: [
            {
                data: null,
                render: function(d) {
                    return '<div class="pair-cell">'
                         + '<span class="pair-symbol">' + esc(d.symbol) + '</span>'
                         + '<span class="pair-sub">Lev ' + esc(d.leverage) + 'x &bull; ' + esc(d.direction) + '</span>'
                         + '</div>';
                }
            },
            { data: 'username', render: function(d) { return '<span style="font-size:.83rem">' + esc(d) + '</span>'; } },
            {
                data: null,
                render: function(d) {
                    return '<div class="exchange-cell">'
                         + '<span class="exchange-nickname">' + esc(d.exchange_nickname || '—') + '</span>'
                         + exchangeTypeBadge(d.environment)
                         + '</div>';
                }
            },
            {
                data: 'status',
                render: function(d) {
                    return '<span class="status-badge status-' + d + '">' + d.replace(/_/g, ' ') + '</span>';
                }
            },
            {
                data: 'direction',
                render: function(d) {
                    var cls = d === 'LONG' ? 'val-positive' : (d === 'SHORT' ? 'val-negative' : 'val-neutral');
                    return '<span class="' + cls + '">' + esc(d) + '</span>';
                }
            },
            { data: 'entry_price', render: function(d) { return '<span style="font-size:.83rem">' + parseFloat(d||0).toFixed(4) + '</span>'; } },
            {
                data: 'realized_pnl',
                render: function(d) {
                    var v = parseFloat(d || 0);
                    return '<span class="' + roiClass(v) + '">' + pnlStr(v) + '</span>';
                }
            },
            {
                data: 'current_roi',
                render: function(d) {
                    var v = parseFloat(d || 0);
                    return '<span class="' + roiClass(v) + '">' + v.toFixed(2) + '%</span>';
                }
            },
            {
                data: 'closed_at',
                render: function(d) { return d ? '<span style="font-size:.8rem;white-space:nowrap">' + esc(d) + '</span>' : '<span class="val-neutral">—</span>'; }
            },
            {
                data: 'id',
                orderable: false,
                render: function(id) {
                    return '<button class="btn-edit" onclick="openModal(' + id + ')"><i class="fas fa-edit"></i> Edit</button>';
                }
            }
        ],
        language: {
            search: 'Search:',
            lengthMenu: 'Show _MENU_',
            info: 'Showing _START_–_END_ of _TOTAL_ trades',
            infoEmpty: 'No closed trades',
            infoFiltered: '(filtered from _MAX_)',
            zeroRecords: 'No matching trades',
            processing: 'Loading…'
        }
    });

    window._closedTable = table;

    /* URL state persistence */
    function saveURL() {
        var p = new URLSearchParams();
        var pg = table.page(); if (pg !== 0) p.set('page', pg);
        var ln = table.page.info().length; if (ln !== 25) p.set('len', ln);
        var sr = table.search(); if (sr) p.set('q', sr);
        var or = table.order();
        if (or.length && (or[0][0] !== 8 || or[0][1] !== 'desc')) {
            p.set('sc', or[0][0]); p.set('sd', or[0][1]);
        }
        var qs = p.toString();
        window.history.replaceState(null, '', qs ? window.location.pathname + '?' + qs : window.location.pathname);
    }
    table.on('page.dt length.dt order.dt', saveURL);
    var _sto; table.on('search.dt', function() { clearTimeout(_sto); _sto = setTimeout(saveURL, 500); });
});

/* ── Edit Modal state ───────────────────────────────────────────────────────── */
var _editId       = null;
var _editOriginal = {};   // snapshot of values when modal opened
var _changedCount = 0;

function openModal(id) {
    _editId = id;
    _editOriginal = {};
    _changedCount = 0;

    document.getElementById('editTradeIdBadge').textContent = '#' + id;
    document.getElementById('changedBadge').style.display = 'none';
    document.getElementById('footerChangesInfo').textContent = 'Loading…';
    document.getElementById('btnSave').disabled = true;
    document.getElementById('editModalBody').innerHTML = '<div class="modal-spinner"><i class="fas fa-circle-notch"></i> Loading trade data…</div>';
    document.getElementById('editOverlay').classList.add('open');
    document.body.style.overflow = 'hidden';

    $.get('/trades-admin/get', { id: id }, function(res) {
        if (res.success) {
            _editOriginal = res.trade;
            renderForm(res.trade);
            document.getElementById('btnSave').disabled = false;
            document.getElementById('footerChangesInfo').textContent = 'No changes yet';
        } else {
            document.getElementById('editModalBody').innerHTML =
                '<div style="color:#ef4444;padding:40px;text-align:center"><i class="fas fa-exclamation-circle"></i> ' + esc(res.message || 'Failed to load') + '</div>';
        }
    }, 'json').fail(function() {
        document.getElementById('editModalBody').innerHTML =
            '<div style="color:#ef4444;padding:40px;text-align:center"><i class="fas fa-wifi-slash"></i> Network error</div>';
    });
}

function closeModal() {
    if (_changedCount > 0) {
        if (!confirm('You have unsaved changes. Discard and close?')) return;
    }
    document.getElementById('editOverlay').classList.remove('open');
    document.body.style.overflow = '';
    _editId = null;
    _editOriginal = {};
    _changedCount = 0;
}

function closeOnBackdrop(e) {
    if (e.target === document.getElementById('editOverlay')) closeModal();
}

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape' && document.getElementById('editOverlay').classList.contains('open')) {
        closeModal();
    }
});

/* ── Form builder ───────────────────────────────────────────────────────────── */
function fieldGroup(name, label, value, type, opts) {
    opts = opts || {};
    var wide = opts.wide ? ' field-wide' : '';
    var val  = (value === null || value === undefined) ? '' : String(value);
    var escV = val.replace(/"/g, '&quot;');

    var labelHtml = '<label><span class="changed-dot"></span>' + label + '</label>';

    if (type === 'select') {
        var optsHtml = (opts.nullable ? '<option value="">— none —</option>' : '');
        (opts.options || []).forEach(function(o) {
            var sel = (val === String(o.v)) ? ' selected' : '';
            optsHtml += '<option value="' + o.v + '"' + sel + '>' + o.l + '</option>';
        });
        return '<div class="field-group' + wide + '" data-field="' + name + '">'
             + labelHtml
             + '<select name="' + name + '" onchange="onFieldChange(this)">' + optsHtml + '</select></div>';
    }

    if (type === 'checkbox') {
        var chk = (parseInt(value) === 1) ? ' checked' : '';
        return '<div class="field-group' + wide + '" data-field="' + name + '">'
             + labelHtml
             + '<div class="check-wrapper"><input type="checkbox" name="' + name + '" value="1"' + chk + ' onchange="onFieldChange(this)"><label>Enabled</label></div></div>';
    }

    var step = opts.step ? ' step="' + opts.step + '"' : '';
    return '<div class="field-group' + wide + '" data-field="' + name + '">'
         + labelHtml
         + '<input type="' + type + '" name="' + name + '" value="' + escV + '"' + step + ' oninput="onFieldChange(this)" onchange="onFieldChange(this)"></div>';
}

function normalizeDateTime(v) {
    // MySQL returns "YYYY-MM-DD HH:MM:SS" — datetime-local wants "YYYY-MM-DDTHH:MM"
    if (!v) return '';
    return v.replace(' ', 'T').substring(0, 16);
}

function renderForm(t) {
    var statusOpts = [
        {v:'PENDING',          l:'PENDING'},
        {v:'OPEN',             l:'OPEN'},
        {v:'PARTIAL_TP',       l:'PARTIAL_TP'},
        {v:'CLOSED_TP2',       l:'CLOSED_TP2'},
        {v:'CLOSED_TP',        l:'CLOSED_TP'},
        {v:'CLOSED_SL',        l:'CLOSED_SL'},
        {v:'CLOSED_TRAILING',  l:'CLOSED_TRAILING'},
        {v:'CLOSED_MANUAL',    l:'CLOSED_MANUAL'},
        {v:'FAILED',           l:'FAILED'},
        {v:'CANCELLED_TIMEOUT',l:'CANCELLED_TIMEOUT'}
    ];
    var dirOpts  = [{v:'LONG',l:'LONG'},{v:'SHORT',l:'SHORT'}];
    var sideOpts = [{v:'Buy',l:'Buy'},{v:'Sell',l:'Sell'}];

    var h = '<form id="editTradeForm"><input type="hidden" name="id" value="' + t.id + '">';

    // Identity
    h += '<div class="field-section"><div class="field-section-title"><i class="fas fa-id-badge"></i> Trade Identity</div><div class="field-grid">';
    h += fieldGroup('symbol',        'Symbol',        t.symbol,        'text');
    h += fieldGroup('side',          'Side',          t.side,          'select',   {options: sideOpts});
    h += fieldGroup('direction',     'Direction',     t.direction,     'select',   {options: dirOpts});
    h += fieldGroup('status',        'Status',        t.status,        'select',   {options: statusOpts});
    h += fieldGroup('order_id',      'Order ID',      t.order_id,      'text',     {wide: true});
    h += fieldGroup('signal_source', 'Signal Source', t.signal_source, 'text');
    h += fieldGroup('confidence',    'Confidence %',  t.confidence,    'number',   {step: '0.01'});
    h += fieldGroup('close_reason',  'Close Reason',  t.close_reason,  'text',     {wide: true});
    h += '</div></div>';

    // Prices
    h += '<div class="field-section"><div class="field-section-title"><i class="fas fa-dollar-sign"></i> Prices</div><div class="field-grid">';
    h += fieldGroup('entry_price',        'Entry Price',        t.entry_price,        'number', {step:'0.00000001'});
    h += fieldGroup('actual_entry_price', 'Actual Entry Price', t.actual_entry_price, 'number', {step:'0.00000001'});
    h += fieldGroup('tp1_target_price',   'TP1 Target Price',   t.tp1_target_price,   'number', {step:'0.00000001'});
    h += fieldGroup('tp2_target_price',   'TP2 Target Price',   t.tp2_target_price,   'number', {step:'0.00000001'});
    h += fieldGroup('sl_target_price',    'SL Target Price',    t.sl_target_price,    'number', {step:'0.00000001'});
    h += fieldGroup('current_sl_price',   'Current SL Price',   t.current_sl_price,   'number', {step:'0.00000001'});
    h += '</div></div>';

    // ROI Targets
    h += '<div class="field-section"><div class="field-section-title"><i class="fas fa-crosshairs"></i> ROI Targets</div><div class="field-grid">';
    h += fieldGroup('tp1_target_roi',  'TP1 Target ROI %',  t.tp1_target_roi,  'number', {step:'0.01'});
    h += fieldGroup('tp2_target_roi',  'TP2 Target ROI %',  t.tp2_target_roi,  'number', {step:'0.01'});
    h += fieldGroup('sl_target_roi',   'SL Target ROI %',   t.sl_target_roi,   'number', {step:'0.01'});
    h += fieldGroup('trailing_sl_roi', 'Trailing SL ROI %', t.trailing_sl_roi, 'number', {step:'0.01'});
    h += '</div></div>';

    // Quantities & Leverage
    h += '<div class="field-section"><div class="field-section-title"><i class="fas fa-balance-scale"></i> Quantities &amp; Leverage</div><div class="field-grid">';
    h += fieldGroup('quantity',           'Quantity',      t.quantity,           'number', {step:'0.00000001'});
    h += fieldGroup('quantity_remaining', 'Qty Remaining', t.quantity_remaining, 'number', {step:'0.00000001'});
    h += fieldGroup('quantity_closed',    'Qty Closed',    t.quantity_closed,    'number', {step:'0.00000001'});
    h += fieldGroup('leverage',           'Leverage',      t.leverage,           'number', {step:'1'});
    h += '</div></div>';

    // ROI Tracking
    h += '<div class="field-section"><div class="field-section-title"><i class="fas fa-chart-bar"></i> ROI Tracking</div><div class="field-grid">';
    h += fieldGroup('current_roi',  'Current ROI %',  t.current_roi,  'number', {step:'0.01'});
    h += fieldGroup('highest_roi',  'Highest ROI %',  t.highest_roi,  'number', {step:'0.01'});
    h += fieldGroup('lowest_roi',   'Lowest ROI %',   t.lowest_roi,   'number', {step:'0.01'});
    h += fieldGroup('max_drawdown', 'Max Drawdown %', t.max_drawdown, 'number', {step:'0.01'});
    h += '</div></div>';

    // PnL
    h += '<div class="field-section"><div class="field-section-title"><i class="fas fa-coins"></i> PnL</div><div class="field-grid">';
    h += fieldGroup('realized_pnl',   'Realized PnL',   t.realized_pnl,   'number', {step:'0.00000001'});
    h += fieldGroup('unrealized_pnl', 'Unrealized PnL', t.unrealized_pnl, 'number', {step:'0.00000001'});
    h += '</div></div>';

    // Flags
    h += '<div class="field-section"><div class="field-section-title"><i class="fas fa-toggle-on"></i> Flags</div><div class="field-grid">';
    h += fieldGroup('trailing_sl_active', 'Trailing SL Active', t.trailing_sl_active, 'checkbox');
    h += fieldGroup('pnl_synced',         'PnL Synced',         t.pnl_synced,         'checkbox');
    h += '</div></div>';

    // Timestamps
    h += '<div class="field-section"><div class="field-section-title"><i class="fas fa-clock"></i> Timestamps</div><div class="field-grid">';
    h += fieldGroup('order_placed_at',    'Order Placed At',    normalizeDateTime(t.order_placed_at),    'datetime-local');
    h += fieldGroup('order_filled_at',    'Order Filled At',    normalizeDateTime(t.order_filled_at),    'datetime-local');
    h += fieldGroup('tp1_hit_at',         'TP1 Hit At',         normalizeDateTime(t.tp1_hit_at),         'datetime-local');
    h += fieldGroup('tp2_hit_at',         'TP2 Hit At',         normalizeDateTime(t.tp2_hit_at),         'datetime-local');
    h += fieldGroup('closed_at',          'Closed At',          normalizeDateTime(t.closed_at),          'datetime-local');
    h += fieldGroup('position_opened_at', 'Position Opened At', normalizeDateTime(t.position_opened_at), 'datetime-local');
    h += '</div></div>';

    // Read-only info strip
    h += '<div class="info-strip">'
       + '<span><b>User:</b> ' + esc(t.username) + '</span>'
       + '<span><b>Exchange:</b> ' + esc(t.exchange_nickname || '—') + '</span>'
       + '<span><b>User ID:</b> ' + t.user_id + '</span>'
       + '<span><b>Exchange ID:</b> ' + t.exchange_user_id + '</span>'
       + '<span><b>Created:</b> ' + esc(t.created_at || '—') + '</span>'
       + '<span><b>Updated:</b> ' + esc(t.updated_at || '—') + '</span>'
       + '</div>';

    h += '</form>';
    document.getElementById('editModalBody').innerHTML = h;
    _changedCount = 0;
    updateChangedUI();
}

/* ── Change detection ───────────────────────────────────────────────────────── */
function getFormValue(el) {
    if (el.type === 'checkbox') return el.checked ? '1' : '0';
    return el.value;
}

function getOriginalValue(field) {
    var orig = _editOriginal[field];
    if (orig === null || orig === undefined) orig = '';
    else orig = String(orig);

    // Normalise datetime fields the same way we did when rendering
    if (field.endsWith('_at') || field === 'position_opened_at') {
        orig = normalizeDateTime(orig);
    }
    return orig;
}

function onFieldChange(el) {
    var name  = el.getAttribute('name');
    var group = el.closest('[data-field]');
    var newV  = getFormValue(el);
    var origV = getOriginalValue(name);
    var changed = (newV !== origV);

    if (group) group.classList.toggle('is-changed', changed);
    recountChanges();
}

function recountChanges() {
    _changedCount = document.querySelectorAll('#editTradeForm .field-group.is-changed').length;
    updateChangedUI();
}

function updateChangedUI() {
    var badge = document.getElementById('changedBadge');
    var info  = document.getElementById('footerChangesInfo');
    if (_changedCount > 0) {
        badge.style.display = 'inline-flex';
        badge.textContent = _changedCount + ' unsaved change' + (_changedCount > 1 ? 's' : '');
        info.innerHTML = '<span>' + _changedCount + ' field' + (_changedCount > 1 ? 's' : '') + '</span> modified';
    } else {
        badge.style.display = 'none';
        info.textContent = 'No changes yet';
    }
    document.getElementById('btnSave').disabled = (_changedCount === 0);
}

/* ── Save ───────────────────────────────────────────────────────────────────── */
function saveTrade() {
    if (!_editId || _changedCount === 0) return;

    var btn = document.getElementById('btnSave');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving…';

    // Collect only changed fields
    var payload = { id: _editId };
    $('#editTradeForm').find('input, select').each(function() {
        var name  = $(this).attr('name');
        if (!name || name === 'id') return;
        var group = this.closest('[data-field]');
        if (group && group.classList.contains('is-changed')) {
            payload[name] = getFormValue(this);
        }
    });

    $.post('/trades-admin/update', payload, function(res) {
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-save"></i> Save Changes';

        if (res.success) {
            var n = res.fields_updated || _changedCount;
            showToast('Trade #' + _editId + ' updated (' + n + ' field' + (n !== 1 ? 's' : '') + ')', 'success');
            // Force close without confirmation (changes are saved)
            _changedCount = 0;
            closeModal();
            if (window._closedTable) window._closedTable.ajax.reload(null, false);
        } else {
            showToast('Failed: ' + (res.message || 'Unknown error'), 'error');
        }
    }, 'json').fail(function() {
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-save"></i> Save Changes';
        showToast('Network error — changes not saved', 'error');
    });
}
</script>
@endsection
