/**
 * OneSignal Integration
 * Handles browser push notification subscriptions
 */

// OneSignal Configuration
const ONESIGNAL_APP_ID = '231881a5-fb97-4fdf-bac7-ac7c9177df5e';

// Initialize OneSignal
window.OneSignalDeferred = window.OneSignalDeferred || [];

OneSignalDeferred.push(async function (OneSignal) {
    await OneSignal.init({
        appId: ONESIGNAL_APP_ID,
        safari_web_id: 'web.onesignal.auto.4d177f4c-af32-40a6-bcd9-e75371e6c146',
        notifyButton: {
            enable: false, // We'll use custom UI
        },
        allowLocalhostAsSecureOrigin: true,
    });

    console.log('OneSignal initialized');

    // Check if user is already subscribed
    const isPushEnabled = await OneSignal.Notifications.permission;
    console.log('Push permission:', isPushEnabled);

    if (isPushEnabled) {
        console.log('Push notifications are enabled!');
        updateNotificationUI(true);

        // Get the player ID (but don't save on every page load)
        const userId = await OneSignal.User.PushSubscription.id;
        if (userId) {
            console.log('Player ID:', userId);
            // Only save if it's a new session (not saved yet this session)
            if (!sessionStorage.getItem('onesignal_player_saved')) {
                savePlayerIdToDatabase(userId);
                sessionStorage.setItem('onesignal_player_saved', 'true');
            }
        }
    } else {
        console.log('Push notifications are not enabled yet.');
        updateNotificationUI(false);
    }

    // Listen for subscription changes
    OneSignal.User.PushSubscription.addEventListener('change', function (event) {
        console.log('Subscription state changed:', event);
        const isSubscribed = event.current.optedIn;
        updateNotificationUI(isSubscribed);

        if (isSubscribed && event.current.id) {
            savePlayerIdToDatabase(event.current.id);
        }
    });
});

/**
 * Prompt user to subscribe to notifications
 */
async function subscribeToNotifications() {
    try {
        const OneSignal = window.OneSignal || window.OneSignalDeferred;
        await OneSignal.Slidedown.promptPush();
        console.log('Prompt shown');
    } catch (error) {
        console.error('Error showing prompt:', error);
    }
}

/**
 * Unsubscribe from notifications
 */
async function unsubscribeFromNotifications() {
    try {
        const OneSignal = window.OneSignal || window.OneSignalDeferred;
        await OneSignal.User.PushSubscription.optOut();
        console.log('Successfully unsubscribed');
        updateNotificationUI(false);
        removePlayerIdFromDatabase();
    } catch (error) {
        console.error('Error unsubscribing:', error);
    }
}

/**
 * Save OneSignal player ID to database
 */
async function savePlayerIdToDatabase(playerId) {
    try {
        const response = await fetch('/api/save-onesignal-player', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ player_id: playerId })
        });

        const result = await response.json();

        if (result.success) {
            console.log('Player ID saved successfully');
            // Only show toast if this is a new subscription (not on every page load)
            if (!sessionStorage.getItem('onesignal_welcome_shown')) {
                showNotificationSuccess('Notifications enabled! You\'ll receive trading alerts.');
                sessionStorage.setItem('onesignal_welcome_shown', 'true');
            }
        } else {
            console.error('Failed to save player ID:', result.message);
        }
    } catch (error) {
        console.error('Error saving player ID:', error);
    }
}

/**
 * Remove OneSignal player ID from database
 */
async function removePlayerIdFromDatabase() {
    try {
        const response = await fetch('/api/remove-onesignal-player', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            }
        });

        const result = await response.json();

        if (result.success) {
            console.log('Player ID removed successfully');
            showNotificationSuccess('Notifications disabled');
        }
    } catch (error) {
        console.error('Error removing player ID:', error);
    }
}

/**
 * Update UI based on notification subscription status
 */
