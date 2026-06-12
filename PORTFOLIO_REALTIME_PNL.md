# Portfolio Real-Time PnL Implementation

## Issue Fixed

**Problem:** The trades table had 1 record but it wasn't showing up in the My Portfolio page.

**Root Cause:** Database schema mismatch - the Trade model was using wrong column names:
- Model expected `user_exchange_id` → Database had `exchange_user_id`
- Model expected `pair` → Database had `symbol`
- Model expected `pnl`, `pnl_percentage` → Database had `realized_pnl`, `unrealized_pnl`, `current_roi`
- Model expected `entry_time`, `exit_time` → Database had `created_at`, `order_filled_at`, `closed_at`
- Model expected `take_profit`, `stop_loss` → Database had `tp1_target_price`, `tp2_target_price`, `current_sl_price`

## Changes Implemented

### 1. Trade Model Updates (`app/Models/Trade.php`)

**Updated Methods:**
- ✅ `getAllTradesWithExchange()` - Now uses correct column names
- ✅ `getTradeById()` - Fixed to match schema
- ✅ `getTradeStatistics()` - Updated to use `realized_pnl`, `unrealized_pnl`, `current_roi`
- ✅ `getTradesByStatus()` - Added user filter support
- ✅ `getTradesByUserExchange()` - Fixed column references
- ✅ `createTrade()` - Updated field list to match actual schema
- ✅ `updateTrade()` - Updated to use correct columns
- ✅ `getActiveTrades()` - NEW method to get all OPEN/PENDING/PARTIAL_TP trades

**Status Values Supported:**
- `PENDING` - Order placed but not filled yet
- `OPEN` - Position is active
- `PARTIAL_TP` - Take Profit 1 hit, partial position closed
- `CLOSED_TP` - Take Profit hit, full position closed
- `CLOSED_TP2` - Take Profit 2 hit, full position closed
- `CLOSED_SL` - Stop Loss hit, full position closed
- `CLOSED_MANUAL` - Manually closed position
- `FAILED` - Order failed

### 2. Portfolio View Updates (`app/Views/portfolio/index.php`)

**Updated Table Columns:**
- ID
- Exchange (with testnet indicator)
- Symbol (instead of "Pair")
- Direction (Long/Short with Side: Buy/Sell)
- Entry Price
- Quantity
- Leverage (shown with badge like "50x")
- TP1 / TP2 (shows both target prices)
- SL (stop loss price)
- Status
- PnL (USDT) - **Real-time updated**
- ROI % - **Real-time updated**
- Created (timestamp)
- Closed (timestamp if applicable)

**Statistics Updated:**
- Total Trades
- Open Trades (OPEN + PENDING)
- Partial TP Trades
- TP Trades (CLOSED_TP + CLOSED_TP2)
- SL Trades (CLOSED_SL)
- Manual Closed Trades
- Failed Trades
- Winning/Losing Trades
- Total PnL
- Total Unrealized PnL
- Average ROI %

### 3. Real-Time PnL WebSocket Implementation

**Features:**
- ✅ Connects to Bybit public WebSocket (wss://stream.bybit.com/v5/public/linear)
- ✅ Automatically subscribes to ticker streams for all active trade symbols
- ✅ Updates PnL and ROI in real-time as prices change
- ✅ Supports both Long and Short positions
- ✅ Calculates PnL based on: `(price_diff / entry_price) * position_value * leverage`
- ✅ Calculates ROI %: `(price_diff / entry_price) * leverage * 100`
- ✅ Auto-reconnects if connection drops (5-second retry)
- ✅ Cleans up connections on page unload

**How It Works:**

1. **On Page Load:**
   - Scans all trades in the table
   - Collects symbols from active trades
   - Establishes WebSocket connection to Bybit
   - Subscribes to ticker updates for each unique symbol

2. **Real-Time Updates:**
   - Receives price updates from Bybit WebSocket
   - Calculates PnL for Long: `pnl = (current_price - entry_price) / entry_price * position_value * leverage`
   - Calculates PnL for Short: `pnl = (entry_price - current_price) / entry_price * position_value * leverage`
   - Updates both PnL (in USDT) and ROI (%) cells dynamically
   - Color coding: Green for profit, Red for loss

3. **Connection Management:**
   - Automatic reconnection on disconnect
   - Proper cleanup on page unload
   - Console logging for debugging

## Testing Results

✅ **Trade Fetching:** Successfully retrieves 1 trade for user ID 1
✅ **Data Display:** All trade fields correctly displayed:
- Symbol: BTCUSDT
- Direction: Long (Buy)
- Entry: $43,000.00
- Quantity: 0.01000000
- Leverage: 50x
- TP1: $44,720.00
- TP2: $47,300.00
- SL: $40,850.00
- Status: OPEN

✅ **Statistics:** Correctly calculated
- Total Trades: 1
- Open Trades: 1
- Total PnL: $0.00
- Avg ROI: 0.00%

## How to Use

1. **View Trades:** Navigate to `/portfolio` page
2. **Filter:** Use the dropdown to filter by specific exchange
3. **Real-Time Updates:** PnL and ROI columns update automatically when WebSocket is connected
4. **Monitor Trades:** Watch your positions update in real-time with live Bybit prices

## Technical Details

**WebSocket Endpoint:** `wss://stream.bybit.com/v5/public/linear`

**Subscription Format:**
```json
{
  "op": "subscribe",
  "args": ["tickers.BTCUSDT"]
}
```

**Data Structure:** Each trade cell has data attributes for real-time calculation:
- `data-trade-id`: Unique trade identifier
- `data-symbol`: Trading symbol (e.g., BTCUSDT)
- `data-entry-price`: Entry price of the trade
- `data-quantity`: Position size
- `data-leverage`: Leverage used
- `data-direction`: Long or Short

## Browser Console Messages

When working correctly, you should see:
- ✅ Bybit WebSocket connected
- 📊 Subscribed to BTCUSDT (or your symbols)
- Price updates flowing in

If connection fails:
- ❌ Bybit WebSocket error: [error details]
- 🔌 Bybit WebSocket disconnected
- 🔄 Attempting to reconnect...

## Notes

- Real-time PnL only works for **OPEN**, **PENDING**, and **PARTIAL_TP** trades
- Closed trades show the final **realized PnL**
- WebSocket uses Bybit's public API (no authentication required)
- Position value calculation: `quantity * entry_price`
- Leverage multiplies both gains and losses

## Future Enhancements

Potential improvements:
- Add support for multiple exchanges (currently Bybit-focused)
- Implement backend worker to update `unrealized_pnl` in database
- Add price alerts when trades reach certain PnL thresholds
- Show current market price in a separate column
- Add percentage to TP/SL targets reached
