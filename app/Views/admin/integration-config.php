@extends('layouts/main')

@section('title')
Integration Config
@endsection

@section('styles')
<style>
    .admin-page {
        min-height: 100vh;
        padding: var(--space-6) 0;
        background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
    }
    .container { max-width: 1200px; margin: 0 auto; padding: 0 var(--space-4); }

    .dashboard-header {
        display: flex; justify-content: space-between; align-items: center;
        margin-bottom: var(--space-6); flex-wrap: wrap; gap: var(--space-4);
    }
    .header-title h1 {
        font-size: clamp(1.75rem, 4vw, 2.5rem); font-weight: 800;
        color: var(--white); margin: 0 0 var(--space-2) 0;
        display: flex; align-items: center; gap: var(--space-3);
    }
    .header-title p { color: var(--color-text-secondary); font-size: var(--text-sm); }

    /* Table */
    .config-table-wrap {
        background: rgba(30, 41, 59, 0.9);
        border: 1px solid rgba(99, 102, 241, 0.12);
        border-radius: 12px;
        overflow: hidden;
    }
    .config-table { width: 100%; border-collapse: collapse; }
    .config-table th {
        text-align: left; padding: 14px 16px;
        font-size: 0.7rem; font-weight: 700; text-transform: uppercase;
        letter-spacing: 0.06em; color: #64748b;
        border-bottom: 1px solid rgba(99, 102, 241, 0.12);
        background: rgba(15, 23, 42, 0.5);
    }
    .config-table td {
        padding: 12px 16px; font-size: 0.875rem; color: #e2e8f0;
        border-bottom: 1px solid rgba(99, 102, 241, 0.06);
        word-break: break-all;
    }
    .config-table tr:hover td { background: rgba(99, 102, 241, 0.04); }
    .config-table .desc { color: #64748b; font-size: 0.8rem; }
    .config-table .actions { white-space: nowrap; }

    /* Buttons */
    .btn-add {
        display: inline-flex; align-items: center; gap: 8px;
        padding: 10px 20px;
        background: rgba(34, 197, 94, 0.15); border: 1px solid rgba(34, 197, 94, 0.3);
        border-radius: 10px; color: #4ade80; font-size: 0.875rem; font-weight: 600;
        cursor: pointer; transition: all 0.2s;
    }
    .btn-add:hover { background: rgba(34, 197, 94, 0.28); color: #86efac; }

    .btn-edit, .btn-delete {
        display: inline-flex; align-items: center; gap: 4px;
        padding: 6px 12px; border-radius: 6px; font-size: 0.78rem; font-weight: 600;
        cursor: pointer; transition: all 0.2s; border: none;
    }
    .btn-edit { background: rgba(99, 102, 241, 0.15); color: #818cf8; }
    .btn-edit:hover { background: rgba(99, 102, 241, 0.3); }
    .btn-delete { background: rgba(239, 68, 68, 0.15); color: #f87171; }
    .btn-delete:hover { background: rgba(239, 68, 68, 0.3); }

    /* Modal */
    .config-modal-overlay {
        display: none; position: fixed; inset: 0;
        background: rgba(0,0,0,0.6); z-index: 9000;
        justify-content: center; align-items: center;
    }
    .config-modal-overlay.show { display: flex; }
    .config-modal {
        background: #1e293b; border: 1px solid rgba(99,102,241,0.2);
        border-radius: 16px; width: 100%; max-width: 520px;
        padding: 28px 32px; box-shadow: 0 20px 50px rgba(0,0,0,0.5);
    }
    .config-modal h2 {
        margin: 0 0 20px; font-size: 1.25rem; font-weight: 700; color: #f1f5f9;
    }
    .form-group { margin-bottom: 16px; }
    .form-group label {
        display: block; margin-bottom: 6px; font-size: 0.78rem;
        font-weight: 600; color: #94a3b8; text-transform: uppercase;
        letter-spacing: 0.04em;
    }
    .form-group input, .form-group textarea {
        width: 100%; padding: 10px 14px; font-size: 0.9rem;
        background: rgba(15,23,42,0.8); border: 1px solid rgba(99,102,241,0.2);
        border-radius: 8px; color: #e2e8f0; outline: none; transition: border 0.2s;
        box-sizing: border-box;
    }
    .form-group textarea { resize: vertical; min-height: 60px; }
    .form-group input:focus, .form-group textarea:focus {
        border-color: rgba(99,102,241,0.5);
    }
    .modal-actions { display: flex; gap: 12px; justify-content: flex-end; margin-top: 20px; }
    .btn-cancel {
        padding: 10px 20px; border-radius: 8px; font-weight: 600; font-size: 0.85rem;
        cursor: pointer; background: rgba(100,116,139,0.2); color: #94a3b8; border: none;
    }
    .btn-cancel:hover { background: rgba(100,116,139,0.35); }
    .btn-save {
        padding: 10px 24px; border-radius: 8px; font-weight: 600; font-size: 0.85rem;
        cursor: pointer; background: rgba(99,102,241,0.8); color: #fff; border: none;
    }
    .btn-save:hover { background: rgba(99,102,241,1); }
    .btn-save:disabled { opacity: 0.5; cursor: not-allowed; }

    /* Toast */
    .toast {
        position: fixed; top: 24px; right: 24px; z-index: 10000;
        padding: 12px 20px; border-radius: 8px; font-size: 0.85rem; font-weight: 600;
        box-shadow: 0 4px 20px rgba(0,0,0,0.3); opacity: 0; transform: translateY(-10px);
        transition: all 0.3s;
    }
    .toast.show { opacity: 1; transform: translateY(0); }
    .toast.success { background: rgba(34,197,94,0.9); color: #fff; }
    .toast.error   { background: rgba(239,68,68,0.9); color: #fff; }

    /* Empty state */
    .empty-state {
        text-align: center; padding: 60px 20px; color: #475569;
    }
    .empty-state i { font-size: 2.5rem; margin-bottom: 12px; display: block; }

    /* -- Responsive: Tablet -------------------------------- */
    @media (max-width: 900px) {
        .config-table .desc { display: none; }
        .config-table th:nth-child(4) { display: none; }
    }

    /* -- Responsive: Mobile landscape / small tablet ------- */
    @media (max-width: 768px) {
        .admin-page { padding: var(--space-4) 0; }
        .container { padding: 0 var(--space-3); }

        .dashboard-header {
            flex-direction: column; align-items: flex-start;
            gap: var(--space-3); margin-bottom: var(--space-4);
        }
        .header-actions { width: 100%; }
        .btn-add { width: 100%; justify-content: center; }

        .config-table-wrap { border-radius: 8px; overflow-x: auto; -webkit-overflow-scrolling: touch; }
        .config-table { min-width: 520px; }
        .config-table td, .config-table th { padding: 10px 12px; font-size: 0.8rem; }
        .config-table td:nth-child(3) { max-width: 180px; }

        .config-modal { margin: 12px; padding: 20px; border-radius: 12px; }
        .config-modal h2 { font-size: 1.1rem; }

        .toast { left: 16px; right: 16px; text-align: center; }
    }

    /* -- Responsive: Small phones -------------------------- */
    @media (max-width: 480px) {
        .admin-page { padding: var(--space-3) 0; }
        .container { padding: 0 var(--space-2); }

        .header-title h1 { font-size: 1.35rem; gap: 8px; }
        .header-title p { font-size: 0.75rem; }

        .config-table { min-width: 440px; }
        .config-table td, .config-table th { padding: 8px 10px; font-size: 0.75rem; }

        .btn-edit, .btn-delete { padding: 8px 10px; font-size: 0.72rem; }

        .config-modal { margin: 8px; padding: 16px; max-width: 100%; }
        .form-group input, .form-group textarea { font-size: 1rem; padding: 12px; }
        .modal-actions { flex-direction: column; }
        .modal-actions .btn-cancel,
        .modal-actions .btn-save { width: 100%; text-align: center; justify-content: center; }

        .empty-state { padding: 40px 16px; }
        .empty-state i { font-size: 2rem; }
    }
</style>
@endsection

@section('content')
<div class="admin-page">
    <div class="container">

        <div class="dashboard-header">
            <div class="header-title">
                <h1><i class="fa-solid fa-gear"></i> Integration Config</h1>
                <p>Manage exchange API &amp; WebSocket base URLs and other integration settings</p>
            </div>
            <div class="header-actions">
                <button class="btn-add" onclick="openAddModal()">
                    <i class="fa-solid fa-plus"></i> Add Config
                </button>
            </div>
        </div>

        <div class="config-table-wrap">
            <table class="config-table" id="configTable">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Key</th>
                        <th>Value</th>
                        <th>Description</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($configs)): ?>
                        <tr>
                            <td colspan="5">
                                <div class="empty-state">
                                    <i class="fa-solid fa-database"></i>
                                    No config records yet.
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($configs as $cfg): ?>
                        <tr id="row-<?= (int)$cfg['id'] ?>">
                            <td><strong><?= htmlspecialchars($cfg['name']) ?></strong></td>
                            <td><code style="color:#818cf8;"><?= htmlspecialchars($cfg['key']) ?></code></td>
                            <td style="max-width:320px;"><?= htmlspecialchars($cfg['value']) ?></td>
                            <td class="desc"><?= htmlspecialchars($cfg['description'] ?? '') ?></td>
                            <td class="actions">
                                <button class="btn-edit" onclick="openEditModal(<?= (int)$cfg['id'] ?>, <?= htmlspecialchars(json_encode($cfg['name'])) ?>, <?= htmlspecialchars(json_encode($cfg['key'])) ?>, <?= htmlspecialchars(json_encode($cfg['value'])) ?>, <?= htmlspecialchars(json_encode($cfg['description'] ?? '')) ?>)">
                                    <i class="fa-solid fa-pen"></i> Edit
                                </button>
                                <button class="btn-delete" onclick="confirmDelete(<?= (int)$cfg['id'] ?>, '<?= htmlspecialchars($cfg['name']) ?> / <?= htmlspecialchars($cfg['key']) ?>')">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add/Edit Modal -->
<div class="config-modal-overlay" id="configModal">
    <div class="config-modal">
        <h2 id="modalTitle">Add Config</h2>
        <input type="hidden" id="modalId" value="">
        <div class="form-group">
            <label for="modalName">Name (exchange)</label>
            <input type="text" id="modalName" placeholder="e.g. bybit">
        </div>
        <div class="form-group">
            <label for="modalKey">Key</label>
            <input type="text" id="modalKey" placeholder="e.g. DEMO_API_URL">
        </div>
        <div class="form-group">
            <label for="modalValue">Value</label>
            <input type="text" id="modalValue" placeholder="e.g. https://api-demo.bybit.com">
        </div>
        <div class="form-group">
            <label for="modalDesc">Description (optional)</label>
            <textarea id="modalDesc" placeholder="Brief description…"></textarea>
        </div>
        <div class="modal-actions">
            <button class="btn-cancel" onclick="closeModal()">Cancel</button>
            <button class="btn-save" id="modalSaveBtn" onclick="saveConfig()">Save</button>
        </div>
    </div>
</div>

<!-- Delete Confirm Modal -->
<div class="config-modal-overlay" id="deleteModal">
    <div class="config-modal" style="max-width:380px; text-align:center;">
        <h2 style="color:#f87171;"><i class="fa-solid fa-triangle-exclamation"></i> Delete Config</h2>
        <p style="color:#94a3b8; margin-bottom:20px;" id="deleteMsg">Are you sure?</p>
        <input type="hidden" id="deleteId" value="">
        <div class="modal-actions" style="justify-content:center;">
            <button class="btn-cancel" onclick="closeDeleteModal()">Cancel</button>
            <button class="btn-delete" style="padding:10px 24px; font-size:0.85rem;" onclick="doDelete()">
                <i class="fa-solid fa-trash"></i> Delete
            </button>
        </div>
    </div>
</div>

<!-- Toast -->
<div class="toast" id="toast"></div>

@endsection

@section('scripts')
<script>
(function() {
    // Toast helper
    function showToast(msg, type) {
        var t = document.getElementById('toast');
        t.textContent = msg;
        t.className = 'toast ' + type + ' show';
        setTimeout(function() { t.classList.remove('show'); }, 3000);
    }

    // Modal management
    window.openAddModal = function() {
        document.getElementById('modalTitle').textContent = 'Add Config';
        document.getElementById('modalId').value = '';
        document.getElementById('modalName').value = '';
        document.getElementById('modalKey').value = '';
        document.getElementById('modalValue').value = '';
        document.getElementById('modalDesc').value = '';
        document.getElementById('configModal').classList.add('show');
    };

    window.openEditModal = function(id, name, key, value, desc) {
        document.getElementById('modalTitle').textContent = 'Edit Config';
        document.getElementById('modalId').value = id;
        document.getElementById('modalName').value = name;
        document.getElementById('modalKey').value = key;
        document.getElementById('modalValue').value = value;
        document.getElementById('modalDesc').value = desc || '';
        document.getElementById('configModal').classList.add('show');
    };

    window.closeModal = function() {
        document.getElementById('configModal').classList.remove('show');
    };

    window.saveConfig = function() {
        var id    = document.getElementById('modalId').value;
        var name  = document.getElementById('modalName').value.trim();
        var key   = document.getElementById('modalKey').value.trim();
        var value = document.getElementById('modalValue').value.trim();
        var desc  = document.getElementById('modalDesc').value.trim();

        if (!name || !key || !value) {
            showToast('Name, key and value are required.', 'error');
            return;
        }

        var btn = document.getElementById('modalSaveBtn');
        btn.disabled = true;
        btn.textContent = 'Saving…';

        var url  = id ? '/admin/integration-config/update' : '/admin/integration-config/store';
        var body = 'name=' + encodeURIComponent(name)
                 + '&key=' + encodeURIComponent(key)
                 + '&value=' + encodeURIComponent(value)
                 + '&description=' + encodeURIComponent(desc);
        if (id) body += '&id=' + encodeURIComponent(id);

        fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: body
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            btn.disabled = false;
            btn.textContent = 'Save';
            if (data.success) {
                showToast(data.message, 'success');
                closeModal();
                setTimeout(function() { location.reload(); }, 600);
            } else {
                showToast(data.message || 'Error', 'error');
            }
        })
        .catch(function() {
            btn.disabled = false;
            btn.textContent = 'Save';
            showToast('Network error', 'error');
        });
    };

    // Delete
    window.confirmDelete = function(id, label) {
        document.getElementById('deleteId').value = id;
        document.getElementById('deleteMsg').textContent = 'Delete "' + label + '"?';
        document.getElementById('deleteModal').classList.add('show');
    };

    window.closeDeleteModal = function() {
        document.getElementById('deleteModal').classList.remove('show');
    };

    window.doDelete = function() {
        var id = document.getElementById('deleteId').value;
        fetch('/admin/integration-config/delete', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'id=' + encodeURIComponent(id)
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            closeDeleteModal();
            if (data.success) {
                showToast(data.message, 'success');
                var row = document.getElementById('row-' + id);
                if (row) row.remove();
            } else {
                showToast(data.message || 'Error', 'error');
            }
        })
        .catch(function() { showToast('Network error', 'error'); });
    };

    // Close modals on overlay click
    document.getElementById('configModal').addEventListener('click', function(e) {
        if (e.target === this) closeModal();
    });
    document.getElementById('deleteModal').addEventListener('click', function(e) {
        if (e.target === this) closeDeleteModal();
    });
})();
</script>
@endsection
