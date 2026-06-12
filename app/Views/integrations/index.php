@extends('layouts.main')

@section('title', 'Integrations')

@section('styles')
<link rel="stylesheet" href="/css/integrations.css">
@endsection

@section('content')
<div class="container">
    <div class="page-header">
        <h1>Integrations</h1>
        <p>Connect your trading accounts from Binance, ByBit, and other exchanges or brokers.</p>
    </div>

    <div class="exchange-actions-bar">
        <button class="btn btn-primary" id="add-exchange-btn">
            + Add Exchange
        </button>
    </div>

    <!-- Exchange Cards -->
    <div class="exchange-cards">
        <div id="exchanges-container">
            <?php if (empty($userExchanges)): ?>
                <div style="text-align: center; padding: var(--space-8); color: var(--color-text-secondary);">
                    <p>No exchanges connected yet. Click "Add Exchange" to get started.</p>
                </div>
            <?php else: ?>
                <div class="exchanges-grid">
                    <?php foreach ($userExchanges as $exchange): ?>
                    <?php $statusClass = $exchange['connection_status'] === 'connected' ? 'exchange-connected' : ($exchange['connection_status'] === 'failed' ? 'exchange-failure' : 'exchange-untested'); ?>
                    <div class="exchange-card <?php echo $statusClass; ?> <?= ($exchange['is_active'] ?? 1) ? '' : 'exchange-disabled ' ?><?php echo ($exchange['environment'] === 'DEMO') ? 'e-demo' : ($exchange['environment'] === 'TESTNET' ? 'e-testnet' : 'e-live'); ?>" data-exchange-id="<?= $exchange['id'] ?>"
                        data-is-active="<?= ($exchange['is_active'] ?? 1) ? '1' : '0' ?>"
                        data-nickname="<?= htmlspecialchars($exchange['nickname'] ?? '') ?>"
                        data-stake="<?= $exchange['stake'] ?? 'amount' ?>"
                        data-stake-amount="<?= $exchange['stake_amount'] ?? 1.00 ?>"
                        data-stake-percent="<?= $exchange['stake_percent'] ?? 1.00 ?>"
                        data-leverage="<?= $exchange['leverage'] ?? 0.00 ?>"
                        data-margin="<?= $exchange['margin'] ?? 'cross' ?>"
                        data-take-profit="<?= $exchange['take_profit'] ?? 0.00 ?>"
                        data-stop-loss="<?= $exchange['stop_loss'] ?? 0.00 ?>"
                        data-trigger-confidence="<?= $exchange['trigger_confidence'] ?? 75.00 ?>">
                        <div class="exchange-header">
                            <div class="exchange-info">
                                <h4 class="exchange-name">
                                    <?= \App\Models\ExchangeIntegration::getExchange($exchange['exchange_name'])['name'] ?? $exchange['exchange_name'] ?>
                                    <?php if (!empty($exchange['nickname'])): ?>
                                        <span style="color: var(--blue-accent); font-size: var(--text-sm); font-weight: normal;">
                                            (<?= htmlspecialchars($exchange['nickname']) ?>)
                                        </span>
                                    <?php endif; ?>
                                </h4>
                                <div class="exchange-buttons">
                                    <button class="toggle-exchange-btn exchange-toggle <?= ($exchange['is_active'] ?? 1) ? 'toggle-on' : 'toggle-off' ?>" 
                                        data-exchange-id="<?= $exchange['id'] ?>"
                                        title="<?= ($exchange['is_active'] ?? 1) ? 'Disable integration' : 'Enable integration' ?>">
                                        <span class="toggle-track">
                                            <span class="toggle-thumb"></span>
                                        </span>
                                    </button>
                                    <span class="exchange-status <?php 
                                        echo $exchange['connection_status'] === 'connected' ? 'status-connected' : 
                                            ($exchange['connection_status'] === 'failed' ? 'status-failed' : 'status-untested'); 
                                    ?>">
                                        <?php 
                                            if ($exchange['connection_status'] === 'connected') {
                                                echo '<i class="fas fa-check-circle"></i> Connected';
                                            } elseif ($exchange['connection_status'] === 'failed') {
                                                echo '<i class="fas fa-times-circle"></i> Failed';
                                            } else {
                                                echo '<i class="fas fa-question-circle"></i> Untested';
                                            }
                                        ?>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="exchange-details">
                            <?php if ($exchange['last_tested_at']): ?>
                                <small>Last tested: <?= date('M d, Y H:i', strtotime($exchange['last_tested_at'])) ?></small>
                            <?php endif; ?>
                        </div>

                        <div class="exchange-actions">
                            <button class="btn btn-secondary test-exchange-btn" data-exchange-id="<?= $exchange['id'] ?>">
                                Test Connection
                            </button>
                            <a class="btn btn-secondary text-center" href="/integrations/exchange/<?= $exchange['id'] ?>" class="btn-icon" title="Configure Exchange">
                                <i class="fas fa-cog"></i> Configure
                            </a>
                            <button class="btn btn-secondary edit-exchange-btn" data-exchange-id="<?= $exchange['id'] ?>">
                                Edit Keys
                            </button>
                            <button class="btn btn-secondary delete-exchange-btn" data-exchange-id="<?= $exchange['id'] ?>" style="color: #ef4444;">
                                Delete
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Add Exchange Modal -->
    <div id="exchange-modal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Add Exchange Integration</h3>
                <button class="modal-close" id="modal-close-btn">&times;</button>
            </div>

            <div class="modal-body">
                <div id="exchange-alert-container"></div>

                <div id="exchange-selection">
                    <div class="exchanges-list">
                        <?php foreach ($availableExchanges as $key => $exchange): ?>
                            <?php if ($exchange['can_add']): ?>
                            <div class="exchange-option" data-exchange-key="<?= $key ?>">
                                <div class="exchange-option-header">
                                    <div>
                                        <h4><?= $exchange['name'] ?></h4>
                                        <p>Connect your <?= $exchange['name'] ?> account</p>
                                    </div>
                                </div>
                                <div class="testnet-toggle">
                                    <label style="display: block; margin-bottom: var(--space-2);">Environment:</label>
                                    <select class="environment-select form-select" data-exchange-key="<?= $key ?>" style="width: 100%; padding: var(--space-2) var(--space-3);">
                                        <option value="LIVE">Live</option>
                                        <option value="DEMO" selected>Demo</option>
                                        <option value="TESTNET">Testnet</option>
                                    </select>
                                </div>
                                <button class="btn btn-primary select-exchange-btn" data-exchange-key="<?= $key ?>">
                                    Select
                                </button>
                            </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div id="exchange-form" style="display: none;">
                    <form id="add-exchange-form">
                        <input type="hidden" id="selected-exchange-key" name="exchange_name">
                        <input type="hidden" id="selected-environment" name="environment">

                        <div class="form-group">
                            <label class="form-label">Exchange</label>
                            <div id="selected-exchange-display" style="padding: var(--space-3) var(--space-4); background: var(--navy-deep); border: 1px solid var(--gray-light); border-radius: var(--radius-md); color: var(--color-text-primary);">
                                <!-- Filled dynamically -->
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="nickname">Nickname (Optional)</label>
                            <input 
                                type="text" 
                                id="nickname" 
                                name="nickname" 
                                class="form-input"
                                placeholder="e.g., My Main Account, Trading Bot #1"
                            >
                            <div class="form-help">Give this exchange connection a friendly name</div>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="api-key">API Key</label>
                            <input 
                                type="text" 
                                id="api-key" 
                                name="api_key" 
                                class="form-input"
                                placeholder="Enter your API key"
                                autocomplete="off"
                                required
                            >
                            <div class="form-help">Your exchange API key</div>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="api-secret">API Secret</label>
                            <input 
                                type="password" 
                                id="api-secret" 
                                name="api_secret" 
                                class="form-input"
                                placeholder="Enter your API secret"
                                autocomplete="new-password"
                                required
                            >
                            <div class="form-help">Your exchange API secret (stored encrypted)</div>
                        </div>

                        <div class="form-actions" style="justify-content: space-between;">
                            <div>
                                <button type="submit" class="btn btn-primary">Connect Exchange</button>
                            </div>
                            <button type="button" class="btn btn-secondary" id="back-to-select-btn">
                                Back
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Exchange Modal -->
    <div id="edit-exchange-modal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Update Exchange Settings</h3>
                <button class="modal-close" id="edit-modal-close-btn">&times;</button>
            </div>

            <div class="modal-body">
                <div id="edit-exchange-alert"></div>

                <form id="edit-exchange-form">
                    <input type="hidden" id="edit-exchange-id" name="exchange_id">

                    <div class="form-group">
                        <label class="form-label">Exchange</label>
                        <div id="edit-exchange-display" style="padding: var(--space-3) var(--space-4); background: var(--navy-deep); border: 1px solid var(--gray-light); border-radius: var(--radius-md); color: var(--color-text-primary);">
                            <!-- Filled dynamically -->
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="edit-nickname">Nickname (Optional)</label>
                        <input 
                            type="text" 
                            id="edit-nickname" 
                            name="nickname" 
                            class="form-input"
                            placeholder="e.g., My Main Account, Trading Bot #1"
                        >
                        <div class="form-help">Give this exchange connection a friendly name</div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Environment</label>
                        <select id="edit-environment" name="environment" class="form-select">
                            <option value="LIVE">LIVE</option>
                            <option value="DEMO">DEMO ACCOUNT</option>
                            <option value="TESTNET">TESTNET</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="edit-api-key">API Key</label>
                        <input 
                            type="text" 
                            id="edit-api-key" 
                            name="api_key" 
                            class="form-input"
                            placeholder="Leave blank to use saved credentials"
                            autocomplete="off"
                        >
                        <div class="form-help">Leave blank to use saved credentials</div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="edit-api-secret">API Secret</label>
                        <input 
                            type="password" 
                            id="edit-api-secret" 
                            name="api_secret" 
                            class="form-input"
                            placeholder="Leave blank to use saved credentials"
                            autocomplete="new-password"
                        >
                        <div class="form-help">Leave blank to use saved credentials</div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Update Exchange</button>
                        <button type="button" class="btn btn-secondary" id="edit-modal-cancel-btn">Cancel</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <a href="/dashboard" class="back-link">← Back to Dashboard</a>
</div>
@endsection

@section('scripts')
<script src="/js/integrations.js"></script>
@endsection
