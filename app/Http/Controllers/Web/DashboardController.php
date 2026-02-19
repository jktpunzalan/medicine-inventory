<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Models\DailyInventory;
use App\Services\AnalyticsService;
use App\Services\ForecastingService;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    protected $analyticsService;
    protected $forecastingService;

    public function __construct(AnalyticsService $analyticsService, ForecastingService $forecastingService)
    {
        $this->analyticsService = $analyticsService;
        $this->forecastingService = $forecastingService;
    }

    public function index(Request $request)
    {
        // Get KPIs and stats
        $stats = $this->analyticsService->getDashboardStats();
        
        // Get recent inventory activities
        $recentInventories = DailyInventory::with(['item', 'user'])
            ->latest('inventory_date')
            ->limit(10)
            ->get();
        
        // Get alerts
        $alerts = $this->analyticsService->getAlerts();
        
        // Get consumption trends (last 6 months)
        $consumptionTrends = $this->getConsumptionTrends();
        
        // Get stock status overview
        $stockStatus = $this->getStockStatus();
        
        // Get top consumed items
        $topConsumed = $this->getTopConsumedItems();
        
        // Get monthly consumption data
        $monthlyData = $this->getMonthlyConsumption();
        
        // Forecasting data for new dashboard panels
        $procurementList = $this->forecastingService->getDashboardProcurementList(
            $request->query('proc_search'),
            $request->query('proc_category')
        )->take(10);
        
        $fastMovers = $this->forecastingService->getFastMovingList()->take(10);
        
        $selectedMonth = (int) $request->query('demand_month', 12);
        $demandByMonth = $this->forecastingService->getDemandByMonth($selectedMonth)->take(15);
        
        // Get expired summary
        $expiredSummary = $this->analyticsService->getExpiredSummary();
        
        return view('dashboard.index', compact(
            'stats', 'recentInventories', 'alerts', 
            'consumptionTrends', 'stockStatus', 'topConsumed', 'monthlyData',
            'procurementList', 'fastMovers', 'demandByMonth', 'selectedMonth',
            'expiredSummary'
        ));
    }
    
    private function getConsumptionTrends()
    {
        $dailyDistinctItems = DailyInventory::whereDate('inventory_date', '>=', Carbon::now()->subMonths(6))
            ->where('issued_quantity', '>', 0)
            ->distinct('atc_code')
            ->count('atc_code');

        $hasUsableDailyData = $dailyDistinctItems >= 10;

        if (!$hasUsableDailyData) {
            $months = ['Month 7', 'Month 8', 'Month 9', 'Month 10', 'Month 11', 'Month 12'];

            // Use uploaded Month 1..12 (treat Month 12 as most recent). For a 6-month trend use months 7..12.
            $itemsQuery = Item::where('is_active', true);
            $items = $itemsQuery->get();

            $datasets = $items
                ->map(function (Item $item) {
                    $months = [
                        (float) ($item->month_7 ?? 0),
                        (float) ($item->month_8 ?? 0),
                        (float) ($item->month_9 ?? 0),
                        (float) ($item->month_10 ?? 0),
                        (float) ($item->month_11 ?? 0),
                        (float) ($item->month_12 ?? 0),
                    ];
                    return [
                        'label' => $item->name ?? $item->molecule ?? 'Unknown',
                        'data' => $months,
                        'total' => array_sum($months),
                    ];
                })
                ->sortByDesc('total')
                ->take(10)
                ->values()
                ->map(fn($d) => ['label' => $d['label'], 'data' => $d['data']])
                ->all();

            return [
                'labels' => $months,
                'datasets' => $datasets,
            ];
        }

        // Default: Get top 10 most consumed medicines in the last 6 months
        $topMedicines = DailyInventory::select('atc_code', DB::raw('SUM(issued_quantity) as total_consumed'))
            ->whereDate('inventory_date', '>=', Carbon::now()->subMonths(6))
            ->groupBy('atc_code')
            ->orderByDesc('total_consumed')
            ->limit(10)
            ->with('item')
            ->get();
        
        // Generate month labels
        $months = [];
        for ($i = 5; $i >= 0; $i--) {
            $date = Carbon::now()->subMonths($i);
            $months[] = $date->format('M Y');
        }
        
        // Get consumption data for each top medicine across 6 months
        $datasets = [];
        foreach ($topMedicines as $medicine) {
            $consumptionData = [];
            
            for ($i = 5; $i >= 0; $i--) {
                $date = Carbon::now()->subMonths($i);
                $consumed = DailyInventory::where('atc_code', $medicine->atc_code)
                    ->whereMonth('inventory_date', $date->month)
                    ->whereYear('inventory_date', $date->year)
                    ->sum('issued_quantity');
                
                $consumptionData[] = $consumed;
            }
            
            $datasets[] = [
                'label' => $medicine->item->name ?? 'Unknown',
                'data' => $consumptionData
            ];
        }
        
        return [
            'labels' => $months,
            'datasets' => $datasets
        ];
    }
    
    private function getStockStatus()
    {
        // Always compute KPI aggregation from imported masterlist values (items.on_hand)
        $aggregatedStatus = [
            'optimal' => Item::where('is_active', true)
                ->whereNotNull('on_hand')
                ->whereRaw('on_hand > COALESCE(reorder_level, 0)')
                ->count(),
            'low' => Item::where('is_active', true)
                ->whereNotNull('on_hand')
                ->whereRaw('on_hand <= COALESCE(reorder_level, 0)')
                ->whereRaw('on_hand > COALESCE(critical_level, 0)')
                ->count(),
            'critical' => Item::where('is_active', true)
                ->whereNotNull('on_hand')
                ->whereRaw('on_hand > 0')
                ->whereRaw('on_hand <= COALESCE(critical_level, 0)')
                ->count(),
            'out_of_stock' => Item::where('is_active', true)
                ->whereNotNull('on_hand')
                ->whereRaw('on_hand <= 0')
                ->count(),
        ];

        $dailyDistinctItems = DailyInventory::whereDate('inventory_date', '>=', Carbon::now()->subMonths(3))
            ->distinct('atc_code')
            ->count('atc_code');

        $hasDailyData = $dailyDistinctItems >= 10;

        if (!$hasDailyData) {
            $query = Item::where('is_active', true);

            $forecasts = $query->get()
                ->map(fn(Item $item) => [
                    'item' => $item,
                    'forecast' => $this->forecastingService->forecastForItem($item),
                ])
                ->sortByDesc(fn($row) => $row['forecast']->forecastMonthly)
                ->take(10)
                ->values();

            $medicineStockData = [];
            foreach ($forecasts as $row) {
                /** @var Item $item */
                $item = $row['item'];
                $currentStock = (float) ($item->on_hand ?? 0);

                if ($currentStock <= 0) {
                    $status = 'out_of_stock';
                } elseif ($currentStock <= (float) $item->critical_level) {
                    $status = 'critical';
                } elseif ($currentStock <= (float) $item->reorder_level) {
                    $status = 'low';
                } else {
                    $status = 'optimal';
                }

                $medicineStockData[] = [
                    'atc_code' => $item->atc_code,
                    'name' => $item->name,
                    'current_stock' => $currentStock,
                    'reorder_level' => $item->reorder_level,
                    'critical_level' => $item->critical_level,
                    'status' => $status,
                ];
            }

            return [
                'medicines' => $medicineStockData,
                'aggregated' => $aggregatedStatus,
            ];
        }

        // Default: Get top 10 most consumed medicines with their current stock status
        $topMedicines = DailyInventory::select('atc_code', DB::raw('SUM(issued_quantity) as total_consumed'))
            ->whereDate('inventory_date', '>=', Carbon::now()->subMonths(3))
            ->groupBy('atc_code')
            ->orderByDesc('total_consumed')
            ->limit(10)
            ->with('item')
            ->get();
        
        $medicineStockData = [];
        
        foreach ($topMedicines as $medicine) {
            $latestInventory = DailyInventory::where('atc_code', $medicine->atc_code)
                ->latest('inventory_date')
                ->first();
            
            $item = $medicine->item;
            $currentStock = $latestInventory ? (float) $latestInventory->closing_stock : (float) ($item->on_hand ?? 0);
            
            // Determine status
            if ($currentStock == 0) {
                $status = 'out_of_stock';
            } elseif ($currentStock <= $item->critical_level) {
                $status = 'critical';
            } elseif ($currentStock <= $item->reorder_level) {
                $status = 'low';
            } else {
                $status = 'optimal';
            }
            
            $medicineStockData[] = [
                'atc_code' => $item->atc_code,
                'name' => $item->name,
                'current_stock' => $currentStock,
                'reorder_level' => $item->reorder_level,
                'critical_level' => $item->critical_level,
                'status' => $status
            ];
        }
        
        return [
            'medicines' => $medicineStockData,
            'aggregated' => $aggregatedStatus
        ];
    }
    
    private function getTopConsumedItems()
    {
        $dailyDistinctItems = DailyInventory::whereDate('inventory_date', '>=', Carbon::now()->subDays(30))
            ->where('issued_quantity', '>', 0)
            ->distinct('atc_code')
            ->count('atc_code');

        $hasDailyData = $dailyDistinctItems >= 10;

        if (!$hasDailyData) {
            // Fallback: show top 10 by forecast monthly consumption (based on uploaded Month 1..12)
            return Item::where('is_active', true)
                ->get()
                ->map(fn(Item $item) => (object) [
                    'atc_code' => $item->atc_code,
                    'item' => $item,
                    'total_consumed' => $this->forecastingService->forecastForItem($item)->forecastMonthly,
                    'previous_consumed' => 0,
                ])
                ->sortByDesc('total_consumed')
                ->take(10)
                ->values();
        }

        $items = DailyInventory::select('atc_code', DB::raw('SUM(issued_quantity) as total_consumed'))
            ->whereDate('inventory_date', '>=', Carbon::now()->subDays(30))
            ->groupBy('atc_code')
            ->orderByDesc('total_consumed')
            ->limit(10)
            ->with('item')
            ->get();
        
        // Add previous 30 days consumption for comparison
        foreach ($items as $item) {
            $previousConsumed = DailyInventory::where('atc_code', $item->atc_code)
                ->whereDate('inventory_date', '>=', Carbon::now()->subDays(60))
                ->whereDate('inventory_date', '<', Carbon::now()->subDays(30))
                ->sum('issued_quantity');
            
            $item->previous_consumed = $previousConsumed;
        }
        
        return $items;
    }
    
    private function getMonthlyConsumption()
    {
        $dailyDistinctItems = DailyInventory::whereDate('inventory_date', '>=', Carbon::now()->subMonths(2))
            ->where('issued_quantity', '>', 0)
            ->distinct('atc_code')
            ->count('atc_code');

        $hasDailyData = $dailyDistinctItems >= 10;

        if (!$hasDailyData) {
            // Fallback: show last month vs current month based on uploaded Month 11 and Month 12
            $itemsQuery = Item::where('is_active', true);
            $currentMonth = (float) (clone $itemsQuery)->sum('month_12');
            $lastMonth = (float) (clone $itemsQuery)->sum('month_11');
            $change = $lastMonth > 0 ? (($currentMonth - $lastMonth) / $lastMonth) * 100 : 0;

            return [
                'current' => $currentMonth,
                'previous' => $lastMonth,
                'change' => round($change, 1)
            ];
        }

        $currentMonth = DailyInventory::whereMonth('inventory_date', Carbon::now()->month)
            ->whereYear('inventory_date', Carbon::now()->year)
            ->sum('issued_quantity');
            
        $lastMonth = DailyInventory::whereMonth('inventory_date', Carbon::now()->subMonth()->month)
            ->whereYear('inventory_date', Carbon::now()->subMonth()->year)
            ->sum('issued_quantity');
            
        $change = $lastMonth > 0 ? (($currentMonth - $lastMonth) / $lastMonth) * 100 : 0;
        
        return [
            'current' => $currentMonth,
            'previous' => $lastMonth,
            'change' => round($change, 1)
        ];
    }
    
}
