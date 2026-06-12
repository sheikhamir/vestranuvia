// Exchange Modal Management
const exchangeModal = document.getElementById('exchange-modal');
const editExchangeModal = document.getElementById('edit-exchange-modal');
const addExchangeBtn = document.getElementById('add-exchange-btn');
const modalCloseBtn = document.getElementById('modal-close-btn');
const editModalCloseBtn = document.getElementById('edit-modal-close-btn');
const backToSelectBtn = document.getElementById('back-to-select-btn');
const editModalCancelBtn = document.getElementById('edit-modal-cancel-btn');

// Open Add Exchange Modal
addExchangeBtn.addEventListener('click', () => {
    exchangeModal.classList.add('active');
});

// Close modals
function closeModal(modal) {
    modal.classList.remove('active');
}

modalCloseBtn.addEventListener('click', () => closeModal(exchangeModal));
editModalCloseBtn.addEventListener('click', () => closeModal(editExchangeModal));
backToSelectBtn.addEventListener('click', () => {
    document.getElementById('exchange-selection').style.display = 'block';
    document.getElementById('exchange-form').style.display = 'none';
});
editModalCancelBtn.addEventListener('click', () => closeModal(editExchangeModal));

// Close modal when clicking outside
window.addEventListener('click', (event) => {
    if (event.target === exchangeModal) {
        closeModal(exchangeModal);
    }
    if (event.target === editExchangeModal) {
        closeModal(editExchangeModal);
    }
});

// Select Exchange
document.querySelectorAll('.select-exchange-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        const exchangeKey = btn.dataset.exchangeKey;
        const environmentSelect = document.querySelector(`.environment-select[data-exchange-key="${exchangeKey}"]`);
        const environment = environmentSelect.value;

        document.getElementById('selected-exchange-key').value = exchangeKey;
        document.getElementById('selected-environment').value = environment;

        const exchangeName = document.querySelector(`.exchange-option[data-exchange-key="${exchangeKey}"] h4`).textContent;
        const envLabel = environment;
        document.getElementById('selected-exchange-display').textContent = `${exchangeName} (${envLabel})`;

        document.getElementById('exchange-selection').style.display = 'none';
        document.getElementById('exchange-form').style.display = 'block';
    });
});

// Add Exchange Form
document.getElementById('add-exchange-form').addEventListener('submit', async (e) => {
    e.preventDefault();

    const formData = new FormData(e.target);
    const alertContainer = document.getElementById('exchange-alert-container');
    const submitBtn = e.target.querySelector('button[type="submit"]');
    const originalText = submitBtn.textContent;

    submitBtn.disabled = true;

    // Cosmetically cycle through step labels during the single request
    const steps = ['Testing connection...', 'Enabling hedge mode...', 'Saving...'];
    let stepIndex = 0;
    submitBtn.textContent = steps[0];
    const stepInterval = setInterval(() => {
        stepIndex = Math.min(stepIndex + 1, steps.length - 1);
        submitBtn.textContent = steps[stepIndex];
    }, 2500);

    try {
        const response = await fetch('/integrations/exchange/add', {
            method: 'POST',
            body: formData
        });

        const result = await response.json();

        if (result.success) {
            alertContainer.innerHTML = `<div class="alert alert-success">${result.message}</div>`;
            setTimeout(() => {
                location.reload();
            }, 1500);
        } else {
            alertContainer.innerHTML = `<div class="alert alert-error">${result.message}</div>`;
        }
    } catch (error) {
        alertContainer.innerHTML = `<div class="alert alert-error">Error: ${error.message}</div>`;
    } finally {
        clearInterval(stepInterval);
        submitBtn.disabled = false;
        submitBtn.textContent = originalText;
    }
});

