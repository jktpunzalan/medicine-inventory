# Warehouse App - Access Guide

## 🏭 Overview

The Warehouse App is a **separate React SPA** optimized for warehouse staff to quickly record daily inventory using mobile devices or tablets.

---

## 🌐 Access Information

### **Application URL:**
```
http://localhost:3000
```

### **Authentication:**
This portal uses your **current browser session**.

- Sign in to the main system in this browser (Manager/Admin login on port 8000)
- Then open the Warehouse portal on port 3000

### **Backend API:**
The app connects to the Laravel backend API running on:
```
http://localhost:8000/api
```

---

## 🚀 Starting the Warehouse App

### **First Time Setup:**

1. **Navigate to warehouse app directory:**
```bash
cd c:\xampp\htdocs\medsinv\warehouse-spa
```

2. **Install dependencies (if not already installed):**
```bash
npm install
```

3. **Start the development server:**
```bash
npm run dev
```

4. **Access the app:**
```
Open browser: http://localhost:3000
```

---

## 🔐 Login Process

1. **Sign in to the main system** in this browser.
2. **Open:** `http://localhost:3000`
3. The Warehouse app will automatically identify the logged-in user.
4. **Landing page:** Record Inventory

---

## 📱 App Features

### **1. Today's Inventory Page** (`/inventory`)
- View today's inventory submissions
- Quick overview of recorded items
- Real-time updates
- Filter and search capabilities

### **2. Record Inventory Page** (`/record`)
- Quick barcode scanning (QR/Barcode)
- Manual item entry
- Physical count recording
- Automatic calculations:
  - Opening stock (from previous day)
  - Issued quantity (if stock decreased)
  - Received quantity (if stock increased)
  - Closing stock (equals physical count)

---

## 🎯 Simplified Workflow

### **Daily Routine:**

```
Morning (Opening):
1. Login to warehouse app
2. Go to "Record Inventory"
3. Scan/Select item
4. Enter physical count
5. Submit

Throughout Day (Deliveries):
1. Receive delivery
2. Scan item
3. Enter new physical count
4. System auto-calculates received quantity
5. Submit

Evening (Closing):
1. Do physical stocktake
2. Scan each item
3. Enter actual count
4. System auto-calculates consumption
5. Submit all
6. Review Today's Inventory
7. Logout
```

---

## 📊 How Auto-Calculation Works

### **Example:**

**Yesterday's Physical Count:** 500 tablets

**Today's Physical Count:** 480 tablets

**System Automatically Records:**
- Opening Stock: 500
- Issued Quantity: 20 (consumption)
- Received Quantity: 0
- Closing Stock: 480

**If you received a delivery:**

**Yesterday's Count:** 480 tablets

**Today's Count:** 520 tablets (after delivery)

**System Automatically Records:**
- Opening Stock: 480
- Issued Quantity: 0
- Received Quantity: 40 (delivery)
- Closing Stock: 520

---

## 📱 Mobile-Optimized Features

### **Barcode/QR Scanning:**
- Camera-based scanning
- Quick item lookup
- Instant validation

### **Touch-Friendly UI:**
- Large buttons
- Simple forms
- Minimal data entry
- Responsive design

### **Offline Support (Future):**
- Record data offline
- Auto-sync when connected
- Queue submissions

---

## 🔧 Technical Details

### **Technology Stack:**
- **Framework:** React 18
- **Routing:** React Router v6
- **HTTP Client:** Axios
- **Styling:** Tailwind CSS
- **Build Tool:** Vite
- **Barcode:** html5-qrcode

### **Development Server:**
- **Port:** 3000
- **Hot Module Replacement:** Enabled
- **API Proxy:** Automatic to port 8000

### **Production Build:**
```bash
npm run build
# Output: dist/ folder
```

---

## 🎨 App Structure

```
warehouse-spa/
├── src/
│   ├── pages/
│   │   ├── LoginPage.jsx          # Login form
│   │   ├── TodayInventoryPage.jsx # View today's records
│   │   └── RecordInventoryPage.jsx # Record new inventory
│   ├── components/
│   │   ├── Layout.jsx              # Main layout wrapper
│   │   ├── Navbar.jsx              # Navigation bar
│   │   ├── ItemSelector.jsx        # Item picker
│   │   ├── BarcodeScanner.jsx      # QR/Barcode scanner
│   │   └── InventoryForm.jsx       # Recording form
│   ├── hooks/
│   │   ├── useAuth.jsx             # Authentication logic
│   │   └── useInventory.jsx        # Inventory operations
│   ├── api/
│   │   └── client.js               # Axios configuration
│   └── utils/
│       └── calculations.js         # Auto-calculation logic
├── vite.config.js                  # Vite configuration
└── package.json                    # Dependencies
```

