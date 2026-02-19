<?php

namespace App\Services;

use App\Models\DailyInventory;
use App\Models\Item;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class AnalyticsService
{
    private function hasUsableDailyCoverageForDate(string $date, int $minDistinctItems = 10): bool
    {
        return DailyInventory::where('inventory_date', $date)
            ->distinct('atc_code')
            ->count('atc_code') >= $minDistinctItems;
    }

    /**
     * Get dashboard summary statistics.
     */
    public function getDashboardSummary(string $date = null): array
    {
        $date = $date ?? Carbon::today()->toDateString();

        return [
            'total_items' => Item::where('is_active', true)->count(),
            'items_recorded_today' => $this->getRecordedItemsCount($date),
            'critical_items' => $this->getCriticalItemsCount($date),
            'low_stock_items' => $this->getLowStockItemsCount($date),
            'total_variance' => $this->getTotalVariance($date),
            'stock_accuracy' => $this->calculateStockAccuracy($date),
        ];
    }

    /**
     * Get dashboard stats (alias for getDashboardSummary).
     */
    public function getDashboardStats(string $date = null): array
    {
        $date = $date ?? Carbon::today()->toDateString();

        $hasDailyForDate = $this->hasUsableDailyCoverageForDate($date);

        return [
            'total_items' => Item::count(),
            'recorded_today' => $this->getRecordedItemsCount($date),
            'low_stock' => $hasDailyForDate ? $this->getLowStockItemsCount($date) : $this->getLowStockItemsCountFromItems(),
            'critical_stock' => $hasDailyForDate ? $this->getCriticalItemsCount($date) : $this->getCriticalItemsCountFromItems(),
            'total_variance' => $hasDailyForDate ? $this->getTotalVariance($date) : 0.0,
            'stock_accuracy' => $this->calculateStockAccuracy($date),
        ];
    }

    /**
     * Get alerts for dashboard.
     */
    public function getAlerts(): array
    {
        $date = Carbon::today()->toDateString();
        $alerts = [];

        $hasDailyForDate = $this->hasUsableDailyCoverageForDate($date);

        if (!$hasDailyForDate) {
            $criticalItems = Item::where('is_active', true)
                ->whereNotNull('on_hand')
                ->whereColumn('on_hand', '<=', 'critical_level')
                ->orderBy('on_hand')
                ->limit(20)
                ->get(['name', 'molecule', 'unit', 'on_hand', 'critical_level']);

            foreach ($criticalItems as $item) {
                $name = $item->name ?? $item->molecule ?? 'Unknown';
                $alerts[] = "CRITICAL: {$name} - Only {$item->on_hand} {$item->unit} remaining";
            }

            $lowItems = Item::where('is_active', true)
                ->whereNotNull('on_hand')
                ->whereColumn('on_hand', '<=', 'reorder_level')
                ->whereColumn('on_hand', '>', 'critical_level')
                ->orderBy('on_hand')
                ->limit(20)
                ->get(['name', 'molecule', 'unit', 'on_hand', 'reorder_level']);

            foreach ($lowItems->take(5) as $item) {
                $name = $item->name ?? $item->molecule ?? 'Unknown';
                $alerts[] = "LOW STOCK: {$name} - {$item->on_hand} {$item->unit} (Reorder at {$item->reorder_level})";
            }

            return $alerts;
        }
        
        // Get critical items
        $criticalItems = $this->getItemsByStockLevel($date, 'critical');
        foreach ($criticalItems as $inv) {
            $alerts[] = "CRITICAL: {$inv->item->name} - Only {$inv->closing_stock} {$inv->item->unit} remaining";
        }
        
        // Get low stock items
        $lowItems = $this->getItemsByStockLevel($date, 'low');
        foreach ($lowItems->take(5) as $inv) {
            $alerts[] = "LOW STOCK: {$inv->item->name} - {$inv->closing_stock} {$inv->item->unit} (Reorder at {$inv->item->reorder_level})";
        }
        
        return $alerts;
    }

    /**
     * Get items recorded today.
     */
    private function getRecordedItemsCount(string $date): int
    {
        return DailyInventory::where('inventory_date', $date)
            ->where('status', 'submitted')
            ->distinct('atc_code')
            ->count();
    }

    /**
     * Get count of items at critical level.
     */
    private function getCriticalItemsCount(string $date): int
    {
        return DailyInventory::where('inventory_date', $date)
            ->whereHas('item', function ($query) {
                $query->where('is_active', true);
            })
            ->whereRaw('closing_stock <= (SELECT critical_level FROM items WHERE items.atc_code = daily_inventories.atc_code)')
            ->count();
    }

    private function getCriticalItemsCountFromItems(): int
    {
        return Item::where('is_active', true)
            ->whereNotNull('on_hand')
            ->whereColumn('on_hand', '<=', 'critical_level')
            ->count();
    }

    /**
     * Get count of items at low stock level.
     */
    private function getLowStockItemsCount(string $date): int
    {
        return DailyInventory::where('inventory_date', $date)
            ->whereHas('item', function ($query) {
                $query->where('is_active', true);
            })
            ->whereRaw('closing_stock <= (SELECT reorder_level FROM items WHERE items.atc_code = daily_inventories.atc_code)')
            ->whereRaw('closing_stock > (SELECT critical_level FROM items WHERE items.atc_code = daily_inventories.atc_code)')
            ->count();
    }

    private function getLowStockItemsCountFromItems(): int
    {
        return Item::where('is_active', true)
            ->whereNotNull('on_hand')
            ->whereColumn('on_hand', '<=', 'reorder_level')
            ->whereColumn('on_hand', '>', 'critical_level')
            ->count();
    }

    /**
     * Calculate total variance for a date.
     */
    private function getTotalVariance(string $date): float
    {
        return DailyInventory::where('inventory_date', $date)
            ->sum('variance');
    }

    /**
     * Calculate stock accuracy percentage.
     */
    private function calculateStockAccuracy(string $date): float
    {
        $inventories = DailyInventory::where('inventory_date', $date)
            ->whereNotNull('physical_count')
            ->get();

        if ($inventories->isEmpty()) {
            return 100.0;
        }

        $accurate = $inventories->filter(function ($inv) {
            return abs($inv->variance) < 0.01; // Consider accurate if variance < 0.01
        })->count();

        return round(($accurate / $inventories->count()) * 100, 2);
    }

    /**
     * Get consumption trends over a period.
     */
    public function getConsumptionTrends(string $atcCode, int $days = 30): array
    {
        $endDate = Carbon::today();
        $startDate = $endDate->copy()->subDays($days);

        $data = DailyInventory::where('atc_code', $atcCode)
            ->whereBetween('inventory_date', [$startDate, $endDate])
            ->orderBy('inventory_date')
            ->get(['inventory_date', 'issued_quantity', 'closing_stock']);

        return [
            'atc_code' => $atcCode,
            'period' => [
                'start' => $startDate->toDateString(),
                'end' => $endDate->toDateString(),
            ],
            'average_consumption' => $data->avg('issued_quantity'),
            'total_consumption' => $data->sum('issued_quantity'),
            'trend_data' => $data->toArray(),
        ];
    }

    /**
     * Get stock alerts (critical and low stock items).
     */
    public function getStockAlerts(string $date = null): array
    {
        $date = $date ?? Carbon::today()->toDateString();

        $critical = $this->getItemsByStockLevel($date, 'critical');
        $low = $this->getItemsByStockLevel($date, 'low');

        return [
            'date' => $date,
            'critical_items' => $critical,
            'low_stock_items' => $low,
            'total_alerts' => $critical->count() + $low->count(),
        ];
    }

    /**
     * Get items by stock level status.
     */
    private function getItemsByStockLevel(string $date, string $level)
    {
        $query = DailyInventory::with('item')
            ->where('inventory_date', $date)
            ->whereHas('item', function ($q) {
                $q->where('is_active', true);
            });

        if ($level === 'critical') {
            $query->whereRaw('closing_stock <= (SELECT critical_level FROM items WHERE items.atc_code = daily_inventories.atc_code)');
        } elseif ($level === 'low') {
            $query->whereRaw('closing_stock <= (SELECT reorder_level FROM items WHERE items.atc_code = daily_inventories.atc_code)')
                  ->whereRaw('closing_stock > (SELECT critical_level FROM items WHERE items.atc_code = daily_inventories.atc_code)');
        }

        return $query->get();
    }

    /**
     * Generate monthly consumption report.
     */
    public function getMonthlyConsumptionReport(int $month, int $year): array
    {
        $startDate = Carbon::createFromDate($year, $month, 1)->startOfMonth();
        $endDate = $startDate->copy()->endOfMonth();

        return DailyInventory::select(
                'items.atc_code',
                'items.item_code',
                'items.name',
                'items.category',
                DB::raw('SUM(daily_inventories.issued_quantity) as total_issued'),
                DB::raw('SUM(daily_inventories.expired_quantity) as total_expired'),
                DB::raw('AVG(daily_inventories.closing_stock) as avg_stock'),
                DB::raw('SUM(ABS(daily_inventories.variance)) as total_variance')
            )
            ->join('items', 'items.atc_code', '=', 'daily_inventories.atc_code')
            ->whereBetween('daily_inventories.inventory_date', [$startDate, $endDate])
            ->groupBy('items.atc_code', 'items.item_code', 'items.name', 'items.category')
            ->orderBy('total_issued', 'desc')
            ->get()
            ->toArray();
    }

    /**
     * Get expired quantity metrics for an item over a period.
     */
    public function getExpiredMetrics(string $atcCode, int $months = 12): array
    {
        $endDate = Carbon::today();
        $startDate = $endDate->copy()->subMonths($months)->startOfMonth();

        $data = DailyInventory::where('atc_code', $atcCode)
            ->whereBetween('inventory_date', [$startDate, $endDate])
            ->selectRaw('SUM(expired_quantity) as total_expired')
            ->selectRaw('SUM(issued_quantity) as total_issued')
            ->first();

        $totalExpired = (float) ($data->total_expired ?? 0);
        $totalIssued = (float) ($data->total_issued ?? 0);
        $totalOutflow = $totalExpired + $totalIssued;

        return [
            'atc_code' => $atcCode,
            'period_months' => $months,
            'total_expired' => $totalExpired,
            'total_issued' => $totalIssued,
            'total_outflow' => $totalOutflow,
            'expiry_rate' => $totalOutflow > 0 ? round(($totalExpired / $totalOutflow) * 100, 2) : 0,
        ];
    }

    /**
     * Get monthly expired quantities for an item (for charts).
     */
    public function getMonthlyExpiredSeries(string $atcCode, int $months = 12): array
    {
        $endDate = Carbon::today()->endOfMonth();
        $startDate = $endDate->copy()->subMonths($months - 1)->startOfMonth();

        $data = DailyInventory::where('atc_code', $atcCode)
            ->whereBetween('inventory_date', [$startDate, $endDate])
            ->selectRaw("DATE_FORMAT(inventory_date, '%Y-%m') as ym")
            ->selectRaw('SUM(expired_quantity) as expired')
            ->selectRaw('SUM(issued_quantity) as issued')
            ->groupBy('ym')
            ->orderBy('ym')
            ->get();

        $labels = [];
        $expired = [];
        $issued = [];

        foreach ($data as $row) {
            $labels[] = Carbon::parse($row->ym . '-01')->format('M Y');
            $expired[] = (int) $row->expired;
            $issued[] = (int) $row->issued;
        }

        return [
            'labels' => $labels,
            'expired' => $expired,
            'issued' => $issued,
        ];
    }

    /**
     * Get system-wide expired summary.
     */
    public function getExpiredSummary(int $months = 12): array
    {
        $endDate = Carbon::today();
        $startDate = $endDate->copy()->subMonths($months)->startOfMonth();
        $lastMonthStart = $endDate->copy()->subMonth()->startOfMonth();
        $lastMonthEnd = $endDate->copy()->subMonth()->endOfMonth();

        $total = DailyInventory::whereBetween('inventory_date', [$startDate, $endDate])
            ->sum('expired_quantity');

        $lastMonth = DailyInventory::whereBetween('inventory_date', [$lastMonthStart, $lastMonthEnd])
            ->sum('expired_quantity');

        $totalIssued = DailyInventory::whereBetween('inventory_date', [$startDate, $endDate])
            ->sum('issued_quantity');

        $totalOutflow = (float) $total + (float) $totalIssued;

        return [
            'total_expired_12m' => (int) $total,
            'expired_last_month' => (int) $lastMonth,
            'total_issued_12m' => (int) $totalIssued,
            'total_outflow_12m' => (int) $totalOutflow,
            'expiry_rate_12m' => $totalOutflow > 0 ? round(((float) $total / $totalOutflow) * 100, 2) : 0,
        ];
    }

    /**
     * Get items with high expiry rates.
     */
    public function getHighExpiryRateItems(float $thresholdPercent = 5.0, int $months = 12): array
    {
        $endDate = Carbon::today();
        $startDate = $endDate->copy()->subMonths($months)->startOfMonth();

        $data = DailyInventory::select(
                'items.atc_code',
                'items.item_code',
                'items.name',
                'items.molecule',
                DB::raw('SUM(daily_inventories.expired_quantity) as total_expired'),
                DB::raw('SUM(daily_inventories.issued_quantity) as total_issued')
            )
            ->join('items', 'items.atc_code', '=', 'daily_inventories.atc_code')
            ->where('items.is_active', true)
            ->whereBetween('daily_inventories.inventory_date', [$startDate, $endDate])
            ->groupBy('items.atc_code', 'items.item_code', 'items.name', 'items.molecule')
            ->havingRaw('SUM(daily_inventories.expired_quantity) > 0')
            ->get();

        $results = [];
        foreach ($data as $row) {
            $totalOutflow = (float) $row->total_expired + (float) $row->total_issued;
            $expiryRate = $totalOutflow > 0 ? ((float) $row->total_expired / $totalOutflow) * 100 : 0;

            if ($expiryRate >= $thresholdPercent) {
                $results[] = [
                    'atc_code' => $row->atc_code,
                    'item_code' => $row->item_code,
                    'name' => $row->name ?? $row->molecule,
                    'total_expired' => (int) $row->total_expired,
                    'total_issued' => (int) $row->total_issued,
                    'expiry_rate' => round($expiryRate, 2),
                ];
            }
        }

        usort($results, fn($a, $b) => $b['expiry_rate'] <=> $a['expiry_rate']);

        return $results;
    }
}
