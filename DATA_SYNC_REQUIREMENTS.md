# Data Synchronization Requirements for Better Upload Syncing

## Overview
To ensure seamless data synchronization between your uploads and the Item Masterlist, follow these requirements:

---

## 1. Daily Monitoring Uploads

### Simplified Format (RECOMMENDED):
**You only need to enter the physical count for each day!**

The system automatically calculates everything else:

#### What You Enter:
- **Medicine Name** (will be matched to Item Masterlist)
- **Physical Count per Date** (actual inventory for each day)

#### What System Calculates Automatically:
- **Opening Stock** = Previous day's Physical Count
- **Issued Quantity** = Yesterday's count - Today's count (if positive)
- **Received Quantity** = Today's count - Yesterday's count (if positive)
- **Closing Stock** = Physical Count
- **Variance** = Calculated automatically

### CSV Format (Dates as Columns):
```csv
Medicine Name,2024-12-01,2024-12-02,2024-12-03,2024-12-04
Paracetamol 500mg Tablet,500,480,520,495
Amoxicillin 500mg Capsule,300,285,280,260
Cetirizine 10mg Tablet,450,440,438,430
```

**Explanation:**
- Day 1 (Dec 1): Opening = 500, Physical Count = 500
- Day 2 (Dec 2): Opening = 500, Physical Count = 480, **Issued = 20** (decreased)
- Day 3 (Dec 3): Opening = 480, Physical Count = 520, **Received = 40** (increased)
- Day 4 (Dec 4): Opening = 520, Physical Count = 495, **Issued = 25** (decreased)

### Critical Requirement for Syncing:
```
✅ Medicine Name MUST match Item Masterlist (fuzzy matching applied)
✅ Dates must be in chronological order (left to right)
✅ Values must be numeric (stock count)
❌ If Medicine not found → Record will be SKIPPED (reported in mapping)
```

### Recommended Workflow:
1. **Upload Reference Table FIRST** → Populates Item Masterlist
2. **Prepare Daily Monitoring** → Simple spreadsheet with dates and physical counts
3. **Upload Daily Monitoring** → System automatically:
   - Matches medicine names to Item Masterlist
   - Calculates opening stock from previous day
   - Calculates issued/received from differences
   - Updates consumption statistics
   - Triggers stock alerts if below reorder level

### Alternative Format (Traditional):
If you prefer to manually enter all fields:
```csv
ATC Code,Inventory Date,Opening Stock,Received Quantity,Issued Quantity,Physical Count,Remarks
N02BE01,2024-12-11,500,0,80,420,
J01CA04,2024-12-11,300,50,45,305,
```
(This format is supported but NOT recommended - use the simplified format above)

---

## 2. Procurement Plans Uploads

### Required Columns:
- **ATC Code** (PRIMARY KEY) - Must match exactly with Item Masterlist
- **Item Name** - For verification/display
- **Planned Quantity** - Units to procure
- **Estimated Cost** - Budget allocation
- **Priority Level** - High/Medium/Low
- **Expected Delivery Date** - When items will arrive
- **Supplier** (Optional) - Vendor name
- **Remarks** (Optional) - Additional notes

### Critical Requirement for Syncing:
```
✅ ATC Code MUST exist in Item Masterlist
✅ Procurement plan links to reorder levels
✅ System alerts if planned quantity < reorder level
```

### How System Uses This Data:
1. **Links to Stock Status** → Shows pending orders for low-stock items
2. **Budget Planning** → Tracks procurement costs per item
3. **Lead Time Tracking** → Monitors expected vs. actual delivery
4. **Automated Alerts** → Notifies if delivery overdue
5. **Consumption vs. Procurement Analysis** → Ensures adequate supply

### Example CSV Format:
```csv
ATC Code,Item Name,Planned Quantity,Estimated Cost,Priority Level,Expected Delivery Date,Supplier,Remarks
N02BE01,Paracetamol 500mg Tablet,1000,5000.00,High,2024-12-25,Supplier A,Reorder stock
J01CA04,Amoxicillin 500mg Capsule,500,3500.00,Medium,2024-12-30,Supplier B,Regular stock
```

---

## 3. KEY SYNCING PRINCIPLES

### The ATC Code is the Master Key:
```
Reference Table (Uploads)
    ↓ Imports → Item Masterlist (atc_code as Primary Key)
    ↓
Daily Monitoring ← Links via ATC Code
    ↓
Procurement Plans ← Links via ATC Code
    ↓
Dashboard & Reports ← All data connected via ATC Code
```

### Data Flow:
1. **Reference Table** → Creates items with ATC codes
2. **Daily Monitoring** → Records consumption linked by ATC code
3. **Procurement Plans** → Plans orders linked by ATC code
4. **System Calculates**:
   - Current stock levels
   - Consumption trends
   - Reorder triggers
   - Procurement needs

---

## 4. VALIDATION RULES

### All Uploads Must:
✅ Have valid ATC Codes that exist in Item Masterlist  
✅ Use consistent date formats  
✅ Contain numeric values for quantities (no text)  
✅ Have unique combinations (no duplicate ATC Code + Date in Daily Monitoring)

### System Will Reject:
❌ Unknown ATC Codes  
❌ Invalid date formats  
❌ Non-numeric quantities  
❌ Duplicate records (same item + same date)  
❌ Future dates for Daily Monitoring

---

## 5. BEST PRACTICES FOR DATA MANAGEMENT

