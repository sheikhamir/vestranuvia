@extends('layouts/main')

@section('title', 'Settings')

@section('styles')
<link rel="stylesheet" href="/css/palette.css">
<style>
    .settings-container {

        margin: var(--space-12) auto;
        padding: 0 var(--space-4);
    }

    @media (min-width: 768px) {
        .settings-container {
            padding: 0 var(--space-6);
        }
    }

    .settings-header {
        margin-bottom: var(--space-12);
    }

    .settings-header h1 {
        font-size: var(--text-4xl);
        color: var(--white);
        margin-bottom: var(--space-2);
    }

    @media (min-width: 768px) {
        .settings-header h1 {
            font-size: var(--text-5xl);
        }
    }

    .settings-header p {
        color: var(--color-text-secondary);
        font-size: var(--text-base);
    }

    .settings-section {
        background: var(--navy-card);
        border: 1px solid var(--gray-light);
        border-radius: var(--radius-xl);
        padding: var(--space-6);
        margin-bottom: var(--space-8);
        box-shadow: var(--shadow-md);
    }

    @media (min-width: 768px) {
        .settings-section {
            padding: var(--space-8);
        }
    }

    .section-title {
        font-size: var(--text-2xl);
        font-weight: var(--font-semibold);
        color: var(--white);
        margin-bottom: var(--space-3);
        display: flex;
        align-items: center;
        gap: var(--space-3);
        flex-wrap: wrap;
    }

    .status-badge {
        display: inline-block;
        padding: var(--space-2) var(--space-4);
        border-radius: var(--radius-full);
        font-size: var(--text-sm);
        font-weight: var(--font-semibold);
    }

    .status-enabled {
        background: rgba(16, 185, 129, 0.2);
        color: var(--emerald-growth);
    }

    .status-disabled {
        background: rgba(239, 68, 68, 0.2);
        color: #ef4444;
    }

    .section-description {
        color: var(--color-text-secondary);
        margin-bottom: var(--space-6);
        font-size: var(--text-base);
    }

    .section-divider {
        border-top: 1px solid var(--gray-light);
        margin: var(--space-8) 0;
        padding-top: var(--space-8);
    }

    .form-group {
        margin-bottom: var(--space-6);
    }

    .form-group h3 {
        font-size: var(--text-lg);
        color: var(--white);
        margin-bottom: var(--space-4);
        font-weight: var(--font-semibold);
    }

    .form-label {
        display: block;
        font-weight: var(--font-medium);
        margin-bottom: var(--space-2);
        color: var(--color-text-primary);
        font-size: var(--text-sm);
    }

    .form-input,
    .form-select {
        width: 100%;
        padding: var(--space-3) var(--space-4);
        background: var(--navy-deep);
        border: 1px solid var(--gray-light);
        border-radius: var(--radius-md);
        color: var(--color-text-primary);
        font-family: var(--font-body);
        font-size: var(--text-base);
        transition: all var(--transition-fast);
    }

    .form-input:focus,
    .form-select:focus {
        outline: none;
        border-color: var(--blue-accent);
        background: rgba(74, 159, 255, 0.05);
        box-shadow: 0 0 0 3px rgba(74, 159, 255, 0.1);
    }

    .form-help {
        font-size: var(--text-sm);
        color: var(--color-text-light);
        margin-top: var(--space-2);
    }

    /* Range Slider Styling */
    .form-range {
        -webkit-appearance: none;
        appearance: none;
        width: 100%;
        height: 8px;
        border-radius: var(--radius-md);
        outline: none;
        cursor: pointer;
    }

    .form-range::-webkit-slider-thumb {
        -webkit-appearance: none;
        appearance: none;
        width: 20px;
        height: 20px;
        border-radius: 50%;
        background: var(--blue-accent);
        cursor: pointer;
        border: 3px solid var(--navy-card);
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.3);
        transition: all var(--transition-fast);
    }

    .form-range::-webkit-slider-thumb:hover {
        background: var(--blue-light);
        transform: scale(1.1);
    }

    .form-range::-moz-range-thumb {
        width: 20px;
        height: 20px;
        border-radius: 50%;
        background: var(--blue-accent);
        cursor: pointer;
        border: 3px solid var(--navy-card);
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.3);
        transition: all var(--transition-fast);
    }

    .form-range::-moz-range-thumb:hover {
        background: var(--blue-light);
        transform: scale(1.1);
    }

    /* Responsive Grid Layout for Forms */
    .form-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: var(--space-6);
        margin-bottom: var(--space-6);
    }

    @media (min-width: 640px) {
        .form-grid {
            grid-template-columns: 1fr 1fr;
        }
    }

    @media (min-width: 1024px) {
        .form-grid {
            grid-template-columns: repeat(3, 1fr);
        }
    }

    .form-grid.two-col {
        grid-template-columns: 1fr;
    }

    @media (min-width: 640px) {
        .form-grid.two-col {
            grid-template-columns: 1fr 1fr;
        }
    }

    .form-grid.full-width {
        grid-template-columns: 1fr;
    }

    .form-actions {
        display: flex;
        gap: var(--space-4);
        margin-top: var(--space-6);
        flex-wrap: wrap;
    }

    .btn {
        padding: var(--space-3) var(--space-6);
        border: none;
        border-radius: var(--radius-md);
        font-weight: var(--font-semibold);
        font-size: var(--text-base);
        cursor: pointer;
        transition: all var(--transition-fast);
        font-family: var(--font-body);
    }

    @media (max-width: 640px) {
        .btn {
            padding: var(--space-3) var(--space-4);
            font-size: var(--text-sm);
        }
    }

    .btn-primary {
        background: var(--blue-accent);
        color: var(--white);
    }

    .btn-primary:hover {
        background: var(--blue-light);
        transform: translateY(-2px);
        box-shadow: var(--shadow-md);
    }

    .btn-primary:active {
        transform: translateY(0);
    }

    .btn-secondary {
        background: transparent;
        border: 1px solid var(--gray-light);
        color: var(--color-text-primary);
    }

    .btn-secondary:hover {
        background: var(--gray-light);
        border-color: var(--blue-accent);
        color: var(--blue-accent);
    }

    .alert {
        padding: var(--space-4);
        border-radius: var(--radius-md);
        margin-bottom: var(--space-6);
        font-size: var(--text-base);
        border-left: 4px solid;
    }

    .alert-success {
        background: rgba(16, 185, 129, 0.1);
        border-left-color: var(--emerald-growth);
        color: var(--emerald-growth);
    }

    .alert-error {
        background: rgba(239, 68, 68, 0.1);
        border-left-color: #ef4444;
        color: #ef4444;
    }

    .info-box {
        background: rgba(74, 159, 255, 0.05);
        border: 1px solid rgba(74, 159, 255, 0.2);
        border-radius: var(--radius-md);
        padding: var(--space-6);
        margin-bottom: var(--space-6);
    }

    @media (max-width: 640px) {
        .info-box {
            padding: var(--space-4);
        }
    }

    .info-box h4 {
        margin: 0 0 var(--space-3) 0;
        color: var(--blue-accent);
        font-size: var(--text-base);
        font-weight: var(--font-semibold);
    }

    .info-box ol {
        margin: 0;
        padding-left: var(--space-6);
        color: var(--color-text-secondary);
    }

    .info-box li {
        margin-bottom: var(--space-2);
        font-size: var(--text-sm);
    }

    .info-box a {
        color: var(--blue-accent);
        text-decoration: none;
    }

    .info-box a:hover {
        color: var(--blue-light);
        text-decoration: underline;
    }

    .back-link {
        display: inline-flex;
        align-items: center;
        gap: var(--space-2);
        color: var(--blue-accent);
        text-decoration: none;
        font-size: var(--text-base);
        margin-top: var(--space-8);
        transition: color var(--transition-fast);
    }

    .back-link:hover {
        color: var(--blue-light);
    }