---

## 🔄 API Integration

### **Endpoints Used:**

```javascript
POST   /api/warehouse/login        // Authentication
GET    /api/warehouse/inventory    // Get today's records
POST   /api/warehouse/inventory    // Submit new record
GET    /api/warehouse/items        // Get item list
GET    /api/warehouse/items/:code  // Get item by barcode
```

### **Authentication:**
- Uses token-based auth
- Token stored in localStorage
- Automatically included in requests
- Auto-logout on token expiration

---

## 🎯 User Experience

### **Simplified for Speed:**
✅ Login once per shift  
✅ Barcode scanning for quick item lookup  
✅ Only enter physical count (1 field!)  
✅ Auto-save functionality  
✅ Visual confirmations  
✅ Error handling with clear messages  

### **Mobile-First Design:**
✅ Works on tablets and phones  
✅ Portrait and landscape modes  
✅ Touch gestures supported  
✅ Camera access for scanning  
✅ Offline-ready (future feature)  

---

## 🛠️ Troubleshooting

### **App won't start:**
```bash
# Check if port 3000 is available
netstat -ano | findstr :3000

# Kill process if occupied
taskkill /PID <process_id> /F

# Restart app
npm run dev
```

### **Can't connect to API:**
- Ensure Laravel backend is running on port 8000
- Check vite.config.js proxy settings
- Verify CORS settings in Laravel

### **Login fails:**
- Verify warehouse@example.com exists in database
- Check if backend API is responding
- Clear localStorage and try again

### **Camera not working:**
- Allow camera permissions in browser
- Use HTTPS in production (required for camera)
- Check browser compatibility

---

## 🔐 Security Notes

### **Default Credentials:**
⚠️ **Change immediately in production!**

```
Current:  warehouse@example.com / password
Change to: [your-secure-email] / [strong-password]
```

### **Production Checklist:**
- [ ] Change default password
- [ ] Enable HTTPS
- [ ] Configure CORS properly
- [ ] Set up session timeout
- [ ] Implement rate limiting
- [ ] Add input validation
- [ ] Enable audit logging

---

## 📈 Performance

### **Optimization:**
- Lazy loading for routes
- Code splitting enabled
- Vite fast refresh
- Minimal bundle size
- Efficient re-renders

### **Target Performance:**
- Initial load: < 2 seconds
- Route transitions: < 500ms
- Form submissions: < 1 second
- Barcode scan: < 2 seconds

---

## 🚢 Deployment

### **Development:**
```bash
npm run dev
# Runs on http://localhost:3000
```

### **Production Build:**
```bash
npm run build
# Creates optimized build in dist/

# Preview production build
npm run preview
```

### **Deploy to Server:**
1. Build the app: `npm run build`
2. Copy `dist/` folder to web server
3. Configure web server to serve SPA
4. Set up reverse proxy to API
5. Enable HTTPS

---

## 📞 Support

### **Common Questions:**

**Q: Can multiple warehouse staff login at once?**  
A: Yes, each can login with their own credentials

**Q: Does it work offline?**  
A: Currently no, but planned for future release

**Q: Can I use on my phone?**  
A: Yes! Fully mobile-responsive

**Q: How do I reset my password?**  
A: Contact admin or use password reset feature

---

## 🎓 Training Resources

### **Quick Start Guide:**
1. Watch intro video (if available)
2. Practice with test data
3. Learn barcode scanning
4. Understand auto-calculations
5. Review daily workflow

### **Training Duration:**
- Basic usage: 15 minutes
- Barcode scanning: 10 minutes
- Full workflow: 30 minutes

---

## ✅ Summary

| Feature | Details |
|---------|---------|
| **URL** | http://localhost:3000 |
| **Login** | warehouse@example.com / password |
| **Port** | 3000 (React) + 8000 (API) |
| **Framework** | React 18 + Vite |
| **Mobile** | ✅ Fully responsive |
| **Barcode** | ✅ Camera scanning |
| **Auto-calc** | ✅ Opens, Issues, Receives |
| **Offline** | ⏳ Coming soon |

---

**Need help?** Contact your system administrator or refer to the main project documentation.

---

*Last Updated: December 11, 2025*
