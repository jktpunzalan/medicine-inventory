<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\ForecastingController;
use App\Http\Controllers\Web\ForecastSettingsController;
use App\Http\Controllers\Web\ItemController;
use App\Http\Controllers\Web\MonitorController;
use App\Http\Controllers\Web\ReportController;
use App\Http\Controllers\Web\ProcurementController;
use App\Http\Controllers\Web\ProcurementApiController;
use App\Http\Controllers\Web\KioskMonitorController;
use App\Http\Controllers\Web\InventoryBehaviorController;
use App\Http\Controllers\Web\ProcurementPerformanceController;
use App\Http\Controllers\Web\ClinicalRiskController;
use App\Http\Controllers\Web\ScenarioController;
use App\Http\Controllers\Web\WatchlistController;

/*
|--------------------------------------------------------------------------
| Web Routes - Manager & Admin UI (Blade Views)
|--------------------------------------------------------------------------
|
| These routes are for the desktop-based Manager and Admin UI using Laravel Blade.
| All routes except login are protected by authentication middleware.
|
*/

// Redirect root to manager login
Route::get('/', function () {
    return redirect()->route('manager.login');
});

// Manager authentication routes
Route::prefix('manager')->name('manager.')->group(function () {
    
    // Guest routes (not authenticated)
    Route::middleware('guest')->group(function () {
        Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
        Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
    });

    // Protected routes (requires authentication and manager role)
    Route::middleware(['auth', 'role:manager,admin'])->group(function () {
        
        // Logout
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

        // Dashboard
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        

        // Item Masterlist Management
        Route::get('items/import', [ItemController::class, 'showImportForm'])->name('items.import.form');
        Route::post('items/import', [ItemController::class, 'importCsv'])->name('items.import');
        Route::resource('items', ItemController::class);

        // Reports and Analytics
        Route::prefix('reports')->name('reports.')->group(function () {
            Route::get('/history', [ReportController::class, 'history'])->name('history');
            Route::get('/detailed', [ReportController::class, 'detailed'])->name('detailed');
            Route::get('/trends/{item}', [ReportController::class, 'trends'])->name('trends');
            Route::get('/medicine-monthly', [ReportController::class, 'medicineMonthly'])->name('medicine-monthly');
            Route::get('/medicine-monthly/export', [ReportController::class, 'exportMedicineMonthly'])->name('medicine-monthly.export');
            Route::get('/procurement-performance', [ReportController::class, 'procurementPerformance'])->name('procurement-performance');
        });

        // Forecasting Module
        Route::prefix('forecasting')->name('forecasting.')->group(function () {
            Route::get('/', [ForecastingController::class, 'index'])->name('index');
            Route::get('/item/{itemCode}', [ForecastingController::class, 'show'])->name('show');
            Route::get('/atc/{item}', [ForecastingController::class, 'showByAtc'])->name('show.atc');

            Route::get('/settings/formula', [ForecastSettingsController::class, 'edit'])->name('settings.edit');
            Route::put('/settings/formula', [ForecastSettingsController::class, 'update'])->name('settings.update');
        });

        Route::prefix('analytics')->name('analytics.')->group(function () {
            Route::get('/expired-medicines', [\App\Http\Controllers\Manager\ExpiredMedicinesController::class, 'index'])->name('expired-medicines.index');

            Route::prefix('inventory-behavior')->name('inventory-behavior.')->group(function () {
                Route::get('/', [InventoryBehaviorController::class, 'index'])->name('index');
                Route::get('/api/summary', [InventoryBehaviorController::class, 'apiSummary'])->name('api.summary');
                Route::get('/{item}', [InventoryBehaviorController::class, 'show'])->name('show');
            });

            Route::prefix('procurement-performance')->name('procurement-performance.')->group(function () {
                Route::get('/', [ProcurementPerformanceController::class, 'index'])->name('index');
                Route::get('/{item}', [ProcurementPerformanceController::class, 'show'])->name('show');
            });

            Route::prefix('clinical-risk')->name('clinical-risk.')->group(function () {
                Route::get('/', [ClinicalRiskController::class, 'index'])->name('index');
                Route::get('/api/summary', [ClinicalRiskController::class, 'apiSummary'])->name('api.summary');
                Route::get('/{item}', [ClinicalRiskController::class, 'show'])->name('show');
            });

            Route::prefix('scenarios')->name('scenarios.')->group(function () {
                Route::get('/', [ScenarioController::class, 'index'])->name('index');
                Route::get('/api/run', [ScenarioController::class, 'apiRun'])->name('api.run');
                Route::get('/{item}', [ScenarioController::class, 'show'])->name('show');
            });
        });

        Route::prefix('monitoring')->name('monitoring.')->group(function () {
            Route::get('/watchlist', [WatchlistController::class, 'index'])->name('watchlist.index');
            Route::get('/watchlist/api', [WatchlistController::class, 'api'])->name('watchlist.api');
        });

        Route::prefix('procurement')->name('procurement.')->group(function () {
            Route::get('/', [ProcurementController::class, 'index'])->name('index');
            Route::get('/batches', [ProcurementController::class, 'batches'])->name('batches');
            Route::get('/batches/{batch}', [ProcurementController::class, 'show'])->name('show');
            Route::post('/batches', [ProcurementController::class, 'store'])->name('store');
            Route::post('/batches/{batch}/finalize', [ProcurementController::class, 'finalize'])->name('finalize');
            Route::get('/batches/{batch}/export', [ProcurementController::class, 'export'])->name('export');

            Route::prefix('api')->name('api.')->group(function () {
                Route::get('/items/search', [ProcurementApiController::class, 'searchItems'])->name('items.search');
                Route::post('/batches/{batch}/lines', [ProcurementApiController::class, 'storeLine'])->name('lines.store');
                Route::post('/batches/{batch}/auto-populate', [ProcurementApiController::class, 'autoPopulate'])->name('auto.populate');
                Route::delete('/batches/{batch}/lines', [ProcurementApiController::class, 'deleteAllLines'])->name('lines.delete_all');
                Route::patch('/lines/{line}', [ProcurementApiController::class, 'updateLine'])->name('lines.update');
                Route::delete('/lines/{line}', [ProcurementApiController::class, 'deleteLine'])->name('lines.delete');
                Route::post('/batches/{batch}/refresh-snapshots', [ProcurementApiController::class, 'refreshSnapshots'])->name('snapshots.refresh');
            });
        });

        // Pharmacy Monitor (Manager)
        Route::prefix('monitor')->name('monitor.')->group(function () {
            Route::get('/items/{itemCode}', [MonitorController::class, 'show'])->name('items.show');
            Route::get('/items/{itemCode}/snapshot', [MonitorController::class, 'snapshot'])->name('items.snapshot');
        });

        // Inventory Variance Review
        Route::prefix('inventory/variance-review')->name('inventory.variance-review.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Manager\VarianceReviewController::class, 'index'])->name('index');
            Route::get('/{dailyInventory}', [\App\Http\Controllers\Manager\VarianceReviewController::class, 'show'])->name('show');
            Route::post('/{dailyInventory}/approve', [\App\Http\Controllers\Manager\VarianceReviewController::class, 'approve'])->name('approve');
            Route::post('/{dailyInventory}/reject', [\App\Http\Controllers\Manager\VarianceReviewController::class, 'reject'])->name('reject');
            Route::post('/{dailyInventory}/resolve', [\App\Http\Controllers\Manager\VarianceReviewController::class, 'resolve'])->name('resolve');
        });

        // Data Quality
        Route::prefix('data-quality')->name('data-quality.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Manager\DataQualityController::class, 'index'])->name('index');
            Route::get('/items/{itemCode}', [\App\Http\Controllers\Manager\DataQualityController::class, 'showItem'])->name('item');
            Route::get('/daily-inventories/{dailyInventory}', [\App\Http\Controllers\Manager\DataQualityController::class, 'showDailyInventory'])->name('daily-inventory');
            Route::get('/deliveries/{delivery}', [\App\Http\Controllers\Manager\DataQualityController::class, 'showDelivery'])->name('delivery');
            Route::post('/adjustments', [\App\Http\Controllers\Manager\DataQualityController::class, 'createAdjustment'])->name('adjustments.store');
            Route::post('/daily-inventories/{dailyInventory}/supersede', [\App\Http\Controllers\Manager\DataQualityController::class, 'supersedeDailyInventory'])->name('daily-inventory.supersede');
            Route::post('/deliveries/{delivery}/void', [\App\Http\Controllers\Manager\DataQualityController::class, 'voidDelivery'])->name('delivery.void');
            Route::post('/sync-on-hand', [\App\Http\Controllers\Manager\DataQualityController::class, 'syncOnHand'])->name('sync-on-hand');
        });

        // Notifications
        Route::prefix('notifications')->name('notifications.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Manager\NotificationController::class, 'index'])->name('index');
            Route::get('/latest', [\App\Http\Controllers\Manager\NotificationController::class, 'latest'])->name('latest');
            Route::get('/unread-count', [\App\Http\Controllers\Manager\NotificationController::class, 'unreadCount'])->name('unread-count');
            Route::post('/{id}/read', [\App\Http\Controllers\Manager\NotificationController::class, 'markAsRead'])->name('mark-read');
            Route::post('/mark-all-read', [\App\Http\Controllers\Manager\NotificationController::class, 'markAllAsRead'])->name('mark-all-read');
        });
    });
});

