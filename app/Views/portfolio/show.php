@extends('layouts/main')

@section('title')
<?php echo htmlspecialchars($trade['symbol']); ?> — Trade #<?php echo $trade['id']; ?>
@endsection

@section('styles')
<link rel="stylesheet" href="/css/palette.css">
<link rel="stylesheet" href="/css/design-system.css">
<style>
    .td-page {
        min-height: 100vh;
        padding: 28px 0 48px;
    }

    .td-container {
        max-width: 960px;
        margin: 0 auto;
        padding: 0 20px;
    }

    /* Back link */
    .td-back {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        color: #94a3b8;
        text-decoration: none;
        font-size: 0.82rem;
        margin-bottom: 20px;
        transition: color 0.2s;
    }
    .td-back:hover { color: #fff; }

    /* Header row */
    .td-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 24px;
    }
    .td-header-left {
        display: flex;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
    }
    .td-header h1 {
        font-size: clamp(1.5rem, 4vw, 2.1rem);
        font-weight: 800;
        color: #fff;
        margin: 0;
        letter-spacing: 0.5px;
    }
    .td-header .td-id {
        font-size: 0.8rem;
        color: #64748b;
        font-weight: 400;
    }

    /* Badges */
    .td-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 5px 14px;
        border-radius: 20px;
        font-size: 0.7rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        white-space: nowrap;
    }
    .td-badge-closed {
        display: inline-flex;
        flex-direction: column;
        align-items: center;
        padding: 5px 14px;
        border-radius: 10px;
        font-size: 0.7rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        line-height: 1.2;
    }
    .td-badge-closed .reason {
        font-size: 0.55rem;
        font-weight: 600;
        opacity: 0.75;
    }
    .td-badge.long {
        background: linear-gradient(135deg, rgba(16,185,129,.2), rgba(5,150,105,.2));
        color: #34d399;
        border: 1px solid rgba(16,185,129,.35);
    }
    .td-badge.short {
        background: linear-gradient(135deg, rgba(239,68,68,.2), rgba(220,38,38,.2));
        color: #f87171;
        border: 1px solid rgba(239,68,68,.35);
    }
    .td-badge.live {
        background: linear-gradient(135deg, rgba(34,197,94,.15), rgba(16,185,129,.15));
        color: #4ade80;
        border: 1px solid rgba(34,197,94,.35);
    }
    .td-badge.pending {
        background: rgba(59,130,246,.15);
        color: #60a5fa;
        border: 1px solid rgba(59,130,246,.35);
    }
    .td-badge.failed {
        background: rgba(115,115,115,.15);
        color: #737373;
        border: 1px solid rgba(115,115,115,.3);
    }
    .td-badge-closed.tp, .td-badge-closed.tp2 {
        background: linear-gradient(135deg, rgba(16,185,129,.2), rgba(5,150,105,.2));
        color: #34d399;
        border: 1px solid rgba(16,185,129,.35);
    }
    .td-badge-closed.sl, .td-badge-closed.trailing {
        background: linear-gradient(135deg, rgba(239,68,68,.2), rgba(220,38,38,.2));
        color: #f87171;
        border: 1px solid rgba(239,68,68,.35);
    }
    .td-badge-closed.manual {
        background: rgba(156,163,175,.15);
        color: #9ca3af;
        border: 1px solid rgba(156,163,175,.3);
    }

    /* Live pulse */
    .td-pulse {
        width: 8px; height: 8px;
        background: #22c55e;
        border-radius: 50%;
        display: inline-block;
        animation: tdPulse 1.5s ease-in-out infinite;
    }
    @keyframes tdPulse {
        0%,100% { opacity:1; box-shadow:0 0 0 0 rgba(34,197,94,.5); }
        50% { opacity:.7; box-shadow:0 0 0 6px rgba(34,197,94,0); }
    }

    /* ── Hero Stats ── */
    .td-hero {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 16px;
        margin-bottom: 24px;
    }
    .td-hero-card {
        background: rgba(30,41,59,.7);
        border: 1px solid rgba(255,255,255,.08);
        border-radius: 14px;
        padding: 20px 16px;
        text-align: center;
    }
    .td-hero-card .label {
        font-size: 0.65rem;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.8px;
        margin-bottom: 8px;
    }
    .td-hero-card .value {
        font-size: clamp(1.1rem, 2.5vw, 1.5rem);
        font-weight: 700;
        color: #fff;
        line-height: 1.2;
    }
    .c-green { color: #34d399 !important; }
    .c-red   { color: #f87171 !important; }

    /* ── Section Card ── */
    .td-card {
        background: rgba(30,41,59,.6);
        border: 1px solid rgba(255,255,255,.07);
        border-radius: 14px;
        padding: 24px;
        margin-bottom: 20px;
    }
    .td-card-head {
        font-size: 0.72rem;
        font-weight: 700;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 1px;
        margin-bottom: 20px;
        padding-bottom: 12px;
        border-bottom: 1px solid rgba(255,255,255,.06);
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .td-card-head i {
        font-size: 0.8rem;
        color: #475569;
    }

    /* ── Two-Column Layout ── */
    .td-cols {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 0 40px;
    }
    .td-col {
        /* each column is independent */
    }
    .td-col:first-child {
        border-right: 1px solid rgba(255,255,255,.06);
        padding-right: 20px;
    }
    .td-col:last-child {
        padding-left: 20px;
    }

    /* ── Detail Row ── */
    .td-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 11px 0;
        border-bottom: 1px solid rgba(255,255,255,.04);
    }
    .td-col .td-row:last-child {
        border-bottom: none;
    }
    .td-lbl {
        font-size: 0.8rem;
        color: #94a3b8;
    }
    .td-val {
        font-size: 0.85rem;
        color: #f1f5f9;
        font-weight: 600;
        text-align: right;
    }
    .td-val.sm {
        font-size: 0.72rem;
        opacity: 0.65;
    }
    .td-val .pct {
        font-size: 0.62rem;
        opacity: 0.55;
        margin-left: 3px;
    }

    /* Full-width row (spans both columns) */
    .td-row-full {
        padding: 11px 0;
        border-top: 1px solid rgba(255,255,255,.04);
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-top: 0;
    }

    /* ── Timeline ── */
    .td-timeline {
        position: relative;
        padding-left: 28px;
    }
    .td-timeline::before {
        content: '';
        position: absolute;
        left: 7px;
        top: 12px;
        bottom: 12px;
        width: 2px;
        background: rgba(255,255,255,.08);
        border-radius: 2px;
    }
    .td-tl-item {
        position: relative;
        padding: 10px 0;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .td-tl-item::before {
        content: '';
        position: absolute;
        left: -24px;
        top: 50%;
        transform: translateY(-50%);
        width: 10px;
        height: 10px;
        border-radius: 50%;
        background: #334155;
        border: 2px solid #475569;
        transition: all .2s;
    }
    .td-tl-item.hit::before {
        background: #34d399;
        border-color: #34d399;
        box-shadow: 0 0 6px rgba(52,211,153,.3);
    }
    .td-tl-item.active::before {
        background: #22c55e;
        border-color: #22c55e;
        box-shadow: 0 0 8px rgba(34,197,94,.4);
        animation: tdPulse 1.5s ease-in-out infinite;
    }
    .td-tl-item.missed::before {
        background: rgba(255,255,255,.05);
        border-color: rgba(255,255,255,.12);
    }
    .td-tl-label {
        font-size: 0.82rem;
        color: #94a3b8;
    }
    .td-tl-value {
        font-size: 0.8rem;
        color: #e2e8f0;
        font-weight: 500;
    }
    .td-tl-value .tz {
        font-size: 0.6rem;
        color: #64748b;
        margin-left: 4px;
    }

    /* ── Close Reason ── */
    .td-reason-box {
        background: rgba(0,0,0,.2);
        border: 1px solid rgba(255,255,255,.05);
        border-radius: 10px;
        padding: 14px 18px;
        font-size: 0.85rem;
        color: #94a3b8;
        line-height: 1.5;
    }
    .td-reason-box i {
        margin-right: 8px;
        opacity: 0.5;
    }

    /* ── Edit History ── */
    .td-history-item {
        background: rgba(0,0,0,.15);
        border: 1px solid rgba(255,255,255,.05);
        border-radius: 10px;
        padding: 14px 16px;
        margin-bottom: 12px;
        transition: all 0.2s;
    }
    .td-history-item:last-child {
        margin-bottom: 0;
    }
    .td-history-item:hover {
        background: rgba(0,0,0,.25);
        border-color: rgba(255,255,255,.08);
    }
    .td-history-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 8px;
    }
    .td-history-field {
        font-size: 0.8rem;
        color: #60a5fa;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .td-history-field i {
        font-size: 0.7rem;
        opacity: 0.7;
    }
    .td-history-meta {
        font-size: 0.7rem;
        color: #64748b;
    }
    .td-history-change {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 0.85rem;
        margin-top: 6px;
    }
    .td-history-old {
        color: #f87171;
        font-weight: 500;
        padding: 4px 10px;
        background: rgba(239,68,68,.1);
        border-radius: 6px;
        border: 1px solid rgba(239,68,68,.2);
    }
    .td-history-arrow {
        color: #64748b;
        font-size: 0.8rem;
    }
    .td-history-new {
        color: #4ade80;
        font-weight: 500;
        padding: 4px 10px;
        background: rgba(34,197,94,.1);
        border-radius: 6px;
        border: 1px solid rgba(34,197,94,.2);
    }
    .td-history-empty {
        text-align: center;
        padding: 20px;
        color: #64748b;
        font-size: 0.85rem;
        font-style: italic;
    }

    /* ── Responsive ── */
    @media (max-width: 1024px) and (min-width: 769px) {
        .td-container {
            max-width: 100%;
            padding: 0 16px;
        }
        .td-hero {
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
        }
        .td-cols {
            grid-template-columns: 1fr;
            gap: 0;
        }
        .td-col:first-child {
            border-right: none;
            padding-right: 0;
            border-bottom: 1px solid rgba(255,255,255,.06);
            padding-bottom: 4px;
            margin-bottom: 4px;
        }
        .td-col:last-child {
            padding-left: 0;
        }
    }
    @media (max-width: 768px) {
        .td-hero {
            grid-template-columns: 1fr 1fr;
        }
    }
    @media (max-width: 640px) {
        .td-page { padding: 16px 0 32px; }
        .td-container { padding: 0 14px; }
        .td-header {
            flex-direction: column;
            align-items: flex-start;
        }
        .td-hero {
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }
        .td-hero-card { padding: 14px 10px; }
        .td-card { padding: 18px 14px; }
        .td-cols {
            grid-template-columns: 1fr;
            gap: 0;
        }
        .td-col:first-child {
            border-right: none;
            padding-right: 0;
            border-bottom: 1px solid rgba(255,255,255,.06);
            padding-bottom: 4px;
            margin-bottom: 4px;
        }
        .td-col:last-child {
            padding-left: 0;
        }
    }

    /* ── Edit Icon ── */
    .edit-icon {
        font-size: 0.7em;
        color: #64748b;
        cursor: pointer;
        margin-left: 8px;
        opacity: 0.6;
        transition: all 0.2s;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    .edit-icon:hover {
        color: #60a5fa;
        opacity: 1;
        transform: scale(1.1);
    }
    .td-hero-card .value {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
    }

    /* ── Edit Modal ── */
    .edit-overlay {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(0, 0, 0, 0.75);
        z-index: 9999;
        align-items: center;
        justify-content: center;
        backdrop-filter: blur(4px);
    }
    .edit-overlay.show {
        display: flex;
    }
    .edit-modal {
        background: linear-gradient(135deg, #1e293b, #0f172a);
        border: 1px solid rgba(255,255,255,.15);
        border-radius: 16px;
        max-width: 480px;
        width: 90%;
        max-height: 90vh;
        overflow: auto;
        box-shadow: 0 20px 60px rgba(0,0,0,.7);
        animation: modalSlideIn 0.3s ease-out;
    }
    @keyframes modalSlideIn {
        from { opacity: 0; transform: translateY(-30px); }
        to { opacity: 1; transform: translateY(0); }
    }
    .edit-modal-header {
        padding: 24px 24px 16px;
        border-bottom: 1px solid rgba(255,255,255,.08);
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .edit-modal-header h2 {
        font-size: 1.3rem;
        font-weight: 700;
        color: #fff;
        margin: 0;
    }
    .edit-modal-header .close-btn {
        background: transparent;
        border: none;
        color: #94a3b8;
        font-size: 1.8rem;
        cursor: pointer;
        line-height: 1;
        padding: 0;
        width: 32px;
        height: 32px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 8px;
        transition: all 0.2s;
    }
    .edit-modal-header .close-btn:hover {
        background: rgba(255,255,255,.05);
        color: #fff;
    }
    .edit-modal-body {
        padding: 24px;
    }
    .edit-field-group {
        margin-bottom: 20px;
    }
    .edit-field-group label {
        display: block;
        font-size: 0.85rem;
        font-weight: 600;
        color: #94a3b8;
        margin-bottom: 8px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .edit-field-group input {
        width: 100%;
        padding: 12px 16px;
        background: rgba(0,0,0,.3);
        border: 1px solid rgba(255,255,255,.1);
        border-radius: 10px;
        color: #fff;
        font-size: 1rem;
        font-family: inherit;
        transition: all 0.2s;
    }
    .edit-field-group input:focus {
        outline: none;
        border-color: #60a5fa;
        background: rgba(0,0,0,.4);
        box-shadow: 0 0 0 3px rgba(59,130,246,.1);
    }
    .edit-modal-footer {
        padding: 16px 24px 24px;
        display: flex;
        gap: 12px;
        justify-content: flex-end;
    }
    .edit-modal-footer button {
        padding: 10px 24px;
        border-radius: 10px;
        font-size: 0.9rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s;
        border: none;
        font-family: inherit;
    }
    .edit-modal-footer .btn-cancel {
        background: rgba(255,255,255,.05);
        color: #94a3b8;
    }
    .edit-modal-footer .btn-cancel:hover {
        background: rgba(255,255,255,.08);
        color: #fff;
    }
    .edit-modal-footer .btn-save {
        background: linear-gradient(135deg, #3b82f6, #2563eb);
        color: #fff;
    }
    .edit-modal-footer .btn-save:hover {
        background: linear-gradient(135deg, #2563eb, #1d4ed8);
        box-shadow: 0 4px 12px rgba(59,130,246,.3);
    }
    .edit-modal-footer .btn-save:disabled {
        opacity: 0.5;
        cursor: not-allowed;
    }
    .edit-error {
        background: rgba(239,68,68,.1);
        border: 1px solid rgba(239,68,68,.3);
        color: #f87171;
        padding: 12px 16px;
        border-radius: 8px;
        font-size: 0.85rem;
        margin-top: 12px;
        display: none;
    }
    .edit-error.show {
        display: block;
    }
    .edit-success {
        background: rgba(34,197,94,.1);
        border: 1px solid rgba(34,197,94,.3);
        color: #4ade80;
        padding: 12px 16px;
        border-radius: 8px;
        font-size: 0.85rem;
        margin-top: 12px;
        display: none;
    }
    .edit-success.show {
        display: block;
    }

    /* ── Pine Script Copy Button ── */
    .pine-btn {
        position: fixed;
        bottom: 24px;
        right: 24px;
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 12px 20px;
        background: linear-gradient(135deg, #1e293b, #0f172a);
        border: 1px solid rgba(59,130,246,.4);
        border-radius: 12px;
        color: #60a5fa;
        font-size: 0.82rem;
        font-weight: 600;
        cursor: pointer;
        z-index: 1000;
        transition: all 0.3s ease;
        box-shadow: 0 4px 20px rgba(0,0,0,.4);
        font-family: inherit;
    }
    .pine-btn:hover {
        background: linear-gradient(135deg, #1e3a5f, #0f172a);
        border-color: rgba(59,130,246,.7);
        color: #93c5fd;
        box-shadow: 0 4px 24px rgba(59,130,246,.2);
        transform: translateY(-2px);
    }
    .pine-btn.copied {
        border-color: rgba(34,197,94,.5);
        color: #4ade80;
        background: linear-gradient(135deg, #0f2a1e, #0f172a);
    }
    .pine-btn i {
        font-size: 1rem;
    }
    @media (max-width: 768px) {
        .pine-btn {
            bottom: calc(72px + env(safe-area-inset-bottom, 0px));
            right: 16px;
            padding: 10px 16px;
            font-size: 0.75rem;
            z-index: 1060;
        }
    }
</style>
@endsection

@section('content')
<?php
    $status = $trade['status'];
    $dirClass = strtolower($trade['direction']);
    $entryPrice = floatval($trade['actual_entry_price'] ?: $trade['entry_price']);

    // Format price helper
    if (!function_exists('fmtPrice')) {
        function fmtPrice($p) {
            $p = floatval($p);
            if ($p >= 1000) return number_format($p, 2);
            if ($p >= 1) return number_format($p, 4);
            if ($p >= 0.01) return number_format($p, 4);
            return rtrim(rtrim(number_format($p, 8), '0'), '.');
        }
    }

    // Duration string
    $parts = [];
    if ($duration->d > 0) $parts[] = $duration->d . 'd';
    if ($duration->h > 0) $parts[] = $duration->h . 'h';
    $parts[] = $duration->i . 'm';
    $durationStr = implode(' ', $parts);
    if ($isLive) $durationStr .= ' (ongoing)';

    // Close reason badge class
    $reasonClass = '';
    if (strpos($status, 'CLOSED_') === 0) {
        $reasonClass = strtolower(str_replace('CLOSED_', '', $status));
    }

    // Pine Script exit price logic (only for closed trades)
    $pineClosedStatuses = ['CLOSED_TP', 'CLOSED_TP2', 'CLOSED_SL', 'CLOSED_TRAILING', 'CLOSED_MANUAL'];
    $isPineClosed = in_array($status, $pineClosedStatuses);
    $pineExitPrice = 0;
    if ($isPineClosed) {
        switch ($status) {
            case 'CLOSED_TP':
                $pineExitPrice = floatval($trade['tp1_target_price']);
                break;
            case 'CLOSED_TP2':
                $pineExitPrice = floatval($trade['tp2_target_price']);
                break;
            case 'CLOSED_TRAILING':
            case 'CLOSED_MANUAL':
                $pineExitPrice = floatval($trade['current_sl_price']);
                break;
            case 'CLOSED_SL':
                $currentSl = floatval($trade['current_sl_price']);
                $originalSl = floatval($trade['sl_target_price']);
                if (strtolower($trade['direction']) === 'long') {
                    $pineExitPrice = min($currentSl, $originalSl);
                } else {
                    $pineExitPrice = max($currentSl, $originalSl);
                }
                break;
        }
        $pineT1 = $trade['position_opened_at'] ?: ($trade['order_filled_at'] ?: $trade['created_at']);
        $pineT2 = $trade['closed_at'];
        $pineData = [
            'symbol' => $trade['symbol'],
            't1' => (new DateTime($pineT1))->format('Y-m-d H:i:s'),
            't2' => (new DateTime($pineT2))->format('Y-m-d H:i:s'),
            'p1' => $entryPrice,
            'p2' => $pineExitPrice,
            'tp1' => floatval($trade['tp1_target_price']),
            'tp2' => floatval($trade['tp2_target_price']),
            'sl' => floatval($trade['sl_target_price']),
        ];
    }
?>
<div class="td-page">
    <div class="td-container">

        <a id="backToPortfolio" href="/portfolio" class="td-back"><i class="fa-solid fa-arrow-left"></i> Back to Portfolio</a>
        <script>
            (function() {
                var returnUrl = sessionStorage.getItem('portfolioReturnUrl');
                if (returnUrl) {
                    document.getElementById('backToPortfolio').href = returnUrl;
                }
            })();
        </script>

        <!-- ── Header ── -->
        <div class="td-header">
            <div class="td-header-left">
                <h1>
                    <?php echo htmlspecialchars($trade['symbol']); ?>
                    <span class="td-id">#<?php echo $trade['id']; ?></span>
                </h1>
                <span class="td-badge <?php echo $dirClass; ?>">
                    <?php echo strtoupper($trade['direction']); ?> (<?php echo strtoupper($trade['side']); ?>)
                </span>
            </div>
            <div>
                <?php if ($isLive): ?>
                    <span class="td-badge live"><span class="td-pulse"></span> LIVE</span>
                <?php elseif ($status == 'PENDING'): ?>
                    <span class="td-badge pending"><i class="fa-regular fa-clock"></i> PENDING</span>
                <?php elseif (strpos($status, 'CLOSED') === 0): ?>
                    <span class="td-badge-closed <?php echo $reasonClass; ?>">
                        <span>CLOSED</span>
                        <span class="reason"><?php echo str_replace('CLOSED_', '', $status); ?></span>
                    </span>
                <?php elseif ($status == 'FAILED'): ?>
                    <span class="td-badge failed"><i class="fa-solid fa-circle-xmark"></i> FAILED</span>
                <?php else: ?>
                    <span class="td-badge"><?php echo $status; ?></span>
                <?php endif; ?>
            </div>
        </div>

        <!-- ── Hero Stats ── -->
        <div class="td-hero">
            <div class="td-hero-card">
                <div class="label">PnL</div>
                <div class="value <?php echo $pnl >= 0 ? 'c-green' : 'c-red'; ?>" id="pnl-value">
                    <span>
                        <?php echo ($pnl >= 0 ? '+' : '') . number_format($pnl, 2); ?> <span style="font-size:0.7em;opacity:.7;">USDT</span>
                    </span>
                    <?php if ($isClosed): ?>
                        <i class="fa-solid fa-pen-to-square edit-icon" 
                           onclick="openEditModal('realized_pnl', 'PnL (USDT)', '<?php echo $pnl; ?>', 'number')"
                           title="Edit PnL"></i>
                    <?php endif; ?>
                </div>
            </div>
            <div class="td-hero-card">
                <div class="label">ROI</div>
                <div class="value <?php echo $pnlRoi >= 0 ? 'c-green' : 'c-red'; ?>" id="roi-value">
                    <span>
                        <?php echo ($pnlRoi >= 0 ? '+' : '') . number_format($pnlRoi, 2); ?>%
                    </span>
                    <?php if ($isClosed): ?>
                        <i class="fa-solid fa-pen-to-square edit-icon" 
                           onclick="openEditModal('current_roi', 'ROI (%)', '<?php echo $pnlRoi; ?>', 'number')"
                           title="Edit ROI"></i>
                    <?php endif; ?>
                </div>
            </div>
            <div class="td-hero-card">
                <div class="label">Duration</div>
                <div class="value"><?php echo $durationStr; ?></div>
            </div>
            <div class="td-hero-card">
                <div class="label">Margin</div>
                <div class="value"><?php echo number_format($margin, 2); ?> <span style="font-size:0.7em;opacity:.7;">USDT</span></div>
            </div>
        </div>

        <!-- ── Position Details ── -->
        <div class="td-card">
            <div class="td-card-head"><i class="fa-solid fa-chart-line"></i> Position Details</div>
            <div class="td-cols">
                <div class="td-col">
                    <div class="td-row">
                        <span class="td-lbl">Entry Price</span>
                        <span class="td-val"><?php echo fmtPrice($entryPrice); ?></span>
                    </div>
                    <div class="td-row">
                        <span class="td-lbl">Quantity</span>
                        <span class="td-val"><?php echo number_format(floatval($trade['quantity']), 4); ?></span>
                    </div>
                    <div class="td-row">
                        <span class="td-lbl">Exchange</span>
                        <span class="td-val">
                            <?php echo strtoupper($trade['exchange_name']);
                            if ($trade['exchange_nickname']) echo ' (' . htmlspecialchars($trade['exchange_nickname']) . ')'; ?>
                        </span>
                    </div>
                    <div class="td-row">
                        <span class="td-lbl">Confidence</span>
                        <span class="td-val"><?php echo $trade['confidence'] !== null ? number_format(floatval($trade['confidence']), 0) . '%' : '—'; ?></span>
                    </div>
                </div>
                <div class="td-col">
                    <div class="td-row">
                        <span class="td-lbl">Leverage</span>
                        <span class="td-val"><?php echo $trade['leverage']; ?>x</span>
                    </div>
                    <div class="td-row">
                        <span class="td-lbl">Position Value</span>
                        <span class="td-val"><?php echo number_format($entryPrice * floatval($trade['quantity']), 2); ?> USDT</span>
                    </div>
                    <div class="td-row">
                        <span class="td-lbl">Signal Source</span>
                        <span class="td-val"><?php echo $trade['signal_source'] ? htmlspecialchars($trade['signal_source']) : '—'; ?></span>
                    </div>
                    <div class="td-row">
                        <span class="td-lbl">Order ID</span>
                        <span class="td-val sm"><?php echo $trade['order_id'] ? htmlspecialchars(substr($trade['order_id'], -8)) : '—'; ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- ── Targets ── -->
        <div class="td-card">
            <div class="td-card-head"><i class="fa-solid fa-crosshairs"></i> Targets</div>
            <div class="td-cols">
                <div class="td-col">
                    <div class="td-row">
                        <span class="td-lbl">TP1 Price</span>
                        <span class="td-val c-green">
                            <?php echo fmtPrice($trade['tp1_target_price']); ?>
                            <span class="pct">(<?php echo number_format(floatval($trade['tp1_target_roi']), 0); ?>%)</span>
                        </span>
                    </div>
                    <div class="td-row">
                        <span class="td-lbl">Stop Loss</span>
                        <span class="td-val c-red">
                            <?php echo fmtPrice($trade['sl_target_price']); ?>
                            <span class="pct">(<?php echo number_format(floatval($trade['sl_target_roi']), 0); ?>%)</span>
                        </span>
                    </div>
                </div>
                <div class="td-col">
                    <div class="td-row">
                        <span class="td-lbl">TP2 Price</span>
                        <span class="td-val c-green">
                            <?php echo fmtPrice($trade['tp2_target_price']); ?>
                            <span class="pct">(<?php echo number_format(floatval($trade['tp2_target_roi']), 0); ?>%)</span>
                        </span>
                    </div>
                    <div class="td-row">
                        <span class="td-lbl">Current SL</span>
                        <span class="td-val c-red"><?php echo fmtPrice($trade['current_sl_price']); ?></span>
                    </div>
                </div>
            </div>
            <?php if ($trade['trailing_sl_active']): ?>
            <div class="td-row-full">
                <span class="td-lbl">Trailing SL</span>
                <span class="td-val" style="color:#fcd34d;">
                    Active
                    <?php if ($trade['trailing_sl_roi'] !== null): ?>
                        @ <?php echo number_format(floatval($trade['trailing_sl_roi']), 2); ?>% ROI
                    <?php endif; ?>
                </span>
            </div>
            <?php endif; ?>
        </div>

        <!-- ── Performance ── -->
        <div class="td-card">
            <div class="td-card-head"><i class="fa-solid fa-gauge-high"></i> Performance</div>
            <div class="td-cols">
                <div class="td-col">
                    <div class="td-row">
                        <span class="td-lbl">Highest ROI</span>
                        <span class="td-val <?php echo floatval($trade['highest_roi']) >= 0 ? 'c-green' : ''; ?>">
                            <?php echo $trade['highest_roi'] !== null ? number_format(floatval($trade['highest_roi']), 2) . '%' : '—'; ?>
                        </span>
                    </div>
                    <div class="td-row">
                        <span class="td-lbl">Max Drawdown</span>
                        <span class="td-val c-red">
                            <?php echo $trade['max_drawdown'] !== null && floatval($trade['max_drawdown']) != 0 ? number_format(floatval($trade['max_drawdown']), 2) . '%' : '—'; ?>
                        </span>
                    </div>
                    <div class="td-row">
                        <span class="td-lbl">Unrealized PnL</span>
                        <span class="td-val <?php echo floatval($trade['unrealized_pnl']) >= 0 ? 'c-green' : 'c-red'; ?>">
                            <?php echo number_format(floatval($trade['unrealized_pnl']), 4); ?> USDT
                        </span>
                    </div>
                    <div class="td-row">
                        <span class="td-lbl">Qty Remaining</span>
                        <span class="td-val"><?php echo number_format(floatval($trade['quantity_remaining']), 4); ?></span>
                    </div>
                </div>
                <div class="td-col">
                    <div class="td-row">
                        <span class="td-lbl">Lowest ROI</span>
                        <span class="td-val <?php echo floatval($trade['lowest_roi']) < 0 ? 'c-red' : ''; ?>">
                            <?php echo $trade['lowest_roi'] !== null ? number_format(floatval($trade['lowest_roi']), 2) . '%' : '—'; ?>
                        </span>
                    </div>
                    <div class="td-row">
                        <span class="td-lbl">Realized PnL</span>
                        <span class="td-val <?php echo floatval($trade['realized_pnl']) >= 0 ? 'c-green' : 'c-red'; ?>">
                            <?php echo number_format(floatval($trade['realized_pnl']), 4); ?> USDT
                        </span>
                    </div>
                    <div class="td-row">
                        <span class="td-lbl">Qty Closed</span>
                        <span class="td-val"><?php echo number_format(floatval($trade['quantity_closed']), 4); ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- ── Timeline ── -->
        <div class="td-card">
            <div class="td-card-head"><i class="fa-solid fa-clock-rotate-left"></i> Timeline</div>
            <div class="td-timeline">
                <?php
                    $events = [
                        ['label' => 'Signal Created', 'time' => $trade['created_at'], 'class' => 'hit'],
                        ['label' => 'Order Placed', 'time' => $trade['order_placed_at'], 'class' => $trade['order_placed_at'] ? 'hit' : 'missed'],
                        ['label' => 'Order Filled', 'time' => $trade['order_filled_at'], 'class' => $trade['order_filled_at'] ? 'hit' : 'missed'],
                        ['label' => 'Position Opened', 'time' => $trade['position_opened_at'], 'class' => $trade['position_opened_at'] ? 'hit' : 'missed'],
                        ['label' => 'TP1 Hit', 'time' => $trade['tp1_hit_at'], 'class' => $trade['tp1_hit_at'] ? 'hit' : 'missed'],
                        ['label' => 'TP2 Hit', 'time' => $trade['tp2_hit_at'], 'class' => $trade['tp2_hit_at'] ? 'hit' : 'missed'],
                        ['label' => 'Trade Closed', 'time' => $trade['closed_at'], 'class' => $trade['closed_at'] ? 'hit' : ($isLive ? 'active' : 'missed')],
                    ];
                    foreach ($events as $evt):
                ?>
                <div class="td-tl-item <?php echo $evt['class']; ?>">
                    <span class="td-tl-label"><?php echo $evt['label']; ?></span>
                    <span class="td-tl-value" <?php if ($evt['label'] == 'Trade Closed') echo 'id="closed-at-value"'; ?>>
                        <?php if ($evt['time']): ?>
                            <?php
                                $dt = new DateTime($evt['time']);
                                echo $dt->format('M d, Y  H:i:s');
                            ?>
                            <span class="tz">UTC</span>
                            <?php if ($evt['label'] == 'Trade Closed' && $isClosed): ?>
                                <i class="fa-solid fa-pen-to-square edit-icon" 
                                   onclick="openEditModal('closed_at', 'Closed At', '<?php echo $evt['time']; ?>', 'datetime-local')"
                                   title="Edit Close Time"
                                   style="margin-left: 8px;"></i>
                            <?php endif; ?>
                        <?php else: ?>
                            <span style="color:#475569;">—</span>
                        <?php endif; ?>
                    </span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- ── Close Reason ── -->
        <?php if ($trade['close_reason']): ?>
        <div class="td-card">
            <div class="td-card-head"><i class="fa-solid fa-comment-dots"></i> Close Reason</div>
            <div class="td-reason-box">
                <i class="fa-solid fa-quote-left"></i>
                <?php echo htmlspecialchars($trade['close_reason']); ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- ── Edit History ── -->
        <?php if (!empty($editHistory)): ?>
        <div class="td-card">
            <div class="td-card-head"><i class="fa-solid fa-clock-rotate-left"></i> Edit History</div>
            <?php foreach ($editHistory as $edit): ?>
                <?php
                    // Format field name for display
                    $fieldLabel = ucwords(str_replace('_', ' ', $edit['field_name']));
                    
                    // Format values for display
                    $oldValueFormatted = $edit['old_value'];
                    $newValueFormatted = $edit['new_value'];
                    
                    if ($edit['field_name'] === 'closed_at') {
                        $oldDt = new DateTime($edit['old_value']);
                        $newDt = new DateTime($edit['new_value']);
                        $oldValueFormatted = $oldDt->format('M d, Y H:i');
                        $newValueFormatted = $newDt->format('M d, Y H:i');
                    } elseif (in_array($edit['field_name'], ['realized_pnl', 'current_roi'])) {
                        $oldValueFormatted = number_format(floatval($edit['old_value']), 2);
                        $newValueFormatted = number_format(floatval($edit['new_value']), 2);
                        if ($edit['field_name'] === 'current_roi') {
                            $oldValueFormatted .= '%';
                            $newValueFormatted .= '%';
                        } else {
                            $oldValueFormatted .= ' USDT';
                            $newValueFormatted .= ' USDT';
                        }
                    }
                    
                    // Format timestamp
                    $editDt = new DateTime($edit['edited_at']);
                    $editTime = $editDt->format('M d, Y \a\t H:i');
                ?>
                <div class="td-history-item">
                    <div class="td-history-header">
                        <div class="td-history-field">
                            <i class="fa-solid fa-pen"></i>
                            <?php echo htmlspecialchars($fieldLabel); ?>
                        </div>
                        <div class="td-history-meta">
                            <?php echo htmlspecialchars($edit['username'] ?: 'Unknown'); ?> • <?php echo $editTime; ?> UTC
                        </div>
                    </div>
                    <div class="td-history-change">
                        <span class="td-history-old"><?php echo htmlspecialchars($oldValueFormatted); ?></span>
                        <i class="fa-solid fa-arrow-right td-history-arrow"></i>
                        <span class="td-history-new"><?php echo htmlspecialchars($newValueFormatted); ?></span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <?php if ($isPineClosed): ?>
        <button id="pinescriptBtn" class="pine-btn" data-pine="<?php echo htmlspecialchars(json_encode($pineData)); ?>">
            <i class="fa-solid fa-tree"></i>
            <span>Copy PineScript</span>
        </button>
        <script>
        (function() {
            var btn = document.getElementById('pinescriptBtn');
            if (!btn) return;

            function pf(v) {
                v = parseFloat(v);
                if (v >= 1000) return v.toFixed(2);
                if (v >= 1) return v.toFixed(4);
                if (v >= 0.01) return v.toFixed(6);
                return parseFloat(v.toFixed(8)).toString();
            }

            btn.addEventListener('click', function() {
                var d = JSON.parse(this.dataset.pine);
                var s = '//@version=6\n'
                    + 'indicator("' + d.symbol + '", overlay=true)\n'
                    + 't1=timestamp("' + d.t1 + '"),t2=timestamp("' + d.t2 + '"),p1=' + pf(d.p1) + ',p2=' + pf(d.p2) + ',tp1=' + pf(d.tp1) + ',tp2=' + pf(d.tp2) + ',sl=' + pf(d.sl) + '\n'
                    + 'var box b=na,var line l=na,var line l1=na,var line l2=na,var line l3=na,var label lb1=na,var label lb2=na,var label lb3=na\n'
                    + 'if na(b)\n'
                    + '    b:=box.new(t1,p1,t2,p2,xloc=xloc.bar_time,border_color=color.blue,border_width=2,bgcolor=color.new(color.blue,90))\n'
                    + '    l:=line.new(t1,p1,t2,p2,xloc=xloc.bar_time,width=2,color=color.blue)\n'
                    + '    l1:=line.new(t1,tp1,t2,tp1,xloc=xloc.bar_time,width=2,color=color.green)\n'
                    + '    lb1:=label.new(t2,tp1,"TP1",xloc=xloc.bar_time,style=label.style_label_left,color=color.green,textcolor=color.white)\n'
                    + '    l2:=line.new(t1,tp2,t2,tp2,xloc=xloc.bar_time,width=2,color=color.green)\n'
                    + '    lb2:=label.new(t2,tp2,"TP2",xloc=xloc.bar_time,style=label.style_label_left,color=color.green,textcolor=color.white)\n'
                    + '    l3:=line.new(t1,sl,t2,sl,xloc=xloc.bar_time,width=2,color=color.red)\n'
                    + '    lb3:=label.new(t2,sl,"SL",xloc=xloc.bar_time,style=label.style_label_left,color=color.red,textcolor=color.white)\n';

                var self = this;
                navigator.clipboard.writeText(s).then(function() {
                    self.classList.add('copied');
                    self.querySelector('span').textContent = 'Copied!';
                    self.querySelector('i').className = 'fa-solid fa-check';
                    setTimeout(function() {
                        self.classList.remove('copied');
                        self.querySelector('span').textContent = 'Copy PineScript';
                        self.querySelector('i').className = 'fa-solid fa-tree';
                    }, 2000);
                });
            });
        })();
        </script>
        <?php endif; ?>

        <!-- ── Edit Field Modal ── -->
        <div id="editFieldModal" class="edit-overlay" onclick="closeOnBackdrop(event)">
            <div class="edit-modal" onclick="event.stopPropagation()">
                <div class="edit-modal-header">
                    <h2 id="editModalTitle">Edit Field</h2>
                    <button class="close-btn" onclick="closeEditModal()">&times;</button>
                </div>
                <div class="edit-modal-body">
                    <div class="edit-field-group">
                        <label id="editFieldLabel">Value</label>
                        <input type="text" id="editFieldInput" />
                    </div>
                    <div id="editError" class="edit-error"></div>
                    <div id="editSuccess" class="edit-success"></div>
                </div>
                <div class="edit-modal-footer">
                    <button class="btn-cancel" onclick="closeEditModal()">Cancel</button>
                    <button class="btn-save" id="btnSaveEdit" onclick="saveFieldEdit()">Save Changes</button>
                </div>
            </div>
        </div>

        <script>
        // Edit field modal functionality
        let currentEditField = null;

        function openEditModal(fieldName, fieldLabel, currentValue, inputType) {
            currentEditField = fieldName;
            
            // Set modal title and label
            document.getElementById('editModalTitle').textContent = 'Edit ' + fieldLabel;
            document.getElementById('editFieldLabel').textContent = fieldLabel;
            
            // Set input type and value
            const input = document.getElementById('editFieldInput');
            input.type = inputType;
            
            // For datetime-local, convert MySQL datetime to HTML5 format
            if (inputType === 'datetime-local' && currentValue) {
                // Convert "YYYY-MM-DD HH:MM:SS" to "YYYY-MM-DDTHH:MM"
                currentValue = currentValue.replace(' ', 'T').substring(0, 16);
            }
            
            input.value = currentValue;
            
            // Show modal
            document.getElementById('editFieldModal').classList.add('show');
            input.focus();
            
            // Clear any previous messages
            document.getElementById('editError').classList.remove('show');
            document.getElementById('editSuccess').classList.remove('show');
        }

        function closeEditModal() {
            document.getElementById('editFieldModal').classList.remove('show');
            currentEditField = null;
        }

        function closeOnBackdrop(event) {
            if (event.target.id === 'editFieldModal') {
                closeEditModal();
            }
        }

        function saveFieldEdit() {
            const input = document.getElementById('editFieldInput');
            const newValue = input.value.trim();
            const errorDiv = document.getElementById('editError');
            const successDiv = document.getElementById('editSuccess');
            const saveBtn = document.getElementById('btnSaveEdit');
            
            // Clear previous messages
            errorDiv.classList.remove('show');
            successDiv.classList.remove('show');
            
            // Validate input
            if (!newValue) {
                errorDiv.textContent = 'Please enter a value';
                errorDiv.classList.add('show');
                return;
            }
            
            // Disable save button
            saveBtn.disabled = true;
            saveBtn.textContent = 'Saving...';
            
            // Prepare form data
            const formData = new URLSearchParams();
            formData.append('trade_id', <?php echo $trade['id']; ?>);
            formData.append('field_name', currentEditField);
            formData.append('new_value', newValue);
            
            // Send update request
            fetch('/api/portfolio/trade/update', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Update the DOM with new value
                    updateFieldDisplay(currentEditField, data.value, data.formatted_value);
                    
                    // Show success message
                    successDiv.textContent = 'Successfully updated!';
                    successDiv.classList.add('show');
                    
                    // Close modal after short delay
                    setTimeout(() => {
                        closeEditModal();
                    }, 1000);
                } else {
                    // Show error message
                    errorDiv.textContent = data.error || 'Failed to update field';
                    errorDiv.classList.add('show');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                errorDiv.textContent = 'Network error. Please try again.';
                errorDiv.classList.add('show');
            })
            .finally(() => {
                // Re-enable save button
                saveBtn.disabled = false;
                saveBtn.textContent = 'Save Changes';
            });
        }

        function updateFieldDisplay(fieldName, rawValue, formattedValue) {
            if (fieldName === 'realized_pnl') {
                const pnlElement = document.getElementById('pnl-value');
                const sign = rawValue >= 0 ? '+' : '';
                const colorClass = rawValue >= 0 ? 'c-green' : 'c-red';
                
                // Update classes
                pnlElement.className = 'value ' + colorClass;
                
                // Update content (preserve the edit icon)
                const editIcon = pnlElement.querySelector('.edit-icon');
                pnlElement.innerHTML = '<span>' + sign + formattedValue + ' <span style="font-size:0.7em;opacity:.7;">USDT</span></span>';
                if (editIcon) {
                    pnlElement.appendChild(editIcon);
                }
            } 
            else if (fieldName === 'current_roi') {
                const roiElement = document.getElementById('roi-value');
                const sign = rawValue >= 0 ? '+' : '';
                const colorClass = rawValue >= 0 ? 'c-green' : 'c-red';
                
                // Update classes
                roiElement.className = 'value ' + colorClass;
                
                // Update content (preserve the edit icon)
                const editIcon = roiElement.querySelector('.edit-icon');
                roiElement.innerHTML = '<span>' + sign + formattedValue + '%</span>';
                if (editIcon) {
                    roiElement.appendChild(editIcon);
                }
            }
            else if (fieldName === 'closed_at') {
                const closedAtElement = document.getElementById('closed-at-value');
                
                // Update content (preserve edit icon and UTC label)
                const editIcon = closedAtElement.querySelector('.edit-icon');
                closedAtElement.innerHTML = formattedValue + ' <span class="tz">UTC</span>';
                if (editIcon) {
                    closedAtElement.appendChild(editIcon);
                }
            }
        }

        // Allow Enter key to save
        document.getElementById('editFieldInput').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                saveFieldEdit();
            }
        });

        // Allow Escape key to close
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && document.getElementById('editFieldModal').classList.contains('show')) {
                closeEditModal();
            }
        });
        </script>

    </div>
</div>
@endsection
