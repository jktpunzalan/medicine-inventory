# Daily Monitoring - Simplified Data Entry Guide

## 🎯 Quick Overview

**You only need to count and enter the physical stock each day!**

The system automatically calculates:
- Opening stock (from yesterday's count)
- Issued quantity (consumption)
- Received quantity (deliveries)
- Closing stock

---

## 📊 How It Works

### Traditional Method (OLD - Complex):
```
❌ You had to manually enter:
   - Opening stock
   - Received quantity (from delivery receipts)
   - Issued quantity (from dispensing records)
   - Physical count
   
   ⏰ Time-consuming and error-prone!
```

### Simplified Method (NEW - Easy):
```
✅ You only enter:
   - Physical count (actual stock today)
   
   ⚡ System calculates everything else!
```

---

## 📝 Data Entry Format

### Simple CSV/Excel Format:
```
Medicine Name | Dec 1 | Dec 2 | Dec 3 | Dec 4 | Dec 5
------------- | ----- | ----- | ----- | ----- | -----
Paracetamol   |  500  |  480  |  520  |  495  |  490
Amoxicillin   |  300  |  285  |  280  |  260  |  275
Cetirizine    |  450  |  440  |  438  |  430  |  445
```

**That's it!** Just enter the physical count for each medicine on each day.

---

## 🧮 How System Calculates

### Example: Paracetamol

| Date   | Physical Count | Opening Stock | Calculation | Issued | Received | Closing |
|--------|----------------|---------------|-------------|--------|----------|---------|
| Dec 1  | 500            | 500*          | Initial     | 0      | 0        | 500     |
| Dec 2  | 480            | 500           | 500-480=20  | **20** | 0        | 480     |
| Dec 3  | 520            | 480           | 520-480=40  | 0      | **40**   | 520     |
| Dec 4  | 495            | 520           | 520-495=25  | **25** | 0        | 495     |
| Dec 5  | 490            | 495           | 495-490=5   | **5**  | 0        | 490     |

*First day's opening stock = physical count

### Logic:
```
IF Physical Count < Previous Day:
    Issued Quantity = Previous - Today
    Received Quantity = 0
    (Stock decreased = Consumption)

IF Physical Count > Previous Day:
    Issued Quantity = 0
    Received Quantity = Today - Previous
    (Stock increased = Delivery)

IF Physical Count = Previous Day:
    Issued Quantity = 0
    Received Quantity = 0
    (No change)
```

---

## 🎬 Step-by-Step Workflow

### Step 1: Daily Physical Count
```
Morning routine:
1. Count actual stock for each medicine
2. Record the number in your spreadsheet
3. That's it for data entry!
```

### Step 2: Prepare Monthly Upload
```
End of week/month:
1. Open your daily monitoring spreadsheet
2. Verify all counts are entered
3. Save as CSV file
4. Upload to system
```

### Step 3: System Processing
```
System automatically:
✅ Matches medicine names to Item Masterlist
✅ Calculates opening stock from previous day
✅ Determines if stock increased (delivery) or decreased (consumption)
✅ Records issued/received quantities
✅ Updates consumption statistics
✅ Generates stock alerts
```

---

## 📋 Template Example

### Download Template:
See `daily_monitoring_template.csv` for a ready-to-use template.

### Structure:
```csv
Medicine Name,2024-12-01,2024-12-02,2024-12-03,2024-12-04,2024-12-05
Paracetamol 500mg Tablet,500,480,475,490,470
Amoxicillin 500mg Capsule,300,285,280,275,290
Cetirizine 10mg Tablet,450,440,438,435,430
```

### Tips:
- **Column 1**: Medicine name (must match Item Masterlist)
- **Columns 2+**: Dates in format YYYY-MM-DD
- **Values**: Physical count (integers only)
- **Missing days**: Leave blank or put 0

---

## ✅ Benefits of Simplified Method

### 1. **Less Data Entry**
- Before: 5 fields per item per day
- Now: 1 field per item per day
- **80% reduction in data entry!**

### 2. **Fewer Errors**
- No manual calculation mistakes
- No need to match deliveries to days
- No need to track dispensing records separately

### 3. **Faster Processing**
- Count → Enter → Done
- No cross-checking multiple documents
- Quick monthly uploads

### 4. **Automatic Insights**
- System tracks consumption patterns
- Identifies delivery patterns
- Calculates reorder levels automatically

---

## 🔍 Real-World Example

### Scenario: December 2024 Monitoring

#### Your Daily Task:
```
Dec 1: Count Paracetamol → 500 tablets → Enter 500
Dec 2: Count Paracetamol → 480 tablets → Enter 480
Dec 3: Count Paracetamol → 520 tablets → Enter 520
Dec 4: Count Paracetamol → 495 tablets → Enter 495
```

#### System Records:
```
Dec 1:
  Opening: 500, Issued: 0, Received: 0, Closing: 500
  
Dec 2:
  Opening: 500, Issued: 20, Received: 0, Closing: 480
  (Stock decreased by 20 = 20 tablets consumed)
  
Dec 3:
  Opening: 480, Issued: 0, Received: 40, Closing: 520
  (Stock increased by 40 = 40 tablets delivered)
  
Dec 4:
  Opening: 520, Issued: 25, Received: 0, Closing: 495
  (Stock decreased by 25 = 25 tablets consumed)
```

#### System Analysis:
```
Weekly Summary:
- Total Consumed: 20 + 25 = 45 tablets
- Total Delivered: 40 tablets
- Average Daily Consumption: 15 tablets/day
- Reorder Level: 450 tablets (30 days × 15/day)
- Alert: ✅ Stock OK (495 > 450)
```

---

## ❓ FAQ

### Q: What if I receive a delivery mid-day?
**A:** Just count the stock at end of day. The system will see the increase and record it as received quantity.

### Q: What if I forgot to count one day?
**A:** Skip that date in your CSV. The system will use the last known count as the opening for the next day.

### Q: What about expired medicines removed from stock?
**A:** These will appear as "issued" (stock decrease). Add a note in remarks if needed for tracking.

### Q: Can I still manually enter received/issued if I want?
**A:** Yes! The system supports both formats. But the simplified method is recommended.

### Q: What if the medicine name doesn't match exactly?
**A:** System uses fuzzy matching. "Paracetamol 500mg" will match "Paracetamol 500mg Tablet". Check the mapping report after upload.

---

## 📈 Impact on Reporting

### Consumption Statistics:
- ✅ Accurate daily consumption tracking
- ✅ Trend analysis over time
- ✅ Seasonal pattern identification
- ✅ Automated reorder level calculations

### Stock Alerts:
- ✅ Low stock warnings
- ✅ Overstock identification
- ✅ Unusual consumption pattern alerts
- ✅ Delivery scheduling suggestions

### Dashboard Insights:
- ✅ Real-time stock levels
- ✅ Consumption trends charts
- ✅ Top consumed items
- ✅ Procurement recommendations

---

## 🎯 Summary

### Remember:
```
Old Way: Count → Calculate → Track deliveries → Track dispensing → Enter 5 fields
New Way: Count → Enter 1 field → DONE!

System handles the rest! 🚀
```

### Key Points:
1. **Only enter physical count** each day
2. **System calculates** all other fields
3. **Upload monthly** (or weekly)
4. **Review insights** on dashboard

---

**Questions? Check DATA_SYNC_REQUIREMENTS.md for complete technical details.**

---

*Last Updated: December 11, 2025*
