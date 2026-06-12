# Portfolio Display Updates

## Overview
Updated the portfolio view to properly handle the new database schema changes and display different trade types correctly.

## Database Schema Support

### New Fields Added
- `actual_entry_price` - The actual filled price from exchange
- `position_opened_at` - When the position actually opened
- `close_reason` - Why the trade was closed (e.g., "Manual close on exchange")

### Trade Status Types
1. **PENDING** - Limit order not yet filled
2. **OPEN** - Active position on exchange
3. **PARTIAL_TP** - Partial take profit hit, position still open
4. **CLOSED_TP** - Closed at first take profit
5. **CLOSED_TP2** - Closed at second take profit
6. **CLOSED_SL** - Stopped out at stop loss
7. **CLOSED_MANUAL** - Manually closed on exchange
8. **FAILED** - Order/trade failed

## Display Logic

### PnL Display
```php
// PENDING limit orders (order_filled_at IS NULL)
- Show: "Pending" in gray italic text
- WebSocket: Not tracked (no position yet)

// Active trades (OPEN, PARTIAL_TP)
- Show: unrealized_pnl from database
- WebSocket: Real-time updates every tick
- Color: Green for positive, red for negative
- Format: +$123.45 or -$45.67

// Closed trades (CLOSED_*)
- Show: realized_pnl from database (final value)
- WebSocket: Not tracked (position closed)
- Color: Green for positive, red for negative
- Format: +$123.45 or -$45.67
```

### Status Badge
```php
// PENDING limit orders
Display: "🕒 LIMIT ORDER" with yellow/amber background

// All other statuses
Display: Status name with appropriate color badge
```

### Closed At Column
```php
// For closed trades
Line 1: Date/time (e.g., "Dec 25, 2024 14:30")
Line 2: Close reason in smaller gray text (e.g., "Manual close on exchange")

// For active/pending trades
Display: Active indicator or dash
```

## WebSocket Real-Time Updates

### What Gets Updated
- Only tracks **OPEN** and **PARTIAL_TP** trades
- Skips PENDING limit orders (no position yet)
- Skips all CLOSED trades (final PnL already recorded)

### Update Frequency
- Every tick from Bybit WebSocket
- Auto-sync with Bybit API every 60 seconds
- Page refresh if positions close during sync

## Position Synchronization

### BybitPositionService
1. Checks active positions via `/v5/position/list`
2. Checks closed PnL via `/v5/position/closed-pnl`
3. Updates database with:
   - Current unrealized PnL for open positions
   - Final realized PnL for closed positions
   - Close time from Bybit's `updatedTime`
   - Close reason (e.g., "Manual close on exchange")

### Auto-Sync
- Runs every 60 seconds via AJAX
- Shows sync indicator during update
- Reloads page if any positions closed
- Decrypts API credentials before each request

## User Experience Flow

### Viewing Limit Orders
1. Place limit order on Bybit
2. Add to portfolio with status=PENDING
3. Portfolio shows "LIMIT ORDER" badge
4. PnL column shows "Pending"
5. When order fills on Bybit:
   - Next sync updates status to OPEN
   - Sets order_filled_at timestamp
   - Updates actual_entry_price
   - WebSocket starts tracking for real-time PnL

### Viewing Active Trades
1. Trade opens on Bybit (or limit fills)
2. Status shows as OPEN
3. PnL updates in real-time via WebSocket
4. Shows unrealized_pnl (can fluctuate)
5. Green/red color indicates profit/loss

### Viewing Closed Trades
1. Position closes on Bybit
2. Next sync (within 60s) detects closure
3. Updates realized_pnl with final value
4. Sets closed_at timestamp
5. Records close_reason
6. Page refreshes to show final data
7. No more real-time updates (position closed)

## Technical Implementation

### Files Modified
- `app/Views/portfolio/index.php`:
  - Updated PnL display logic
  - Added close_reason display
  - Enhanced status badge for PENDING
  - Updated WebSocket to skip PENDING/CLOSED

- `app/Models/Trade.php`:
  - Added getClosedTrades() method
  - Added getPendingOrders() method
  - Updated SELECT to include new fields
  - Updated updateTrade() allowed fields

- `app/Services/BybitPositionService.php`:
  - Already supports new fields
  - Updates close_reason on sync
  - Properly decrypt credentials

### Database Queries
```php
// Get closed trades only
$trades = Trade::getClosedTrades($userId);

// Get pending limit orders only  
$orders = Trade::getPendingOrders($userId);

// Get all trades (for main portfolio view)
$trades = Trade::getAllTradesWithExchange($userId);
```

## Testing Checklist

- [ ] PENDING limit order displays with "LIMIT ORDER" badge
- [ ] PENDING order shows "Pending" in PnL column
- [ ] When limit fills, status changes to OPEN
- [ ] OPEN trades show real-time PnL updates
- [ ] Closed trades show final realized_pnl
- [ ] Close reason appears below close timestamp
- [ ] WebSocket doesn't track PENDING/CLOSED trades
- [ ] Position sync updates closed trades properly
- [ ] Page refreshes when positions close

## Next Steps

1. **Populate Realized PnL**: Current closed trades show $0.00 - need Bybit sync to populate actual values
2. **Test Limit Order Flow**: Add a pending order and verify it displays correctly, then wait for fill
3. **Verify Close Reasons**: Check that various close reasons (TP1, TP2, SL, Manual) display properly

## Notes

- Sample data shows realized_pnl as 0.00000000 for existing closed trades
- May need to manually trigger position sync or run Bybit API query to populate
- Close reason field is currently set to "Manual close on exchange" for existing data
- WebSocket only connects if there are OPEN or PARTIAL_TP trades to track
