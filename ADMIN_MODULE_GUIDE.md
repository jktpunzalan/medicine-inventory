# Admin Module Guide

## Overview

The Admin module has been successfully created for the Medicine Inventory System. This module provides comprehensive administrative capabilities including terminology mapping, user management, audit logs, and data uploads.

## Features Implemented

### 1. **Terminology Mapping System**
Map medical terminologies across different standards to unify nomenclature across the hospital.

**Supported Standards:**
- Philippine National Formulary (PNF)
- ATC (Anatomical Therapeutic Chemical) Classification
- FDA Certificate of Product Registration (CPR)
- Hospital Internal Codes

**Capabilities:**
- Upload terminology standards (CSV/Excel)
- Import and browse terminology entries
- Create mappings between different standards
- Map types: Exact, Partial, Related, Custom
- Confidence levels: High, Medium, Low
- Link mappings to system item masterlist
- Track mapping status: Active, Pending Review, Deprecated

**Use Cases:**
- Map FDA registration codes to PNF standards
- Link hospital formulary codes to ATC classification
- Standardize terminology for different user roles (doctors, pharmacists, warehouse staff)
- Enable interoperability between procurement, inventory, and clinical systems

### 2. **User Management**
Complete CRUD operations for system users.

**Features:**
- Create, edit, and delete users
- Assign multiple roles per user
- Activate/deactivate user accounts
- Search and filter users by role, status, name
- Track user creation and modification dates

**User Roles:**
- Admin (full system access)
- Manager (dashboard, reports, item management)
- Warehouse Staff (mobile app for daily inventory)

### 3. **Audit Logs**
Comprehensive activity tracking and security monitoring.

**Tracked Activities:**
- User authentication (login/logout)
- User management operations
- Data uploads and imports
- Terminology standard uploads
- Terminology mapping operations
- Item masterlist modifications
- System configuration changes

**Log Information:**
- User identity, role, email
- Action type and description
- Timestamp
- IP address and user agent
- Before/after values for data changes
- Request URL and method
- Custom metadata

### 4. **Data Upload (Moved from Manager)**
Centralized data upload functionality.

**Upload Types:**
- **Reference Tables** - Medicine classifications with ATC codes
- **Procurement Plans** - Annual procurement and purchase orders
- **Daily Monitoring** - Simplified daily inventory tracking

**Features:**
- Upload CSV/Excel files
- View file preview
- Import to Item Masterlist
- Import to Daily Inventory
- Download templates
- Auto-calculation of consumption and deliveries

## Access Information

### Admin Portal URLs
- **Login:** `http://localhost:8000/admin/login`
- **Dashboard:** `http://localhost:8000/admin/dashboard`

### Manager Portal (Unchanged)
- **Login:** `http://localhost:8000/manager/login`

### Warehouse SPA (Unchanged)
- **Access:** `http://localhost:3000`

## Database Tables Created

### Terminology Tables
- `terminology_standards` - Stores terminology standard metadata
- `terminology_entries` - Individual terminology entries (codes, names, etc.)
- `terminology_mappings` - Mappings between different standards

### Audit Table
- `audit_logs` - System activity and security tracking

## Navigation Structure

### Admin Module Pages
```
Admin Panel
├── Dashboard (Overview stats and recent activities)
├── User Management
│   ├── List Users (search, filter)
│   ├── Create User
│   └── Edit User
├── Terminology Mapping
│   ├── Standards List
│   ├── Upload New Standard
│   ├── View Standard Details
│   ├── Import Entries
│   ├── Mappings List (search, filter)
│   └── Create Mapping
├── Data Upload (Moved from Manager)
│   ├── Reference Tables
│   ├── Procurement Plans
│   └── Daily Monitoring
└── Audit Logs
    ├── List Logs (search, filter)
    └── View Log Details
```

## Quick Start Guide

### 1. Create Admin User
If you don't have an admin user yet, create one:

```bash
php artisan tinker

# In tinker:
$user = App\Models\User::create([
    'name' => 'System Administrator',
    'email' => 'admin@hospital.com',
    'password' => Hash::make('admin123'),
    'is_active' => true
]);

$adminRole = App\Models\Role::where('name', 'admin')->first();
$user->roles()->attach($adminRole->id);
```

### 2. Login to Admin Panel
1. Navigate to `http://localhost:8000/admin/login`
2. Enter admin credentials
3. Access admin dashboard

### 3. Upload Terminology Standard

**Example: Philippine National Formulary**

1. Go to **Terminology Mapping** → **Upload New Standard**
2. Fill in:
   - Standard Name: "Philippine National Formulary"
   - Standard Code: "PNF"
   - Version: "2024"
   - Description: "DOH-approved medicine list with ATC codes"
