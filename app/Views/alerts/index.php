@extends('layouts.main')

@section('title')
Price Alerts
@endsection

@section('styles')
<link rel="stylesheet" href="/css/palette.css">
<link rel="stylesheet" href="/css/design-system.css">
<link rel="stylesheet" href="/css/alerts.css">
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
<div class="alerts-dashboard">
    
    <!-- Hero Section with Stats -->
    <div style="padding: var(--space-10) 0;">
        <div class="container">
            <div class="dashboard-hero" style="display: block;">
                
                <!-- Page Header -->
                <div class="page-header-wrapper">
                    <div>
                        <h1 style="font-size: var(--text-4xl); font-weight: 800; color: var(--white); margin: 0 0 var(--space-2) 0;">
                            🔔 Price Alerts
                        </h1>
                        <p style="color: var(--color-text-secondary); font-size: var(--text-base);">
                            Set custom alerts for crypto price movements
                        </p>
                    </div>
                    <button onclick="window.location.href='/alerts/create'" class="btn-primary create-alert-btn" style="padding: var(--space-3) var(--space-6); font-size: var(--text-base); font-weight: 600;">
                        <span class="btn-text-full">+ Create New Alert</span>
                        <span class="btn-text-short">+ New Alert</span>
                    </button>
                </div>
                
                <!-- Stats Cards -->
                <div class="dashboard-stats-grid" style="display: grid; grid-template-columns: repeat(4, 1fr); gap: var(--space-5); margin-bottom: var(--space-8);">
                    <div class="stat-card">
                        <div class="stat-label">
                            <span style="font-size: 16px;">📊</span>
                            Total Alerts
                        </div>
                        <div class="stat-value"><?php echo $stats['total_alerts'] ?? 0; ?></div>
                        <div style="font-size: 11px; color: var(--color-text-secondary); margin-top: var(--space-1);">
                            All alerts created
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-label">
                            <span style="font-size: 16px;">✅</span>
                            Active Alerts
                        </div>
                        <div class="stat-value" style="color: var(--emerald-growth);">
                            <?php echo $stats['active_alerts'] ?? 0; ?>
                        </div>
                        <div style="font-size: 11px; color: var(--emerald-growth); margin-top: var(--space-1);">
                            Currently monitoring
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-label">
                            <span style="font-size: 16px;">🔔</span>
                            Total Triggers
                        </div>
                        <div class="stat-value" style="color: var(--blue-accent);">
                            <?php echo $stats['total_triggers'] ?? 0; ?>
                        </div>
                        <div style="font-size: 11px; color: var(--blue-accent); margin-top: var(--space-1);">
                            Notifications sent
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-label">
                            <span style="font-size: 16px;">⏰</span>
                            Last Trigger
                        </div>
                        <div class="stat-value" style="font-size: 1.25rem;">
                            <?php 
                            if (!empty($stats['last_trigger_time'])) {
                                $time = strtotime($stats['last_trigger_time']);
                                $diff = time() - $time;
                                if ($diff < 60) echo 'Just now';
                                elseif ($diff < 3600) echo floor($diff / 60) . 'm ago';
                                elseif ($diff < 86400) echo floor($diff / 3600) . 'h ago';
                                else echo floor($diff / 86400) . 'd ago';
                            } else {
                                echo 'Never';
                            }
                            ?>
                        </div>
                        <div style="font-size: 11px; color: var(--color-text-secondary); margin-top: var(--space-1);">
                            Most recent notification
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Alerts Table -->
    <div class="container" style="padding-bottom: var(--space-10);">
        <div class="table-container">
            <div class="table-header">
                <h2 class="table-title">Your Alerts</h2>
            </div>
            
            <table id="alertsTable" class="display" style="width:100%">
                <thead>
                    <tr>
                        <th>Status</th>
                        <th>Pair</th>
                        <th>Type</th>
                        <th>Condition</th>
                        <th>Value</th>
                        <th>Frequency</th>
                        <th>Triggers</th>
                        <th>Last Triggered</th>
                        <th>Created</th>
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
@endsection