### Order of Operations:
1. **FIRST**: Upload Reference Table (PNF + ATC) → Establishes all items
2. **SECOND**: Upload Historical Daily Monitoring (if available) → Builds consumption history
3. **THIRD**: Upload Procurement Plans → Plans future orders
4. **ONGOING**: Regular Daily Monitoring uploads → Maintains current data

### Data Consistency:
- ✅ Always use the SAME ATC Code across all files
- ✅ Keep Item Names consistent (helps with verification)
- ✅ Use standard date format (YYYY-MM-DD recommended)
- ✅ Enter data daily for accurate tracking

### Quality Checks:
```bash
Before uploading, verify:
1. ATC Codes match Reference Table exactly
2. No empty required fields
3. Dates are valid and not in future
4. Quantities are reasonable (no typos like 10000 instead of 100)
5. CSV file is properly formatted (no extra columns/rows)
```

---

## 6. AUTOMATED CALCULATIONS

### What System Does Automatically:

#### After Daily Monitoring Upload:
- ✅ Calculates variance (Physical - Closing)
- ✅ Updates consumption statistics
- ✅ Checks stock against reorder levels
- ✅ Generates stock alerts
- ✅ Updates dashboard charts

#### After Procurement Plan Upload:
- ✅ Links planned orders to stock status
- ✅ Calculates total procurement budget
- ✅ Monitors delivery timelines
- ✅ Alerts on overdue deliveries

#### Continuous Calculations:
- ✅ Average daily consumption (last 90 days)
- ✅ Reorder level = (Avg Daily × 30 days) + 50% safety stock
- ✅ Critical level = Avg Daily × 7 days
- ✅ Stock status (Optimal/Low/Critical/Out)

---

## 7. TROUBLESHOOTING SYNC ISSUES

### "ATC Code not found" Error:
**Cause**: Item doesn't exist in masterlist  
**Solution**: Import Reference Table first, or manually add item to masterlist

### "Duplicate record" Error:
**Cause**: Same ATC Code + Date already exists  
**Solution**: Check if data was already uploaded, or delete duplicate

### Data Not Showing in Dashboard:
**Cause**: ATC Code mismatch between files  
**Solution**: Verify exact ATC Code in both Reference Table and Daily Monitoring

### Consumption Statistics Show "N/A":
**Cause**: No Daily Monitoring data uploaded  
**Solution**: Upload Daily Monitoring data with consumption records

---

## 8. EXAMPLE WORKFLOW

### Scenario: Setting up new inventory system

**Step 1**: Prepare Reference Table
```csv
Molecule,Route,Technical Specification,Level 1,Level 2,Level 3,Level 4,ATC Code
Paracetamol,Oral,500mg Tablet,Medicines,Analgesics,,,N02BE01
```

**Step 2**: Upload to Data Upload → Reference Tables → Import

**Step 3**: Prepare Daily Monitoring (3 months historical)
```csv
ATC Code,Inventory Date,Opening Stock,Received Quantity,Issued Quantity,Closing Stock,Physical Count
N02BE01,2024-09-01,500,0,45,455,455
N02BE01,2024-09-02,455,0,38,417,417
...continue for 90 days
```

**Step 4**: Upload to Data Upload → Daily Monitoring → Import

**Step 5**: System automatically:
- Calculates avg daily consumption (e.g., 40 units/day)
- Sets reorder level = (40 × 30) + 600 = 1,800 units
- Sets critical level = 40 × 7 = 280 units
- Updates dashboard with trends

**Step 6**: Prepare Procurement Plan
```csv
ATC Code,Item Name,Planned Quantity,Estimated Cost,Priority Level,Expected Delivery Date
N02BE01,Paracetamol 500mg Tablet,2000,10000.00,High,2024-12-20
```

**Step 7**: Upload to Data Upload → Procurement Plans → Import

**Result**: Complete system with:
- ✅ Item Masterlist populated
- ✅ 90 days consumption history
- ✅ Automated reorder levels
- ✅ Procurement plan ready
- ✅ Dashboard showing trends and alerts

---

## 9. SUMMARY - CRITICAL SUCCESS FACTORS

### For Perfect Data Syncing:

1. **Use ATC Code as the Master Key** everywhere
2. **Upload Reference Table FIRST** before any other data
3. **Maintain consistent formatting** across all files
4. **Validate data before uploading** (check for errors)
5. **Upload regularly** (daily for monitoring, monthly for plans)
6. **Verify sync** by checking dashboard after each upload

### The Golden Rule:
```
REFERENCE TABLE → ITEM MASTERLIST → EVERYTHING ELSE
           ↓
       (ATC Code)
           ↓
   ALL OTHER DATA LINKS HERE
```

---

## 10. ADDITIONAL ENHANCEMENT SUGGESTIONS

### To Improve Data Quality:

1. **Standardize ATC Codes**: Use official WHO ATC Classification
2. **Implement barcode scanning**: Reduce manual entry errors
3. **Set up automated uploads**: Direct integration from hospital system
4. **Regular data audits**: Monthly reconciliation of physical vs. system
5. **Training**: Ensure staff understands importance of accurate ATC codes

### Future Features (Recommendations):
- Auto-sync with hospital pharmacy system
- Batch upload validation tool
- Data quality scorecard
- Automated procurement suggestions based on consumption trends
- Integration with supplier systems for real-time delivery tracking

---

**LAST UPDATED**: December 11, 2025  
**VERSION**: 1.0  
**CONTACT**: System Administrator for questions about data requirements