</style>
@endsection

@section('content')
<div class="settings-container">
    <div class="settings-header">
        <h1>Settings</h1>
        <p>Manage your account preferences and security settings</p>
    </div>

    <!-- Profile Section -->
    <div class="settings-section">
        <div class="section-title">👤 Profile Settings</div>
        <p class="section-description">
            Update your account information, email, and password.
        </p>

        <div id="profile-alert-container"></div>

        <!-- Account Information -->
        <div class="form-group">
            <h3>Account Information</h3>

            <form id="profile-form">
                <div class="form-grid two-col">
                    <div class="form-group">
                        <label class="form-label" for="username">Username</label>
                        <input 
                            type="text" 
                            id="username" 
                            name="username" 
                            class="form-input"
                            value="<?= htmlspecialchars($user['username'] ?? '') ?>"
                            placeholder="Enter username"
                        >
                        <div class="form-help">Your unique username for logging in</div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="email">Email Address</label>
                        <input 
                            type="email" 
                            id="email" 
                            name="email" 
                            class="form-input"
                            value="<?= htmlspecialchars($user['email'] ?? '') ?>"
                            placeholder="your.email@example.com"
                        >
                        <div class="form-help">We'll use this for account recovery and notifications</div>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Update Profile</button>
                </div>
            </form>
        </div>

        <!-- Password Change -->
        <div class="section-divider">
            <div class="form-group">
                <h3>Change Password</h3>

                <form id="password-form">
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label" for="current_password">Current Password</label>
                            <input 
                                type="password" 
                                id="current_password" 
                                name="current_password" 
                                class="form-input"
                                placeholder="Enter your current password"
                            >
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="new_password">New Password</label>
                            <input 
                                type="password" 
                                id="new_password" 
                                name="new_password" 
                                class="form-input"
                                placeholder="Enter new password (min 8 characters)"
                            >
                            <div class="form-help">Must be at least 8 characters long</div>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="confirm_password">Confirm New Password</label>
                            <input 
                                type="password" 
                                id="confirm_password" 
                                name="confirm_password" 
                                class="form-input"
                                placeholder="Confirm your new password"
                            >
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Update Password</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <a href="/dashboard" class="back-link">← Back to Dashboard</a>
</div>
@endsection

