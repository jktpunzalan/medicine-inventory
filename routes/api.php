<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\InventoryController;
use App\Http\Controllers\API\ItemController;
use App\Http\Controllers\API\TerminologyController;
use App\Http\Controllers\API\DeliveryController;
use App\Http\Controllers\API\ReplacementController;
use App\Http\Controllers\API\MonthlyConsumptionController;

/*
|--------------------------------------------------------------------------
| API Routes - Warehouse SPA (React)
|--------------------------------------------------------------------------
|
| These routes are for the mobile-first React SPA used by warehouse staff.
| All routes use Laravel Sanctum for authentication except login.
|
*/

// Public routes (no authentication required)
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

// Items endpoints (public read-only for development/testing)
Route::get('/items', [ItemController::class, 'index']);
Route::get('/items/lookup', [ItemController::class, 'lookup']);
Route::get('/items/search', [ItemController::class, 'search']);
Route::get('/items/{id}', [ItemController::class, 'show']);

// Protected routes (requires Sanctum authentication)
Route::middleware(['auth:sanctum'])->group(function () {
    
    // Authentication
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // Inventory endpoints (Warehouse Staff only)
    Route::middleware(['role:warehouse_staff,admin'])->group(function () {
        Route::get('/inventory/today', [InventoryController::class, 'getTodayInventory']);
        Route::get('/inventory/today-log', [InventoryController::class, 'getTodayLog']);
        Route::post('/inventory/daily', [InventoryController::class, 'submitDailyInventory']);
        Route::get('/inventory/stock-status', [InventoryController::class, 'getStockStatus']);

        // Monthly Consumption
        Route::get('/monthly-consumption/template', [MonthlyConsumptionController::class, 'template']);
        Route::post('/monthly-consumption/import', [MonthlyConsumptionController::class, 'import']);
        Route::get('/monthly-consumption', [MonthlyConsumptionController::class, 'index']);

        // Deliveries endpoints (Warehouse Staff only)
        Route::get('/deliveries', [DeliveryController::class, 'index']);
        Route::post('/deliveries', [DeliveryController::class, 'store']);
        Route::get('/deliveries/{delivery}', [DeliveryController::class, 'show']);

        // Replacement endpoints
        Route::get('/replacements/outstanding', [ReplacementController::class, 'outstanding']);
        Route::get('/replacements/summary', [ReplacementController::class, 'summary']);
    });

    // Terminology contexts for unified vocabulary
    Route::get('/terminology/context/{context}', [TerminologyController::class, 'contextTerms']);
});