function updateNotificationUI(isSubscribed) {
    // Update notification bell icon
    const bellIcon = document.querySelector('[data-notification-bell]');
    if (bellIcon) {
        if (isSubscribed) {
            bellIcon.classList.add('active');
            bellIcon.title = 'Notifications enabled';
        } else {
            bellIcon.classList.remove('active');
            bellIcon.title = 'Enable notifications';
        }
    }

    // Update subscribe button text
    const subscribeBtn = document.querySelector('[data-notification-subscribe]');
    if (subscribeBtn) {
        if (isSubscribed) {
            subscribeBtn.textContent = 'Notifications On';
            subscribeBtn.classList.add('active');
        } else {
            subscribeBtn.textContent = 'Enable Notifications';
            subscribeBtn.classList.remove('active');
        }
    }

    // Update settings page toggle
    const notificationToggle = document.querySelector('[data-notification-toggle]');
    if (notificationToggle) {
        notificationToggle.checked = isSubscribed;
    }
}

/**
 * Show notification success message
 */
function showNotificationSuccess(message) {
    // Create toast notification
    const toast = document.createElement('div');
    toast.className = 'notification-toast success';
    toast.textContent = message;
    document.body.appendChild(toast);

    setTimeout(() => {
        toast.classList.add('show');
    }, 100);

    setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

/**
 * Send test notification (for testing purposes)
 */
async function sendTestNotification() {
    try {
        const response = await fetch('/api/test-notification', {
            method: 'POST'
        });

        const result = await response.json();

        if (result.success) {
            showNotificationSuccess('Test notification sent! Check your browser.');
        } else {
            console.error('Failed to send test notification:', result.message);
        }
    } catch (error) {
        console.error('Error sending test notification:', error);
    }
}

// Auto-prompt for notifications on dashboard (optional)
window.addEventListener('DOMContentLoaded', () => {
    // Only show prompt on certain pages
    const autoPromptPages = ['/dashboard', '/alerts'];
    const currentPath = window.location.pathname;

    if (autoPromptPages.some(page => currentPath.includes(page))) {
        // Check if we've already asked before (use localStorage to avoid being annoying)
        const hasAskedBefore = localStorage.getItem('onesignal_prompt_shown');

        if (!hasAskedBefore) {
            // Wait a bit before showing prompt
            setTimeout(async () => {
                try {
                    const OneSignal = window.OneSignal || window.OneSignalDeferred;
                    const permission = await OneSignal.Notifications.permission;

                    if (!permission) {
                        // Show a custom prompt UI instead of immediate browser prompt
                        showCustomNotificationPrompt();
                        // Mark as shown ONLY after actually showing it
                        localStorage.setItem('onesignal_prompt_shown', 'true');
                    }
                } catch (error) {
                    console.error('Error checking permission:', error);
                }
            }, 3000); // Wait 3 seconds after page load
        }
    }
});

/**
 * Show custom notification prompt banner
 */
function showCustomNotificationPrompt() {
    const banner = document.createElement('div');
    banner.className = 'notification-prompt-banner';
    banner.innerHTML = `
        <div class="prompt-content">
            <span class="prompt-icon">🔔</span>
            <div class="prompt-text">
                <strong>Get instant trading alerts</strong>
                <p>Never miss a price movement or volume spike</p>
            </div>
            <button onclick="subscribeToNotifications(); this.closest('.notification-prompt-banner').remove();" class="prompt-btn-yes">
                Enable
            </button>
            <button onclick="this.closest('.notification-prompt-banner').remove();" class="prompt-btn-no">
                Later
            </button>
        </div>
    `;

    document.body.appendChild(banner);

    setTimeout(() => {
        banner.classList.add('show');
    }, 100);
}

// Export functions for use in other scripts
if (typeof module !== 'undefined' && module.exports) {
    module.exports = {
        subscribeToNotifications,
        unsubscribeFromNotifications,
        sendTestNotification
    };
}