// Test Exchange Connection
document.querySelectorAll('.test-exchange-btn').forEach(btn => {
    btn.addEventListener('click', async () => {
        const exchangeId = btn.dataset.exchangeId;
        const exchangeCard = btn.closest('.exchange-card');
        const originalText = btn.textContent;

        btn.disabled = true;
        btn.textContent = 'Testing...';

        try {
            const response = await fetch('/integrations/exchange/test', {
                method: 'POST',
                body: new URLSearchParams({ exchange_id: exchangeId })
            });

            console.log('Response status:', response.status);

            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            const result = await response.json();
            console.log('Test result:', result);

            // Update status badge and card styling
            const statusBadge = exchangeCard.querySelector('.exchange-status');
            if (result.connected) {
                statusBadge.className = 'exchange-status status-connected';
                statusBadge.innerHTML = '<i class="fas fa-check-circle"></i> Connected';
                exchangeCard.classList.remove('status-failed', 'status-untested');
                exchangeCard.classList.add('status-success');
            } else {
                statusBadge.className = 'exchange-status status-failed';
                statusBadge.innerHTML = '<i class="fas fa-times-circle"></i> Failed';
                exchangeCard.classList.remove('status-success', 'status-untested');
                exchangeCard.classList.add('status-failed');
            }

            // Update environment badge if provided in response
            if (typeof result.environment !== 'undefined') {
                const envBadge = exchangeCard.querySelector('.exchange-badge');
                if (envBadge) {
                    const env = result.environment;
                    envBadge.innerHTML = env === 'LIVE' ? '<i class="fas fa-circle" style="color: #ef4444;"></i> Live' : (env === 'DEMO' ? '<i class="fas fa-gamepad"></i> Demo' : '<i class="fas fa-flask"></i> Testnet');
                }
            }

            // Show message
            const detailsDiv = exchangeCard.querySelector('.exchange-details');
            if (detailsDiv && result.message) {
                const message = document.createElement('div');
                message.style.cssText = 'margin-top: var(--space-2); padding: var(--space-2); background: rgba(74, 159, 255, 0.1); border-radius: var(--radius-md); font-size: var(--text-sm); color: var(--color-text-primary);';
                message.textContent = result.message;
                detailsDiv.appendChild(message);

                setTimeout(() => message.remove(), 5000);
            }
        } catch (error) {
            console.error('Test connection error:', error);
            exchangeCard.classList.remove('status-success', 'status-untested');
            exchangeCard.classList.add('status-failed');

            const statusBadge = exchangeCard.querySelector('.exchange-status');
            statusBadge.className = 'exchange-status status-failed';
            statusBadge.innerHTML = '<i class="fas fa-times-circle"></i> Error';

            alert('Error testing connection: ' + error.message);
        } finally {
            btn.disabled = false;
            btn.textContent = originalText;
        }
    });
});

// Edit Exchange
document.querySelectorAll('.edit-exchange-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        const exchangeId = btn.dataset.exchangeId;
        const exchangeCard = btn.closest('.exchange-card');
        const exchangeName = exchangeCard.querySelector('.exchange-name').textContent.trim();

        // Get data attributes
        const nickname = exchangeCard.dataset.nickname || '';

        // Detect environment from card class
        let environment = 'LIVE'; // default Live
        if (exchangeCard.classList.contains('e-demo')) {
            environment = 'DEMO';
        } else if (exchangeCard.classList.contains('e-testnet')) {
            environment = 'TESTNET';
        }

        document.getElementById('edit-exchange-id').value = exchangeId;
        document.getElementById('edit-exchange-display').textContent = exchangeName;
        document.getElementById('edit-environment').value = environment;
        document.getElementById('edit-nickname').value = nickname;

        editExchangeModal.classList.add('active');
    });
});

// Toggle stake fields visibility
function toggleStakeFields(stakeType, prefix = 'edit') {
    const amountGroup = document.getElementById(`${prefix}-stake-amount-group`);
    const percentGroup = document.getElementById(`${prefix}-stake-percent-group`);

    if (stakeType === 'percentage') {
        amountGroup.style.display = 'none';
        percentGroup.style.display = 'block';
    } else {
        amountGroup.style.display = 'block';
        percentGroup.style.display = 'none';
    }
}