3. Upload CSV file with columns:
   - Code (ATC code)
   - Name (Generic name)
   - Dosage Form
   - Strength
   - Route
4. Click "Upload Standard"
5. Click "Import Entries" to load all medicines

**Example: FDA Certificate of Product Registration**

1. Standard Name: "FDA Certificate of Product Registration"
2. Standard Code: "FDA_CPR"
3. Upload CSV with:
   - Code (Registration number)
   - Name (Brand name)
   - Manufacturer
   - Registration Date

### 4. Create Terminology Mapping

**Example: Map Hospital Code to PNF**

1. Go to **Terminology Mapping** → **Create Mapping**
2. Source:
   - Standard: Hospital Formulary
   - Code: HOSP-001
   - Name: Paracetamol 500mg Tab
3. Target:
   - Standard: Philippine National Formulary
   - Code: N02BE01
   - Name: Paracetamol
4. Mapping Type: Exact
5. Confidence Level: High
6. Link to System Item: N02BE01
7. Save mapping

### 5. View Audit Logs

1. Go to **Audit Logs**
2. Filter by:
   - User
   - Action (created, updated, deleted, login, logout)
   - Module
   - Date range
3. Click "View" to see detailed log information

## API Integration (Future)

The terminology mapping system is designed to support API access for:
- Mobile applications
- External systems
- Integration with HIS (Hospital Information System)
- Pharmacy management systems

## Benefits

### For Hospital Administration
- **Unified Terminology** - Consistent medicine names across all departments
- **Compliance** - Meet regulatory requirements (DOH, FDA)
- **Audit Trail** - Complete activity tracking for security and compliance
- **User Control** - Centralized user and role management

### For Healthcare Workers
- **Role-Appropriate Terms** - Different terminology views for doctors, pharmacists, warehouse staff
- **Reduced Errors** - Standardized naming reduces medication errors
- **Better Communication** - Common language across departments

### For IT/System Administrators
- **Flexibility** - Support multiple standards simultaneously
- **Traceability** - Complete audit logs
- **Scalability** - Easy to add new terminology standards
- **Interoperability** - Map between different systems

## File Structure

```
app/
├── Http/Controllers/Admin/
│   ├── AuthController.php
│   ├── DashboardController.php
│   ├── UserController.php
│   ├── TerminologyController.php
│   ├── AuditLogController.php
│   └── UploadController.php
├── Models/
│   ├── TerminologyStandard.php
│   ├── TerminologyEntry.php
│   ├── TerminologyMapping.php
│   └── AuditLog.php

database/migrations/
├── 2024_12_17_000001_create_terminology_standards_table.php
├── 2024_12_17_000002_create_terminology_entries_table.php
├── 2024_12_17_000003_create_terminology_mappings_table.php
└── 2024_12_17_000004_create_audit_logs_table.php

resources/views/admin/
├── layouts/app.blade.php
├── auth/login.blade.php
├── dashboard/index.blade.php
├── users/
│   ├── index.blade.php
│   ├── create.blade.php
│   └── edit.blade.php
├── terminology/
│   ├── index.blade.php
│   ├── create.blade.php
│   ├── show.blade.php
│   ├── mappings.blade.php
│   └── create-mapping.blade.php
├── audit-logs/
│   ├── index.blade.php
│   └── show.blade.php
└── uploads/
    ├── index.blade.php
    └── view.blade.php
```

## Security Features

1. **Role-Based Access Control** - Admin role required for all admin functions
2. **Audit Logging** - All admin actions automatically logged
3. **Session Management** - Secure authentication
4. **CSRF Protection** - All forms protected
5. **Input Validation** - All inputs validated
6. **SQL Injection Prevention** - Eloquent ORM used throughout

## Next Steps / Future Enhancements

1. **Automated Mapping Suggestions** - Use fuzzy matching to suggest mappings
2. **Bulk Mapping Import** - Import multiple mappings from CSV
3. **Terminology Version Control** - Track changes to terminology standards
4. **API Endpoints** - REST API for external system integration
5. **Advanced Search** - Full-text search across terminology entries
6. **Export Capabilities** - Export mappings and audit logs
7. **Email Notifications** - Alert admins of important activities
8. **Dashboard Analytics** - More detailed statistics and charts

## Support

For questions or issues:
- Review audit logs for detailed activity tracking
- Check terminology mappings for data inconsistencies
- Verify user roles and permissions
- Ensure terminology standards are properly imported

## Notes

- **Data Upload** feature has been moved from Manager to Admin for better control
- Manager users can still view and use Item Masterlist, but cannot upload data
- All admin actions are automatically logged in audit_logs table
- Terminology mappings support multiple standards simultaneously
- System supports both exact and fuzzy matching for flexibility
