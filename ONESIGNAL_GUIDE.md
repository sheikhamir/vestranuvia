# OneSignal Integration Guide

## Overview
OneSignal provides **web push notifications** that work directly in browsers - no app installation required! Users simply click "Allow" once and receive instant trading alerts on desktop and mobile.

## Why OneSignal?

### Advantages Over PushBullet:
- ✅ **No app installation** - works natively in all modern browsers
- ✅ **One-click subscription** - users just allow notifications
- ✅ **Unlimited free notifications** (10,000/month on free tier)
- ✅ **Works everywhere** - Chrome, Firefox, Safari, Edge (desktop & mobile)
- ✅ **Higher adoption rate** - much easier for users
- ✅ **Professional delivery** - 99%+ delivery rate
- ✅ **Rich features** - analytics, scheduling, targeting
- ✅ **No user accounts needed** - completely seamless

---

## Setup Instructions

### Step 1: Create OneSignal Account

1. Go to [onesignal.com](https://onesignal.com) and sign up (free)
2. Click **"New App/Website"**
3. Enter app name: **VestraNuvia**
4. Select **"Web Push"** as platform
5. Click **"Next: Configure Your Platform"**

### Step 2: Configure Web Push

#### Site Setup:
- **Site Name:** VestraNuvia
- **Site URL:** `https://vestranuvia.com` (your actual domain)
- **Auto Resubscribe:** Enable (recommended)
- **Default Notification Icon:** Upload your logo (256x256px)

#### Permission Prompt:
- **Slide Prompt:** Disable (we'll use custom UI)
- **Native Prompt:** Auto-prompt (Optional)

Click **"Save"**

### Step 3: Get Your Credentials

1. Go to **Settings → Keys & IDs**
2. Copy these values:
   - **App ID** (looks like: `12345678-1234-1234-1234-123456789012`)
   - **REST API Key** (looks like: `YourRestApiKey123...`)

### Step 4: Configure Your Application

Add to your `.env` file:

```env
ONESIGNAL_APP_ID=your_app_id_here
ONESIGNAL_REST_API_KEY=your_rest_api_key_here
```

### Step 5: Update JavaScript Configuration

Edit `/public/js/onesignal-init.js` and replace:

```javascript
const ONESIGNAL_APP_ID = 'YOUR_ONESIGNAL_APP_ID';
```

With your actual App ID:

```javascript
const ONESIGNAL_APP_ID = '12345678-1234-1234-1234-123456789012';
```

### Step 6: Add OneSignal to Your Layout

Add to your main layout (e.g., `app/Views/layouts/main.php`):

```html
<head>
    <!-- Other head content -->
    
    <!-- OneSignal SDK -->
    <script src="https://cdn.onesignal.com/sdks/web/v16/OneSignalSDK.page.js" defer></script>
    
    <!-- OneSignal Styles -->
    <link rel="stylesheet" href="/public/css/notifications.css">
</head>

<body>
    <!-- Your content -->
    
    <!-- OneSignal Initialization -->
    <script src="/public/js/onesignal-init.js"></script>
</body>
```

### Step 7: Set Up Cron Job

Add to your crontab to check alerts every minute:

```bash
* * * * * cd /home/rohabae1/public_html/vestranuvia.com && php process-alerts-onesignal.php >> logs/alerts.log 2>&1
```

Or every 5 minutes for less frequent checking:

```bash
*/5 * * * * cd /home/rohabae1/public_html/vestranuvia.com && php process-alerts-onesignal.php >> logs/alerts.log 2>&1
```

### Step 8: Test It!

1. Visit your website
2. You should see a notification prompt banner
3. Click **"Enable"**
4. Browser will ask "Allow notifications?" - click **"Allow"**
5. You'll receive a test notification: "✅ VestraNuvia Connected!"
6. Create an alert and wait for it to trigger!

---

## User Experience Flow

### For Your Users:

1. **Visit your site** → See notification prompt banner
2. **Click "Enable"** → Browser asks for permission
3. **Click "Allow"** → OneSignal subscription created
4. **Create alerts** → Receive instant notifications when triggered!

That's it! No app installation, no tokens, no complexity.

---

## Features Implemented

### 1. OneSignalService (`app/Services/OneSignalService.php`)

Complete notification service with methods:

```php
// Send to specific user
$oneSignal->sendToPlayer($playerId, $title, $message, $url);

// Send alert notification
$oneSignal->sendAlertNotification($playerId, $alert, $currentPrice);

// Send test notification
$oneSignal->sendTestNotification($playerId);

// Check if player is subscribed
$oneSignal->isPlayerSubscribed($playerId);
```

### 2. Database Schema

New columns in `users` table:
- `onesignal_player_id` - User's subscription ID
- `notifications_enabled` - Enable/disable toggle

### 3. API Endpoints

**Save Subscription:**
```
POST /api/save-onesignal-player
Body: { "player_id": "abc123..." }
```

**Remove Subscription:**
```
POST /api/remove-onesignal-player
```

**Send Test:**
```
POST /api/test-notification
```

**Check Status:**
```
GET /api/notification-status
```

### 4. JavaScript Integration (`public/js/onesignal-init.js`)

Auto-initialization with features:
- Auto-detect subscription status
- Custom prompt banner
- One-click subscribe/unsubscribe
- Auto-save player ID to database
- Test notification function

### 5. Custom UI Styling (`public/css/notifications.css`)

Beautiful, modern notification UI:
- Animated prompt banner
- Notification bell icon with active indicator
- Toast notifications
- Toggle switches
- Fully responsive

### 6. Alert Processor (`process-alerts-onesignal.php`)

Background script that:
- Checks all active alerts
- Fetches current prices (when implemented)
- Sends notifications via OneSignal
- Handles one-time vs repeating alerts
- Comprehensive logging

---

## Usage Examples

### Send Custom Notification (PHP)

```php
use App\Services\OneSignalService;
use App\Models\User;

$userModel = new User();
$oneSignal = new OneSignalService();

// Get user's player ID
$userId = 1;
$playerId = $userModel->getOneSignalPlayerId($userId);

if ($playerId) {
    $result = $oneSignal->sendToPlayer(
        $playerId,
        'New Signal Detected!',
        'BTCUSDT showing strong upward momentum',
        'https://vestranuvia.com/signals/btcusdt'
    );
    
    if ($result['success']) {
        echo "Notification sent!";
    }
}
```

### Send Alert Notification

```php
// When alert triggers
$alert = $alertModel->find($alertId);
$user = $userModel->find($alert['user_id']);
$playerId = $userModel->getOneSignalPlayerId($user['id']);

$currentPrice = 51234.56;

$result = $oneSignal->sendAlertNotification(
    $playerId,
    $alert,
    $currentPrice
);
```

### Subscribe from JavaScript

```javascript
// User clicks subscribe button
document.getElementById('subscribe-btn').addEventListener('click', () => {
    subscribeToNotifications();
});
```

### Check Subscription Status

```javascript
OneSignalDeferred.push(function(OneSignal) {
    OneSignal.isPushNotificationsEnabled(function(isEnabled) {
        if (isEnabled) {
            console.log('User is subscribed!');
        } else {
            console.log('User is not subscribed');
        }
    });
});
```

---

## Notification Types

### 1. Price Alerts
```
🚨 Alert: BTCUSDT
BTCUSDT rose above | Target: 50,000 | Current: 51,234.56
```

### 2. Volume Spikes
```
📊 Volume Spike: ETHUSDT
ETHUSDT volume increased 250% - Check it out!
```

### 3. Trajectory Alerts
```
📈 BNBUSDT Trending up
BNBUSDT showing upward movement: 15.50%
```

### 4. Test Notification
```
✅ VestraNuvia Connected!
You'll now receive trading alerts instantly. Happy trading!
```

---

## Advanced Features

### Segments

Send to specific user groups:

```php
$oneSignal->sendToAll(
    'Market Update',
    'Bitcoin breaks $50,000!',
    'https://vestranuvia.com/signals/btcusdt'
);
```

### Custom Data

Include additional data in notifications:

```php
$oneSignal->sendToPlayer(
    $playerId,
    'Alert Triggered',
    'Check your dashboard',
    null,
    [
        'alert_id' => 123,
        'pair' => 'BTCUSDT',
        'type' => 'price_alert'
    ]
);
```

### Notification Icons & Images

```php
$content = [
    'app_id' => ONESIGNAL_APP_ID,
    'include_player_ids' => [$playerId],
    'headings' => ['en' => 'Big Mover!'],
    'contents' => ['en' => 'BTCUSDT +15% in 1 hour'],
    'large_icon' => 'https://your-cdn.com/btc-icon.png',
    'big_picture' => 'https://your-cdn.com/chart-image.png'
];
```

---

## Testing

### Test Notification Manually

```bash
cd /home/rohabae1/public_html/vestranuvia.com
php -r "
require_once 'config.php';
require_once 'app/Services/OneSignalService.php';
\$os = new App\Services\OneSignalService();
\$result = \$os->sendToPlayer(
    'YOUR_PLAYER_ID',
    'Test Alert',
    'This is a test notification'
);
print_r(\$result);
"
```

### Test Alert Processor

```bash
php process-alerts-onesignal.php
```

### Check Browser Console

Open browser DevTools (F12) and check console for OneSignal logs:
```
Push notifications are enabled!
Player ID: abc123...
```

---

## Troubleshooting

### Notifications Not Working

**1. Check OneSignal Configuration:**
```bash
cd /home/rohabae1/public_html/vestranuvia.com
php -r "
require_once 'config.php';
echo 'App ID: ' . ONESIGNAL_APP_ID . \"\n\";
echo 'REST API Key: ' . (ONESIGNAL_REST_API_KEY ? 'Set' : 'Not set') . \"\n\";
"
```

**2. Verify HTTPS:**
OneSignal requires HTTPS (except localhost). Check your site is accessible via `https://`

**3. Check Browser Console:**
Press F12 and look for OneSignal errors

**4. Verify Player ID Saved:**
```sql
SELECT id, username, onesignal_player_id, notifications_enabled 
FROM users 
WHERE onesignal_player_id IS NOT NULL;
```

**5. Test Notification Manually:**
Go to OneSignal dashboard → Messages → New Push → Send to Test User

### "Permission Denied"

User clicked "Block" on notification prompt:
- They must manually re-enable in browser settings
- Chrome: Site Settings → Notifications → Allow
- Firefox: Site Permissions → Notifications → Allow

### Player ID Not Saving

Check browser console for errors:
```
Failed to save player ID: Unauthorized
```

Solution: Make sure user is logged in before subscribing

### No Notification Icon

Add `manifest.json` in public folder:
```json
{
  "name": "VestraNuvia",
  "short_name": "VestraNuvia",
  "icons": [
    {
      "src": "/public/img/icon-192.png",
      "sizes": "192x192",
      "type": "image/png"
    },
    {
      "src": "/public/img/icon-512.png",
      "sizes": "512x512",
      "type": "image/png"
    }
  ]
}
```

---

## Production Checklist

- [ ] OneSignal App created and configured
- [ ] App ID and REST API Key added to `.env`
- [ ] JavaScript updated with correct App ID
- [ ] OneSignal SDK script added to layout
- [ ] Database migration run successfully
- [ ] HTTPS enabled on production domain
- [ ] Cron job configured for alert processor
- [ ] Test notification received successfully
- [ ] Custom notification icons uploaded
- [ ] Analytics enabled in OneSignal dashboard

---

## Monitoring & Analytics

### OneSignal Dashboard

View real-time stats:
- **Delivery rate**
- **Click-through rate (CTR)**
- **Active subscriptions**
- **Failed deliveries**

Access: [https://onesignal.com](https://onesignal.com) → Dashboard

### Log Files

Check alert processor logs:
```bash
tail -f /home/rohabae1/public_html/vestranuvia.com/logs/alerts.log
```

### Database Queries

Count subscribed users:
```sql
SELECT COUNT(*) FROM users 
WHERE onesignal_player_id IS NOT NULL 
AND notifications_enabled = 1;
```

Recent alerts with notifications:
```sql
SELECT a.*, u.username, u.onesignal_player_id
FROM price_alerts a
JOIN users u ON a.user_id = u.id
WHERE a.last_triggered_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)
ORDER BY a.last_triggered_at DESC;
```

---

## Cost & Limits

### Free Tier (OneSignal):
- ✅ 10,000 web push notifications/month
- ✅ Unlimited mobile push (if you add apps later)
- ✅ All features included
- ✅ No credit card required

### Paid Plans:
If you exceed 10,000/month:
- **Growth:** $9/month for 30,000 notifications
- **Professional:** $99/month for 100,000 notifications
- **Enterprise:** Custom pricing

*Most trading alert sites stay well under 10,000/month*

---

## Migration from PushBullet

If you already have PushBullet implementation:

1. Keep PushBullet as fallback option
2. Add OneSignal as primary method
3. Let users choose their preference
4. Gradually migrate users to OneSignal

Or simply disable PushBullet and use OneSignal exclusively (recommended).

---

## Support & Resources

- **OneSignal Docs:** [documentation.onesignal.com](https://documentation.onesignal.com)
- **Web Push Guide:** [documentation.onesignal.com/docs/web-push-quickstart](https://documentation.onesignal.com/docs/web-push-quickstart)
- **API Reference:** [documentation.onesignal.com/reference](https://documentation.onesignal.com/reference)
- **OneSignal Support:** support@onesignal.com

---

## Next Steps

1. **Get OneSignal Credentials** from dashboard
2. **Update `.env`** with App ID and REST API Key
3. **Update JavaScript** with App ID
4. **Add to Layout** (OneSignal SDK script)
5. **Test subscription** on your site
6. **Set up cron job** for alert processing
7. **Start sending notifications!** 🎉

Your users will love the instant, seamless notifications!