@section('scripts')
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
<script>
$(document).ready(function() {
    // Condition labels mapping
    const conditionLabels = {
        'price_above': '📈 Price rises above',
        'price_below': '📉 Price drops to',
        '24h_rise': '🔥 24h rise reaches',
        '24h_fall': '❄️ 24h fall reaches',
        '4h_rise': '⬆️ 4h rise reaches',
        '4h_fall': '⬇️ 4h fall reaches',
        '1h_rise': '↗️ 1h rise reaches',
        '1h_fall': '↘️ 1h fall reaches',
        '5m_rise': '⚡ 5m rise reaches',
        '5m_fall': '💨 5m fall reaches'
    };
    
    const freqLabels = {
        'repeat': '🔁 Repeat',
        'one-time': '1️⃣ One-time',
        'once-daily': '📅 Once Daily'
    };
    
    // Get URL parameters for state management
    const urlParams = new URLSearchParams(window.location.search);
    const urlPage = parseInt(urlParams.get('page')) || 0;
    const urlPageLength = parseInt(urlParams.get('pageLength')) || 25;
    const urlSearch = urlParams.get('search') || '';
    const urlSortCol = parseInt(urlParams.get('sortCol')) || 8;
    const urlSortDir = urlParams.get('sortDir') || 'desc';
    
    // Initialize DataTable with server-side processing
    const table = $('#alertsTable').DataTable({
        processing: true,
        serverSide: true,
        ajax: '/alerts/data',
        order: [[urlSortCol, urlSortDir]],
        pageLength: urlPageLength,
        displayStart: urlPage * urlPageLength,
        searchDelay: 500,
        search: { search: urlSearch },
        responsive: true,
        autoWidth: false,
        columns: [
            { 
                data: 'is_active',
                render: function(data, type, row) {
                    const statusClass = data == 1 ? 'status-active' : 'status-inactive';
                    const statusText = data == 1 ? '✓ Active' : '✗ Inactive';
                    return `<span class="status-badge ${statusClass}" data-label="Status">${statusText}</span>`;
                },
                createdCell: function(td, cellData, rowData, row, col) {
                    $(td).attr('data-label', 'Status');
                }
            },
            { 
                data: 'pair',
                render: function(data) {
                    return `<strong>${data}</strong>`;
                },
                createdCell: function(td, cellData, rowData, row, col) {
                    $(td).attr('data-label', 'Pair');
                }
            },
            { 
                data: 'pair_type',
                render: function(data) {
                    const badgeClass = data === 'futures' ? 'futures' : 'spot';
                    return `<span class="pair-type-badge ${badgeClass}">${data.toUpperCase()}</span>`;
                },
                createdCell: function(td, cellData, rowData, row, col) {
                    $(td).attr('data-label', 'Type');
                }
            },
            { 
                data: 'condition_type',
                render: function(data) {
                    return conditionLabels[data] || data;
                },
                createdCell: function(td, cellData, rowData, row, col) {
                    $(td).attr('data-label', 'Condition');
                }
            },
            { 
                data: null,
                render: function(data, type, row) {
                    if (row.condition_type && row.condition_type.startsWith('price_')) {
                        return '$' + parseFloat(row.condition_value).toFixed(2);
                    } else {
                        return parseFloat(row.condition_value).toFixed(2) + '%';
                    }
                },
                createdCell: function(td, cellData, rowData, row, col) {
                    $(td).attr('data-label', 'Value');
                }
            },
            { 
                data: 'frequency',
                render: function(data) {
                    return `<span class="frequency-badge frequency-${data}">${freqLabels[data] || data}</span>`;
                },
                createdCell: function(td, cellData, rowData, row, col) {
                    $(td).attr('data-label', 'Frequency');
                }
            },
            { 
                data: 'trigger_count',
                className: 'center-text',
                createdCell: function(td, cellData, rowData, row, col) {
                    $(td).attr('data-label', 'Triggers');
                }
            },
            { 
                data: 'last_triggered_at',
                render: function(data) {
                    if (data && data !== '0000-00-00 00:00:00') {
                        const date = new Date(data);
                        return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' }) + ' ' + 
                               date.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit', hour12: true });
                    }
                    return '<span style="color: var(--color-text-secondary);">Never</span>';
                },
                createdCell: function(td, cellData, rowData, row, col) {
                    $(td).attr('data-label', 'Last Triggered');
                }
            },
            { 
                data: 'created_at',
                render: function(data) {
                    const date = new Date(data);
                    return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
                },
                createdCell: function(td, cellData, rowData, row, col) {
                    $(td).attr('data-label', 'Created');
                }
            },
            { 
                data: null,
                orderable: false,
                render: function(data, type, row) {
                    const toggleIcon = row.is_active == 1 ? '<i class="fa-solid fa-pause"></i>' : '<i class="fa-solid fa-play"></i>';
                    return `
                        <div class="action-buttons">
                            <button onclick="toggleAlert(${row.id})" class="btn-icon" title="Toggle Active/Inactive">${toggleIcon}</button>
                            <button onclick="editAlert(${row.id})" class="btn-icon" title="Edit"><i class="fa-solid fa-pen-to-square"></i></button>
                            <button onclick="deleteAlert(${row.id})" class="btn-icon btn-danger" title="Delete"><i class="fa-solid fa-trash-can"></i></button>
                        </div>
                    `;
                },
                createdCell: function(td, cellData, rowData, row, col) {
                    $(td).attr('data-label', 'Actions');
                }
            }
        ],
        language: {
            search: "Search alerts:",
            lengthMenu: "Show _MENU_ alerts per page",
            info: "Showing _START_ to _END_ of _TOTAL_ alerts",
            infoEmpty: "No alerts found",
            infoFiltered: "(filtered from _MAX_ total alerts)",
            processing: "Loading alerts..."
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
        
        const params = new URLSearchParams();
        if (page !== 0) params.set('page', page);
        if (pageLength !== 25) params.set('pageLength', pageLength);
        if (search !== '') params.set('search', search);
        if (sortCol !== 8 || sortDir !== 'desc') {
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
});

function toggleAlert(alertId) {
    if (!confirm('Are you sure you want to toggle this alert?')) {
        return;
    }
    
    fetch('/alerts/toggle', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'alert_id=' + alertId
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            $('#alertsTable').DataTable().ajax.reload(null, false);
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(error => {
        alert('Error toggling alert');
        console.error('Error:', error);
    });
}

function editAlert(alertId) {
    window.location.href = '/alerts/edit?id=' + alertId;
}

function deleteAlert(alertId) {
    if (!confirm('Are you sure you want to delete this alert? This action cannot be undone.')) {
        return;
    }
    
    fetch('/alerts/delete', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'alert_id=' + alertId
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            $('#alertsTable').DataTable().ajax.reload();
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(error => {
        alert('Error deleting alert');
        console.error('Error:', error);
    });
}
</script>
@endsection
