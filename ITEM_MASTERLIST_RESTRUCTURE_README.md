# Item Masterlist Restructure - ATC Code as Primary Key

## Overview
The Item Masterlist has been restructured to use **ATC Code** as the primary key instead of auto-incrementing IDs. This ensures the uploaded Reference Table is the single source of truth for medicine data.

## Changes Made

### 1. Database Structure
- **New Migration**: `2024_12_11_000001_restructure_items_table_with_atc_code.php`
  - `atc_code` is now the PRIMARY KEY (string, max 20 chars)
  - `item_code` remains for backward compatibility (unique)
  - Added fields from reference table:
    - `molecule` - Generic medicine name
    - `route` - Route of administration
    - `technical_specification` - Full specification
    - `level_1`, `level_2`, `level_3`, `level_4` - Hierarchical classification
  - `daily_inventories` table now uses `atc_code` as foreign key instead of `item_id`

### 2. Model Updates
- **Item.php**: Updated to use `atc_code` as primary key
- **DailyInventory.php**: Updated relationships to use `atc_code`
- Both models now properly reference `atc_code` in relationships

### 3. Controller Updates
- **UploadController.php**: 
  - Import function now uses ATC code as primary key
  - Updates existing items if ATC code already exists
  - Creates new items if ATC code is new
  - Properly maps all reference table fields
  
- **DashboardController.php**: All queries updated to use `atc_code` instead of `item_id`

### 4. Validation Updates
- **StoreItemRequest.php**: Added validation for new fields including `atc_code`
- **UpdateItemRequest.php**: Updated to validate with `atc_code` as primary key

## Reference Table Format
The CSV template expects these columns in order:
1. **Molecule** - Generic name (e.g., "Paracetamol")
2. **Route** - Administration route (e.g., "Oral")
3. **Technical Specification** - Full spec (e.g., "500 mg Tablet")
4. **Level 1** - Main category (e.g., "NERVOUS SYSTEM")
5. **Level 2** - Subcategory (e.g., "ANALGESICS")
6. **Level 3** - Sub-subcategory (e.g., "ANTIPYRETICS")
7. **Level 4** - Specific class (e.g., "Aniline derivatives")
8. **ATC Code** - WHO ATC classification code (e.g., "N02BE01")

## How to Apply Changes

### IMPORTANT: Backup First!
```bash
# Backup your database before proceeding
mysqldump -u root medsinv > medsinv_backup_$(date +%Y%m%d).sql
```

### Step 1: Fresh Installation (Recommended)
If you don't have critical existing data:
```bash
php artisan migrate:fresh
```

### Step 2: Run the New Migration
```bash
php artisan migrate
```

⚠️ **WARNING**: This migration will DROP and RECREATE the `items` table. Any existing item data will be lost unless you have a backup and migration strategy.

### Step 3: Import Reference Table
1. Go to **Uploads** page in the manager interface
2. Upload your reference table CSV
3. Click **"Import to Item Masterlist"** button
4. All medicines from the reference table will be imported with ATC codes as primary keys

## How It Works Now

### Adding/Updating Medicines
- Upload reference table CSV
- System automatically:
  - Creates new items for new ATC codes
  - Updates existing items for known ATC codes
  - Preserves `reorder_level` and `critical_level` on updates
  - Generates display name from molecule + route + specification

### Item Masterlist
- ATC Code is the unique identifier
- Each medicine is tied to its WHO ATC classification
- Reference table is the master source - updates cascade to masterlist

### Dashboard & Reports
- All queries now use ATC code for lookups
- Medicine selection uses ATC code internally
- Relationships preserved through new foreign key structure

## Migration from Existing Data

If you have existing data in `daily_inventories` that references old `item_id` values:

### Option 1: Manual Data Migration Script
Create a custom migration to map old `item_id` to new `atc_code`:
```php
// You would need to create a mapping between old IDs and ATC codes
// This requires knowing which item_id corresponds to which ATC code
```

### Option 2: Fresh Start (Recommended if no critical historical data)
1. Export any critical reports you need from existing system
2. Run `php artisan migrate:fresh`
3. Re-import reference table
4. Begin fresh inventory tracking with new structure

## Benefits of This Structure

1. **Single Source of Truth**: Reference table defines all medicines
2. **WHO Standard Compliance**: Uses internationally recognized ATC codes
3. **Automatic Updates**: Re-uploading reference table updates masterlist
4. **Hierarchical Classification**: Maintains full WHO classification levels
5. **Data Integrity**: ATC codes are unique and standardized globally

## Next Steps

1. Backup your current database
2. Decide on migration strategy (fresh vs. data migration)
3. Run migrations
4. Upload your reference table CSV
5. Verify all items imported correctly
6. Test dashboard and reports functionality

## Troubleshooting

### "Column 'item_id' not found" Error
- Make sure you've run the latest migration
- Check that `daily_inventories` table uses `atc_code` column

### Import Fails
- Verify CSV has exactly 8 columns in the correct order
- Ensure ATC codes are not empty
- Check for duplicate ATC codes in your CSV

### Relationship Errors
- Clear application cache: `php artisan cache:clear`
- Clear config cache: `php artisan config:clear`
- Regenerate autoload: `composer dump-autoload`

## Support
If you encounter issues during migration, check:
1. Migration file logs
2. Laravel log file at `storage/logs/laravel.log`
3. Database structure to verify columns exist