// Pharmacy Monitor (Kiosk)
Route::prefix('kiosk')->name('kiosk.')->middleware('kiosk.token')->group(function () {
    Route::prefix('monitor')->name('monitor.')->group(function () {
        Route::get('/items/{itemCode}', [KioskMonitorController::class, 'show'])->name('items.show');
        Route::get('/items/{itemCode}/snapshot', [KioskMonitorController::class, 'snapshot'])->name('items.snapshot');
    });
});

// Admin authentication routes
Route::prefix('admin')->name('admin.')->group(function () {
    
    // Guest routes (not authenticated)
    Route::middleware('guest')->group(function () {
        Route::get('/login', [\App\Http\Controllers\Admin\AuthController::class, 'showLoginForm'])->name('login');
        Route::post('/login', [\App\Http\Controllers\Admin\AuthController::class, 'login'])->middleware('throttle:5,1');
    });

    // Protected routes (requires authentication and admin role)
    Route::middleware(['auth', 'role:admin'])->group(function () {
        
        // Logout
        Route::post('/logout', [\App\Http\Controllers\Admin\AuthController::class, 'logout'])->name('logout');

        // Dashboard
        Route::get('/dashboard', [\App\Http\Controllers\Admin\DashboardController::class, 'index'])->name('dashboard');

        // User Management
        Route::resource('users', \App\Http\Controllers\Admin\UserController::class);

        // Data Uploads (moved from Manager)
        Route::prefix('uploads')->name('uploads.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\UploadController::class, 'index'])->name('index');
            Route::post('/reference', [\App\Http\Controllers\Admin\UploadController::class, 'uploadReference'])->name('reference');
            Route::post('/procurement', [\App\Http\Controllers\Admin\UploadController::class, 'uploadProcurement'])->name('procurement');
            Route::post('/daily-monitoring', [\App\Http\Controllers\Admin\UploadController::class, 'uploadDailyMonitoring'])->name('daily-monitoring');
            Route::get('/view/{type}/{filename}', [\App\Http\Controllers\Admin\UploadController::class, 'view'])->name('view');
            Route::get('/download/{type}/{filename}', [\App\Http\Controllers\Admin\UploadController::class, 'download'])->name('download');
            Route::get('/template/{type}', [\App\Http\Controllers\Admin\UploadController::class, 'downloadTemplate'])->name('template');
            Route::post('/import-items', [\App\Http\Controllers\Admin\UploadController::class, 'importToItems'])->name('import.items');
            Route::post('/import-daily-monitoring', [\App\Http\Controllers\Admin\UploadController::class, 'importDailyMonitoring'])->name('import.daily-monitoring');
            Route::post('/delete', [\App\Http\Controllers\Admin\UploadController::class, 'delete'])->name('delete');
        });

        // Terminology Management
        Route::prefix('terminology')->name('terminology.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\TerminologyController::class, 'index'])->name('index');
            Route::get('/create', [\App\Http\Controllers\Admin\TerminologyController::class, 'create'])->name('create');
            Route::post('/', [\App\Http\Controllers\Admin\TerminologyController::class, 'store'])->name('store');
            Route::get('/{terminology}', [\App\Http\Controllers\Admin\TerminologyController::class, 'show'])->name('show');
            Route::get('/{terminology}/edit', [\App\Http\Controllers\Admin\TerminologyController::class, 'edit'])->name('edit');
            Route::put('/{terminology}', [\App\Http\Controllers\Admin\TerminologyController::class, 'update'])->name('update');
            Route::post('/{terminology}/diff', [\App\Http\Controllers\Admin\TerminologyController::class, 'previewDiff'])->name('diff');
            Route::post('/{terminology}/import', [\App\Http\Controllers\Admin\TerminologyController::class, 'importEntries'])->name('import');
            
            // Mappings
            Route::get('/mappings/index', [\App\Http\Controllers\Admin\TerminologyController::class, 'mappings'])->name('mappings');
            Route::get('/mappings/create', [\App\Http\Controllers\Admin\TerminologyController::class, 'createMapping'])->name('mappings.create');
            Route::post('/mappings', [\App\Http\Controllers\Admin\TerminologyController::class, 'storeMapping'])->name('mappings.store');
            Route::get('/mappings/workspace', [\App\Http\Controllers\Admin\TerminologyController::class, 'mappingWorkspace'])->name('mappings.workspace');
            Route::post('/mappings/bulk', [\App\Http\Controllers\Admin\TerminologyController::class, 'bulkStoreMappings'])->name('mappings.bulk-store');
            Route::get('/mappings/{mapping}/edit', [\App\Http\Controllers\Admin\TerminologyController::class, 'editMapping'])->name('mappings.edit');
            Route::put('/mappings/{mapping}', [\App\Http\Controllers\Admin\TerminologyController::class, 'updateMapping'])->name('mappings.update');
            Route::get('/entries/search', [\App\Http\Controllers\Admin\TerminologyController::class, 'searchEntries'])->name('entries.search');
        });

        // Audit Logs
        Route::prefix('audit-logs')->name('audit-logs.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\AuditLogController::class, 'index'])->name('index');
            Route::get('/{auditLog}', [\App\Http\Controllers\Admin\AuditLogController::class, 'show'])->name('show');
        });
    });
});