@section('scripts')
<script>
    // Profile Form Handler
    document.getElementById('profile-form').addEventListener('submit', async (e) => {
        e.preventDefault();
        
        const formData = new FormData(e.target);
        const alertContainer = document.getElementById('profile-alert-container');
        const submitBtn = e.target.querySelector('button[type="submit"]');
        const originalText = submitBtn.textContent;
        
        submitBtn.disabled = true;
        submitBtn.textContent = 'Updating...';
        
        try {
            const response = await fetch('/settings/profile', {
                method: 'POST',
                body: formData
            });
            
            const result = await response.json();
            
            if (result.success) {
                alertContainer.innerHTML = `<div class="alert alert-success">${result.message}</div>`;
                setTimeout(() => {
                    alertContainer.innerHTML = '';
                }, 5000);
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
    
    // Password Form Handler
    document.getElementById('password-form').addEventListener('submit', async (e) => {
        e.preventDefault();
        
        const formData = new FormData(e.target);
        const alertContainer = document.getElementById('profile-alert-container');
        const submitBtn = e.target.querySelector('button[type="submit"]');
        const originalText = submitBtn.textContent;
        
        submitBtn.disabled = true;
        submitBtn.textContent = 'Updating...';
        
        try {
            const response = await fetch('/settings/password', {
                method: 'POST',
                body: formData
            });
            
            const result = await response.json();
            
            if (result.success) {
                alertContainer.innerHTML = `<div class="alert alert-success">${result.message}</div>`;
                e.target.reset();
                setTimeout(() => {
                    alertContainer.innerHTML = '';
                }, 5000);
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
</script>
@endsection
