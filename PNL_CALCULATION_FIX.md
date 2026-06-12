# PnL Calculation Fix

## Issue
The PnL calculations were incorrect because the formula didn't account for how leverage affects the quantity stored in the database.

## Root Cause
In Bybit's leveraged futures trading:
- The **quantity** field in the database stores the **leveraged position size** (total contracts with leverage applied)
- To get the **actual contract size** for PnL calculations, you must divide by leverage: `actualQuantity = quantity / leverage`

## Example
Trade from database:
- Symbol: SPXUSDT
- Entry Price: 0.33980 USDT
- Quantity: 3364
- Leverage: 100x
- Direction: SHORT

### Wrong Calculation (Before)
