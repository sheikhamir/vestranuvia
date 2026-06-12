@extends('layouts/main')

@section('title')
My Portfolio - Trades
@endsection

@section('styles')
<link rel="stylesheet" href="/css/palette.css">
<link rel="stylesheet" href="/css/design-system.css">
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/jquery.dataTables.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.dataTables.min.css">
<style>
    /* Clickable rows */
    tr[data-href] {
        cursor: pointer;
        transition: background 0.15s;
    }
    tr[data-href]:hover {
        background: rgba(99, 102, 241, 0.08) !important;
    }

    .portfolio-dashboard {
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
    
    #syncStatus {
        padding: 8px 16px;
        background: rgba(59, 130, 246, 0.1);
        border: 1px solid rgba(59, 130, 246, 0.3);
        border-radius: 8px;
        color: #60A5FA;
        font-size: var(--text-sm);
        display: none;
        align-items: center;
        gap: var(--space-2);
    }
    
    .filter-section {
        background: rgba(30, 41, 59, 0.8);
        backdrop-filter: blur(10px);
        border: 1px solid rgba(255, 255, 255, 0.1);
        border-radius: 16px;
        padding: var(--space-4);
        margin-bottom: var(--space-6);
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    }
    
    .filter-row {
        display: flex;
        gap: var(--space-4);
        align-items: center;
        flex-wrap: wrap;
    }
    
    .filter-group {
        flex: 1;
        min-width: 200px;
    }
    
    .filter-label {
        display: block;
        font-size: var(--text-sm);
        font-weight: 600;
        color: var(--white);
        margin-bottom: var(--space-2);
    }
    
    .filter-select {
        width: 100%;
        padding: var(--space-3);
        background: rgba(15, 23, 42, 0.9);
        border: 1px solid rgba(255, 255, 255, 0.1);
        border-radius: 8px;
        color: var(--white);
        font-size: var(--text-sm);
        transition: all 0.3s;
    }
    
    .filter-select:focus {
        outline: none;
        border-color: var(--emerald-growth);
        box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1);
    }
    
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
        gap: var(--space-4);
        margin-bottom: var(--space-6);
    }
    
    .stat-card {
        background: rgba(30, 41, 59, 0.8);
        backdrop-filter: blur(10px);
        border: 1px solid rgba(255, 255, 255, 0.1);
        border-radius: 16px;
        padding: var(--space-4);
        transition: transform 0.2s, box-shadow 0.2s;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    }
    
    .stat-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 12px rgba(0, 0, 0, 0.2);
        border-color: rgba(255, 255, 255, 0.2);
    }
    
    .stat-label {
        font-size: var(--text-xs);
        color: var(--color-text-secondary);
        margin-bottom: var(--space-2);
        display: flex;
        align-items: center;
        gap: var(--space-2);
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .stat-value {
        font-size: clamp(1.5rem, 3vw, 2rem);
        font-weight: 700;
        color: var(--white);
        margin-bottom: var(--space-1);
    }
    
    .stat-subtitle {
        font-size: 0.7rem;
        color: var(--color-text-secondary);
    }
    
    .table-container {
        background: rgba(30, 41, 59, 0.8);
        backdrop-filter: blur(10px);
        border: 1px solid rgba(255, 255, 255, 0.1);
        border-radius: 16px;
        padding: var(--space-5);
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        overflow-x: auto;
        overflow-y: visible;
        -webkit-overflow-scrolling: touch;
    }
    
    .table-header {
        margin-bottom: var(--space-4);
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: var(--space-3);
    }
    
    .table-title {
        font-size: clamp(1.25rem, 2.5vw, 1.75rem);
        font-weight: 700;
        color: var(--white);
        margin: 0;
    }
    
    /* DataTables Modern Styling */
    .dataTables_wrapper {
        color: var(--white);
    }
    
    #tradesTable {
        width: 100% !important;
        color: var(--white);
        border-collapse: separate;
        border-spacing: 0;
    }
    
    #tradesTable thead {
        background: linear-gradient(135deg, rgba(15, 23, 42, 0.95) 0%, rgba(30, 41, 59, 0.95) 100%);
        position: sticky;
        top: 0;
        z-index: 10;
    }
    
    #tradesTable thead th {
        padding: var(--space-3) var(--space-3);
        font-weight: 600;
        color: var(--white);
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        border-bottom: 2px solid rgba(16, 185, 129, 0.3);
        white-space: nowrap;
    }
    
    /* Column Width Optimization - Give more space to dates */
    #tradesTable thead th:nth-child(1) { width: 50px; } /* ID */
    #tradesTable thead th:nth-child(2) { width: 120px; } /* Exchange */
    #tradesTable thead th:nth-child(3) { min-width: 200px; } /* Symbol */
    #tradesTable thead th:nth-child(4) { width: 65px; } /* Entry - Reduced */
    #tradesTable thead th:nth-child(5) { width: 95px; } /* TP */
    #tradesTable thead th:nth-child(6) { width: 90px; } /* SL */
    #tradesTable thead th:nth-child(7) { width: 90px; } /* PnL */
    #tradesTable thead th:nth-child(8) { width: 80px; } /* ROI */
    #tradesTable thead th:nth-child(9) { min-width: 165px; } /* Created - More space */
    #tradesTable thead th:nth-child(10) { min-width: 165px; } /* Closed - More space */
    
    #tradesTable tbody tr {
        border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        transition: all 0.2s;
    }
    
    #tradesTable tbody tr:hover {
        background: rgba(16, 185, 129, 0.05);
        transform: scale(1.01);
    }
    
    #tradesTable tbody td {
        padding: var(--space-3);
        color: var(--color-text-secondary);
        font-size: 0.875rem;
        vertical-align: middle;
    }
    
    .badge {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 0.65rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        white-space: nowrap;
    }
    
    .badge-status-closed {
        display: inline-flex;
        flex-direction: column;
        align-items: center;
        padding: 4px 10px;
        border-radius: 10px;
        font-size: 0.65rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        line-height: 1.2;
        text-align: center;
    }
    
    .badge-status-closed .badge-reason {
        font-size: 0.5rem;
        font-weight: 600;
        opacity: 0.75;
        letter-spacing: 0.5px;
    }
    
    .badge-open, .badge-pending {
        background: linear-gradient(135deg, rgba(59, 130, 246, 0.25) 0%, rgba(99, 102, 241, 0.25) 100%);
        color: #60A5FA;
        border: 1px solid rgba(59, 130, 246, 0.4);
    }
    
    .badge-partial-tp {
        background: linear-gradient(135deg, rgba(251, 191, 36, 0.25) 0%, rgba(245, 158, 11, 0.25) 100%);
        color: #FCD34D;
        border: 1px solid rgba(251, 191, 36, 0.4);
    }
    
    .badge-closed-tp, .badge-closed-tp2 {
        background: linear-gradient(135deg, rgba(16, 185, 129, 0.25) 0%, rgba(5, 150, 105, 0.25) 100%);
        color: var(--emerald-growth);
        border: 1px solid rgba(16, 185, 129, 0.4);
    }
    
    .badge-closed-sl, .badge-closed-trailing {
        background: linear-gradient(135deg, rgba(239, 68, 68, 0.25) 0%, rgba(220, 38, 38, 0.25) 100%);
        color: #F87171;
        border: 1px solid rgba(239, 68, 68, 0.4);
    }
    
    .badge-closed-manual, .badge-closed {
        background: rgba(156, 163, 175, 0.2);
        color: #9CA3AF;
        border: 1px solid rgba(156, 163, 175, 0.3);
    }
    
    .badge-failed {
        background: rgba(115, 115, 115, 0.2);
        color: #737373;
        border: 1px solid rgba(115, 115, 115, 0.3);
    }

    .direction-badge-long {
        color: var(--emerald-growth);
        font-size: 0.75rem;
    }

    .direction-badge-short {
        color: #F87171;
        font-size: 0.75rem;
    }
    
    .pnl-positive {
        color: var(--emerald-growth);
        font-weight: 700;
    }
    
    .pnl-negative {
        color: #F87171;
        font-weight: 700;
    }
    
    /* Dual timezone display - Enhanced for better visibility */
    .time-utc {
        font-size: 0.85rem;
        color: var(--color-text-secondary);
        line-height: 1.4;
    }
    
    .time-local {
        font-size: 0.85rem;
        color: var(--white);
        font-weight: 600;
        line-height: 1.4;
    }
    
    .tz-label {
        font-size: 0.65rem;
        font-weight: 600;
        opacity: 0.5;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .exchange-badge {
        display: inline-flex;
        align-items: center;
        gap: var(--space-1);
        padding: 4px 8px;
        background: rgba(99, 102, 241, 0.15);
        border-radius: 6px;
        font-size: 0.7rem;
        color: #A5B4FC;
        font-weight: 600;
    }
    
    .testnet-indicator {
        display: inline-block;
        padding: 2px 6px;
        background: rgba(251, 191, 36, 0.25);
        color: #FCD34D;
        border-radius: 4px;
        font-size: 0.6rem;
        font-weight: 700;
        margin-left: 4px;
        border: 1px solid rgba(251, 191, 36, 0.4);
    }
    
    /* DataTables Controls */
    .dataTables_wrapper .dataTables_length,
    .dataTables_wrapper .dataTables_filter {
        margin-bottom: var(--space-4);
        color: var(--color-text-primary);
    }
    
    .dataTables_wrapper .dataTables_length label,
    .dataTables_wrapper .dataTables_filter label,
    .dataTables_wrapper .dataTables_info {
        color: var(--color-text-primary) !important;
    }
    
    .dataTables_wrapper .dataTables_length select,
    .dataTables_wrapper .dataTables_filter input {
        border: 1px solid rgba(74, 159, 255, 0.2);
        border-radius: var(--radius-md);
        padding: var(--space-2) var(--space-3);
        font-size: var(--text-sm);
        color: var(--white) !important;
        background: var(--navy-deep);
    }
    
    .dataTables_wrapper .dataTables_filter input {
        margin-left: var(--space-2);
    }
    
    .dataTables_wrapper .dataTables_info {
        color: var(--color-text-primary) !important;
        font-size: var(--text-sm);
        padding-top: var(--space-3);
    }
    
    /* ── Tablet Responsive (769px – 1024px) ── */
    @media (max-width: 1024px) and (min-width: 769px) {
        .container {
            padding: 0 var(--space-4);
        }

        .stats-grid {
            grid-template-columns: repeat(3, 1fr);
        }

        .table-container {
            padding: var(--space-4);
        }

        /* Tighten column widths so fewer pixels need scrolling */
        #tradesTable thead th:nth-child(1) { width: 38px; }    /* ID */
        #tradesTable thead th:nth-child(2) { width: 90px; }    /* Exchange */
        #tradesTable thead th:nth-child(3) { min-width: 155px; } /* Symbol */
        #tradesTable thead th:nth-child(4) { width: 60px; }    /* Entry */
        #tradesTable thead th:nth-child(5) { width: 72px; }    /* TP */
        #tradesTable thead th:nth-child(6) { width: 62px; }    /* SL */
        #tradesTable thead th:nth-child(7) { width: 72px; }    /* PnL */
        #tradesTable thead th:nth-child(8) { width: 62px; }    /* ROI */
        #tradesTable thead th:nth-child(9)  { min-width: 118px; } /* Created */
        #tradesTable thead th:nth-child(10) { min-width: 118px; } /* Closed */

        #tradesTable thead th {
            font-size: 0.65rem;
            padding: var(--space-2) var(--space-2);
        }

        #tradesTable tbody td {
            font-size: 0.8rem;
            padding: var(--space-2) var(--space-2);
        }

        .time-utc,
        .time-local {
            font-size: 0.75rem;
        }

        .exchange-badge {
            font-size: 0.65rem;
            padding: 3px 6px;
        }

        .badge {
            font-size: 0.58rem;
            padding: 3px 7px;
        }

        /* Stack DataTables controls vertically */
        .dataTables_wrapper .dataTables_length,
        .dataTables_wrapper .dataTables_filter {
            float: none !important;
            text-align: left !important;
            margin-bottom: var(--space-3);
        }

        .dataTables_wrapper .dataTables_filter input {
            width: auto;
        }

        .filter-group {
            min-width: 160px;
        }

        .stat-value {
            font-size: 1.4rem;
        }
    }

    /* Mobile Responsive */
    @media (max-width: 768px) {
        .portfolio-dashboard {
            padding: var(--space-4) 0;
        }
        
        .container {
            padding: 0 var(--space-3);
        }
        
        .dashboard-header {
            flex-direction: column;
            align-items: flex-start;
        }
        
        .stats-grid {
            grid-template-columns: repeat(2, 1fr);
            gap: var(--space-3);
        }
        
        .stat-card {
            padding: var(--space-3);
        }
        
        .stat-value {
            font-size: 1.25rem;
        }
        
        .table-container {
            padding: var(--space-3);
            overflow-x: auto;
        }
        
        .filter-group {
            min-width: 100%;
        }
        
        .badge {
            font-size: 0.6rem;
            padding: 3px 8px;
        }
        
        /* DataTables controls on mobile */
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
        }
    }
    
    @media (max-width: 480px) {
        .stats-grid {
            grid-template-columns: 1fr 1fr;
            gap: var(--space-2);
        }
        
        .stat-card {
            padding: var(--space-2) var(--space-3);
        }
        
        .stat-label {
            font-size: 0.6rem;
        }
        
        .stat-value {
            font-size: 1.1rem;
        }
        
        .stat-subtitle {
            font-size: 0.6rem;
        }
        
        .header-title h1 {
            font-size: 1.5rem;
        }
    }
    
    /* Responsive table on mobile - card view */
    @media (max-width: 640px) {
        .table-container {
            border-radius: 12px;
            padding: 8px;
            overflow: visible;
            background: transparent;
            border: none;
            box-shadow: none;
        }
        
        .table-header {
            margin-bottom: 12px;
        }
        
        #tradesTable thead {
            display: none !important;
        }
        
        #tradesTable {
            border-spacing: 0 !important;
            border-collapse: separate !important;
        }
        
        #tradesTable tbody tr {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            grid-template-rows: auto;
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
        
        #tradesTable tbody tr:hover {
            transform: none;
        }
        
        /* Base cell styling */
        #tradesTable tbody td {
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 8px 14px;
            border: none;
            text-align: left;
            font-size: 0.9rem;
            min-width: 0;
            color: var(--white);
        }
        
        #tradesTable tbody td:before {
            content: attr(data-label);
            font-weight: 500;
            color: rgba(255, 255, 255, 0.35);
            font-size: 0.6rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 2px;
            line-height: 1;
        }
        
        /* === CARD HEADER: Symbol (includes Direction, Qty, Leverage, Status) === */
        #tradesTable tbody td:nth-child(1) { display: none; } /* ID */
        #tradesTable tbody td:nth-child(2) { display: none; } /* Exchange */
        
        #tradesTable tbody td:nth-child(3) { /* Symbol */
            grid-column: 1 / 4;
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.08) 0%, rgba(16, 185, 129, 0.02) 100%);
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            padding: 10px 14px 8px;
        }
        
        #tradesTable tbody td:nth-child(3):before {
            font-size: 0.55rem;
            margin-bottom: 3px;
        }
        
        #tradesTable tbody td:nth-child(3) strong {
            font-size: 1.15rem;
            font-weight: 800;
            color: var(--white);
            letter-spacing: 0.5px;
        }
        
        /* === ROW 2: Entry, TP, SL === */
        #tradesTable tbody td:nth-child(4) { /* Entry */
            grid-column: 1;
            font-weight: 600;
            font-size: 0.88rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.03);
        }
        
        #tradesTable tbody td:nth-child(5) { /* TP */
            grid-column: 2;
            font-size: 0.82rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.03);
        }
        
        #tradesTable tbody td:nth-child(6) { /* SL */
            grid-column: 3;
            font-size: 0.82rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.03);
        }
        
        /* === ROW 3: PnL, ROI === */
        #tradesTable tbody td:nth-child(7) { /* PnL */
            grid-column: 1 / 2;
            font-size: 0.88rem;
            background: rgba(0, 0, 0, 0.15);
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }
        
        #tradesTable tbody td:nth-child(7) span {
            font-size: 1rem;
            font-weight: 700;
        }
        
        #tradesTable tbody td:nth-child(8) { /* ROI */
            grid-column: 2 / 4;
            font-size: 0.88rem;
            background: rgba(0, 0, 0, 0.15);
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }
        
        #tradesTable tbody td:nth-child(8) span {
            font-size: 1rem;
            font-weight: 700;
        }
        
        /* === FOOTER: Created + Closed (More space for dates) === */
        #tradesTable tbody td:nth-child(9) { /* Created */
            grid-column: 1 / 3;
            background: rgba(0, 0, 0, 0.2);
            border-top: 1px solid rgba(255, 255, 255, 0.06);
            font-size: 0.75rem;
            color: rgba(255, 255, 255, 0.5);
            padding: 8px 14px;
        }
        
        #tradesTable tbody td:nth-child(9):before {
            font-size: 0.5rem;
            color: rgba(255, 255, 255, 0.3);
        }
        
        #tradesTable tbody td:nth-child(10) { /* Closed */
            grid-column: 3;
            background: rgba(0, 0, 0, 0.2);
            border-top: 1px solid rgba(255, 255, 255, 0.06);
            font-size: 0.75rem;
            color: rgba(255, 255, 255, 0.5);
            padding: 8px 14px;
        }
        
        #tradesTable tbody td:nth-child(10):before {
            font-size: 0.5rem;
            color: rgba(255, 255, 255, 0.3);
        }
        
        /* DataTables sorting fix */
        #tradesTable tbody td.sorting_1 {
            background: transparent !important;
        }
        
        /* Fix badges not stretching full-width */
        .badge {
            width: auto !important;
            max-width: fit-content;
        }
        
        .exchange-badge {
            width: auto !important;
            max-width: fit-content;
        }
    }
