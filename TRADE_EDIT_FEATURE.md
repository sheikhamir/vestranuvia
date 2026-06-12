# Trade Edit Feature - Implementation Summary

## Overview
Added the ability to manually edit specific fields on **closed trades only** via a popup modal interface. All changes are tracked in an audit log with full history.

## Editable Fields (Closed Trades Only)

1. **PnL (USDT)** - `realized_pnl` field
2. **ROI (%)** - `current_roi` field  
3. **Closed At** - `closed_at` timestamp

## Access Control

- **Trade Owner**: Can edit their own closed trades
- **Admin**: Can edit any closed trade
- **Open/Pending Trades**: Cannot be manually edited (restriction enforced)

## User Interface

### Edit Icons
Small pencil icons appear next to editable fields on closed trade detail pages:
- PnL hero card (top stats)
- ROI hero card (top stats)
- "Trade Closed" timestamp in timeline

### Edit Modal
Clicking an edit icon opens a clean modal popup:
- Single field editing (not bulk)
- Inline validation
- Success/error feedback messages
- Keyboard shortcuts: Enter to save, Escape to close

## Database Structure

### New Table: `trade_edits`
```sql
CREATE TABLE trade_edits (
    id INT PRIMARY KEY AUTO_INCREMENT,
    trade_id INT NOT NULL,
    field_name VARCHAR(50) NOT NULL,
    old_value VARCHAR(255),
    new_value VARCHAR(255),
    edited_by INT NOT NULL,
    edited_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_trade_id (trade_id),
    INDEX idx_edited_at (edited_at),
    FOREIGN KEY (trade_id) REFERENCES trades(id) ON DELETE CASCADE,
    FOREIGN KEY (edited_by) REFERENCES users(id) ON DELETE CASCADE
)
```

## Technical Implementation

### Files Created
1. `/migrations/add_trade_edits_table.php` - Database migration
2. `/app/Models/TradeEdit.php` - Audit log model with helper methods

### Files Modified
1. `/app/Controllers/PortfolioController.php` - Added `updateTradeField()` API method
2. `/router.php` - Added route and model loading
3. `/app/Views/portfolio/show.php` - Added UI (icons, modal, JavaScript)

### API Endpoint
**POST** `/api/portfolio/trade/update`

**Parameters:**
- `trade_id` (int) - Trade to update
- `field_name` (string) - One of: `realized_pnl`, `current_roi`, `closed_at`
- `new_value` (string) - New value to set

**Response:**
```json
{
    "success": true,
    "field": "realized_pnl",
    "value": 125.50,
    "formatted_value": "125.50"
}
```

**Validations:**
- User must be authenticated
- User must own the trade OR be admin
- Trade must be closed (status starts with "CLOSED" or is "FAILED")
- Field must be in allowed list
- Value must be valid for field type
- Value must differ from current value

### TradeEdit Model Methods

```php
// Get all edits for a trade
$history = $tradeEditModel->getEditHistory($tradeId);

// Get edits for specific field
$history = $tradeEditModel->getFieldHistory($tradeId, 'realized_pnl');

// Record an edit
$tradeEditModel->recordEdit([
    'trade_id' => 123,
    'field_name' => 'realized_pnl',
    'old_value' => '100.00',
    'new_value' => '125.50',
    'edited_by' => $userId
]);

// Check if field was manually edited
$wasEdited = $tradeEditModel->hasBeenEdited($tradeId, 'closed_at');

// Get original value before any edits
$original = $tradeEditModel->getOriginalValue($tradeId, 'current_roi');
```

## Testing Checklist

### ✅ Basic Functionality
- [x] Migration runs successfully
- [x] Edit icons appear on closed trades only
- [x] Edit icons hidden on open/pending/live trades
- [x] Modal opens when clicking edit icon
- [x] Values populate correctly in modal
- [x] Save updates database and UI
- [x] Audit log records change

### ✅ Access Control
- [ ] Trade owner can edit their own closed trades
- [ ] Non-owner cannot edit others' trades
- [ ] Admin can edit any trade
- [ ] API returns 403 for unauthorized access

### ✅ Validation
- [ ] Cannot edit open/pending trades
- [ ] Cannot submit empty values
- [ ] Date format validation works
- [ ] Numerical validation works
- [ ] Error messages display correctly

### ✅ UI/UX
- [ ] Edit icons have hover effect
- [ ] Modal closes on backdrop click
- [ ] Modal closes on Escape key
- [ ] Enter key saves changes
- [ ] Success message appears after save
- [ ] Page updates without reload
- [ ] Color classes update (green/red for PnL/ROI)

## Future Enhancements (Optional)

1. **Edit History Display**
   - Add collapsible section on trade detail page
   - Show all edits with original→new values
   - Display editor username and timestamp

2. **Bulk Field Editing**
   - Allow editing multiple fields at once
   - Single save operation for all changes

3. **Edit Notifications**
   - Notify user when admin edits their trade
   - Email/push notification option

4. **Rollback Feature**
   - Ability to revert to previous value
   - "Undo last edit" button

5. **Edit Permissions**
   - More granular role-based permissions
   - Time-limited editing window (e.g., 24h after close)

## Usage Examples

### As Trade Owner
1. Navigate to closed trade: `/portfolio/trade/{id}`
2. Click pencil icon next to PnL, ROI, or Closed At
3. Enter new value in modal
4. Click "Save Changes"
5. Value updates immediately on page

### As Admin
Same as above, but can edit any user's closed trades.

### Viewing Edit History (Code)
```php
$tradeEditModel = new TradeEdit();
$history = $tradeEditModel->getEditHistory($tradeId);

foreach ($history as $edit) {
    echo "{$edit['username']} changed {$edit['field_name']} ";
    echo "from {$edit['old_value']} to {$edit['new_value']} ";
    echo "on {$edit['edited_at']}\n";
}
```

## Maintenance Notes

- Audit logs never expire (kept permanently)
- Foreign keys cascade delete (trade deletion removes audit logs)
- No index cleanup required
- Consider archiving old edits if table grows large (>100k rows)

## Support & Troubleshooting

**Common Issues:**

1. **Edit icon not appearing**
   - Verify trade status starts with "CLOSED" or is "FAILED"
   - Check browser console for JavaScript errors

2. **Save fails with 403 error**
   - User doesn't own the trade and isn't admin
   - Session may have expired

3. **Date format errors**
   - Browser sends datetime-local as "YYYY-MM-DDTHH:MM"
   - PHP converts to MySQL "YYYY-MM-DD HH:MM:SS"

4. **Value doesn't update on page**
   - Check `updateFieldDisplay()` JavaScript function
   - Verify API returns `formatted_value`

---

## Implementation Date
March 6, 2026

## Implemented By
GitHub Copilot (Claude Sonnet 4.5)
