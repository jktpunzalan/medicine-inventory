# Medicine Inventory System

A comprehensive inventory management system for hospital/pharmacy warehouses with two distinct user interfaces and a unified Laravel backend.

## System Architecture (Option B)

- **Backend**: Laravel 11 (API + Web Controllers)
- **Frontend A (Warehouse)**: React.js SPA (Mobile-first) - REST API
- **Frontend B (Manager)**: Laravel Blade Views (Desktop) - Web Routes
- **Database**: MySQL/PostgreSQL
- **Authentication**: Laravel Sanctum (API) + Session (Web)

---

## Features

### Warehouse Staff (React SPA)
- 📱 Mobile-first responsive design
- 🔐 Secure login with token authentication
- 📊 View today's submitted inventory
- ✍️ Record daily inventory for all items
- 📈 Real-time stock calculations
- 🔄 Automatic closing stock computation

### Manager (Laravel Blade)
- 🖥️ Desktop-optimized interface
- 📊 Dashboard with KPIs and alerts
- 🏥 Item masterlist management (CRUD)
- 📜 Inventory history with filters
- 📈 Detailed monthly consumption reports
- ⚠️ Stock alerts (critical & low stock)
- 📉 Variance analysis

---

## Installation

### Prerequisites
- PHP 8.2+
- Composer
- Node.js 18+ & npm
- MySQL 8.0+ or PostgreSQL 13+
- Web server (Apache/Nginx)

### Backend Setup (Laravel)

1. **Clone and Install Dependencies**
```bash
cd c:\xampp\htdocs\medsinv
composer install
```

2. **Environment Configuration**
```bash
cp .env.example .env
```

Edit `.env` file:
```env
APP_NAME="Medicine Inventory System"
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=medsinv
DB_USERNAME=root
DB_PASSWORD=

SANCTUM_STATEFUL_DOMAINS=localhost:3000
```

3. **Generate Application Key**
```bash
php artisan key:generate
```

4. **Run Migrations**
```bash
php artisan migrate
```

5. **Seed Database (Optional)**
```bash
php artisan db:seed
```

6. **Start Laravel Server**
```bash
php artisan serve
```

Backend will be available at: `http://localhost:8000`

---

### Frontend Setup (React SPA)

1. **Navigate to React App**
```bash
cd warehouse-spa
```

2. **Install Dependencies**
```bash
npm install
```

3. **Environment Configuration**
```bash
cp .env.example .env
```

Edit `.env`:
```env
VITE_API_URL=http://localhost:8000/api
```

4. **Start Development Server**
```bash
npm run dev
```

React SPA will be available at: `http://localhost:3000`

5. **Build for Production**
```bash
npm run build
```

---

## Database Schema

### Core Tables

#### `users`
- User accounts (warehouse staff, managers)
- Fields: id, name, email, password, phone, is_active

#### `roles`
- Role definitions
- Roles: `warehouse_staff`, `manager`, `admin`

#### `permissions`
- Granular permissions
- Examples: `record_inventory`, `view_reports`, `manage_items`

#### `items`
- Medicine masterlist
- Fields: id, item_code, name, description, category, unit, reorder_level, critical_level

#### `daily_inventories`
- Daily inventory records
- Fields: id, item_id, user_id, inventory_date, opening_stock, received_quantity, issued_quantity, closing_stock, physical_count, variance, remarks, status

---

## API Endpoints

See [API_CONTRACT.md](./API_CONTRACT.md) for complete API documentation.

### Quick Reference

**Authentication**
- `POST /api/login` - Login
- `POST /api/logout` - Logout
- `GET /api/me` - Get user profile

**Inventory (Warehouse)**
- `GET /api/inventory/today` - Today's inventory
- `POST /api/inventory/daily` - Submit inventory
- `GET /api/inventory/stock-status` - Stock status

**Items**
- `GET /api/items` - List items
- `GET /api/items/{id}` - Item details

---

## Web Routes (Manager UI)

**Authentication**
- `GET /manager/login` - Login page
- `POST /manager/login` - Authenticate
- `POST /manager/logout` - Logout

**Dashboard**
- `GET /manager/dashboard` - Dashboard with KPIs

**Item Management**
- `GET /manager/items` - Item list
- `GET /manager/items/create` - Create form
- `POST /manager/items` - Store item
- `GET /manager/items/{id}/edit` - Edit form
- `PUT /manager/items/{id}` - Update item
- `DELETE /manager/items/{id}` - Delete item

**Reports**
- `GET /manager/reports/history` - Inventory history
- `GET /manager/reports/detailed` - Monthly reports
- `GET /manager/reports/trends/{item}` - Item trends

---

## User Roles & Permissions

### Warehouse Staff
- ✅ Login to React SPA
- ✅ View today's inventory
- ✅ Record daily inventory
- ✅ View item list (read-only)
- ❌ Cannot access manager portal

### Manager
- ✅ Login to Manager portal
- ✅ View dashboard and analytics
- ✅ Manage item masterlist (CRUD)
- ✅ View inventory history
- ✅ Generate reports
- ❌ Cannot access warehouse SPA

### Admin
- ✅ All warehouse staff permissions
- ✅ All manager permissions
- ✅ User management (future)

---

## Technology Stack

