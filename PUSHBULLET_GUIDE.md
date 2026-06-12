# PushBullet Integration Guide

## Overview
PushBullet integration allows users to receive real-time push notifications on their devices when trading alerts are triggered.

## Features Implemented

### 1. **PushBulletService** (`app/Services/PushBulletService.php`)
Complete notification service with methods for:
- Sending note notifications
- Sending link notifications
- Sending alert-specific notifications
- Sending volume spike notifications
- Sending trajectory notifications
- Token verification
- Device management
- Test notifications

### 2. **User Model Extensions** (`app/Models/User.php`)
Added methods to manage PushBullet settings:
- `updatePushBulletToken($userId, $token, $deviceIden)` - Save user's token
- `getPushBulletSettings($userId)` - Get user's PushBullet configuration
- `togglePushBullet($userId, $enabled)` - Enable/disable notifications
- `removePushBulletToken($userId)` - Remove token and disable
- `hasPushBulletEnabled($userId)` - Check if user has notifications enabled

### 3. **Database Schema**
New columns added to `users` table:
- `pushbullet_token` (VARCHAR 255) - User's access token
- `pushbullet_device_iden` (VARCHAR 255) - Optional specific device
- `pushbullet_enabled` (TINYINT 1) - Enable/disable toggle

### 4. **Settings Controller** (`app/Controllers/SettingsController.php`)
User interface for configuration:
- View and update PushBullet settings
- Test notifications
- Token validation
- Device selection

### 5. **Alert Processor** (`process-alerts.php`)
Background script that:
- Checks all active alerts
- Evaluates alert conditions
- Sends PushBullet notifications when triggered
- Handles one-time vs repeating alerts
- Tracks trigger counts and timestamps

## Setup Instructions

### For Users

1. **Get PushBullet Access Token:**
   - Create account at [pushbullet.com](https://www.pushbullet.com)
   - Install mobile app
   - Go to Settings → Account → Access Tokens
   - Create a new token

2. **Configure in VestraNuvia:**
   - Navigate to Settings page (`/settings`)
   - Paste your access token
   - (Optional) Select specific device
   - Save settings
   - Test notification will be sent automatically

3. **Create Alerts:**
   - Go to Alerts page
   - Create price alerts with your desired conditions
   - Alerts will trigger PushBullet notifications automatically

### For Administrators

1. **Run Migration:**
   ```bash
   php migrations/add_pushbullet_to_users.php
   ```

2. **Set Up Cron Job:**
   Add to crontab to check alerts every minute:
   ```bash
   * * * * * cd /home/rohabae1/public_html/vestranuvia.com && php process-alerts.php >> logs/alerts.log 2>&1
   ```

   Or every 5 minutes:
   ```bash
   */5 * * * * cd /home/rohabae1/public_html/vestranuvia.com && php process-alerts.php >> logs/alerts.log 2>&1
   ```

3. **Implement Price Checking:**
   Update `process-alerts.php` to integrate with Binance API or your price data source.

## Usage Examples

### Send Custom Notification (PHP)

```php
use App\Services\PushBulletService;
use App\Models\User;

$userModel = new User();
$pushBullet = new PushBulletService();

// Get user's PushBullet settings
$userId = 1;
$settings = $userModel->getPushBulletSettings($userId);

if ($settings['enabled'] && !empty($settings['token'])) {
    // Send a simple note
    $result = $pushBullet->sendNote(
        $settings['token'],
        'Alert Title',
        'Alert message body'
    );
    
    if ($result['success']) {
        echo "Notification sent!";
    }
}
```

### Send Alert Notification

```php
// When an alert is triggered
$alert = [
    'pair' => 'BTCUSDT',
    'pair_type' => 'spot',
    'condition_type' => 'price_above',
    'condition_value' => 50000
];

$currentPrice = 50500;

$result = $pushBullet->sendAlertNotification(
    $settings['token'],
    $alert,
    $currentPrice
);
```

### Target Specific Device

```php
// Send to specific device
$result = $pushBullet->sendNote(
    $token,
    'Title',
    'Message',
    $deviceIden  // Device identifier
);
```

## API Reference

### PushBulletService Methods

#### `sendNote($accessToken, $title, $body, $deviceIden = null)`
Send a simple text notification.

**Parameters:**
- `$accessToken` (string) - User's PushBullet access token
- `$title` (string) - Notification title
- `$body` (string) - Notification body text
- `$deviceIden` (string|null) - Optional device identifier

**Returns:** `array` - `['success' => bool, 'message' => string, 'response' => array|null]`

#### `sendAlertNotification($accessToken, $alert, $currentPrice)`
Send formatted alert notification.

**Parameters:**
- `$accessToken` (string) - User's access token
- `$alert` (array) - Alert data from database
- `$currentPrice` (float) - Current price that triggered alert

#### `verifyToken($accessToken)`
Validate if access token is valid.

**Returns:** `bool` - True if token is valid

#### `getDevices($accessToken)`
Get list of user's registered devices.

**Returns:** `array|null` - Array of devices or null on failure

## Routes

- `GET /settings` - View settings page
- `POST /settings/pushbullet` - Update PushBullet configuration
- `POST /settings/pushbullet/test` - Send test notification
- `POST /settings/pushbullet/toggle` - Enable/disable notifications

## Notification Types

### 1. Price Alerts
Sent when price conditions are met:
```
🚨 Alert Triggered: BTCUSDT
BTCUSDT has met your alert condition:
Condition: Price Above
Target: 50000
Current: 50500
Type: spot
```

### 2. Volume Spikes
Sent when unusual volume detected:
```
📊 Volume Spike: ETHUSDT
ETHUSDT experiencing significant volume spike!
Volume Increase: 250.50%
Current Volume: 1500000
Avg Volume: 428571.43
```

### 3. Trajectory Alerts
Sent when price trends detected:
```
📈 Trajectory Alert: BNBUSDT
BNBUSDT showing upward trajectory
Change: 15.5%
Period: 4h
Strength: strong
```

## Security Notes

- Access tokens are stored in the database (consider encryption)
- Tokens are only transmitted over HTTPS to PushBullet API
- Users can disable notifications or remove tokens at any time
- Token validation happens before saving

## Troubleshooting

### "Invalid PushBullet access token"
- Token may be expired or revoked
- Verify token at pushbullet.com settings
- Create a new token if needed

### Notifications not being sent
1. Check if PushBullet is enabled in settings
2. Verify access token is valid
3. Check process-alerts.php is running via cron
4. Review logs in `logs/alerts.log`

### "Failed to send notification"
- Check internet connectivity
- Verify PushBullet API is accessible
- Check for rate limiting (100 pushes per month on free tier)

## Future Enhancements

- [ ] Encrypt access tokens in database
- [ ] Support for notification channels
- [ ] Notification history/logs
- [ ] Custom notification templates
- [ ] Rate limiting per user
- [ ] Support for other notification services (Telegram, Discord, etc.)
