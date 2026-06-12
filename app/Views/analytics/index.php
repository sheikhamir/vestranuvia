@extends('layouts/main')

@section('title')
Analytics
@endsection

@section('styles')
<style>
    /* ---------------------------------------------------------- */
    /* Page shell                                                  */
    /* ---------------------------------------------------------- */
    .analytics-page {
        min-height: 100vh;
        padding: var(--space-6) 0 var(--space-10);
        background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
    }

    .container {
        max-width: 1400px;
        margin: 0 auto;
        padding: 0 var(--space-4);
    }

    /* ---------------------------------------------------------- */
    /* Page header                                                 */
    /* ---------------------------------------------------------- */
    .page-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: var(--space-6);
        flex-wrap: wrap;
        gap: var(--space-4);
    }

    .page-header h1 {
        font-size: clamp(1.75rem, 4vw, 2.5rem);
        font-weight: 800;
        color: var(--white, #fff);
        margin: 0 0 4px 0;
        display: flex;
        align-items: center;
        gap: var(--space-3);
    }

    .page-header p {
        color: var(--color-text-secondary, #94a3b8);
        font-size: var(--text-sm, 0.875rem);
        margin: 0;
    }

    /* ---------------------------------------------------------- */
    /* Filter bar                                                  */
    /* ---------------------------------------------------------- */
    .filter-bar {
        background: rgba(30, 41, 59, 0.8);
        border: 1px solid rgba(255,255,255,0.08);
        border-radius: 12px;
        padding: 16px 20px;
        display: flex;
        align-items: center;
        gap: 20px;
        flex-wrap: wrap;
        margin-bottom: var(--space-8, 2rem);
        position: sticky;
        top: 70px;
        z-index: 100;
        backdrop-filter: blur(8px);
    }

    .filter-label {
        font-size: 0.8rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: var(--color-text-secondary, #94a3b8);
    }

    .group-toggle {
        display: flex;
        background: rgba(255,255,255,0.05);
        border-radius: 8px;
        padding: 3px;
        gap: 2px;
    }

    .group-btn {
        padding: 6px 18px;
        border: none;
        border-radius: 6px;
        background: transparent;
        color: var(--color-text-secondary, #94a3b8);
        font-size: 0.875rem;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.18s ease;
    }

    .group-btn.active,
    .group-btn:hover {
        background: rgba(99, 102, 241, 0.25);
        color: #a5b4fc;
    }

    .group-btn.active {
        background: rgba(99, 102, 241, 0.35);
        color: #c7d2fe;
        font-weight: 600;
    }

    .date-range {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .date-range input[type="date"] {
        background: rgba(255,255,255,0.06);
        border: 1px solid rgba(255,255,255,0.12);
        border-radius: 8px;
        color: #e2e8f0;
        padding: 6px 10px;
        font-size: 0.875rem;
        cursor: pointer;
        outline: none;
        transition: border-color 0.18s;
    }

    .date-range input[type="date"]::-webkit-calendar-picker-indicator {
        filter: invert(0.7);
        cursor: pointer;
    }

    .date-range input[type="date"]:focus {
        border-color: rgba(99,102,241,0.6);
    }

    .date-range span {
        color: var(--color-text-secondary, #94a3b8);
        font-size: 0.8rem;
    }

    .btn-apply {
        padding: 7px 20px;
        background: rgba(99, 102, 241, 0.3);
        border: 1px solid rgba(99, 102, 241, 0.5);
        border-radius: 8px;
        color: #c7d2fe;
        font-size: 0.875rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.18s ease;
    }

    .btn-apply:hover {
        background: rgba(99, 102, 241, 0.5);
        border-color: rgba(99, 102, 241, 0.8);
    }

    .btn-apply:disabled {
        opacity: 0.5;
        cursor: not-allowed;
    }

    /* ---------------------------------------------------------- */
    /* Section headers                                             */
    /* ---------------------------------------------------------- */
    .section-title {
        font-size: 1.15rem;
        font-weight: 700;
        color: var(--white, #fff);
        margin: 0 0 16px 0;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .section-title .section-icon {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.9rem;
    }

    .section-title .section-icon.green  { background: rgba(16,185,129,0.15); color: #34d399; }
    .section-title .section-icon.red    { background: rgba(239,68,68,0.15);  color: #f87171; }
    .section-title .section-icon.purple { background: rgba(168,85,247,0.15); color: #c084fc; }

    .section-divider {
        border: none;
        border-top: 1px solid rgba(255,255,255,0.07);
        margin: 36px 0 28px;
    }

    /* ---------------------------------------------------------- */
    /* Chart cards grid                                            */
    /* ---------------------------------------------------------- */
    .charts-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(580px, 1fr));
        gap: 20px;
    }

    .charts-grid.three-col {
        grid-template-columns: repeat(auto-fill, minmax(420px, 1fr));
    }

    .chart-card {
        background: rgba(30, 41, 59, 0.6);
        border: 1px solid rgba(255,255,255,0.08);
        border-radius: 14px;
        padding: 20px 22px 16px;
        position: relative;
        transition: border-color 0.2s;
    }

    .chart-card:hover {
        border-color: rgba(99,102,241,0.25);
    }

    .chart-card-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 14px;
    }

    .chart-card-title {
        font-size: 0.9rem;
        font-weight: 700;
        color: var(--white, #fff);
        margin: 0 0 3px 0;
    }

    .chart-card-subtitle {
        font-size: 0.75rem;
        color: var(--color-text-secondary, #94a3b8);
        margin: 0;
    }

    .chart-badge {
        font-size: 0.7rem;
        font-weight: 700;
        padding: 3px 9px;
        border-radius: 20px;
        letter-spacing: 0.04em;
    }

    .badge-green  { background: rgba(16,185,129,0.15);  color: #34d399; border: 1px solid rgba(16,185,129,0.25); }
    .badge-blue   { background: rgba(59,130,246,0.15);  color: #60a5fa; border: 1px solid rgba(59,130,246,0.25); }
    .badge-red    { background: rgba(239,68,68,0.15);   color: #f87171; border: 1px solid rgba(239,68,68,0.25); }
    .badge-yellow { background: rgba(245,158,11,0.15);  color: #fbbf24; border: 1px solid rgba(245,158,11,0.25); }
    .badge-purple { background: rgba(168,85,247,0.15);  color: #c084fc; border: 1px solid rgba(168,85,247,0.25); }

    .chart-wrap {
        position: relative;
        height: 240px;
    }

    .chart-wrap.tall {
        height: 280px;
    }

    .chart-wrap.pie {
        height: 320px;
    }

    /* ---------------------------------------------------------- */
    /* Loading / empty states                                      */
    /* ---------------------------------------------------------- */
    .loading-overlay {
        display: none;
        position: fixed;
        top: 0; left: 0;
        width: 100%; height: 100%;
        background: rgba(0,0,0,0.45);
        z-index: 9999;
        align-items: center;
        justify-content: center;
    }

    .loading-overlay.visible {
        display: flex;
    }

    .loading-spinner {
        width: 40px;
        height: 40px;
        border: 3px solid rgba(99,102,241,0.3);
        border-top-color: #6366f1;
        border-radius: 50%;
        animation: spin 0.7s linear infinite;
    }

    @keyframes spin { to { transform: rotate(360deg); } }

    .no-data-msg {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        height: 100%;
        color: var(--color-text-secondary, #94a3b8);
        font-size: 0.82rem;
        gap: 8px;
    }

    /* ---------------------------------------------------------- */
    /* Trade detail table                                          */
    /* ---------------------------------------------------------- */
    .trade-detail-section {
        margin-top: 0;
    }

    .trade-table-wrap {
        overflow-x: auto;
        border-radius: 12px;
        border: 1px solid rgba(255,255,255,0.08);
        background: rgba(30,41,59,0.6);
        margin-top: 20px;
    }

    .trade-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.85rem;
    }

    .trade-table thead tr {
        background: rgba(255,255,255,0.04);
        border-bottom: 1px solid rgba(255,255,255,0.1);
    }

    .trade-table th {
        padding: 11px 14px;
        text-align: left;
        font-size: 0.75rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #64748b;
        cursor: pointer;
        user-select: none;
        white-space: nowrap;
    }

    .trade-table th:hover { color: #94a3b8; }

    .trade-table th .sort-icon {
        margin-left: 5px;
        opacity: 0.35;
        font-size: 0.65rem;
    }

    .trade-table th.sorted-asc .sort-icon,
    .trade-table th.sorted-desc .sort-icon {
        opacity: 1;
        color: #6366f1;
    }

    .trade-table tbody tr {
        border-bottom: 1px solid rgba(255,255,255,0.05);
        transition: background 0.12s;
    }

    .trade-table tbody tr:last-child { border-bottom: none; }
    .trade-table tbody tr:hover { background: rgba(99,102,241,0.06); }

    .trade-table td {
        padding: 10px 14px;
        color: #cbd5e1;
        white-space: nowrap;
    }

    .trade-table td.symbol-cell {
        font-weight: 700;
        color: #e2e8f0;
    }

    .trade-table td .dir-tag {
        font-size: 0.7rem;
        font-weight: 700;
        padding: 2px 7px;
        border-radius: 4px;
        margin-left: 6px;
    }

    .dir-long  { background: rgba(16,185,129,0.15); color: #34d399; }
    .dir-short { background: rgba(239,68,68,0.15);  color: #f87171; }

    .val-pos { color: #34d399; font-weight: 600; }
    .val-neg { color: #f87171; font-weight: 600; }
    .val-null { color: #475569; font-style: italic; }

    .table-meta {
        font-size: 0.78rem;
        color: #64748b;
        margin-bottom: 8px;
    }

    .table-search {
        background: rgba(255,255,255,0.05);
        border: 1px solid rgba(255,255,255,0.1);
        border-radius: 8px;
        color: #e2e8f0;
        padding: 7px 12px;
        font-size: 0.85rem;
        outline: none;
        width: 220px;
        transition: border-color 0.18s;
    }

    .table-search:focus { border-color: rgba(99,102,241,0.5); }

    .table-toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 10px;
    }

    .table-empty {
        text-align: center;
        padding: 40px 20px;
        color: #475569;
        font-size: 0.85rem;
    }

    /* ---------------------------------------------------------- */
    /* Sub-group row                                               */
    /* ---------------------------------------------------------- */
    .sub-group-row {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }

    .sub-group-row .filter-label {
        white-space: nowrap;
    }

    .sub-group-toggle {
        display: flex;
        background: rgba(255,255,255,0.04);
        border: 1px solid rgba(255,255,255,0.07);
        border-radius: 8px;
        padding: 3px;
        gap: 2px;
    }

    .sub-btn {
        padding: 5px 14px;
        border: none;
        border-radius: 5px;
        background: transparent;
        color: var(--color-text-secondary, #94a3b8);
        font-size: 0.8rem;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.18s ease;
    }

    .sub-btn.active,
    .sub-btn:hover {
        background: rgba(99,102,241,0.2);
        color: #a5b4fc;
    }

    .sub-btn.active {
        background: rgba(99,102,241,0.3);
        color: #c7d2fe;
        font-weight: 600;
    }

    .filter-separator {
        width: 1px;
        height: 28px;
        background: rgba(255,255,255,0.1);
        flex-shrink: 0;
    }

    /* ---------------------------------------------------------- */
    /* Mobile: hide desktop filter bar, show FAB                  */
    /* ---------------------------------------------------------- */
    .mobile-filter-fab {
        display: none;
    }

    .mobile-filter-drawer {
        display: none;
    }

    @media (max-width: 768px) {
        /* Hide sticky desktop bar */
        .filter-bar {
            display: none !important;
        }

        /* Show FAB */
        .mobile-filter-fab {
            display: flex;
            align-items: center;
            gap: 8px;
            position: fixed;
            bottom: calc(64px + env(safe-area-inset-bottom, 0px) + 16px);
            right: 18px;
            z-index: 1100;
            padding: 12px 18px;
            background: #6366f1;
            border: none;
            border-radius: 50px;
            color: #fff;
            font-size: 0.9rem;
            font-weight: 700;
            box-shadow: 0 4px 24px rgba(99,102,241,0.45);
            cursor: pointer;
            transition: background 0.18s, transform 0.15s;
        }

        .mobile-filter-fab:active {
            transform: scale(0.95);
        }

        /* Drawer backdrop */
        .mobile-filter-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.55);
            z-index: 1060;
        }

        .mobile-filter-backdrop.open {
            display: block;
        }

        /* Drawer panel */
        .mobile-filter-drawer {
            display: block;
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: #1e293b;
            border-top: 1px solid rgba(255,255,255,0.1);
            border-radius: 20px 20px 0 0;
            padding: 0 0 calc(env(safe-area-inset-bottom, 0px) + 16px);
            z-index: 1100;
            transform: translateY(100%);
            transition: transform 0.3s cubic-bezier(0.32,0.72,0,1);
            max-height: 85vh;
            overflow-y: auto;
        }

        .mobile-filter-drawer.open {
            transform: translateY(0);
        }

        .drawer-handle {
            width: 40px;
            height: 4px;
            background: rgba(255,255,255,0.2);
            border-radius: 2px;
            margin: 12px auto 0;
        }

        .drawer-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 14px 20px 10px;
            border-bottom: 1px solid rgba(255,255,255,0.07);
        }

        .drawer-title {
            font-size: 1rem;
            font-weight: 700;
            color: #fff;
        }

        .drawer-close {
            background: transparent;
            border: none;
            color: #94a3b8;
            font-size: 1.2rem;
            cursor: pointer;
            padding: 4px 8px;
        }

        .drawer-body {
            padding: 18px 20px 24px;
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .drawer-section-label {
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #64748b;
            margin-bottom: 8px;
        }

        .drawer-group-toggle {
            display: flex;
            background: rgba(255,255,255,0.05);
            border-radius: 8px;
            padding: 3px;
            gap: 2px;
        }

        .drawer-group-btn {
            flex: 1;
            padding: 9px 8px;
            border: none;
            border-radius: 6px;
            background: transparent;
            color: #94a3b8;
            font-size: 0.875rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.18s;
            text-align: center;
        }

        .drawer-group-btn.active {
            background: rgba(99,102,241,0.35);
            color: #c7d2fe;
            font-weight: 700;
        }

        .drawer-sub-toggle {
            display: flex;
            flex-wrap: wrap;
            background: rgba(255,255,255,0.04);
            border: 1px solid rgba(255,255,255,0.07);
            border-radius: 8px;
            padding: 3px;
            gap: 2px;
        }

        .drawer-sub-btn {
            flex: 1;
            min-width: 60px;
            padding: 8px 6px;
            border: none;
            border-radius: 5px;
            background: transparent;
            color: #94a3b8;
            font-size: 0.8rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.18s;
            text-align: center;
        }

        .drawer-sub-btn.active {
            background: rgba(99,102,241,0.3);
            color: #c7d2fe;
            font-weight: 700;
        }

        .drawer-dates {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .drawer-date-row {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .drawer-date-row label {
            font-size: 0.8rem;
            color: #94a3b8;
            width: 36px;
            flex-shrink: 0;
        }

        .drawer-date-row input[type="date"] {
            flex: 1;
            background: rgba(255,255,255,0.06);
            border: 1px solid rgba(255,255,255,0.12);
            border-radius: 8px;
            color: #e2e8f0;
            padding: 9px 10px;
            font-size: 0.9rem;
            outline: none;
        }

        .drawer-date-row input[type="date"]::-webkit-calendar-picker-indicator {
            filter: invert(0.7);
        }

        .btn-apply-drawer {
            width: 100%;
            padding: 13px;
            background: rgba(99,102,241,0.35);
            border: 1px solid rgba(99,102,241,0.5);
            border-radius: 10px;
            color: #c7d2fe;
            font-size: 0.95rem;
            font-weight: 700;
            cursor: pointer;
            transition: background 0.18s;
        }

        .btn-apply-drawer:active {
            background: rgba(99,102,241,0.55);
        }

        /* Charts: single column, full width */
        .charts-grid,
        .charts-grid.three-col {
            grid-template-columns: 1fr !important;
        }

        .chart-wrap,
        .chart-wrap.tall {
            height: 220px !important;
        }

        .chart-wrap.pie {
            height: 260px !important;
        }

        .analytics-page {
            padding: var(--space-4, 1rem) 0 100px !important;
        }

        .container {
            padding: 0 12px !important;
        }

        .page-header h1 {
            font-size: 1.5rem !important;
        }
    }
</style>
@endsection

@section('content')
<?php
$groupBy  = htmlspecialchars($groupBy);
$fromDate = htmlspecialchars($from);
$toDate   = htmlspecialchars($to);
?>

<div class="loading-overlay" id="loadingOverlay">
    <div class="loading-spinner"></div>
</div>

<div class="analytics-page">
    <div class="container">

        <!-- Page header -->
        <div class="page-header">
            <div>
                <h1>
                    <i class="fa-solid fa-chart-bar" style="color:#6366f1;font-size:1.6rem;"></i>
                    Analytics
                </h1>
                <p>Performance metrics across all your closed trades</p>
            </div>
        </div>

        <!-- Filter bar (desktop) -->
        <div class="filter-bar">
            <span class="filter-label">Group by</span>
            <div class="group-toggle">
                <button class="group-btn <?php echo $groupBy === 'day'   ? 'active' : ''; ?>" data-group="day">Day</button>
                <button class="group-btn <?php echo $groupBy === 'week'  ? 'active' : ''; ?>" data-group="week">Week</button>
                <button class="group-btn <?php echo $groupBy === 'month' ? 'active' : ''; ?>" data-group="month">Month</button>
            </div>

            <div class="filter-separator"></div>

            <div class="sub-group-row" id="subGroupRow">
                <span class="filter-label">View as</span>
                <div class="sub-group-toggle" id="subGroupToggle">
                    <!-- populated by JS -->
                </div>
            </div>

            <div class="filter-separator"></div>

            <div class="date-range">
                <span class="filter-label">From</span>
                <input type="date" id="filterFrom" value="<?php echo $fromDate; ?>">
                <span>→</span>
                <input type="date" id="filterTo" value="<?php echo $toDate; ?>">
            </div>

            <button class="btn-apply" id="applyFilter">
                <i class="fa-solid fa-filter" style="margin-right:6px;font-size:0.8rem;"></i>Apply
            </button>
        </div>

        <!-- Mobile: floating Filters button -->
        <button class="mobile-filter-fab" id="mobileFilterFab" aria-label="Open filters">
            <i class="fa-solid fa-sliders"></i>
            Filters
        </button>

        <!-- Mobile: backdrop -->
        <div class="mobile-filter-backdrop" id="mobileFilterBackdrop"></div>

        <!-- Mobile: bottom drawer -->
        <div class="mobile-filter-drawer" id="mobileFilterDrawer">
            <div class="drawer-handle"></div>
            <div class="drawer-header">
                <span class="drawer-title"><i class="fa-solid fa-sliders" style="color:#6366f1;margin-right:8px;"></i>Filters</span>
                <button class="drawer-close" id="drawerClose" aria-label="Close"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <div class="drawer-body">
                <div>
                    <p class="drawer-section-label">Group by</p>
                    <div class="drawer-group-toggle">
                        <button class="drawer-group-btn <?php echo $groupBy === 'day'   ? 'active' : ''; ?>" data-group="day">Day</button>
                        <button class="drawer-group-btn <?php echo $groupBy === 'week'  ? 'active' : ''; ?>" data-group="week">Week</button>
                        <button class="drawer-group-btn <?php echo $groupBy === 'month' ? 'active' : ''; ?>" data-group="month">Month</button>
                    </div>
                </div>
                <div>
                    <p class="drawer-section-label">View as</p>
                    <div class="drawer-sub-toggle" id="drawerSubToggle">
                        <!-- populated by JS -->
                    </div>
                </div>
                <div>
                    <p class="drawer-section-label">Date range</p>
                    <div class="drawer-dates">
                        <div class="drawer-date-row">
                            <label>From</label>
                            <input type="date" id="drawerFrom" value="<?php echo $fromDate; ?>">
                        </div>
                        <div class="drawer-date-row">
                            <label>To</label>
                            <input type="date" id="drawerTo" value="<?php echo $toDate; ?>">
                        </div>
                    </div>
                </div>
                <button class="btn-apply-drawer" id="applyFilterDrawer">
                    <i class="fa-solid fa-filter" style="margin-right:6px;"></i>Apply Filters
                </button>
            </div>
        </div>

        <!-- ================================================ -->
        <!-- SECTION 1: PnL                                   -->
        <!-- ================================================ -->
        <h2 class="section-title">
            <span class="section-icon green"><i class="fa-solid fa-dollar-sign"></i></span>
            PnL Performance
        </h2>

        <div class="charts-grid">

            <!-- G1: Max PnL per period -->
            <div class="chart-card">
                <div class="chart-card-header">
                    <div>
                        <p class="chart-card-title">Max PnL per Period</p>
                        <p class="chart-card-subtitle">Highest single-trade PnL within each period</p>
                    </div>
                    <span class="chart-badge badge-green">G1</span>
                </div>
                <div class="chart-wrap"><canvas id="g1Chart"></canvas></div>
            </div>

            <!-- G2: Max PnL per pair -->
            <div class="chart-card">
                <div class="chart-card-header">
                    <div>
                        <p class="chart-card-title">Max PnL per Pair</p>
                        <p class="chart-card-subtitle">Best single-trade PnL grouped by symbol (top 20)</p>
                    </div>
                    <span class="chart-badge badge-green">G2</span>
                </div>
                <div class="chart-wrap tall"><canvas id="g2Chart"></canvas></div>
            </div>

            <!-- G3: Avg PnL per period -->
            <div class="chart-card">
                <div class="chart-card-header">
                    <div>
                        <p class="chart-card-title">Average PnL per Period</p>
                        <p class="chart-card-subtitle">Mean PnL across all closed trades per period</p>
                    </div>
                    <span class="chart-badge badge-blue">G3</span>
                </div>
                <div class="chart-wrap"><canvas id="g3Chart"></canvas></div>
            </div>

            <!-- G4: Avg ROI per period -->
            <div class="chart-card">
                <div class="chart-card-header">
                    <div>
                        <p class="chart-card-title">Average ROI per Period</p>
                        <p class="chart-card-subtitle">Mean return on investment across trades per period</p>
                    </div>
                    <span class="chart-badge badge-blue">G4</span>
                </div>
                <div class="chart-wrap"><canvas id="g4Chart"></canvas></div>
            </div>

            <!-- G5: Max ROI per period -->
            <div class="chart-card">
                <div class="chart-card-header">
                    <div>
                        <p class="chart-card-title">Max ROI per Period</p>
                        <p class="chart-card-subtitle">Peak ROI achieved in each period</p>
                    </div>
                    <span class="chart-badge badge-green">G5</span>
                </div>
                <div class="chart-wrap"><canvas id="g5Chart"></canvas></div>
            </div>

            <!-- G6: Max ROI per pair -->
            <div class="chart-card">
                <div class="chart-card-header">
                    <div>
                        <p class="chart-card-title">Max ROI per Pair</p>
                        <p class="chart-card-subtitle">Best ROI per symbol (top 20)</p>
                    </div>
                    <span class="chart-badge badge-green">G6</span>
                </div>
                <div class="chart-wrap tall"><canvas id="g6Chart"></canvas></div>
            </div>

            <!-- G7: Avg ROI filtered -->
            <div class="chart-card">
                <div class="chart-card-header">
                    <div>
                        <p class="chart-card-title">Average ROI — Filtered Range</p>
                        <p class="chart-card-subtitle">Average ROI with trade count overlay for the selected window</p>
                    </div>
                    <span class="chart-badge badge-purple">G7</span>
                </div>
                <div class="chart-wrap"><canvas id="g7Chart"></canvas></div>
            </div>

        </div>

        <hr class="section-divider">

        <!-- ================================================ -->
        <!-- SECTION 2: Drawdown                              -->
        <!-- ================================================ -->
        <h2 class="section-title">
            <span class="section-icon red"><i class="fa-solid fa-arrow-trend-down"></i></span>
            Drawdown Analysis
        </h2>

        <div class="charts-grid three-col">

            <!-- D1: Max Drawdown per period (worst) -->
            <div class="chart-card">
                <div class="chart-card-header">
                    <div>
                        <p class="chart-card-title">Max Drawdown per Period</p>
                        <p class="chart-card-subtitle">Worst (most negative) drawdown reached in each period</p>
                    </div>
                    <span class="chart-badge badge-red">D1</span>
                </div>
                <div class="chart-wrap"><canvas id="d1Chart"></canvas></div>
            </div>

            <!-- D2: Avg Drawdown per period -->
            <div class="chart-card">
                <div class="chart-card-header">
                    <div>
                        <p class="chart-card-title">Average Drawdown per Period</p>
                        <p class="chart-card-subtitle">Mean drawdown across all closed trades per period</p>
                    </div>
                    <span class="chart-badge badge-yellow">D2</span>
                </div>
                <div class="chart-wrap"><canvas id="d2Chart"></canvas></div>
            </div>

            <!-- D3: Best Drawdown per period (nearest 0) -->
            <div class="chart-card">
                <div class="chart-card-header">
                    <div>
                        <p class="chart-card-title">Best Max Drawdown per Period</p>
                        <p class="chart-card-subtitle">Least negative drawdown (closest to 0%) per period</p>
                    </div>
                    <span class="chart-badge badge-green">D3</span>
                </div>
                <div class="chart-wrap"><canvas id="d3Chart"></canvas></div>
            </div>

            <!-- D4: Worst Drawdown per pair -->
            <div class="chart-card">
                <div class="chart-card-header">
                    <div>
                        <p class="chart-card-title">Worst Drawdown per Pair</p>
                        <p class="chart-card-subtitle">Most negative drawdown per symbol in selected range (top 20)</p>
                    </div>
                    <span class="chart-badge badge-red">D4</span>
                </div>
                <div class="chart-wrap tall"><canvas id="d4Chart"></canvas></div>
            </div>

            <!-- D5: Avg Drawdown per pair -->
            <div class="chart-card">
                <div class="chart-card-header">
                    <div>
                        <p class="chart-card-title">Average Drawdown per Pair</p>
                        <p class="chart-card-subtitle">Mean drawdown per symbol across the selected range (top 20)</p>
                    </div>
                    <span class="chart-badge badge-yellow">D5</span>
                </div>
                <div class="chart-wrap tall"><canvas id="d5Chart"></canvas></div>
            </div>

            <!-- D6: Best Drawdown per pair (nearest 0) -->
            <div class="chart-card">
                <div class="chart-card-header">
                    <div>
                        <p class="chart-card-title">Best Drawdown per Pair</p>
                        <p class="chart-card-subtitle">Least negative drawdown per symbol — best-controlled pairs (top 20)</p>
                    </div>
                    <span class="chart-badge badge-green">D6</span>
                </div>
                <div class="chart-wrap tall"><canvas id="d6Chart"></canvas></div>
            </div>

        </div>

        <!-- P1: Max Drawdown distribution by range -->
        <div class="charts-grid" style="grid-template-columns:repeat(auto-fill,minmax(400px,1fr));margin-top:24px;">
            <div class="chart-card">
                <div class="chart-card-header">
                    <div>
                        <p class="chart-card-title">Max Drawdown — Distribution by Range</p>
                        <p class="chart-card-subtitle">Number of trades grouped by absolute drawdown magnitude</p>
                    </div>
                    <span class="chart-badge badge-red">P1</span>
                </div>
                <div class="chart-wrap pie"><canvas id="p1Chart"></canvas></div>
            </div>
        </div>

        <hr class="section-divider">

        <!-- ================================================ -->
        <!-- SECTION 3: Lowest ROI                            -->
        <!-- ================================================ -->
        <h2 class="section-title">
            <span class="section-icon purple"><i class="fa-solid fa-gauge-low"></i></span>
            Lowest ROI Analysis
        </h2>

        <div class="charts-grid three-col">

            <!-- L1: Best Lowest ROI per period (nearest 0) -->
            <div class="chart-card">
                <div class="chart-card-header">
                    <div>
                        <p class="chart-card-title">Best Lowest ROI per Period</p>
                        <p class="chart-card-subtitle">Max of lowest_roi — least negative dip per period</p>
                    </div>
                    <span class="chart-badge badge-green">L1</span>
                </div>
                <div class="chart-wrap"><canvas id="l1Chart"></canvas></div>
            </div>

            <!-- L2: Avg Lowest ROI per period -->
            <div class="chart-card">
                <div class="chart-card-header">
                    <div>
                        <p class="chart-card-title">Average Lowest ROI per Period</p>
                        <p class="chart-card-subtitle">Mean lowest_roi value across all closed trades per period</p>
                    </div>
                    <span class="chart-badge badge-yellow">L2</span>
                </div>
                <div class="chart-wrap"><canvas id="l2Chart"></canvas></div>
            </div>

            <!-- L3: Worst Lowest ROI per period -->
            <div class="chart-card">
                <div class="chart-card-header">
                    <div>
                        <p class="chart-card-title">Worst Lowest ROI per Period</p>
                        <p class="chart-card-subtitle">Min of lowest_roi — deepest dip in each period</p>
                    </div>
                    <span class="chart-badge badge-red">L3</span>
                </div>
                <div class="chart-wrap"><canvas id="l3Chart"></canvas></div>
            </div>

            <!-- L4: Worst Lowest ROI per pair -->
            <div class="chart-card">
                <div class="chart-card-header">
                    <div>
                        <p class="chart-card-title">Worst Lowest ROI per Pair</p>
                        <p class="chart-card-subtitle">Most negative lowest_roi per symbol in selected range (top 20)</p>
                    </div>
                    <span class="chart-badge badge-red">L4</span>
                </div>
                <div class="chart-wrap tall"><canvas id="l4Chart"></canvas></div>
            </div>

            <!-- L5: Avg Lowest ROI per pair -->
            <div class="chart-card">
                <div class="chart-card-header">
                    <div>
                        <p class="chart-card-title">Average Lowest ROI per Pair</p>
                        <p class="chart-card-subtitle">Mean lowest_roi per symbol across the selected range (top 20)</p>
                    </div>
                    <span class="chart-badge badge-yellow">L5</span>
                </div>
                <div class="chart-wrap tall"><canvas id="l5Chart"></canvas></div>
            </div>

            <!-- L6: Best Lowest ROI per pair (nearest 0) -->
            <div class="chart-card">
                <div class="chart-card-header">
                    <div>
                        <p class="chart-card-title">Best Lowest ROI per Pair</p>
                        <p class="chart-card-subtitle">Least negative lowest_roi per symbol — most stable pairs (top 20)</p>
                    </div>
                    <span class="chart-badge badge-green">L6</span>
                </div>
                <div class="chart-wrap tall"><canvas id="l6Chart"></canvas></div>
            </div>

        </div>

        <!-- P2: Lowest ROI distribution by range -->
        <div class="charts-grid" style="grid-template-columns:repeat(auto-fill,minmax(400px,1fr));margin-top:24px;">
            <div class="chart-card">
                <div class="chart-card-header">
                    <div>
                        <p class="chart-card-title">Lowest ROI — Distribution by Range</p>
                        <p class="chart-card-subtitle">Number of trades grouped by absolute lowest ROI magnitude</p>
                    </div>
                    <span class="chart-badge badge-purple">P2</span>
                </div>
                <div class="chart-wrap pie"><canvas id="p2Chart"></canvas></div>
            </div>
        </div>

        <hr class="section-divider">

        <!-- ================================================ -->
        <!-- SECTION 4: Per-Trade Detail                      -->
        <!-- ================================================ -->
        <h2 class="section-title trade-detail-section">
            <span class="section-icon" style="background:rgba(99,102,241,0.15);color:#818cf8;"><i class="fa-solid fa-list-ul"></i></span>
            Per-Trade Drawdown &amp; Lowest ROI
        </h2>

        <!-- Ranked charts: top 20 worst trades -->
        <div class="charts-grid" style="grid-template-columns:repeat(auto-fill,minmax(480px,1fr));">

            <!-- TD1: Top 20 worst drawdown trades -->
            <div class="chart-card">
                <div class="chart-card-header">
                    <div>
                        <p class="chart-card-title">Worst Max Drawdown — Top 20 Trades</p>
                        <p class="chart-card-subtitle">Individual trades ranked by most negative max_drawdown in the range</p>
                    </div>
                    <span class="chart-badge badge-red">TD1</span>
                </div>
                <div class="chart-wrap tall"><canvas id="td1Chart"></canvas></div>
            </div>

            <!-- TD2: Top 20 worst lowest ROI trades -->
            <div class="chart-card">
                <div class="chart-card-header">
                    <div>
                        <p class="chart-card-title">Worst Lowest ROI — Top 20 Trades</p>
                        <p class="chart-card-subtitle">Individual trades ranked by most negative lowest_roi in the range</p>
                    </div>
                    <span class="chart-badge badge-red">TD2</span>
                </div>
                <div class="chart-wrap tall"><canvas id="td2Chart"></canvas></div>
            </div>

        </div>

        <!-- Full trade detail table -->
        <div class="trade-detail-section" style="margin-top:24px;">
            <div class="table-toolbar">
                <p class="table-meta" id="tableMetaText">All closed trades in range</p>
                <input type="text" class="table-search" id="tableSearch" placeholder="Search symbol or direction…">
            </div>
            <div class="trade-table-wrap">
                <table class="trade-table" id="tradeDetailTable">
                    <thead>
                        <tr>
                            <th data-col="symbol" data-type="str">Symbol <i class="fa-solid fa-sort sort-icon"></i></th>
                            <th data-col="direction" data-type="str">Dir <i class="fa-solid fa-sort sort-icon"></i></th>
                            <th data-col="closed_date" data-type="str">Closed <i class="fa-solid fa-sort sort-icon"></i></th>
                            <th data-col="max_drawdown" data-type="num">Max Drawdown <i class="fa-solid fa-sort sort-icon"></i></th>
                            <th data-col="lowest_roi" data-type="num">Lowest ROI <i class="fa-solid fa-sort sort-icon"></i></th>
                            <th data-col="current_roi" data-type="num">Final ROI <i class="fa-solid fa-sort sort-icon"></i></th>
                            <th data-col="realized_pnl" data-type="num">Realized PnL <i class="fa-solid fa-sort sort-icon"></i></th>
                            <th data-col="status" data-type="str">Status <i class="fa-solid fa-sort sort-icon"></i></th>
                        </tr>
                    </thead>
                    <tbody id="tradeDetailBody">
                        <tr><td colspan="8" class="table-empty">Loading…</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

    </div><!-- /container -->
</div><!-- /analytics-page -->
@endsection

@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function () {
    'use strict';

    /* ------------------------------------------------------------------ */
    /* Dark theme defaults                                                  */
    /* ------------------------------------------------------------------ */
    Chart.defaults.color        = '#8B92A0';
    Chart.defaults.borderColor  = '#3A4557';

    /* ------------------------------------------------------------------ */
    /* Default date range (from PHP, used for initial AJAX load)           */
    /* ------------------------------------------------------------------ */
    const defaultFrom = '<?php echo $fromDate; ?>';
    const defaultTo   = '<?php echo $toDate; ?>';

    /* ------------------------------------------------------------------ */
    /* Chart registry — keyed by canvas id, stores Chart instance          */
    /* ------------------------------------------------------------------ */
    const charts = {};

    /* ------------------------------------------------------------------ */
    /* Helpers                                                              */
    /* ------------------------------------------------------------------ */
    const GREEN        = '#10B981';
    const GREEN_FILL   = 'rgba(16,185,129,0.12)';
    const BLUE         = '#3B82F6';
    const BLUE_FILL    = 'rgba(59,130,246,0.12)';
    const RED          = '#EF4444';
    const RED_FILL     = 'rgba(239,68,68,0.12)';
    const ORANGE       = '#F59E0B';
    const ORANGE_FILL  = 'rgba(245,158,11,0.12)';
    const PURPLE       = '#A855F7';
    const PURPLE_FILL  = 'rgba(168,85,247,0.12)';

    function destroyChart(id) {
        if (charts[id]) {
            charts[id].destroy();
            delete charts[id];
        }
    }

    function makeNoDataMsg(canvasId) {
        const canvas = document.getElementById(canvasId);
        if (!canvas) return;
        const wrap = canvas.parentElement;
        destroyChart(canvasId);
        wrap.innerHTML = `<div class="no-data-msg">
            <i class="fa-solid fa-chart-bar"></i>
            <span>No data for the selected range</span>
        </div>`;
    }

    /** Replace the no-data div with a canvas again so we can re-render */
    function ensureCanvas(canvasId) {
        const wrap = document.querySelector(`[data-wrap="${canvasId}"]`)
            || document.getElementById(canvasId)?.parentElement;
        if (!wrap) return;
        if (!document.getElementById(canvasId)) {
            const isTall = wrap.classList.contains('tall');
            wrap.innerHTML = `<canvas id="${canvasId}"></canvas>`;
        }
    }

    function commonTooltip() {
        return {
            mode: 'index',
            intersect: false,
            backgroundColor: 'rgba(15,23,42,0.92)',
            titleColor: '#e2e8f0',
            bodyColor: '#94a3b8',
            borderColor: 'rgba(255,255,255,0.1)',
            borderWidth: 1,
            padding: 12,
            cornerRadius: 8,
        };
    }

    function commonGrid() {
        return {
            color: 'rgba(255,255,255,0.05)',
            drawBorder: false,
        };
    }

    function pctFormatter(val) {
        if (val === null || val === undefined) return '';
        return (val >= 0 ? '+' : '') + Number(val).toFixed(2) + '%';
    }

    function usdFormatter(val) {
        if (val === null || val === undefined) return '';
        return (val >= 0 ? '+' : '') + '$' + Number(val).toFixed(2);
    }

    /* ------------------------------------------------------------------ */
    /* Generic bar chart (vertical)                                         */
    /* ------------------------------------------------------------------ */
    function renderBarChart(id, rows, labelKey, valueKey, color, fill, formatter, yLabel) {
        if (!rows || !rows.length) { makeNoDataMsg(id); return; }
        const canvas = document.getElementById(id);
        if (!canvas) return;
        destroyChart(id);

        const labels = rows.map(r => r[labelKey]);
        const values = rows.map(r => parseFloat(r[valueKey]) || 0);

        charts[id] = new Chart(canvas, {
            type: 'bar',
            data: {
                labels,
                datasets: [{
                    label: yLabel,
                    data: values,
                    backgroundColor: values.map(v => v >= 0 ? fill : RED_FILL),
                    borderColor:     values.map(v => v >= 0 ? color : RED),
                    borderWidth: 1.5,
                    borderRadius: 5,
                    maxBarThickness: 50,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        ...commonTooltip(),
                        callbacks: { label: ctx => formatter(ctx.raw) }
                    }
                },
                scales: {
                    x: { grid: commonGrid(), ticks: { maxRotation: 45, font: { size: 11 } } },
                    y: {
                        grid: commonGrid(),
                        ticks: {
                            callback: formatter,
                            font: { size: 11 }
                        }
                    }
                }
            }
        });
    }

    /* ------------------------------------------------------------------ */
    /* Generic line chart                                                   */
    /* ------------------------------------------------------------------ */
    function renderLineChart(id, rows, labelKey, valueKey, color, fill, formatter, yLabel) {
        if (!rows || !rows.length) { makeNoDataMsg(id); return; }
        const canvas = document.getElementById(id);
        if (!canvas) return;
        destroyChart(id);

        const labels = rows.map(r => r[labelKey]);
        const values = rows.map(r => parseFloat(r[valueKey]) || 0);

        charts[id] = new Chart(canvas, {
            type: 'line',
            data: {
                labels,
                datasets: [{
                    label: yLabel,
                    data: values,
                    borderColor: color,
                    backgroundColor: fill,
                    borderWidth: 2,
                    pointRadius: 3,
                    pointHoverRadius: 5,
                    fill: true,
                    tension: 0.35,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        ...commonTooltip(),
                        callbacks: { label: ctx => formatter(ctx.raw) }
                    }
                },
                scales: {
                    x: { grid: commonGrid(), ticks: { maxRotation: 45, font: { size: 11 } } },
                    y: {
                        grid: commonGrid(),
                        ticks: { callback: formatter, font: { size: 11 } }
                    }
                }
            }
        });
    }

    /* ------------------------------------------------------------------ */
    /* Horizontal bar chart (for pair charts)                               */
    /* ------------------------------------------------------------------ */
    function renderHBarChart(id, rows, labelKey, valueKey, color, fill, formatter, xLabel) {
        if (!rows || !rows.length) { makeNoDataMsg(id); return; }
        const canvas = document.getElementById(id);
        if (!canvas) return;
        destroyChart(id);

        const labels = rows.map(r => r[labelKey]);
        const values = rows.map(r => parseFloat(r[valueKey]) || 0);

        charts[id] = new Chart(canvas, {
            type: 'bar',
            data: {
                labels,
                datasets: [{
                    label: xLabel,
                    data: values,
                    backgroundColor: values.map(v => v >= 0 ? fill : RED_FILL),
                    borderColor:     values.map(v => v >= 0 ? color : RED),
                    borderWidth: 1.5,
                    borderRadius: 4,
                    maxBarThickness: 22,
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        ...commonTooltip(),
                        callbacks: { label: ctx => formatter(ctx.raw) }
                    }
                },
                scales: {
                    x: {
                        grid: commonGrid(),
                        ticks: { callback: formatter, font: { size: 10 } }
                    },
                    y: {
                        grid: { display: false },
                        ticks: { font: { size: 10 } }
                    }
                }
            }
        });
    }

    /* ------------------------------------------------------------------ */
    /* G7 — Dual axis: avg_roi (line) + trade_count (bar)                  */
    /* ------------------------------------------------------------------ */
    function renderG7(rows) {
        const id = 'g7Chart';
        if (!rows || !rows.length) { makeNoDataMsg(id); return; }
        const canvas = document.getElementById(id);
        if (!canvas) return;
        destroyChart(id);

        const labels = rows.map(r => r.label);
        const roi    = rows.map(r => parseFloat(r.avg_roi)     || 0);
        const count  = rows.map(r => parseInt(r.trade_count)   || 0);

        charts[id] = new Chart(canvas, {
            type: 'bar',
            data: {
                labels,
                datasets: [
                    {
                        type: 'line',
                        label: 'Avg ROI (%)',
                        data: roi,
                        borderColor: PURPLE,
                        backgroundColor: PURPLE_FILL,
                        borderWidth: 2,
                        pointRadius: 3,
                        yAxisID: 'yRoi',
                        fill: true,
                        tension: 0.35,
                        order: 1,
                    },
                    {
                        type: 'bar',
                        label: 'Trade Count',
                        data: count,
                        backgroundColor: 'rgba(99,102,241,0.15)',
                        borderColor: 'rgba(99,102,241,0.4)',
                        borderWidth: 1,
                        borderRadius: 4,
                        yAxisID: 'yCount',
                        maxBarThickness: 40,
                        order: 2,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: true,
                        position: 'top',
                        labels: { color: '#8B92A0', boxWidth: 12, font: { size: 11 } }
                    },
                    tooltip: {
                        ...commonTooltip(),
                        callbacks: {
                            label: ctx => ctx.dataset.label === 'Avg ROI (%)'
                                ? pctFormatter(ctx.raw)
                                : ctx.raw + ' trades'
                        }
                    }
                },
                scales: {
                    x: { grid: commonGrid(), ticks: { maxRotation: 45, font: { size: 11 } } },
                    yRoi: {
                        position: 'left',
                        grid: commonGrid(),
                        ticks: { callback: pctFormatter, font: { size: 11 } }
                    },
                    yCount: {
                        position: 'right',
                        grid: { display: false },
                        ticks: { font: { size: 10 }, color: 'rgba(99,102,241,0.6)' }
                    }
                }
            }
        });
    }

    /* ------------------------------------------------------------------ */
    /* Trade detail table                                                   */
    /* ------------------------------------------------------------------ */
    let tableData       = [];   // full dataset for current filter
    let tableSortCol    = 'max_drawdown';
    let tableSortDir    = 'asc'; // asc = most negative first
    let tableSearchTerm = '';

    function fmtCell(val, isNum, isUsd) {
        if (val === null || val === undefined || val === '') return '<span class="val-null">—</span>';
        const n = parseFloat(val);
        if (isNaN(n)) return `<span style="color:#94a3b8;">${val}</span>`;
        const formatted = isUsd
            ? (n >= 0 ? '+$' : '-$') + Math.abs(n).toFixed(2)
            : (n >= 0 ? '+' : '') + n.toFixed(2) + '%';
        return `<span class="${n >= 0 ? 'val-pos' : 'val-neg'}">${formatted}</span>`;
    }

    function renderTradeTable(rows) {
        tableData = Array.isArray(rows) ? rows : [];
        applyTableRender();

        // Wire up header sort (only once — guard with flag)
        if (!document.getElementById('tradeDetailTable').dataset.sortBound) {
            document.getElementById('tradeDetailTable').dataset.sortBound = '1';

            document.querySelectorAll('#tradeDetailTable th[data-col]').forEach(th => {
                th.addEventListener('click', function () {
                    const col = this.dataset.col;
                    if (tableSortCol === col) {
                        tableSortDir = tableSortDir === 'asc' ? 'desc' : 'asc';
                    } else {
                        tableSortCol = col;
                        tableSortDir = 'asc';
                    }
                    applyTableRender();
                });
            });

            document.getElementById('tableSearch').addEventListener('input', function () {
                tableSearchTerm = this.value.trim().toLowerCase();
                applyTableRender();
            });
        }
    }

    function applyTableRender() {
        // Filter
        let rows = tableData;
        if (tableSearchTerm) {
            rows = rows.filter(r =>
                (r.symbol    || '').toLowerCase().includes(tableSearchTerm) ||
                (r.direction || '').toLowerCase().includes(tableSearchTerm) ||
                (r.status    || '').toLowerCase().includes(tableSearchTerm)
            );
        }

        // Sort
        const type = document.querySelector(`#tradeDetailTable th[data-col="${tableSortCol}"]`)?.dataset.type || 'str';
        rows = [...rows].sort((a, b) => {
            let av = a[tableSortCol], bv = b[tableSortCol];
            if (type === 'num') {
                av = parseFloat(av);
                bv = parseFloat(bv);
                av = isNaN(av) ? (tableSortDir === 'asc' ? Infinity : -Infinity) : av;
                bv = isNaN(bv) ? (tableSortDir === 'asc' ? Infinity : -Infinity) : bv;
            } else {
                av = (av || '').toString().toLowerCase();
                bv = (bv || '').toString().toLowerCase();
            }
            if (av < bv) return tableSortDir === 'asc' ? -1 : 1;
            if (av > bv) return tableSortDir === 'asc' ?  1 : -1;
            return 0;
        });

        // Update sort icons
        document.querySelectorAll('#tradeDetailTable th[data-col]').forEach(th => {
            th.classList.remove('sorted-asc', 'sorted-desc');
            const icon = th.querySelector('.sort-icon');
            if (icon) icon.className = 'fa-solid fa-sort sort-icon';
            if (th.dataset.col === tableSortCol) {
                th.classList.add(tableSortDir === 'asc' ? 'sorted-asc' : 'sorted-desc');
                if (icon) icon.className = `fa-solid fa-sort-${tableSortDir === 'asc' ? 'up' : 'down'} sort-icon`;
            }
        });

        // Render rows
        const tbody = document.getElementById('tradeDetailBody');
        const meta  = document.getElementById('tableMetaText');

        if (!rows.length) {
            tbody.innerHTML = `<tr><td colspan="8" class="table-empty"><i class="fa-solid fa-circle-info" style="margin-right:6px;opacity:0.4;"></i>No trades found</td></tr>`;
            if (meta) meta.textContent = '0 trades';
            return;
        }

        if (meta) {
            const total = tableData.length;
            meta.textContent = rows.length === total
                ? `${total} closed trade${total !== 1 ? 's' : ''} in range`
                : `${rows.length} of ${total} trades`;
        }

        tbody.innerHTML = rows.map(r => {
            const dir    = (r.direction || '').toUpperCase();
            const dirCls = dir === 'LONG' ? 'dir-long' : (dir === 'SHORT' ? 'dir-short' : '');
            return `<tr>
                <td class="symbol-cell">${r.symbol || '—'}</td>
                <td><span class="dir-tag ${dirCls}">${dir || '?'}</span></td>
                <td style="color:#94a3b8;">${r.closed_date || '—'}</td>
                <td>${fmtCell(r.max_drawdown, true, false)}</td>
                <td>${fmtCell(r.lowest_roi,   true, false)}</td>
                <td>${fmtCell(r.current_roi,  true, false)}</td>
                <td>${fmtCell(r.realized_pnl, true, true)}</td>
                <td><span style="font-size:0.72rem;color:#64748b;">${(r.status||'').replace('CLOSED_','')}</span></td>
            </tr>`;
        }).join('');
    }

    /* ------------------------------------------------------------------ */
    /* Distribution bucketing — groups trades by magnitude of a metric     */
    /* Only returns buckets that contain at least one trade.               */
    /* ------------------------------------------------------------------ */
    const DIST_BUCKETS = [
        { label: '< 50%',    min: 0,   max: 50   },
        { label: '50–100%',  min: 50,  max: 100  },
        { label: '100–200%', min: 100, max: 200  },
        { label: '200–300%', min: 200, max: 300  },
        { label: '300–400%', min: 300, max: 400  },
        { label: '400–500%', min: 400, max: 500  },
        { label: '> 500%',   min: 500, max: Infinity },
    ];

    function computeDistribution(trades, field) {
        const counts = new Array(DIST_BUCKETS.length).fill(0);
        (trades || []).forEach(trade => {
            const raw = parseFloat(trade[field]);
            if (isNaN(raw)) return;
            const abs = Math.abs(raw);
            for (let i = 0; i < DIST_BUCKETS.length; i++) {
                if (abs >= DIST_BUCKETS[i].min && abs < DIST_BUCKETS[i].max) {
                    counts[i]++;
                    break;
                }
            }
        });
        const labels = [], data = [];
        DIST_BUCKETS.forEach((b, i) => {
            if (counts[i] > 0) { labels.push(b.label); data.push(counts[i]); }
        });
        return { labels, data };
    }

    /* ------------------------------------------------------------------ */
    /* Doughnut / pie chart                                                 */
    /* ------------------------------------------------------------------ */
    const PIE_PALETTE = ['#EF4444','#F59E0B','#10B981','#3B82F6','#A855F7','#06B6D4','#F97316','#EC4899'];

    function renderPieChart(id, labels, values) {
        if (!labels || !labels.length) { makeNoDataMsg(id); return; }
        const canvas = document.getElementById(id);
        if (!canvas) return;
        destroyChart(id);
        const total = values.reduce((a, b) => a + b, 0);
        charts[id] = new Chart(canvas, {
            type: 'doughnut',
            data: {
                labels,
                datasets: [{
                    data: values,
                    backgroundColor: PIE_PALETTE.slice(0, labels.length).map(c => c + '33'),
                    borderColor:     PIE_PALETTE.slice(0, labels.length),
                    borderWidth: 2,
                    hoverOffset: 10,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '52%',
                plugins: {
                    legend: {
                        display: true,
                        position: 'right',
                        labels: { color: '#8B92A0', padding: 14, font: { size: 11 }, boxWidth: 12, boxHeight: 12 }
                    },
                    tooltip: {
                        ...commonTooltip(),
                        callbacks: {
                            label: ctx => {
                                const pct = total > 0 ? ((ctx.raw / total) * 100).toFixed(1) : 0;
                                return ` ${ctx.label}: ${ctx.raw} trade${ctx.raw !== 1 ? 's' : ''} (${pct}%)`;
                            }
                        }
                    }
                }
            }
        });
    }

    /* ------------------------------------------------------------------ */
    /* Render all charts from the analytics data object                     */
    /* ------------------------------------------------------------------ */
    function renderAllCharts(data) {
        // — PnL charts —
        renderBarChart ('g1Chart', data.g1_max_pnl,         'label', 'max_pnl',          GREEN,  GREEN_FILL,  usdFormatter, 'Max PnL');
        renderHBarChart ('g2Chart', data.g2_max_pnl_pair,   'symbol','max_pnl',           GREEN,  GREEN_FILL,  usdFormatter, 'Max PnL');
        renderBarChart ('g3Chart', data.g3_avg_pnl,         'label', 'avg_pnl',           BLUE,   BLUE_FILL,   usdFormatter, 'Avg PnL');
        renderLineChart('g4Chart', data.g4_avg_roi,         'label', 'avg_roi',           BLUE,   BLUE_FILL,   pctFormatter, 'Avg ROI');
        renderLineChart('g5Chart', data.g5_max_roi,         'label', 'max_roi',           GREEN,  GREEN_FILL,  pctFormatter, 'Max ROI');
        renderHBarChart ('g6Chart', data.g6_max_roi_pair,   'symbol','max_roi',           GREEN,  GREEN_FILL,  pctFormatter, 'Max ROI');
        renderG7(data.g7_avg_roi_filtered);

        // — Drawdown charts —
        renderBarChart  ('d1Chart', data.d1_max_drawdown,        'label',  'worst_drawdown',  RED,    RED_FILL,    pctFormatter, 'Max Drawdown');
        renderBarChart  ('d2Chart', data.d2_avg_drawdown,        'label',  'avg_drawdown',    ORANGE, ORANGE_FILL, pctFormatter, 'Avg Drawdown');
        renderBarChart  ('d3Chart', data.d3_best_drawdown,       'label',  'best_drawdown',   GREEN,  GREEN_FILL,  pctFormatter, 'Best Drawdown');
        renderHBarChart ('d4Chart', data.d4_worst_drawdown_pair, 'symbol', 'worst_drawdown',  RED,    RED_FILL,    pctFormatter, 'Worst Drawdown');
        renderHBarChart ('d5Chart', data.d5_avg_drawdown_pair,   'symbol', 'avg_drawdown',    ORANGE, ORANGE_FILL, pctFormatter, 'Avg Drawdown');
        renderHBarChart ('d6Chart', data.d6_best_drawdown_pair,  'symbol', 'best_drawdown',   GREEN,  GREEN_FILL,  pctFormatter, 'Best Drawdown');

        // — Lowest ROI charts —
        renderBarChart  ('l1Chart', data.l1_best_lowest_roi,       'label',  'best_lowest_roi',  GREEN,  GREEN_FILL,  pctFormatter, 'Best Lowest ROI');
        renderLineChart ('l2Chart', data.l2_avg_lowest_roi,        'label',  'avg_lowest_roi',   ORANGE, ORANGE_FILL, pctFormatter, 'Avg Lowest ROI');
        renderBarChart  ('l3Chart', data.l3_worst_lowest_roi,      'label',  'worst_lowest_roi', RED,    RED_FILL,    pctFormatter, 'Worst Lowest ROI');
        renderHBarChart ('l4Chart', data.l4_worst_lowest_roi_pair, 'symbol', 'worst_lowest_roi', RED,    RED_FILL,    pctFormatter, 'Worst Lowest ROI');
        renderHBarChart ('l5Chart', data.l5_avg_lowest_roi_pair,   'symbol', 'avg_lowest_roi',   ORANGE, ORANGE_FILL, pctFormatter, 'Avg Lowest ROI');
        renderHBarChart ('l6Chart', data.l6_best_lowest_roi_pair,  'symbol', 'best_lowest_roi',  GREEN,  GREEN_FILL,  pctFormatter, 'Best Lowest ROI');

        // — Per-trade ranked charts —
        const td1Rows = (data.td1_worst_drawdown_trades || []).map(r => ({
            label: r.symbol + ' · ' + r.trade_date,
            value: parseFloat(r.max_drawdown) || 0
        }));
        renderHBarChart('td1Chart',
            td1Rows.map(r => ({ symbol: r.label, max_drawdown: r.value })),
            'symbol', 'max_drawdown', RED, RED_FILL, pctFormatter, 'Max Drawdown');

        const td2Rows = (data.td2_worst_lowest_roi_trades || []).map(r => ({
            label: r.symbol + ' · ' + r.trade_date,
            value: parseFloat(r.lowest_roi) || 0
        }));
        renderHBarChart('td2Chart',
            td2Rows.map(r => ({ symbol: r.label, lowest_roi: r.value })),
            'symbol', 'lowest_roi', RED, RED_FILL, pctFormatter, 'Lowest ROI');

        // — Trade detail table —
        renderTradeTable(data.td3_all_trades || []);

        // — Distribution pie charts (computed from all-trades raw data) —
        const ddDist = computeDistribution(data.td3_all_trades, 'max_drawdown');
        renderPieChart('p1Chart', ddDist.labels, ddDist.data);

        const lrDist = computeDistribution(data.td3_all_trades, 'lowest_roi');
        renderPieChart('p2Chart', lrDist.labels, lrDist.data);
    }

    /* ------------------------------------------------------------------ */
    /* Sub-group definitions per primary group                             */
    /* ------------------------------------------------------------------ */
    const SUB_GROUPS = {
        month: [
            { value: 'all',   label: 'All' },
            { value: 'week',  label: 'Weekly' },
            { value: 'day',   label: 'Daily' },
        ],
        week: [
            { value: 'all',   label: 'All' },
            { value: 'day',   label: 'Daily' },
        ],
        day: [
            { value: 'all',   label: 'All' },
            { value: '6hour', label: '6 Hour' },
            { value: '4hour', label: '4 Hour' },
            { value: '2hour', label: '2 Hour' },
            { value: '1hour', label: '1 Hour' },
        ],
    };

    /* ------------------------------------------------------------------ */
    /* Filter state                                                         */
    /* ------------------------------------------------------------------ */
    let currentGroup    = '<?php echo $groupBy; ?>';
    let currentSubGroup = 'all';

    /** Returns the actual group sent to the API */
    function effectiveGroup() {
        return (currentSubGroup === 'all') ? currentGroup : currentSubGroup;
    }

    /** Render sub-group buttons in a container */
    function renderSubButtons(container, cls) {
        const defs = SUB_GROUPS[currentGroup] || [];
        container.innerHTML = defs.map(d =>
            `<button class="${cls}${d.value === currentSubGroup ? ' active' : ''}" data-sub="${d.value}">${d.label}</button>`
        ).join('');
        container.querySelectorAll(`.${cls}`).forEach(btn => {
            btn.addEventListener('click', function () {
                container.querySelectorAll(`.${cls}`).forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                currentSubGroup = this.dataset.sub;
                // Keep both in sync
                syncSubButtons();
            });
        });
    }

    /** Keep desktop + drawer sub-buttons in sync */
    function syncSubButtons() {
        renderSubButtons(document.getElementById('subGroupToggle'),  'sub-btn');
        renderSubButtons(document.getElementById('drawerSubToggle'), 'drawer-sub-btn');
    }

    // Initial render
    syncSubButtons();

    /* ------------------------------------------------------------------ */
    /* Primary group buttons — desktop                                      */
    /* ------------------------------------------------------------------ */
    function bindGroupBtns(selector, cls) {
        document.querySelectorAll(selector).forEach(btn => {
            btn.addEventListener('click', function () {
                document.querySelectorAll(selector).forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                currentGroup    = this.dataset.group;
                currentSubGroup = 'all';
                // Mirror the other set
                mirrorGroupActive(selector === '.group-btn' ? '.drawer-group-btn' : '.group-btn', currentGroup);
                syncSubButtons();
            });
        });
    }

    function mirrorGroupActive(otherSelector, group) {
        document.querySelectorAll(otherSelector).forEach(b => {
            b.classList.toggle('active', b.dataset.group === group);
        });
    }

    bindGroupBtns('.group-btn',        'group-btn');
    bindGroupBtns('.drawer-group-btn', 'drawer-group-btn');

    /* ------------------------------------------------------------------ */
    /* Core fetch + refresh function                                        */
    /* ------------------------------------------------------------------ */
    const ALL_CHART_IDS = [
        'g1Chart','g2Chart','g3Chart','g4Chart','g5Chart','g6Chart','g7Chart',
        'd1Chart','d2Chart','d3Chart','d4Chart','d5Chart','d6Chart',
        'l1Chart','l2Chart','l3Chart','l4Chart','l5Chart','l6Chart',
        'td1Chart','td2Chart',
        'p1Chart','p2Chart'
    ];

    function fetchAndRender(from, to) {
        if (!from || !to) { alert('Please select both a From and To date.'); return; }
        if (from > to)    { alert('From date must be before To date.');      return; }

        document.getElementById('loadingOverlay').classList.add('visible');

        const grp = effectiveGroup();
        const url = `/analytics/data?group=${encodeURIComponent(grp)}&from=${encodeURIComponent(from)}&to=${encodeURIComponent(to)}`;

        fetch(url, { credentials: 'same-origin' })
            .then(res => {
                if (!res.ok) throw new Error('HTTP ' + res.status);
                return res.json();
            })
            .then(data => {
                if (data.error) throw new Error(data.error);
                ALL_CHART_IDS.forEach(id => {
                    destroyChart(id);
                    const wrap = document.getElementById(id)?.parentElement;
                    if (wrap && !document.getElementById(id)) {
                        wrap.innerHTML = `<canvas id="${id}"></canvas>`;
                    }
                });
                renderAllCharts(data);
            })
            .catch(err => {
                console.error('Analytics fetch error:', err);
                alert('Failed to load data: ' + err.message);
            })
            .finally(() => {
                document.getElementById('loadingOverlay').classList.remove('visible');
            });
    }

    /* ------------------------------------------------------------------ */
    /* Desktop apply button                                                 */
    /* ------------------------------------------------------------------ */
    document.getElementById('applyFilter').addEventListener('click', function () {
        this.disabled = true;
        this.innerHTML = 'Loading…';
        const from = document.getElementById('filterFrom').value;
        const to   = document.getElementById('filterTo').value;
        fetchAndRender(from, to);
        this.disabled = false;
        this.innerHTML = '<i class="fa-solid fa-filter" style="margin-right:6px;font-size:0.8rem;"></i>Apply';
    });

    /* ------------------------------------------------------------------ */
    /* Mobile drawer                                                        */
    /* ------------------------------------------------------------------ */
    const fab      = document.getElementById('mobileFilterFab');
    const backdrop = document.getElementById('mobileFilterBackdrop');
    const drawer   = document.getElementById('mobileFilterDrawer');
    const drawerX  = document.getElementById('drawerClose');

    function openDrawer() {
        drawer.classList.add('open');
        backdrop.classList.add('open');
        document.body.style.overflow = 'hidden';
        if (fab) fab.style.display = 'none';
    }

    function closeDrawer() {
        drawer.classList.remove('open');
        backdrop.classList.remove('open');
        document.body.style.overflow = '';
        if (fab) fab.style.display = '';
    }

    if (fab)      fab.addEventListener('click', openDrawer);
    if (drawerX)  drawerX.addEventListener('click', closeDrawer);
    if (backdrop) backdrop.addEventListener('click', closeDrawer);

    // Drawer apply
    document.getElementById('applyFilterDrawer').addEventListener('click', function () {
        const from = document.getElementById('drawerFrom').value;
        const to   = document.getElementById('drawerTo').value;
        // Sync desktop inputs
        document.getElementById('filterFrom').value = from;
        document.getElementById('filterTo').value   = to;
        closeDrawer();
        fetchAndRender(from, to);
    });

    /* ------------------------------------------------------------------ */
    /* Initial page load — populate date inputs and fetch data via AJAX    */
    /* ------------------------------------------------------------------ */
    document.getElementById('filterFrom').value  = defaultFrom;
    document.getElementById('filterTo').value    = defaultTo;
    document.getElementById('drawerFrom').value  = defaultFrom;
    document.getElementById('drawerTo').value    = defaultTo;
    document.getElementById('loadingOverlay').classList.add('visible');
    fetchAndRender(defaultFrom, defaultTo);

})();
</script>
@endsection
