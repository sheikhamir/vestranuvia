# Bybit Position Sync System

## Overview

The system now automatically checks if trades are still active on Bybit and updates their status accordingly. It fetches real position data from Bybit's API and syncs it with your local database.

## Features

### 1. Automatic Position Syncing
- **On Page Load**: Checks all active positions when you visit the portfolio page
- **Every 60 Seconds**: Automatically re-syncs to detect closed positions
- **Manual Sync**: Can be triggered via API endpoint

### 2. Position Status Detection
- Detects if a position is still **OPEN** on Bybit
- Detects if a position has been **CLOSED**
- Updates unrealized PnL for active positions
- Records realized PnL for closed positions

### 3. Real-Time PnL Updates
- **Active Trades**: Shows unrealized PnL from Bybit API
- **Closed Trades**: Shows final realized PnL
- **WebSocket Updates**: Live price updates for visual feedback

## How It Works

### Backend Components

#### 1. BybitPositionService
Location: `app/Services/BybitPositionService.php`

Main methods:
- `syncPositions($exchangeUserId)` - Syncs all positions for an exchange
- `getPositionFromBybit($exchange, $symbol)` - Fetches position data from Bybit
- `updateTradeFromPosition($trade, $positionData)` - Updates trade with Bybit data
- `checkClosedPosition($trade, $exchange)` - Checks if position was closed
- `getClosedPnlFromBybit($exchange, $symbol)` - Gets closed PnL history

**Bybit API Endpoints Used:**
- `/v5/position/list` - Get active positions
- `/v5/position/closed-pnl` - Get closed position history

#### 2. TradeApiController
Location: `app/Controllers/TradeApiController.php`

Endpoints:
- `POST /api/trades/sync-positions` - Sync positions for all user exchanges
- `POST /api/trades/sync-positions?exchange_user_id=X` - Sync specific exchange
- `GET /api/trades/active` - Get active trades

### Frontend Components

#### Portfolio View Updates
Location: `app/Views/portfolio/index.php`

JavaScript functions:
- `syncPositionsWithBybit()` - Calls the sync API
- `initBybitWebSocket()` - Connects to Bybit WebSocket for live prices
- `updateTradeRealTimePnL()` - Updates PnL display in real-time

**Sync Behavior:**
```javascript
// On page load
syncPositionsWithBybit();

// Every 60 seconds
setInterval(syncPositionsWithBybit, 60000);
```

## API Usage

### Sync All Positions
```bash
POST /api/trades/sync-positions
```

Response:
```json
{
  "success": true,
  "synced_exchanges": 2,
  "results": [
    {
      "exchange_id": 4,
      "exchange_name": "bybit",
      "nickname": "Main Account",
      "result": {
        "success": true,
        "synced": 3,
        "results": [...]
      }
    }
  ]
}
```

### Sync Specific Exchange
```bash
POST /api/trades/sync-positions?exchange_user_id=4
```

### Get Active Trades
```bash
GET /api/trades/active
```

Response:
```json
{
  "success": true,
  "count": 2,
  "trades": [...]
}
```

## Position Sync Logic

### For Active Positions (OPEN/PENDING/PARTIAL_TP)

1. Query Bybit API for current position
2. If position found:
   - Update `unrealized_pnl` from Bybit
   - Calculate and update `current_roi`
   - Keep status as OPEN
3. If position NOT found:
   - Check closed positions history
   - If found in closed positions:
     - Update status to CLOSED_MANUAL
     - Record `realized_pnl`
     - Set `closed_at` timestamp
     - Update `quantity_closed` and `quantity_remaining`

### Position Data Synced

From Bybit position data:
- `unrealisedPnl` → `unrealized_pnl`
- `markPrice` → Used to calculate ROI
- `size` → Check if position still exists

From closed PnL data:
- `closedPnl` → `realized_pnl`
- `updatedTime` → `closed_at`

## Database Updates

### When Position is Active
```sql
UPDATE trades SET
  unrealized_pnl = ?,
  current_roi = ?,
  updated_at = NOW()
WHERE id = ?
```

### When Position is Closed
```sql
UPDATE trades SET
  status = 'CLOSED_MANUAL',
  realized_pnl = ?,
  closed_at = ?,
  quantity_closed = quantity,
  quantity_remaining = 0,
  updated_at = NOW()
WHERE id = ?
```

## Testing

### Test Script
Run the test script to verify the sync functionality:

```bash
php test_position_sync.php
```

This will:
1. Find your exchanges
2. Get active trades
3. Attempt to sync with Bybit
4. Display detailed results

### Browser Console Logs

When the page loads, you should see:
```
🔄 Syncing positions with Bybit...
✅ Position sync completed: {...}
Tracking trade 2: Long 0.01 BTCUSDT @ 43000 with 50x leverage
✅ Bybit WebSocket connected
📊 Subscribed to BTCUSDT
```

If a position closes:
```
📊 Positions updated - refreshing page...
```

## Visual Indicators

### Sync Status Indicator
A blue indicator appears in the header when syncing:
```
🔄 Syncing with Bybit...
```

When positions are updated:
```
✅ Positions updated - refreshing...
```

### PnL Display
- **Green**: Positive PnL/ROI
- **Red**: Negative PnL/ROI
- **Tooltip**: Hover to see current market price

## Authentication

The Bybit API requires:
- `api_key` - From `user_exchanges` table
- `api_secret` - From `user_exchanges` table
- Proper HMAC-SHA256 signature
- Timestamp within 5 seconds

**Testnet vs Production:**
- Testnet: `https://api-testnet.bybit.com`
- Production: `https://api.bybit.com`

The system automatically detects testnet based on the `testnet` field (2 = testnet).

## Error Handling

### Common Errors

1. **Invalid API Keys**
   - Check `user_exchanges` table has valid keys
   - Verify keys have correct permissions

2. **Signature Errors**
   - Time synchronization issues
   - Incorrect secret key

3. **Position Not Found**
   - Position already closed
   - Symbol doesn't match
   - Different account/subaccount

### Logging

All errors are logged with:
```php
error_log("Message: " . $e->getMessage());
```

Check your PHP error log for details.

## Security

- API keys stored encrypted in database
- API endpoints require user authentication
- Signature validation on all Bybit requests
- Rate limiting on sync calls (60 second interval)

## Performance

- Sync typically takes 1-3 seconds per exchange
- Each exchange can have multiple positions
- Parallel processing for multiple exchanges
- Automatic reconnection for WebSocket

## Troubleshooting

### Positions Not Syncing

1. Check browser console for errors
2. Verify API keys are valid
3. Check PHP error log
4. Run test script: `php test_position_sync.php`

### PnL Shows NaN

1. Clear cache: `rm -rf cache/views/*`
2. Check data attributes have numeric values
3. Verify trade has required fields

### WebSocket Not Connecting

1. Check browser supports WebSocket
2. Verify symbols are correct (e.g., BTCUSDT not BTC-USDT)
3. Check Bybit WebSocket is operational

## Future Enhancements

Potential improvements:
- Support for other exchanges (Binance, OKX, etc.)
- Partial close tracking (TP1 hit but TP2 pending)
- Push notifications when position closes
- Historical PnL charts
- Stop loss adjustment tracking
- Leverage change detection
