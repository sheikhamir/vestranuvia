@extends('layouts/main')

@section('title')
User Exchanges
@endsection

@section('styles')
<style>
    .admin-page {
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

    .header-actions {
        display: flex;
        align-items: center;
        gap: var(--space-3);
    }

    .btn-refresh {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 10px 20px;
        background: rgba(99, 102, 241, 0.15);
        border: 1px solid rgba(99, 102, 241, 0.3);
        border-radius: 10px;
        color: #818cf8;
        font-size: 0.875rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s;
    }
    .btn-refresh:hover { background: rgba(99, 102, 241, 0.28); color: #a5b4fc; }
    .btn-refresh .spin { animation: spin 0.7s linear infinite; }
    @keyframes spin { to { transform: rotate(360deg); } }

    /* Summary cards */
    .summary-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: var(--space-4);
        margin-bottom: var(--space-6);
    }

    .summary-card {
        background: rgba(30, 41, 59, 0.9);
        border: 1px solid rgba(99, 102, 241, 0.12);
        border-radius: 12px;
        padding: 16px 20px;
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    .summary-card .label {
        font-size: 0.68rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.07em;
        color: #64748b;
    }

    .summary-card .value {
        font-size: 1.5rem;
        font-weight: 800;
        color: #f1f5f9;
    }

    .summary-card .value.loading {
        font-size: 1rem;
        color: #475569;
    }

    /* Table */
    .table-container {
        background: rgba(30, 41, 59, 0.95);
        border: 1px solid rgba(99, 102, 241, 0.15);
        border-radius: 16px;
        padding: 20px;
        backdrop-filter: blur(20px);
        overflow-x: auto;
    }

    table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.875rem;
    }

    thead th {
        padding: 10px 14px;
        text-align: left;
        font-size: 0.68rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: #64748b;
        border-bottom: 1px solid rgba(99, 102, 241, 0.12);
        white-space: nowrap;
    }

    tbody tr {
        border-bottom: 1px solid rgba(99, 102, 241, 0.06);
        transition: background 0.15s;
    }

    tbody tr:last-child { border-bottom: none; }
    tbody tr:hover { background: rgba(99, 102, 241, 0.05); }

    td {
        padding: 12px 14px;
        vertical-align: middle;
        color: #cbd5e1;
    }

    /* User cell */
    .user-cell { display: flex; align-items: center; gap: 10px; }
    .user-avatar {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        background: linear-gradient(135deg, #6366f1, #8b5cf6);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.75rem;
        font-weight: 700;
        color: #fff;
        flex-shrink: 0;
        text-transform: uppercase;
    }
    .user-name { font-weight: 600; color: #f1f5f9; font-size: 0.875rem; }

    /* Exchange cell */
    .exchange-cell { display: flex; flex-direction: column; gap: 4px; }
    .exchange-nickname { font-weight: 600; color: #f1f5f9; }
    .exchange-name { font-size: 0.72rem; color: #64748b; text-transform: uppercase; letter-spacing: 0.05em; }

    /* Type badge */
    .type-badge {
        display: inline-block;
        padding: 3px 9px;
        border-radius: 12px;
        font-size: 0.65rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        white-space: nowrap;
    }
    .type-live    { background: rgba(34,197,94,0.15);  color: #22c55e; }
    .type-testnet { background: rgba(234,179,8,0.15);  color: #eab308; }
    .type-demo    { background: rgba(59,130,246,0.15); color: #3b82f6; }

    /* Status badge */
    .status-badge {
        display: inline-block;
        padding: 3px 9px;
        border-radius: 12px;
        font-size: 0.65rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        white-space: nowrap;
    }
    .status-connected    { background: rgba(34,197,94,0.15);  color: #22c55e; }
    .status-disconnected { background: rgba(239,68,68,0.15);  color: #ef4444; }
    .status-untested     { background: rgba(100,116,139,0.15); color: #94a3b8; }
    .status-error        { background: rgba(239,68,68,0.1);   color: #f87171; }

    /* Balance cells */
    .balance-cell {
        font-weight: 700;
        font-size: 0.9rem;
        color: #f1f5f9;
        white-space: nowrap;
    }

    .balance-loading {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        color: #475569;
        font-size: 0.8rem;
    }
    .balance-loading .dot-spin {
        width: 14px;
        height: 14px;
        border: 2px solid rgba(99,102,241,0.2);
        border-top-color: #6366f1;
        border-radius: 50%;
        animation: spin 0.7s linear infinite;
    }

    .balance-error {
        color: #ef4444;
        font-size: 0.78rem;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }

    .balance-usdt { font-size: 0.7rem; font-weight: 500; color: #64748b; margin-left: 2px; }

    .total-row td {
        background: rgba(99, 102, 241, 0.05);
        border-top: 1px solid rgba(99, 102, 241, 0.2);
        font-weight: 700;
        color: #f1f5f9;
    }

    /* Empty state */
    .empty-state {
        text-align: center;
        padding: 60px 20px;
        color: #475569;
    }
    .empty-state i { font-size: 2.5rem; margin-bottom: 16px; display: block; }
    .empty-state p { font-size: 0.9rem; }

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
</style>
@endsection

@section('content')
<div class="admin-page">
<div class="container">

    <div class="dashboard-header">
        <div class="header-title">
            <h1>
                <i class="fa-solid fa-wallet" style="color:#818cf8;"></i>
                User Exchanges
                <span style="font-size:0.55em;background:rgba(168,85,247,0.2);color:#c084fc;border:1px solid rgba(168,85,247,0.3);border-radius:5px;padding:3px 10px;font-weight:700;letter-spacing:0.05em;">ADMIN</span>
            </h1>
            <p>All active exchange integrations with live wallet balances from the API.</p>
        </div>
        <div class="header-actions">
            <button class="btn-refresh" id="btnRefreshAll" onclick="refreshAll()">
                <i class="fa-solid fa-rotate-right" id="refreshIcon"></i>
                Refresh All Balances
            </button>
        </div>
    </div>

    <!-- Summary cards -->
    <div class="summary-grid">
        <div class="summary-card">
            <span class="label">Total Exchanges</span>
            <span class="value"><?php echo count($exchanges); ?></span>
        </div>
        <div class="summary-card">
            <span class="label">Unique Users</span>
            <span class="value"><?php echo count(array_unique(array_column($exchanges, 'user_id'))); ?></span>
        </div>
        <div class="summary-card">
            <span class="label">Total Wallet Balance</span>
            <span class="value loading" id="totalBalance">Fetching…</span>
        </div>
        <div class="summary-card">
            <span class="label">Total Equity</span>
            <span class="value loading" id="totalEquity">Fetching…</span>
        </div>
    </div>

    <!-- Table -->
    <div class="table-container">
        <?php if (empty($exchanges)): ?>
        <div class="empty-state">
            <i class="fa-solid fa-plug-circle-xmark"></i>
            <p>No active exchange integrations found.</p>
        </div>
        <?php else: ?>
        <table id="exchangesTable">
            <thead>
                <tr>
                    <th>User</th>
                    <th>Exchange / Nickname</th>
                    <th>Environment</th>
                    <th>Connection</th>
                    <th>Leverage</th>
                    <th>Wallet Balance</th>
                    <th>Total Equity</th>
                    <th>Available</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($exchanges as $ex): ?>
                <?php
                    $initial   = strtoupper(substr($ex['username'], 0, 1));
                    $nickname  = $ex['nickname'] ?: ucfirst($ex['exchange_name']);
                    $envType   = strtolower($ex['environment'] ?? 'live');
                    $envLabel  = ucfirst(strtolower($ex['environment'] ?? 'Live'));
                    $connClass = match (strtolower($ex['connection_status'] ?? '')) {
                        'connected'    => 'connected',
                        'disconnected' => 'disconnected',
                        'error'        => 'error',
                        default        => 'untested',
                    };
                    $connLabel = ucfirst($ex['connection_status'] ?? 'Untested');
                    $leverage  = $ex['leverage'] ? $ex['leverage'] . 'x' : '—';
                ?>
                <tr data-exchange-id="<?php echo (int)$ex['id']; ?>">
                    <td>
                        <div class="user-cell">
                            <div class="user-avatar"><?php echo htmlspecialchars($initial); ?></div>
                            <span class="user-name"><?php echo htmlspecialchars($ex['username']); ?></span>
                        </div>
                    </td>
                    <td>
                        <div class="exchange-cell">
                            <span class="exchange-nickname"><?php echo htmlspecialchars($nickname); ?></span>
                            <span class="exchange-name"><?php echo htmlspecialchars($ex['exchange_name']); ?></span>
                        </div>
                    </td>
                    <td>
                        <span class="type-badge type-<?php echo $envType; ?>"><?php echo $envLabel; ?></span>
                    </td>
                    <td>
                        <span class="status-badge status-<?php echo $connClass; ?>"><?php echo htmlspecialchars($connLabel); ?></span>
                    </td>
                    <td><?php echo htmlspecialchars($leverage); ?></td>
                    <td class="balance-cell" data-field="balance">
                        <span class="balance-loading"><span class="dot-spin"></span> Loading</span>
                    </td>
                    <td class="balance-cell" data-field="equity">
                        <span class="balance-loading"><span class="dot-spin"></span></span>
                    </td>
                    <td class="balance-cell" data-field="available">
                        <span class="balance-loading"><span class="dot-spin"></span></span>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>

</div>
</div>

<div class="toast" id="toast"></div>
@endsection

@section('scripts')
<script>
(function () {
    'use strict';

    var rows = document.querySelectorAll('#exchangesTable tbody tr[data-exchange-id]');
    var totalBalance  = 0;
    var totalEquity   = 0;
    var fetched       = 0;
    var errors        = 0;
    var total         = rows.length;
    var refreshing    = false;

    function fmt(num) {
        return '$' + parseFloat(num).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function setCell(row, field, content) {
        var cell = row.querySelector('[data-field="' + field + '"]');
        if (cell) cell.innerHTML = content;
    }

    function balanceHtml(value) {
        return '<span>' + fmt(value) + '</span><span class="balance-usdt">USDT</span>';
    }

    function errorHtml(msg) {
        return '<span class="balance-error"><i class="fa-solid fa-triangle-exclamation"></i>' + msg + '</span>';
    }

    function loadingHtml() {
        return '<span class="balance-loading"><span class="dot-spin"></span> Loading</span>';
    }

    function updateSummary() {
        if (fetched + errors >= total) {
            document.getElementById('totalBalance').textContent = fmt(totalBalance);
            document.getElementById('totalBalance').classList.remove('loading');
            document.getElementById('totalEquity').textContent  = fmt(totalEquity);
            document.getElementById('totalEquity').classList.remove('loading');
            stopRefreshSpin();
        }
    }

    function fetchBalance(row) {
        var id = row.getAttribute('data-exchange-id');

        fetch('/trades-admin/exchanges/balance?id=' + id)
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data.success) {
                    setCell(row, 'balance',   balanceHtml(data.balance));
                    setCell(row, 'equity',    balanceHtml(data.equity));
                    setCell(row, 'available', balanceHtml(data.available));
                    totalBalance += parseFloat(data.balance) || 0;
                    totalEquity  += parseFloat(data.equity)  || 0;
                    fetched++;
                } else {
                    var msg = data.error || 'Error';
                    setCell(row, 'balance',   errorHtml(msg));
                    setCell(row, 'equity',    '—');
                    setCell(row, 'available', '—');
                    errors++;
                }
            })
            .catch(function () {
                setCell(row, 'balance',   errorHtml('Network error'));
                setCell(row, 'equity',    '—');
                setCell(row, 'available', '—');
                errors++;
            })
            .finally(updateSummary);
    }

    function startRefreshSpin() {
        var icon = document.getElementById('refreshIcon');
        if (icon) icon.classList.add('spin');
        var btn = document.getElementById('btnRefreshAll');
        if (btn) btn.disabled = true;
    }

    function stopRefreshSpin() {
        var icon = document.getElementById('refreshIcon');
        if (icon) icon.classList.remove('spin');
        var btn = document.getElementById('btnRefreshAll');
        if (btn) btn.disabled = false;
        refreshing = false;
    }

    window.refreshAll = function () {
        if (refreshing) return;
        refreshing    = true;
        totalBalance  = 0;
        totalEquity   = 0;
        fetched       = 0;
        errors        = 0;

        startRefreshSpin();

        document.getElementById('totalBalance').textContent = 'Fetching…';
        document.getElementById('totalBalance').classList.add('loading');
        document.getElementById('totalEquity').textContent  = 'Fetching…';
        document.getElementById('totalEquity').classList.add('loading');

        rows.forEach(function (row) {
            setCell(row, 'balance',   loadingHtml());
            setCell(row, 'equity',    '<span class="balance-loading"><span class="dot-spin"></span></span>');
            setCell(row, 'available', '<span class="balance-loading"><span class="dot-spin"></span></span>');
            fetchBalance(row);
        });

        if (total === 0) stopRefreshSpin();
    };

    // Auto-fetch on page load
    if (total > 0) {
        startRefreshSpin();
        rows.forEach(fetchBalance);
    } else {
        stopRefreshSpin();
    }
})();
</script>
@endsection