</style>
@endsection

@section('content')
<div class="portfolio-dashboard">
    <div class="container">
        
        <!-- Page Header -->
        <div class="dashboard-header">
            <div class="header-title">
                <h1>
                    <i class="fa-solid fa-briefcase"></i> My Portfolio
                </h1>
                <p>Monitor all your trades across your exchanges</p>
            </div>
            <div id="syncStatus">
                <i class="fa-solid fa-sync fa-spin"></i> Syncing with Bybit...
            </div>
        </div>
        
        <!-- Filter Section -->
        <div class="filter-section">
            <form method="GET" action="/portfolio" id="filterForm">
                <div class="filter-row">
                    <div class="filter-group">
                        <label class="filter-label">Filter by Exchange/API</label>
                        <select name="exchange_id" id="exchangeFilter" class="filter-select">
                            <option value="">All Exchanges</option>
                            <?php foreach ($exchanges as $exchange): ?>
                                <option value="<?php echo $exchange['id']; ?>" 
                                    <?php echo ($selectedExchangeId == $exchange['id']) ? 'selected' : ''; ?>>
                                    <?php 
                                        echo strtoupper($exchange['exchange_name']);
                                        if ($exchange['nickname']) {
                                            echo ' - ' . htmlspecialchars($exchange['nickname']);
                                        }
                                        if ($exchange['environment'] !== 'LIVE') {
                                            echo ' [' . htmlspecialchars($exchange['environment']) . ']';
                                        }
                                        if (!empty($exchange['archived'])) {
                                            echo ' [DELETED]';
                                        }
                                    ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label class="filter-label">Filter by Status</label>
                        <select name="status_filter" id="statusFilter" class="filter-select">
                            <option value="all"       <?php echo ($selectedStatusFilter === 'all')    ? 'selected' : ''; ?>>All Trades</option>
                            <option value="filled"    <?php echo ($selectedStatusFilter === 'filled'  || $selectedStatusFilter === '') ? 'selected' : ''; ?>>All Trades Filled</option>
                            <option value="pending"   <?php echo ($selectedStatusFilter === 'pending') ? 'selected' : ''; ?>>Pending Trades</option>
                            <option value="timedout"  <?php echo ($selectedStatusFilter === 'timedout') ? 'selected' : ''; ?>>Timed Out Trades</option>
                            <option value="active"    <?php echo ($selectedStatusFilter === 'active')  ? 'selected' : ''; ?>>Active Trades</option>
                            <option value="closed"    <?php echo ($selectedStatusFilter === 'closed')  ? 'selected' : ''; ?>>Closed Trades</option>
                        </select>
                    </div>
                </div>
            </form>
        </div>
        
        <!-- Statistics Grid -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-label">
                    <i class="fa-solid fa-chart-line"></i>
                    Total Trades
                </div>
                <div class="stat-value"><?php echo number_format($statistics['total_trades']); ?></div>
                <div class="stat-subtitle">All time</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-label">
                    <i class="fa-solid fa-rotate"></i>
                    Open Trades
                </div>
                <div class="stat-value" style="color: #60A5FA;">
                    <?php echo number_format($statistics['open_trades']); ?>
                </div>
                <div class="stat-subtitle">Currently active</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-label">
                    <i class="fa-solid fa-circle-check"></i>
                    Win / Loss
                </div>
                <div class="stat-value">
                    <span style="color: var(--emerald-growth);"><?php echo $statistics['winning_trades']; ?></span>
                    <span style="color: var(--color-text-secondary); font-size: 0.7em;">/</span>
                    <span style="color: #F87171;"><?php echo $statistics['losing_trades']; ?></span>
                </div>
                <div class="stat-subtitle">
                    <?php 
                        $closed = $statistics['winning_trades'] + $statistics['losing_trades'];
                        $winRate = $closed > 0 ? ($statistics['winning_trades'] / $closed * 100) : 0;
                        echo number_format($winRate, 1) . '% win rate';
                    ?>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-label">
                    <i class="fa-solid fa-sack-dollar"></i>
                    Total PnL
                </div>
                <div class="stat-value <?php echo $statistics['combined_pnl'] >= 0 ? 'pnl-positive' : 'pnl-negative'; ?>" id="stat-total-pnl">
                    <?php echo ($statistics['combined_pnl'] >= 0 ? '+' : '') . number_format($statistics['combined_pnl'], 2); ?>
                </div>
                <div class="stat-subtitle">Realized + unrealized</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-label">
                    <i class="fa-solid fa-bullseye"></i>
                    Total ROI
                </div>
                <div class="stat-value <?php echo $statistics['total_roi'] >= 0 ? 'pnl-positive' : 'pnl-negative'; ?>" id="stat-total-roi">
                    <?php echo ($statistics['total_roi'] >= 0 ? '+' : '') . number_format($statistics['total_roi'], 2); ?>%
                </div>
                <div class="stat-subtitle">Sum of all trade ROI</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-label">
                    <i class="fa-solid fa-chart-simple"></i>
                    Avg ROI %
                </div>
                <div class="stat-value <?php echo $statistics['avg_roi'] >= 0 ? 'pnl-positive' : 'pnl-negative'; ?>" id="stat-avg-roi">
                    <?php echo ($statistics['avg_roi'] >= 0 ? '+' : '') . number_format($statistics['avg_roi'], 2); ?>%
                </div>
                <div class="stat-subtitle">Average return per trade</div>
            </div>
        </div>
        
        <!-- Trades Table -->
        <div class="table-container">
            <div class="table-header">
                <h2 class="table-title">All Trades</h2>
            </div>
            
            <table id="tradesTable" class="display">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Exchange</th>
                        <th>Symbol</th>
                        <th>Entry (USDT)</th>
                        <th>TP</th>
                        <th>SL</th>
                        <th>PnL (USDT)</th>
                        <th>ROI %</th>
                        <th>Created</th>
                        <th>Closed</th>
                    </tr>
                </thead>
                <tbody>
                    <!-- Data loaded via AJAX -->
                </tbody>
            </table>
        </div>
        
    </div>
