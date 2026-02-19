# Medicine Inventory System - Project Structure

## Overview
This project implements **Option B Architecture** with:
- **Backend**: Laravel 11 (API + Web Controllers)
- **Frontend A (Warehouse)**: React.js SPA (Mobile-first)
- **Frontend B (Manager)**: Laravel Blade Views (Desktop)
- **Database**: MySQL/PostgreSQL

---

## Folder Structure

```
medsinv/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── API/
│   │   │   │   ├── AuthController.php          # API authentication
│   │   │   │   ├── InventoryController.php     # Daily inventory API
│   │   │   │   └── ItemController.php          # Items CRUD API
│   │   │   └── Web/
│   │   │       ├── DashboardController.php     # Manager dashboard
│   │   │       ├── ItemController.php          # Item masterlist management
│   │   │       ├── ReportController.php        # Reports & analytics
│   │   │       └── AuthController.php          # Web authentication
│   │   ├── Middleware/
│   │   │   ├── CheckRole.php                   # Role-based access control
│   │   │   └── Authenticate.php                # Laravel Sanctum auth
│   │   └── Requests/
│   │       ├── StoreDailyInventoryRequest.php
│   │       ├── StoreItemRequest.php
│   │       └── UpdateItemRequest.php
│   ├── Models/
│   │   ├── User.php
│   │   ├── Role.php
│   │   ├── Permission.php
│   │   ├── Item.php
│   │   └── DailyInventory.php
│   └── Services/
│       ├── InventoryService.php                # Business logic for inventory
│       └── AnalyticsService.php                # KPIs, computations, reports
├── database/
│   └── migrations/
│       ├── 2024_01_01_000000_create_roles_table.php
│       ├── 2024_01_01_000001_create_permissions_table.php
│       ├── 2024_01_01_000002_create_users_table.php
│       ├── 2024_01_01_000003_create_items_table.php
│       └── 2024_01_01_000004_create_daily_inventories_table.php
├── routes/
│   ├── api.php                                 # REST API endpoints
│   └── web.php                                 # Blade view routes
├── resources/
│   └── views/
│       ├── layouts/
│       │   └── app.blade.php                   # Master layout
│       ├── auth/
│       │   └── login.blade.php                 # Manager login
│       ├── dashboard/
│       │   └── index.blade.php                 # Dashboard summary
│       ├── items/
│       │   ├── index.blade.php                 # Item masterlist
│       │   ├── create.blade.php
│       │   └── edit.blade.php
│       └── reports/
│           ├── history.blade.php               # Inventory history
│           └── detailed.blade.php              # Detailed reports
├── warehouse-spa/                              # React SPA (Warehouse UI)
│   ├── public/
│   ├── src/
│   │   ├── api/
│   │   │   └── inventoryApi.js
│   │   ├── components/
│   │   │   ├── LoginForm.jsx
│   │   │   ├── InventoryForm.jsx
│   │   │   └── TodayInventoryList.jsx
│   │   ├── hooks/
│   │   │   └── useAuth.js
│   │   ├── pages/
│   │   │   ├── LoginPage.jsx
│   │   │   ├── TodayInventoryPage.jsx
│   │   │   └── RecordInventoryPage.jsx
│   │   ├── utils/
│   │   │   └── axiosConfig.js
│   │   ├── App.jsx
│   │   └── main.jsx
│   ├── package.json
│   └── vite.config.js
├── .env.example
├── composer.json
├── API_CONTRACT.md                             # OpenAPI documentation
└── README.md
```

---

## Database Schema

### Tables
1. **users** - User accounts (warehouse staff, managers)
2. **roles** - Role definitions (warehouse_staff, manager, admin)
3. **permissions** - Granular permissions
4. **role_permission** - Many-to-many pivot
5. **user_role** - Many-to-many pivot
6. **items** - Medicine masterlist
7. **daily_inventories** - Daily inventory records

---

## API Endpoints

### Authentication
- `POST /api/login` - Warehouse staff login
- `POST /api/logout` - Logout

### Inventory (Warehouse)
- `GET /api/inventory/today` - Get today's submitted inventory
- `POST /api/inventory/daily` - Submit daily inventory
- `GET /api/items` - List all items for inventory form

### Web Routes (Manager)
- `GET /manager/login` - Login page
- `POST /manager/login` - Authenticate
- `GET /manager/dashboard` - Dashboard summary
- `GET /manager/items` - Item masterlist
- `POST /manager/items` - Create item
- `PUT /manager/items/{id}` - Update item
- `DELETE /manager/items/{id}` - Delete item
- `GET /manager/reports/history` - Inventory history
- `GET /manager/reports/detailed` - Detailed reports

---

## Technology Stack

### Backend
- Laravel 11
- Laravel Sanctum (API authentication)
- MySQL/PostgreSQL
- PHP 8.2+

### Frontend (Warehouse)
- React 18
- Vite
- Axios
- React Router
- TailwindCSS

### Frontend (Manager)
- Laravel Blade
- Bootstrap 5
- Alpine.js (optional)

---

## Security Features
1. Laravel Sanctum token authentication for API
2. Role-based access control middleware
3. CSRF protection for web routes
4. Request validation classes
5. Environment-based configuration