// Update Exchange Form
document.getElementById('edit-exchange-form').addEventListener('submit', async (e) => {
    e.preventDefault();

    const formData = new FormData(e.target);
    const alertContainer = document.getElementById('edit-exchange-alert');
    const submitBtn = e.target.querySelector('button[type="submit"]');
    const originalText = submitBtn.textContent;

    submitBtn.disabled = true;
    submitBtn.textContent = 'Updating...';

    try {
        const response = await fetch('/integrations/exchange/update', {
            method: 'POST',
            body: formData
        });

        const result = await response.json();

        if (result.success) {
            alertContainer.innerHTML = `<div class="alert alert-success">${result.message}</div>`;
            setTimeout(() => {
                closeModal(editExchangeModal);
                // Reset status to untested
                const exchangeId = document.getElementById('edit-exchange-id').value;
                const card = document.querySelector(`.exchange-card[data-exchange-id="${exchangeId}"]`);
                if (card) {
                    const statusBadge = card.querySelector('.exchange-status');
                    statusBadge.className = 'exchange-status status-untested';
                    statusBadge.textContent = '⚠️ Untested';
                }
            }, 1500);
        } else {
            alertContainer.innerHTML = `<div class="alert alert-error">${result.message}</div>`;
        }
    } catch (error) {
        alertContainer.innerHTML = `<div class="alert alert-error">Error: ${error.message}</div>`;
    } finally {
        submitBtn.disabled = false;
        submitBtn.textContent = originalText;
    }
});

// Delete Exchange
document.querySelectorAll('.delete-exchange-btn').forEach(btn => {
    btn.addEventListener('click', async () => {
        if (!confirm('Are you sure you want to delete this exchange integration?')) {
            return;
        }

        const exchangeId = btn.dataset.exchangeId;
        const exchangeCard = btn.closest('.exchange-card');

        btn.disabled = true;
        btn.textContent = 'Deleting...';

        try {
            const response = await fetch('/integrations/exchange/delete', {
                method: 'POST',
                body: new URLSearchParams({ exchange_id: exchangeId })
            });

            const result = await response.json();

            if (result.success) {
                exchangeCard.style.animation = 'fadeOut 0.3s ease-out';
                setTimeout(() => {
                    exchangeCard.remove();
                    // Check if no exchanges left
                    const grid = document.querySelector('.exchanges-grid');
                    if (!grid || grid.children.length === 0) {
                        location.reload();
                    }
                }, 300);
            } else {
                alert('Error: ' + result.message);
                btn.disabled = false;
                btn.textContent = 'Delete';
            }
        } catch (error) {
            alert('Error: ' + error.message);
            btn.disabled = false;
            btn.textContent = 'Delete';
        }
    });
});



// Toggle Exchange Enable/Disable
document.querySelectorAll('.toggle-exchange-btn').forEach(btn => {
    btn.addEventListener('click', async () => {
        const exchangeId = btn.dataset.exchangeId;
        const exchangeCard = btn.closest('.exchange-card');

        btn.disabled = true;

        try {
            const response = await fetch('/integrations/exchange/toggle', {
                method: 'POST',
                body: new URLSearchParams({ exchange_id: exchangeId })
            });

            const result = await response.json();

            if (result.success) {
                const isActive = result.is_active === 1;
                exchangeCard.dataset.isActive = isActive ? '1' : '0';

                if (isActive) {
                    btn.classList.remove('toggle-off');
                    btn.classList.add('toggle-on');
                    btn.title = 'Disable integration';
                    exchangeCard.classList.remove('exchange-disabled');
                } else {
                    btn.classList.remove('toggle-on');
                    btn.classList.add('toggle-off');
                    btn.title = 'Enable integration';
                    exchangeCard.classList.add('exchange-disabled');
                }
            } else {
                alert('Error: ' + result.message);
            }
        } catch (error) {
            alert('Error: ' + error.message);
        } finally {
            btn.disabled = false;
        }
    });
});

// Add fade-out animation
const style = document.createElement('style');
style.textContent = `
    @keyframes fadeOut {
        from {
            opacity: 1;
        }
        to {
            opacity: 0;
            transform: translateY(10px);
        }
    }
`;
document.head.appendChild(style);