</div>
@endsection

@section('scripts')
<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
<script>
    $(document).ready(function() {
        // ── Read URL state ──
        const urlParams = new URLSearchParams(window.location.search);
        const urlPage = parseInt(urlParams.get('page')) || 0;
        const urlPageLength = parseInt(urlParams.get('pageLength')) || 25;
        const urlSearch = urlParams.get('search') || '';
        const urlSortCol = parseInt(urlParams.get('sortCol')) || 8;
        const urlSortDir = urlParams.get('sortDir') || 'desc';
        const urlStatusFilter = urlParams.get('status_filter') || 'filled';

        // Pre-select the status dropdown to match the URL param
        const statusFilterEl = document.getElementById('statusFilter');
        if (statusFilterEl && urlStatusFilter) {
            statusFilterEl.value = urlStatusFilter;
        }

        // Clickable rows — navigate to trade detail, preserving current table state
        $(document).on('click', 'tr[data-href]', function(e) {
            if ($(e.target).closest('a').length) return;
            // Build return URL with current table state
            var href = $(this).data('href');
            var returnParams = getCurrentParams();
            var returnUrl = '/portfolio' + (returnParams ? '?' + returnParams : '');
            // Store return URL so the detail page can use it
            sessionStorage.setItem('portfolioReturnUrl', returnUrl);
            window.location.href = href;
        });

        // Also store return URL when clicking the symbol link
        $(document).on('click', 'a[href^="/portfolio/trade/"]', function() {
            var returnParams = getCurrentParams();
            var returnUrl = '/portfolio' + (returnParams ? '?' + returnParams : '');
            sessionStorage.setItem('portfolioReturnUrl', returnUrl);
        });

        var table = $('#tradesTable').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: '/portfolio/data',
                data: function(d) {
                    // Add exchange filter to AJAX request
                    const exchangeFilter = document.getElementById('exchangeFilter');
                    if (exchangeFilter && exchangeFilter.value !== '') {
                        d.exchange_id = exchangeFilter.value;
                    }
                    // Add status filter to AJAX request
                    const statusFilter = document.getElementById('statusFilter');
                    if (statusFilter) {
                        d.status_filter = statusFilter.value || 'filled';
                    }
                }
            },
            order: [[urlSortCol, urlSortDir]],
            pageLength: urlPageLength,
            displayStart: urlPage * urlPageLength,
            searchDelay: 500,
            search: { search: urlSearch },
            lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
            columns: [
                { data: 'id' },
                {
                    data: null,
                    orderable: false,
                    render: function(data, type, row) {
                        let html = '<div class="exchange-badge">' + row.exchange_name.toUpperCase();
                        if (row.exchange_nickname) {
                            html += ' <span style="color: var(--color-text-secondary);">(' + row.exchange_nickname + ')</span>';
                        }
                        html += '</div>';
                        return html;
                    }
                },
                {
                    data: 'symbol',
                    render: function(data, type, row) {
                        const direction = row.direction.toUpperCase() == 'LONG' ? '↗' : '↘';
                        const directionText = row.direction.toUpperCase();
                        const quantity = row.quantity ? parseFloat(row.quantity).toFixed(2) : '0';
                        const leverage = row.leverage;
                        const statusClass = row.status.toLowerCase().replace(/_/g, '-');
                        let statusBadge = '';
                        
                        // Compact status badges
                        if (row.status === 'PENDING' && row.order_filled_at === null) {
                            statusBadge = '<span class="badge badge-pending" style="font-size: 0.6rem; padding: 2px 6px;">LIMIT</span>';
                            stausBadge = '<span class="badge badge-pending" style="font-size: 0.6rem; padding: 2px 6px;">LIMIT</span>';
                        } else if (row.status === 'PENDING') {
                            statusBadge = '<span class="badge badge-pending" style="font-size: 0.6rem; padding: 2px 6px;">PENDING</span>';
                            statusBadge = '<span class="badge badge-pending" style="font-size: 0.6rem; padding: 2px 6px;">PENDING</span>';
                        } else if (row.status === 'OPEN') {
                            statusBadge = '<span class="badge badge-open" style="font-size: 0.6rem; padding: 2px 6px;">In Progress</span>';
                        } else if (row.status === 'PARTIAL_TP') {
                            statusBadge = '<span class="badge badge-partial-tp" style="font-size: 0.6rem; padding: 2px 6px;">PARTIAL</span>';
                            statusBadge = '<span class="badge badge-partial-tp" style="font-size: 0.6rem; padding: 2px 6px;">Closed Partial</span>';
                        } else if (row.status.startsWith('CLOSED')) {
                            const reason = row.status.replace('CLOSED_', '');
                            if (reason === 'SL') {
                                statusBadge = '<span class="badge badge-closed-sl" style="font-size: 0.6rem; padding: 2px 6px;">SL Hit</span>';
                            } else if (reason === 'MANUAL') {
                                statusBadge = '<span class="badge badge-closed-manual" style="font-size: 0.6rem; padding: 2px 6px;">Closed Manually</span>';
                            } else {
                                statusBadge = '<span class="badge badge-' + statusClass + '" style="font-size: 0.6rem; padding: 2px 6px;">' + reason + '</span>';
                                statusBadge = '<span class="badge badge-' + statusClass + '" style="font-size: 0.6rem; padding: 2px 6px;">Closed ' + reason + '</span>';
                            }
                        } else if (row.status === 'FAILED') {
                            statusBadge = '<span class="badge badge-failed" style="font-size: 0.6rem; padding: 2px 6px;">FAILED</span>';
                        } else if (row.status === 'CANCELLED_TIMEOUT') {
                            statusBadge = '<span class="badge badge-failed" style="font-size: 0.6rem; padding: 2px 6px;">Timed Out</span>';
                        }

                        return '<a href="/portfolio/trade/' + row.id + '" style="color: var(--white); text-decoration: none;"><div style="margin-bottom: 4px;"><strong style="font-size: 0.95rem;">' + data + '</strong> <span style="color: #C084FC; font-weight: 600;">' + leverage + 'x</span> <span style="color: rgba(255,255,255,0.5); font-size: 0.75rem;">(Qty: ' + quantity + ')</span></div><div style="display: flex; gap: 6px; align-items: center;"><span class="direction-badge-' + row.direction.toLowerCase() + '" style="font-size: 0.7rem;">' + direction + ' ' + directionText + '</span>' + statusBadge + '</div></a>';
                    }
                },
                {
                    data: 'entry_price',
                    className: 'dt-right',
                    render: function(data, type, row) {
                        return parseFloat(data).toFixed(6).replace(/\.?0+$/, '');
                    }
                },
                {
                    data: null,
                    orderable: false,
                    render: function(data, type, row) {
                        const tp1 = parseFloat(row.tp1_target_price).toFixed(6).replace(/\.?0+$/, '');
                        const tp2 = parseFloat(row.tp2_target_price).toFixed(6).replace(/\.?0+$/, '');
                        return '<div style="font-size: 11px;"><div>' + tp1 + '</div><div style="color: var(--color-text-secondary);">' + tp2 + '</div></div>';
                    }
                },
                {
                    data: 'current_sl_price',
                    render: function(data) {
                        return '<span style="color: #F87171;">' + parseFloat(data).toFixed(6).replace(/\.?0+$/, '') + '</span>';
                    }
                },
                {
                    data: null,
                    className: 'dt-right',
                    render: function(data, type, row) {
                        const closedStatuses = ['CLOSED_TP', 'CLOSED_TP2', 'CLOSED_SL', 'CLOSED_TRAILING', 'CLOSED_MANUAL', 'FAILED', 'CANCELLED_TIMEOUT'];
                        const isClosed = closedStatuses.includes(row.status);
                        const isPending = row.status === 'PENDING' && row.order_filled_at === null;
                        
                        if (isPending) {
                            return '<span style="color: var(--color-text-secondary); font-style: italic;">Pending</span>';
                        }
                        
                        const pnl = isClosed ? parseFloat(row.realized_pnl || 0) : parseFloat(row.unrealized_pnl || 0);
                        const pnlClass = pnl >= 0 ? 'pnl-positive' : 'pnl-negative';
                        const pnlSign = pnl >= 0 ? '+' : '-';
                        
                        if (Math.abs(pnl) > 0.01) {
                            return '<span class="' + pnlClass + '">' + pnlSign + Math.abs(pnl).toFixed(2) + '</span>';
                        }
                        return '<span class="pnl-loading" style="color: var(--color-text-secondary);font-size:0.7rem;"><i class="fa-solid fa-sync fa-spin"></i></span>';
                    },
                    createdCell: function(td, cellData, rowData, row, col) {
                        const closedStatuses = ['CLOSED_TP', 'CLOSED_TP2', 'CLOSED_SL', 'CLOSED_TRAILING', 'CLOSED_MANUAL', 'FAILED', 'CANCELLED_TIMEOUT'];
                        const isActive = ['OPEN', 'PARTIAL_TP'].includes(rowData.status);
                        
                        $(td).attr('data-trade-id', rowData.id);
                        
                        // Only add realtime class and WS data attributes for active trades
                        if (isActive) {
                            $(td).addClass('realtime-pnl');
                            $(td).attr('data-entry-price', rowData.entry_price);
                            $(td).attr('data-quantity', rowData.quantity);
                            $(td).attr('data-leverage', rowData.leverage);
                            $(td).attr('data-direction', rowData.direction);
                            $(td).attr('data-symbol', rowData.symbol);
                            $(td).attr('data-status', rowData.status);
                            $(td).attr('data-exchange-id', rowData.exchange_user_id);
                        }
                    }
                },
                {
                    data: 'current_roi',
                    className: 'dt-right',
                    render: function(data, type, row) {
                        const closedStatuses = ['CLOSED_TP', 'CLOSED_TP2', 'CLOSED_SL', 'CLOSED_TRAILING', 'CLOSED_MANUAL', 'FAILED', 'CANCELLED_TIMEOUT'];
                        const isClosed = closedStatuses.includes(row.status);
                        const isPending = row.status === 'PENDING' && row.order_filled_at === null;
                        
                        if (isPending) {
                            return '<span style="color: var(--color-text-secondary); font-style: italic;">Pending</span>';
                        }
                        
                        // Compute ROI on-the-fly from PnL and margin (mirrors PortfolioController::show logic)
                        const entryPrice = parseFloat(row.actual_entry_price || row.entry_price) || 0;
                        const quantity = parseFloat(row.quantity) || 0;
                        const leverage = parseInt(row.leverage) || 1;
                        const margin = (entryPrice > 0 && leverage > 0) ? (entryPrice * quantity / leverage) : 0;
                        const pnl = isClosed ? parseFloat(row.realized_pnl || 0) : parseFloat(row.unrealized_pnl || 0);
                        let roi = margin > 0 ? (pnl / margin) * 100 : 0;
                        
                        // Fall back to stored current_roi if computed ROI is 0 but stored value exists
                        if (roi === 0 && parseFloat(data || 0) !== 0) {
                            roi = parseFloat(data);
                        }
                        
                        if (roi !== 0) {
                            const roiClass = roi >= 0 ? 'pnl-positive' : 'pnl-negative';
                            const roiSign = roi >= 0 ? '+' : '';
                            return '<span class="' + roiClass + '">' + roiSign + roi.toFixed(2) + '%</span>';
                        }
                        return '<span style="color: var(--color-text-secondary);font-size:.7rem;"><i class="fa-solid fa-sync fa-spin"></i></span>';
                    },
                    createdCell: function(td, cellData, rowData, row, col) {
                        const isActive = ['OPEN', 'PARTIAL_TP'].includes(rowData.status);
                        
                        $(td).attr('data-trade-id', rowData.id);
                        
                        // Only add realtime class for active trades
                        if (isActive) {
                            $(td).addClass('realtime-roi');
                        }
                    }
                },
                {
                    data: 'created_at',
                    render: function(data) {
                        const utcDate = new Date(data + 'Z');
                        const months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
                        const utcMonth = months[utcDate.getUTCMonth()];
                        const utcDay = utcDate.getUTCDate();
                        const utcYear = utcDate.getUTCFullYear();
                        const utcHours = utcDate.getUTCHours().toString().padStart(2, '0');
                        const utcMins = utcDate.getUTCMinutes().toString().padStart(2, '0');
                        
                        // Local time
                        const localMonth = months[utcDate.getMonth()];
                        const localDay = utcDate.getDate();
                        const localYear = utcDate.getFullYear();
                        const localHours = utcDate.getHours().toString().padStart(2, '0');
                        const localMins = utcDate.getMinutes().toString().padStart(2, '0');
                        const shortTz = utcDate.toLocaleTimeString('en-US', { timeZoneName: 'short' }).split(' ').pop();
                        
                        return '<div class="time-utc">' + utcMonth + ' ' + utcDay + ', ' + utcYear + ' ' + utcHours + ':' + utcMins + ' <span class="tz-label">UTC</span></div><div class="time-local">' + localMonth + ' ' + localDay + ', ' + localYear + ' ' + localHours + ':' + localMins + ' <span class="tz-label">' + shortTz + '</span></div>';
                    }
                },
                {
                    data: 'closed_at',
                    render: function(data, type, row) {
                        if (data) {
                            const utcDate = new Date(data + 'Z');
                            const months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
                            const utcMonth = months[utcDate.getUTCMonth()];
                            const utcDay = utcDate.getUTCDate();
                            const utcYear = utcDate.getUTCFullYear();
                            const utcHours = utcDate.getUTCHours().toString().padStart(2, '0');
                            const utcMins = utcDate.getUTCMinutes().toString().padStart(2, '0');
                            
                            // Local time
                            const localMonth = months[utcDate.getMonth()];
                            const localDay = utcDate.getDate();
                            const localYear = utcDate.getFullYear();
                            const localHours = utcDate.getHours().toString().padStart(2, '0');
                            const localMins = utcDate.getMinutes().toString().padStart(2, '0');
                            const shortTz = utcDate.toLocaleTimeString('en-US', { timeZoneName: 'short' }).split(' ').pop();
                            
                            let html = '<div class="time-utc">' + utcMonth + ' ' + utcDay + ', ' + utcYear + ' ' + utcHours + ':' + utcMins + ' <span class="tz-label">UTC</span></div><div class="time-local">' + localMonth + ' ' + localDay + ', ' + localYear + ' ' + localHours + ':' + localMins + ' <span class="tz-label">' + shortTz + '</span></div>';
                            if (row.close_reason) {
                                html += '<div style="font-size: 0.75rem; color: var(--color-text-secondary); margin-top: 2px;">' + row.close_reason + '</div>';
                            }
                            return html;
                        }
                        return '<span style="color: var(--color-text-secondary);">-</span>';
                    }
                }
            ],
            language: {
                search: "Search trades:",
                lengthMenu: "Show _MENU_ trades per page",
                info: "Showing _START_ to _END_ of _TOTAL_ trades",
                infoEmpty: "No trades found",
                infoFiltered: "(filtered from _MAX_ total trades)",
                processing: "Loading trades...",
                paginate: {
                    first: "First",
                    last: "Last",
                    next: "Next",
                    previous: "Previous"
                }
            },
            createdRow: function(row, data, dataIndex) {
                $(row).attr('data-href', '/portfolio/trade/' + data.id);
                var labels = ['ID','Exchange','Symbol','Entry (USDT)','TP','SL','PnL (USDT)','ROI %','Created','Closed'];
                $(row).find('td').each(function(i) {
                    $(this).attr('data-label', labels[i]);
                });
            }
        });

        // ── URL state sync ──
        function getCurrentParams() {
            var page = table.page();
            var info = table.page.info();
            var pageLength = info.length;
            var search = table.search();
            var order = table.order();
            var sortCol = order.length > 0 ? order[0][0] : 8;
            var sortDir = order.length > 0 ? order[0][1] : 'desc';
            var statusFilter = (document.getElementById('statusFilter') || {}).value || 'filled';
            var exchangeId = (document.getElementById('exchangeFilter') || {}).value || '';

            var params = new URLSearchParams();
            if (page !== 0) params.set('page', page);
            if (pageLength !== 25) params.set('pageLength', pageLength);
            if (search !== '') params.set('search', search);
            if (sortCol !== 8 || sortDir !== 'desc') {
                params.set('sortCol', sortCol);
                params.set('sortDir', sortDir);
            }
            if (statusFilter && statusFilter !== 'filled') params.set('status_filter', statusFilter);
            if (exchangeId !== '') params.set('exchange_id', exchangeId);
            return params.toString();
        }

        function updateURL() {
            var queryString = getCurrentParams();
            var newURL = queryString ? window.location.pathname + '?' + queryString : window.location.pathname;
            window.history.replaceState(null, '', newURL);
        }

        table.on('page.dt', updateURL);
        table.on('length.dt', updateURL);
        table.on('order.dt', updateURL);

        var searchTimeout;
        table.on('search.dt', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(function() {
                // New search = new data set; reset the map so stale trades are not mixed in
                tradesDataMap = {};
                serverStats = { total_pnl: 0, total_margin: 0, avg_roi: 0, trade_count: 0 };
                updateURL();
            }, 500);
        });
        
        // Capture server-side aggregate stats and populate tradesDataMap on every AJAX response
        table.on('xhr.dt', function(e, settings, json) {
            if (!json) return;

            // Update server-side aggregate stats (covers ALL filtered records)
            if (json.stats) {
                serverStats = {
                    total_pnl:    parseFloat(json.stats.total_pnl    || 0),
                    total_margin: parseFloat(json.stats.total_margin || 0),
                    avg_roi:      parseFloat(json.stats.avg_roi      || 0),
                    trade_count:  parseInt(json.stats.trade_count    || 0)
                };
            }

            // Populate tradesDataMap with newly loaded rows.
            // Only set originalPnl once per trade so that WS deltas already applied
            // for this session are not overwritten.
            const closedStatuses = ['CLOSED_TP','CLOSED_TP2','CLOSED_SL','CLOSED_TRAILING','CLOSED_MANUAL','FAILED','CANCELLED_TIMEOUT'];
            if (Array.isArray(json.data)) {
                json.data.forEach(function(row) {
                    const tradeId = String(row.id);
                    const isClosed = closedStatuses.includes(row.status);
                    const isPending = row.status === 'PENDING' && !row.order_filled_at;
                    const pnl = isClosed
                        ? parseFloat(row.realized_pnl  || 0)
                        : parseFloat(row.unrealized_pnl || 0);
                    const leverage   = parseInt(row.leverage)  || 1;
                    const entryPrice = parseFloat(row.entry_price) || 0;
                    const quantity   = parseFloat(row.quantity)    || 0;
                    const margin     = entryPrice > 0 && leverage > 0
                        ? entryPrice * quantity / leverage : 0;

                    if (!tradesDataMap[tradeId]) {
                        // First time we see this trade in this filter session
                        tradesDataMap[tradeId] = {
                            originalPnl: pnl,
                            currentPnl:  pnl,
                            margin:      margin,
                            isPending:   isPending
                        };
                    } else {
                        // Trade already in map (e.g. revisiting a page) — refresh margin
                        // but keep currentPnl so we don't lose live WS updates
                        tradesDataMap[tradeId].margin      = margin;
                        tradesDataMap[tradeId].originalPnl = pnl; // refresh server value
                        tradesDataMap[tradeId].isPending   = isPending;
                    }
                });
            }

            // Immediately update stat cards with the accurate server-side totals.
            // This runs as soon as the AJAX response arrives, before any WS event fires.
            recalcStatCards();
        });

        // Filter change handlers — new data set, clear the map
        function onFilterChange() {
            tradesDataMap = {};
            serverStats = { total_pnl: 0, total_margin: 0, avg_roi: 0, trade_count: 0 };
            table.ajax.reload();
            updateURL();
        }

        $('#exchangeFilter').on('change', onFilterChange);
        $('#statusFilter').on('change', onFilterChange);
        
        // Reinitialize WebSocket after table draw (for AJAX-loaded rows)
        table.on('draw.dt', function() {
            initBybitWebSocket();
        });
        
        // Sync positions with Bybit on page load
        syncPositionsWithBybit();
        
        // Sync positions every 60 seconds
        setInterval(syncPositionsWithBybit, 60000);
        
        // Real-time PnL WebSocket Connection to Bybit
        initBybitWebSocket();
    });
    
    // Sync positions with Bybit
    function syncPositionsWithBybit() {
        console.log('🔄 Syncing positions with Bybit...');
        
        // Show sync indicator
        const syncStatus = document.getElementById('syncStatus');
        if (syncStatus) {
            syncStatus.style.display = 'flex';
            syncStatus.innerHTML = '<i class="fa-solid fa-sync fa-spin"></i> Syncing with Bybit...';
            syncStatus.style.background = 'rgba(59, 130, 246, 0.1)';
            syncStatus.style.borderColor = 'rgba(59, 130, 246, 0.3)';
            syncStatus.style.color = '#60A5FA';
        }
        
        fetch('/api/trades/sync-positions', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
            }
        })
        .then(response => response.json())
        .then(data => {
            // Hide sync indicator
            if (syncStatus) {
                syncStatus.style.display = 'none';
            }
            
            if (data.success) {
                console.log('✅ Position sync completed:', data);
                
                // Update PnL values in-place via AJAX
                if (data.results) {
                    data.results.forEach(result => {
                        if (result.result && result.result.results) {
                            result.result.results.forEach(trade => {
                                if (trade.status === 'updated' && trade.unrealized_pnl !== undefined) {
                                    updatePnLDisplay(trade.trade_id, trade.unrealized_pnl);
                                }
                                if (trade.status === 'closed' && trade.realized_pnl !== undefined) {
                                    // Update closed trade PnL and status badge
                                    const pnlCell = document.querySelector(`.realtime-pnl[data-trade-id="${trade.trade_id}"]`);
                                    if (pnlCell) {
                                        const pnl = parseFloat(trade.realized_pnl);
                                        const pnlClass = pnl >= 0 ? 'pnl-positive' : 'pnl-negative';
                                        const pnlSign = pnl >= 0 ? '+' : '-';
                                        pnlCell.innerHTML = `<span class="${pnlClass}">${pnlSign}${Math.abs(pnl).toFixed(2)} USDT</span>`;
                                    }
                                }
                            });
                        }
                    });
                }
                
                if (syncStatus) {
                    syncStatus.innerHTML = '<i class="fa-solid fa-check"></i> Positions synced';
                    syncStatus.style.background = 'rgba(16, 185, 129, 0.1)';
                    syncStatus.style.borderColor = 'rgba(16, 185, 129, 0.3)';
                    syncStatus.style.color = 'var(--emerald-growth)';
                    syncStatus.style.display = 'flex';
                    setTimeout(() => { syncStatus.style.display = 'none'; }, 3000);
                }
            } else {
                console.warn('❌ Position sync failed:', data.error);
            }
        })
        .catch(error => {
            console.error('❌ Error syncing positions:', error);
            if (syncStatus) {
                syncStatus.style.display = 'none';
            }
        });
    }
    
    // ── Client-side trade data store ──
    // Keyed by trade ID; accumulates across all pages visited in the current filter session.
    // serverStats holds aggregate totals for ALL filtered records returned by the server.
    // recalcStatCards() = serverStats baseline + deltas for trades whose PnL was updated by WS/sync.
    let tradesDataMap = {};
    let serverStats = { total_pnl: 0, total_margin: 0, avg_roi: 0, trade_count: 0 };

    // Store active WebSocket connections
    let bybitWs = null;
    let reconnectInterval = null;
    let activeExchanges = new Set();
    let symbolToTradeMap = {};
    
    function initBybitWebSocket() {
        // Close existing WebSocket connection if any
        if (bybitWs) {
            console.log('🔌 Closing existing WebSocket connection...');
            bybitWs.close();
            bybitWs = null;
        }
        
        // Clear existing reconnect interval
        if (reconnectInterval) {
            clearInterval(reconnectInterval);
            reconnectInterval = null;
        }
        
        // Reset tracking maps
        activeExchanges = new Set();
        symbolToTradeMap = {};
        
        // Collect all active trades
        const activeTrades = [];
        document.querySelectorAll('.realtime-pnl').forEach(cell => {
            const status = cell.getAttribute('data-status');
            
            // Only track OPEN or PARTIAL_TP trades for real-time updates
            if (!['OPEN', 'PARTIAL_TP'].includes(status)) {
                return;
            }
            
            const tradeId = cell.getAttribute('data-trade-id');
            const symbol = cell.getAttribute('data-symbol');
            const exchangeId = cell.getAttribute('data-exchange-id');
            
            console.log(`🔍 Found trade: ID=${tradeId}, Symbol=${symbol}, Exchange=${exchangeId}, Status=${status}`);
            
            activeTrades.push({ tradeId, symbol, exchangeId });
            activeExchanges.add(exchangeId);
            
            if (!symbolToTradeMap[symbol]) {
                symbolToTradeMap[symbol] = [];
            }
            symbolToTradeMap[symbol].push(tradeId);
            
            console.log(`Tracking trade ${tradeId}: ${symbol} on exchange ${exchangeId}`);
        });
        
        console.log('🎯 Active trades found:', activeTrades.length);
        console.log('🎯 Active exchanges:', Array.from(activeExchanges));
        
        // Only connect if there are active trades
        if (activeTrades.length === 0) {
            console.log('No active trades to monitor');
            return;
        }
        
        // Use the first exchange to get credentials (assuming one exchange for now)
        const exchangeId = Array.from(activeExchanges)[0];
        
        console.log(`🔐 Getting WebSocket credentials for exchange ${exchangeId}...`);
        
        // Get authentication credentials
        fetch(`/api/websocket/auth?exchange_id=${exchangeId}`)
        .then(response => response.json())
        .then(authData => {
            if (!authData.success) {
                console.error('❌ Failed to get WebSocket credentials:', authData.error);
                return;
            }
            
            console.log(`✅ Connecting to Bybit Private WebSocket...`);
            
            // Connect to authenticated private WebSocket
            bybitWs = new WebSocket(authData.wsUrl);
            
            bybitWs.onopen = function() {
                console.log('🔌 Bybit Private WebSocket connected');
                
                // Log authentication details for debugging
                console.log('Auth details:', {
                    apiKey: authData.apiKey,
                    expires: authData.expires,
                    signature: authData.signature
                });
                
                // Authenticate
                const authMessage = {
                    "op": "auth",
                    "args": [authData.apiKey, authData.expires, authData.signature]
                };
                bybitWs.send(JSON.stringify(authMessage));
                console.log('🔐 Sent authentication...');
            };
            
            bybitWs.onmessage = function(event) {
                try {
                    const data = JSON.parse(event.data);
                    
                    console.log('📩 WebSocket message received:', data);
                    
                    // Handle authentication response
                    if (data.op === 'auth') {
                        if (data.success) {
                            console.log('✅ Authentication successful!');
                            
                            // Subscribe to position updates
                            const positionSubscription = {
                                "op": "subscribe",
                                "args": ["position"]
                            };
                            bybitWs.send(JSON.stringify(positionSubscription));
                            console.log('📊 Subscribed to position updates');
                        } else {
                            console.error('❌ Authentication failed:', data);
                        }
                        return;
                    }
                    
                    // Handle subscription confirmation
                    if (data.op === 'subscribe') {
                        console.log('✅ Subscription confirmed:', data.success ? 'Success' : 'Failed');
                        
                        // Fetch initial positions since WebSocket only sends updates on changes
                        if (data.success) {
                            console.log(`📊 Fetching initial positions for exchange ${exchangeId}...`);
                            fetchInitialPositions(exchangeId);
                        }
                        return;
                    }
                    
                    // Handle position updates
                    if (data.topic === 'position') {
                        console.log('📊 Position data received:', data.data);
                        handlePositionUpdate(data.data);
                    }
                    
                    // Handle errors
                    if (data.ret_msg && data.ret_msg !== 'OK') {
                        console.error('❌ WebSocket error:', data.ret_msg);
                    }
                    
                } catch (error) {
                    console.error('❌ Error parsing WebSocket message:', error);
                    console.log('❌ Raw message:', event.data);
                }
            };
            
            setupWebSocketErrorHandlers();
        })
        .catch(error => {
            console.error('❌ Error getting WebSocket credentials:', error);
        });
    }
    
    function setupWebSocketErrorHandlers() {
        
        bybitWs.onerror = function(error) {
            console.error('❌ Bybit WebSocket error:', error);
        };
        
        bybitWs.onclose = function() {
            console.log('🔌 Bybit WebSocket disconnected');
            // Attempt to reconnect after 5 seconds
            if (reconnectInterval) clearTimeout(reconnectInterval);
            reconnectInterval = setTimeout(() => {
                console.log('🔄 Attempting to reconnect...');
                initBybitWebSocket();
            }, 5000);
        };
    }
    
    function fetchInitialPositions(exchangeId) {
        console.log(`🔄 Fetching initial positions for exchange ${exchangeId}...`);
        
        // Use the existing sync-positions endpoint to get current PnL
        fetch(`/api/trades/sync-positions?exchange_user_id=${exchangeId}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'same-origin'  // Include session cookies
        })
        .then(response => {
            console.log(`📡 Sync response status: ${response.status}`);
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }
            return response.text(); // Get as text first to debug
        })
        .then(text => {
            console.log('📋 Raw sync response:', text);
            try {
                const data = JSON.parse(text);
                console.log('✅ Parsed sync response:', data);
                
                // Update PnL values directly instead of reloading page
                if (data.success) {
                    let totalUpdated = 0;
                    
                    // Handle the results array directly from BybitPositionService
                    if (data.results && Array.isArray(data.results)) {
                        console.log(`📊 Processing ${data.results.length} trade results...`);
                    data.results.forEach((tradeUpdate, index) => {
                        console.log(`📈 Result ${index + 1}:`, tradeUpdate);
                        
                        // Check if this result has PnL data
                        if (tradeUpdate.trade_id && tradeUpdate.unrealized_pnl !== undefined) {
                            updatePnLDisplay(tradeUpdate.trade_id, tradeUpdate.unrealized_pnl);
                            // Update entry price from API if available
                            if (tradeUpdate.entry_price !== undefined) {
                                updateEntryPriceDisplay(tradeUpdate.trade_id, tradeUpdate.entry_price);
                            }
                            totalUpdated++;
                            console.log(`✅ Updated trade ${tradeUpdate.trade_id} PnL: ${tradeUpdate.unrealized_pnl}, Entry: ${tradeUpdate.entry_price}`);
                        } else {
                            console.log(`⚠️ Skipping result ${index + 1} - No PnL data:`, {
                                has_trade_id: !!tradeUpdate.trade_id,
                                has_unrealized_pnl: tradeUpdate.unrealized_pnl !== undefined,
                                has_realized_pnl: tradeUpdate.realized_pnl !== undefined,
                                status: tradeUpdate.status,
                                all_keys: Object.keys(tradeUpdate),
                                full_object: tradeUpdate
                            });
                        }
                    });
                } else {
                    console.warn('⚠️ No results array found in response');
                }
                    
                    console.log(`✅ Updated ${totalUpdated} trades with initial PnL`);
                    
                    if (totalUpdated === 0) {
                        console.warn('⚠️ No trades were updated - check response format');
                        console.log('📋 Full response for debugging:', data);
                    }
                } else {
                    console.error('❌ Sync failed:', data.error || 'Unknown error');
                }
            } catch (e) {
                console.error('❌ JSON parse error:', e.message);
                console.error('❌ Response was:', text);
            }
        })
        .catch(error => {
            console.error('❌ Error fetching initial positions:', error.message);
        });
    }
    
    function updatePnLDisplay(tradeId, unrealizedPnl) {
        const pnl = parseFloat(unrealizedPnl);

        // Update tradesDataMap so recalcStatCards() uses the full dataset
        const key = String(tradeId);
        if (tradesDataMap[key]) {
            tradesDataMap[key].currentPnl = pnl;
        }

        const pnlCell = document.querySelector(`.realtime-pnl[data-trade-id="${tradeId}"]`);
        if (pnlCell) {
            const pnlClass = pnl >= 0 ? 'pnl-positive' : 'pnl-negative';
            const pnlSign  = pnl >= 0 ? '+' : '-';
            pnlCell.innerHTML = `<span class="${pnlClass}">${pnlSign}${Math.abs(pnl).toFixed(2)}</span>`;
            pnlCell.classList.remove('pnl-loading');
        } else {
            console.warn(`⚠️ No PnL cell found for trade ${tradeId}`);
        }
        recalcStatCards();
    }
    
    function updateEntryPriceDisplay(tradeId, entryPrice) {
        const priceCell = document.querySelector(`.entry-price[data-trade-id="${tradeId}"]`);
        if (priceCell) {
            priceCell.textContent = formatPrice(parseFloat(entryPrice));
            // Also update the data attribute for ROI calculations
            const pnlCell = document.querySelector(`.realtime-pnl[data-trade-id="${tradeId}"]`);
            if (pnlCell) {
                pnlCell.setAttribute('data-entry-price', entryPrice);
            }
        }
    }
    
    // Format price with appropriate decimal places
    function formatPrice(price) {
        if (price >= 1000) return price.toFixed(2);
        if (price >= 1) return price.toFixed(4);
        if (price >= 0.01) return price.toFixed(4);
        return price.toFixed(6);
    }
    
    function handlePositionUpdate(positions) {
        if (!Array.isArray(positions)) {
            positions = [positions];
        }
        
        console.log('📊 Processing position updates:', positions);
        
        positions.forEach(position => {
            const symbol = position.symbol;
            const unrealisedPnl = parseFloat(position.unrealisedPnl);
            const markPrice = parseFloat(position.markPrice);
            const size = parseFloat(position.size);
            
            // Skip if position is closed
            if (size === 0) {
                return;
            }
            
            console.log(`📊 Position update for ${symbol}: PnL = ${unrealisedPnl.toFixed(2)} USDT, Mark Price = ${markPrice.toFixed(2)}`);
            
            // Update all trades with this symbol
            if (symbolToTradeMap[symbol]) {
                symbolToTradeMap[symbol].forEach(tradeId => {
                    updateTradeRealTimePnL(tradeId, unrealisedPnl, markPrice);
                });
            }
        });
    }
    
    function updateTradeRealTimePnL(tradeId, unrealisedPnl, currentPrice) {
        console.log(`💰 Updating trade ${tradeId}: PnL=${unrealisedPnl}, Price=${currentPrice}`);

        if (isNaN(unrealisedPnl)) {
            console.error(`❌ Invalid PnL for trade ${tradeId}:`, unrealisedPnl);
            return;
        }

        // Update tradesDataMap so the full-dataset stat calculation is correct
        const key = String(tradeId);
        if (tradesDataMap[key]) {
            tradesDataMap[key].currentPnl = unrealisedPnl;
        }

        // Update PnL cell in the visible table row (if on current page)
        const pnlCell = document.querySelector(`.realtime-pnl[data-trade-id="${tradeId}"]`);
        if (pnlCell) {
            const pnlClass = unrealisedPnl >= 0 ? 'pnl-positive' : 'pnl-negative';
            const pnlSign  = unrealisedPnl >= 0 ? '+' : '-';
            pnlCell.innerHTML = `<span class="${pnlClass}" title="Mark Price: ${currentPrice ? currentPrice.toFixed(2) : 'N/A'} USDT">${pnlSign}${Math.abs(unrealisedPnl).toFixed(2)} USDT</span>`;
            console.log(`✅ Updated trade ${tradeId} PnL display`);

            // Update per-row ROI cell
            const entryPrice = parseFloat(pnlCell.getAttribute('data-entry-price'));
            const quantity   = parseFloat(pnlCell.getAttribute('data-quantity'));
            const leverage   = parseInt(pnlCell.getAttribute('data-leverage'));

            if (!isNaN(entryPrice) && !isNaN(quantity) && !isNaN(leverage) && entryPrice > 0 && leverage > 0) {
                const margin = entryPrice * quantity / leverage;
                const roi    = margin > 0 ? (unrealisedPnl / margin) * 100 : 0;
                const roiCell = document.querySelector(`.realtime-roi[data-trade-id="${tradeId}"]`);
                if (roiCell) {
                    const roiClass = roi >= 0 ? 'pnl-positive' : 'pnl-negative';
                    const roiSign  = roi >= 0 ? '+' : '';
                    roiCell.innerHTML = `<span class="${roiClass}" title="Mark Price: ${currentPrice ? currentPrice.toFixed(2) : 'N/A'} USDT">${roiSign}${roi.toFixed(2)}%</span>`;
                    console.log(`✅ Updated trade ${tradeId} ROI: ${roi.toFixed(2)}%`);
                }
            }
        } else {
            console.warn(`⚠️ No visible PnL cell for trade ${tradeId} (may be on a different page — map updated anyway)`);
        }
        recalcStatCards();
    }
    
    // Recalculate stat cards from the full-dataset tradesDataMap + server baseline.
    //
    // tradesDataMap accumulates every trade loaded across all pages in the current
    // filter session.  serverStats holds server-computed totals for ALL filtered
    // records, so trades on pages that haven't been visited yet are still reflected.
    //
    // Algorithm:
    //   pnlDelta  = Σ (currentPnl − originalPnl)  for every trade in tradesDataMap
    //   totalPnl  = serverStats.total_pnl + pnlDelta
    //   totalRoi  = totalPnl / serverStats.total_margin × 100
    //   avgRoiAdj = Σ ((currentPnl − originalPnl) / margin × 100) / tradeCount
    //   avgRoi    = serverStats.avg_roi + avgRoiAdj
    function recalcStatCards() {
        let pnlDelta     = 0;
        let avgRoiAdjNum = 0;

        for (const t of Object.values(tradesDataMap)) {
            if (t.isPending) continue;
            const delta = t.currentPnl - t.originalPnl;
            pnlDelta += delta;
            if (t.margin > 0) {
                avgRoiAdjNum += (delta / t.margin) * 100;
            }
        }

        const totalPnl   = serverStats.total_pnl + pnlDelta;
        const totalRoi   = serverStats.total_margin > 0
            ? (totalPnl / serverStats.total_margin) * 100
            : 0;
        const avgRoiAdj  = serverStats.trade_count > 0
            ? avgRoiAdjNum / serverStats.trade_count
            : 0;
        const avgRoi     = serverStats.avg_roi + avgRoiAdj;

        // Update Total PnL card
        const pnlEl = document.getElementById('stat-total-pnl');
        if (pnlEl) {
            const cls  = totalPnl >= 0 ? 'pnl-positive' : 'pnl-negative';
            const sign = totalPnl >= 0 ? '+' : '';
            pnlEl.innerHTML = `<span class="${cls}">${sign}${totalPnl.toFixed(2)} USDT</span>`;
        }

        // Update Total ROI card
        const roiEl = document.getElementById('stat-total-roi');
        if (roiEl) {
            const cls  = totalRoi >= 0 ? 'pnl-positive' : 'pnl-negative';
            const sign = totalRoi >= 0 ? '+' : '';
            roiEl.innerHTML = `<span class="${cls}">${sign}${totalRoi.toFixed(2)}%</span>`;
        }

        // Update Avg ROI card
        const avgEl = document.getElementById('stat-avg-roi');
        if (avgEl) {
            const cls  = avgRoi >= 0 ? 'pnl-positive' : 'pnl-negative';
            const sign = avgRoi >= 0 ? '+' : '';
            avgEl.innerHTML = `<span class="${cls}">${sign}${avgRoi.toFixed(2)}%</span>`;
        }
    }

    // Debug function - can be called from browser console
    window.debugSyncPositions = function(exchangeId = 2) {
        console.log('🔧 Manual PnL sync for testing...');
        fetchInitialPositions(exchangeId);
    };
    
    // Debug function to check all trade cells
    window.debugTradeCells = function() {
        console.log('🔍 Debugging trade cells...');
        document.querySelectorAll('.realtime-pnl').forEach((cell, index) => {
            const tradeId = cell.getAttribute('data-trade-id');
            const symbol = cell.getAttribute('data-symbol');
            const status = cell.getAttribute('data-status');
            console.log(`Trade ${index + 1}: ID=${tradeId}, Symbol=${symbol}, Status=${status}, Element:`, cell);
        });
    };
    
    // Convert UTC times to user's local timezone
    function convertTimesToLocal() {
        const userTz = Intl.DateTimeFormat().resolvedOptions().timeZone;
        const shortTz = new Date().toLocaleTimeString('en-US', { timeZoneName: 'short' }).split(' ').pop();
        
        document.querySelectorAll('.trade-time[data-utc]').forEach(cell => {
            const utcStr = cell.getAttribute('data-utc');
            if (!utcStr) return;
            
            const date = new Date(utcStr);
            const localStr = date.toLocaleString('en-US', {
                month: 'short', day: 'numeric', year: 'numeric',
                hour: '2-digit', minute: '2-digit', hour12: false
            });
            
            const localDiv = cell.querySelector('.time-local');
            if (localDiv) {
                localDiv.innerHTML = localStr + ' <span class="tz-label">' + shortTz + '</span>';
            }
        });
    }
    
    convertTimesToLocal();
    
    // Clean up WebSocket on page unload
    window.addEventListener('beforeunload', function() {
        if (bybitWs) {
            bybitWs.close();
        }
    });
</script>
@endsection