### Backend
- **Framework**: Laravel 11
- **Authentication**: Laravel Sanctum
- **Database**: MySQL/PostgreSQL
- **PHP Version**: 8.2+

### Frontend (Warehouse SPA)
- **Framework**: React 18
- **Routing**: React Router v6
- **HTTP Client**: Axios
- **Styling**: TailwindCSS 3
- **Build Tool**: Vite 5

### Frontend (Manager UI)
- **Template Engine**: Laravel Blade
- **CSS Framework**: Bootstrap 5
- **Icons**: Bootstrap Icons

---

## Development Workflow

### Running Both UIs Simultaneously

**Terminal 1 - Laravel Backend:**
```bash
cd c:\xampp\htdocs\medsinv
php artisan serve
```

**Terminal 2 - React SPA:**
```bash
cd c:\xampp\htdocs\medsinv\warehouse-spa
npm run dev
```

**Access Points:**
- Warehouse SPA: `http://localhost:3000`
- Manager Portal: `http://localhost:8000/manager/login`
- API: `http://localhost:8000/api`

---

## Sequence Flows

### Warehouse Daily Inventory Submission

1. Warehouse staff logs in via React SPA
2. Staff navigates to "Record Inventory"
3. System loads all active items via `GET /api/items`
4. Staff fills in inventory data for each item:
   - Opening stock
   - Received quantity
   - Issued quantity
   - Physical count
5. System auto-calculates closing stock and variance
6. Staff submits via `POST /api/inventory/daily`
7. Backend validates and stores in `daily_inventories` table
8. Success message displayed

### Manager Dashboard Viewing

1. Manager logs in via Blade login page
2. System redirects to dashboard
3. Backend `AnalyticsService` computes:
   - Total items, recorded items
   - Critical & low stock counts
   - Stock accuracy percentage
   - Total variance
4. Dashboard displays KPI cards and alerts
5. Manager can drill down to:
   - Item masterlist
   - Inventory history
   - Detailed reports

---

## Security Features

1. **API Authentication**
   - Laravel Sanctum token-based auth
   - Token stored in localStorage (client)
   - Automatic 401 handling and redirect

2. **Role-Based Access Control**
   - Middleware checks user roles
   - Separate routes for warehouse/manager
   - Permission validation on endpoints

3. **Request Validation**
   - FormRequest classes for input validation
   - Business rule enforcement
   - SQL injection prevention (Eloquent ORM)

4. **CSRF Protection**
   - Enabled for all web routes (Blade)
   - Token verification on POST/PUT/DELETE

5. **Password Hashing**
   - Bcrypt hashing for passwords
   - No plain text storage

---

## Deployment

### Production Checklist

**Backend:**
- [ ] Set `APP_ENV=production` in `.env`
- [ ] Set `APP_DEBUG=false`
- [ ] Generate production app key
- [ ] Configure production database
- [ ] Run migrations on production DB
- [ ] Set up proper file permissions
- [ ] Configure web server (Apache/Nginx)
- [ ] Enable HTTPS/SSL

**Frontend (React SPA):**
- [ ] Build production bundle: `npm run build`
- [ ] Serve `dist/` folder via web server
- [ ] Update `VITE_API_URL` to production API
- [ ] Enable HTTPS

**Manager UI:**
- Already bundled with Laravel, accessible via web routes

---

## Testing

### Manual Testing

**Warehouse SPA:**
1. Test login with warehouse credentials
2. Verify inventory list loads
3. Submit sample inventory data
4. Check validation errors
5. Verify today's inventory display

**Manager Portal:**
1. Test login with manager credentials
2. Verify dashboard loads with data
3. Test item CRUD operations
4. Filter inventory history
5. Generate monthly report

### Test Users (After Seeding)
```
Warehouse Staff:
Email: warehouse@example.com
Password: password

Manager:
Email: manager@example.com
Password: password
```

---

## Troubleshooting

### Common Issues

**1. CORS Errors (React SPA)**
- Ensure `SANCTUM_STATEFUL_DOMAINS` includes `localhost:3000`
- Verify API URL in `.env` file

**2. 401 Unauthorized**
- Check if token is stored in localStorage
- Verify token hasn't expired
- Re-login if needed

**3. Database Connection Failed**
- Verify MySQL/PostgreSQL is running
- Check `.env` database credentials
- Ensure database exists

**4. React SPA Not Loading**
- Run `npm install` to ensure dependencies
- Check for port conflicts (default: 3000)
- Clear browser cache

**5. Blade Views Not Found**
- Run `php artisan view:clear`
- Check file paths match route definitions

---

## Project Structure

See [PROJECT_STRUCTURE.md](./PROJECT_STRUCTURE.md) for detailed folder organization.

---

## Contributing

1. Follow PSR-12 coding standards for PHP
2. Use ESLint for JavaScript/React
3. Write descriptive commit messages
4. Test before committing

---

## License

Proprietary - Hospital/Pharmacy Use Only

---

## Support

For issues or questions:
- Email: support@example.com
- Documentation: See `/references` folder for architecture diagrams

---

## Acknowledgments

Built following:
- **Module Diagram**: Option B Architecture
- **Use Case Diagram**: Warehouse & Manager workflows
- **Deployment Diagram**: Mobile + Desktop deployment strategy
