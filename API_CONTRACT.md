# Medicine Inventory System - API Contract

## Base URL
```
http://localhost:8000/api
```

## Authentication
All protected endpoints require a Bearer token obtained from the login endpoint.

```
Authorization: Bearer {token}
```

---

## Authentication Endpoints

### POST /login
Login for warehouse staff.

**Request Body:**
```json
{
  "email": "warehouse@example.com",
  "password": "password"
}
```

**Response (200 OK):**
```json
{
  "message": "Login successful",
  "user": {
    "id": 1,
    "name": "John Doe",
    "email": "warehouse@example.com",
    "roles": ["warehouse_staff"]
  },
  "token": "1|abc123def456..."
}
```

**Error Response (401 Unauthorized):**
```json
{
  "message": "The provided credentials are incorrect.",
  "errors": {
    "email": ["The provided credentials are incorrect."]
  }
}
```

---

### POST /logout
Logout current user (requires authentication).

**Response (200 OK):**
```json
{
  "message": "Logged out successfully"
}
```

---

### GET /me
Get authenticated user profile.

**Response (200 OK):**
```json
{
  "user": {
    "id": 1,
    "name": "John Doe",
    "email": "warehouse@example.com",
    "roles": ["warehouse_staff"]
  }
}
```

---

## Inventory Endpoints

### GET /inventory/today
Get today's submitted inventory records.

**Query Parameters:**
- `date` (optional): Date in YYYY-MM-DD format (defaults to today)

**Response (200 OK):**
```json
{
  "success": true,
  "date": "2024-01-15",
  "data": [
    {
      "id": 1,
      "item_id": 1,
      "user_id": 1,
      "inventory_date": "2024-01-15",
      "opening_stock": "100.00",
      "received_quantity": "50.00",
      "issued_quantity": "30.00",
      "closing_stock": "120.00",
      "physical_count": "119.00",
      "variance": "-1.00",
      "remarks": "Minor discrepancy",
      "status": "submitted",
      "submitted_at": "2024-01-15T08:30:00.000000Z",
      "item": {
        "id": 1,
        "item_code": "MED001",
        "name": "Paracetamol 500mg",
        "unit": "pcs"
      },
      "user": {
        "id": 1,
        "name": "John Doe"
      }
    }
  ],
  "count": 1
}
```

---

### POST /inventory/daily
Submit daily inventory for multiple items.

**Request Body:**
```json
{
  "inventory_date": "2024-01-15",
  "items": [
    {
      "item_id": 1,
      "opening_stock": 100,
      "received_quantity": 50,
      "issued_quantity": 30,
      "physical_count": 119,
      "remarks": "Minor discrepancy"
    },
    {
      "item_id": 2,
      "opening_stock": 200,
      "received_quantity": 0,
      "issued_quantity": 25,
      "physical_count": 175,
      "remarks": null
    }
  ]
}
```

**Response (201 Created):**
```json
{
  "success": true,
  "message": "Daily inventory submitted successfully",
  "data": [
    {
      "id": 1,
      "item_id": 1,
      "inventory_date": "2024-01-15",
      "opening_stock": "100.00",
      "received_quantity": "50.00",
      "issued_quantity": "30.00",
      "closing_stock": "120.00",
      "physical_count": "119.00",
      "variance": "-1.00",
      "status": "submitted",
      "item": {
        "id": 1,
        "item_code": "MED001",
        "name": "Paracetamol 500mg"
      }
    }
  ],
  "count": 2
}
```

**Error Response (422 Unprocessable Entity):**
```json
{
  "message": "The given data was invalid.",
  "errors": {
    "inventory_date": ["The inventory date field is required."],
    "items.0.item_id": ["The items.0.item_id field is required."]
  }
}
```

---

### GET /inventory/stock-status
Get current stock status for all active items.

**Query Parameters:**
- `date` (optional): Date in YYYY-MM-DD format

**Response (200 OK):**
```json
{
  "success": true,
  "date": "2024-01-15",
  "data": [
    {
      "item_id": 1,
      "item_code": "MED001",
      "item_name": "Paracetamol 500mg",
      "category": "Tablet",
      "unit": "pcs",
      "closing_stock": "120.00",
      "reorder_level": "50.00",
      "critical_level": "20.00",
      "status": "normal",
      "variance": "-1.00"
    },
    {
      "item_id": 2,
      "item_code": "MED002",
      "item_name": "Amoxicillin 500mg",
      "category": "Capsule",
      "unit": "pcs",
      "closing_stock": "15.00",
      "reorder_level": "50.00",
      "critical_level": "20.00",
      "status": "critical",
      "variance": "0.00"
    }
  ]
}
```

**Status Values:**
- `normal`: Stock above reorder level
- `low`: Stock at or below reorder level
- `critical`: Stock at or below critical level
- `no_data`: No inventory data for the date

---

## Items Endpoints

### GET /items
Get list of all active items.

**Query Parameters:**
- `category` (optional): Filter by category
- `search` (optional): Search by name or code

**Response (200 OK):**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "item_code": "MED001",
      "name": "Paracetamol 500mg",
      "description": "Pain reliever and fever reducer",
      "category": "Tablet",
      "unit": "pcs",
      "reorder_level": "50.00",
      "critical_level": "20.00",
      "is_active": true,
      "created_at": "2024-01-01T00:00:00.000000Z",
      "updated_at": "2024-01-01T00:00:00.000000Z"
    }
  ],
  "count": 1
}
```

---

### GET /items/{id}
Get single item details with latest inventory.

**Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "item_code": "MED001",
    "name": "Paracetamol 500mg",
    "description": "Pain reliever and fever reducer",
    "category": "Tablet",
    "unit": "pcs",
    "reorder_level": "50.00",
    "critical_level": "20.00",
    "is_active": true,
    "latest_inventory": {
      "id": 1,
      "inventory_date": "2024-01-15",
      "closing_stock": "120.00"
    }
  }
}
```

---

## Error Responses

### 401 Unauthorized
```json
{
  "message": "Unauthenticated."
}
```

### 403 Forbidden
```json
{
  "message": "Unauthorized. Required role: warehouse_staff or admin"
}
```

### 404 Not Found
```json
{
  "success": false,
  "message": "Item not found"
}
```

### 500 Internal Server Error
```json
{
  "success": false,
  "message": "Failed to retrieve inventory",
  "error": "Database connection error"
}
```

---

## Rate Limiting
API requests are limited to 60 requests per minute per user.

---

## Data Types

### Inventory Status
- `draft`: Not yet submitted
- `submitted`: Submitted by warehouse staff
- `reviewed`: Reviewed by manager

### Stock Status
- `normal`: Stock is adequate
- `low`: Stock below reorder level
- `critical`: Stock below critical level
- `no_data`: No inventory record exists
