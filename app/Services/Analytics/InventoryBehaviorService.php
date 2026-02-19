<?php

namespace App\Services\Analytics;

use App\Models\DailyInventory;
use App\Models\Delivery;
use App\Models\Item;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class InventoryBehaviorService
{
    public function getMonthlyConsumptionSeries(Item $item, int $months = 12): array
    {
        $endDate = Carbon::today();
        $startDate = $endDate->copy()->subMonths($months - 1)->startOfMonth();

        $labels = [];
        $keys = [];
        for ($i = $months - 1; $i >= 0; $i--) {
            $d = $endDate->copy()->subMonths($i);
            $labels[] = $d->format('M Y');
            $keys[] = $d->format('Y-m');
        }

        $monthlyData = DailyInventory::query()
            ->where('atc_code', $item->atc_code)
            ->whereBetween('inventory_date', [$startDate, $endDate])
            ->selectRaw('YEAR(inventory_date) as year, MONTH(inventory_date) as month, SUM(issued_quantity) as total_issued')
            ->groupBy(DB::raw('YEAR(inventory_date)'), DB::raw('MONTH(inventory_date)'))
            ->orderBy('year')
            ->orderBy('month')
            ->get()
            ->keyBy(fn($row) => $row->year . '-' . str_pad($row->month, 2, '0', STR_PAD_LEFT));

        $values = [];
        for ($i = $months - 1; $i >= 0; $i--) {
            $monthDate = $endDate->copy()->subMonths($i);
            $key = $monthDate->format('Y-m');
            $values[] = (float) ($monthlyData->get($key)?->total_issued ?? 0);
        }

        if (array_sum($values) === 0.0) {
            $monthColumns = [
                $item->month_1, $item->month_2, $item->month_3, $item->month_4,
                $item->month_5, $item->month_6, $item->month_7, $item->month_8,
                $item->month_9, $item->month_10, $item->month_11, $item->month_12,
            ];

            $hasAnyMonth = collect($monthColumns)->filter(fn($v) => $v !== null)->count() > 0;
            if ($hasAnyMonth) {
                $values = array_map(fn($v) => (float) ($v ?? 0), $monthColumns);
            } elseif ($item->monthly_consumption_last_12_months) {
                $raw = $item->monthly_consumption_last_12_months;
                if (is_string($raw)) {
                    $decoded = json_decode($raw, true);
                    if (is_array($decoded)) {
                        $values = $decoded;
                    }
                } elseif (is_array($raw)) {
                    $values = $raw;
                }
            } elseif ($item->average_consumption !== null && (float) $item->average_consumption > 0) {
                $values = array_fill(0, 12, (float) $item->average_consumption);
            }
        }

        return [
            'start_date' => $startDate->toDateString(),
            'end_date' => $endDate->toDateString(),
            'labels' => $labels,
            'keys' => $keys,
            'values' => $values,
        ];
    }

    public function getMonthlyDeliveriesBySourceSeries(Item $item, int $months = 12): array
    {
        $endDate = Carbon::today();
        $startDate = $endDate->copy()->subMonths($months - 1)->startOfMonth();

        $labels = [];
        $keys = [];
        for ($i = $months - 1; $i >= 0; $i--) {
            $d = $endDate->copy()->subMonths($i);
            $labels[] = $d->format('M Y');
            $keys[] = $d->format('Y-m');
        }

        $rows = Delivery::query()
            ->where('atc_code', $item->atc_code)
            ->whereBetween('delivery_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->selectRaw("YEAR(delivery_date) as year, MONTH(delivery_date) as month, COALESCE(source_type, CASE\n                WHEN delivery_source IS NULL THEN 'procurement'\n                WHEN LOWER(delivery_source) LIKE '%petty%cash%' THEN 'petty_cash'\n                WHEN LOWER(delivery_source) LIKE '%donation%' THEN 'donation'\n                WHEN LOWER(delivery_source) LIKE '%procurement%' THEN 'procurement'\n                ELSE 'procurement'\n            END) as src, SUM(quantity_received) as total_received")
            ->groupBy(DB::raw('YEAR(delivery_date)'), DB::raw('MONTH(delivery_date)'), 'src')
            ->orderBy('year')
            ->orderBy('month')
            ->get();

        $map = [];
        foreach ($rows as $r) {
            $key = $r->year . '-' . str_pad($r->month, 2, '0', STR_PAD_LEFT);
            $map[$key][$r->src] = (float) ($r->total_received ?? 0);
        }

        $series = [
            'procurement' => [],
            'petty_cash' => [],
            'donation' => [],
        ];

        for ($i = $months - 1; $i >= 0; $i--) {
            $monthDate = $endDate->copy()->subMonths($i);
            $key = $monthDate->format('Y-m');
            $series['procurement'][] = (float) ($map[$key]['procurement'] ?? 0);
            $series['petty_cash'][] = (float) ($map[$key]['petty_cash'] ?? 0);
            $series['donation'][] = (float) ($map[$key]['donation'] ?? 0);
        }

        return [
            'start_date' => $startDate->toDateString(),
            'end_date' => $endDate->toDateString(),
            'labels' => $labels,
            'keys' => $keys,
            'series' => $series,
        ];
    }

    public function computeVolatilityMetrics(Item $item, ?array $monthlyConsumption = null): array
    {
        $monthlyConsumption = $monthlyConsumption ?? $this->getMonthlyConsumptionSeries($item)['values'];

        $nonZero = array_values(array_filter($monthlyConsumption, fn($v) => (float) $v > 0));
        $nonZeroCount = count($nonZero);

        $minNonZero = (int) config('inventory.volatility.min_non_zero_months', 3);
        if ($nonZeroCount < $minNonZero) {
            return [
                'avg_monthly_consumption' => $nonZeroCount > 0 ? (float) (array_sum($nonZero) / $nonZeroCount) : 0.0,
                'std_dev' => null,
                'cv' => null,
                'volatility_class' => 'INSUFFICIENT_DATA',
                'non_zero_months' => $nonZeroCount,
            ];
        }

        $mean = (float) (array_sum($nonZero) / $nonZeroCount);
        $variance = 0.0;
        foreach ($nonZero as $v) {
            $variance += pow(((float) $v) - $mean, 2);
        }
        $variance = $variance / $nonZeroCount;
        $stdDev = (float) sqrt($variance);
        $cv = $mean > 0 ? ($stdDev / $mean) : null;

        $stableLt = (float) config('inventory.volatility.stable_cv_lt', 0.5);
        $variableLt = (float) config('inventory.volatility.variable_cv_lt', 1.0);

        $class = 'STABLE';
        if ($cv === null) {
            $class = 'INSUFFICIENT_DATA';
        } elseif ($cv < $stableLt) {
            $class = 'STABLE';
        } elseif ($cv < $variableLt) {
            $class = 'VARIABLE';
        } else {
            $class = 'HIGHLY_VOLATILE';
        }

        return [
            'avg_monthly_consumption' => $mean,
            'std_dev' => $stdDev,
            'cv' => $cv,
            'volatility_class' => $class,
            'non_zero_months' => $nonZeroCount,
        ];
    }

    public function computePettyCashDependency(Item $item, ?float $totalConsumption = null, ?float $pettyCashQty = null): array
    {
        if ($totalConsumption === null) {
            $totalConsumption = (float) array_sum($this->getMonthlyConsumptionSeries($item)['values']);
        }

        if ($pettyCashQty === null) {
            $endDate = Carbon::today();
            $startDate = $endDate->copy()->subMonths(11)->startOfMonth();

            $pettyCashQty = (float) Delivery::query()
                ->where('atc_code', $item->atc_code)
                ->where('source_type', 'petty_cash')
                ->whereBetween('delivery_date', [$startDate->toDateString(), $endDate->toDateString()])
                ->sum('quantity_received');
        }

        if ($totalConsumption <= 0) {
            return [
                'total_consumption' => $totalConsumption,
                'petty_cash_qty' => (float) $pettyCashQty,
                'petty_cash_ratio' => null,
                'petty_cash_class' => 'NO_CONSUMPTION',
            ];
        }

        $ratio = ((float) $pettyCashQty) / $totalConsumption;
        $lowLt = (float) config('inventory.petty_cash_dependency.low_lt', 0.10);
        $moderateLt = (float) config('inventory.petty_cash_dependency.moderate_lt', 0.30);

        $class = 'LOW';
        if ($ratio < $lowLt) {
            $class = 'LOW';
        } elseif ($ratio < $moderateLt) {
            $class = 'MODERATE';
        } else {
            $class = 'HIGH';
        }

        return [
            'total_consumption' => $totalConsumption,
            'petty_cash_qty' => (float) $pettyCashQty,
            'petty_cash_ratio' => $ratio,
            'petty_cash_class' => $class,
        ];
    }

    public function computeDonationUtilization(Item $item, ?float $totalConsumption = null, ?float $donationReceived = null): array
    {
        $endDate = Carbon::today();
        $startDate = $endDate->copy()->subMonths(11)->startOfMonth();

        if ($totalConsumption === null) {
            $totalConsumption = (float) array_sum($this->getMonthlyConsumptionSeries($item)['values']);
        }

        if ($donationReceived === null) {
            $donationReceived = (float) Delivery::query()
                ->where('atc_code', $item->atc_code)
                ->where('source_type', 'donation')
                ->whereBetween('delivery_date', [$startDate->toDateString(), $endDate->toDateString()])
                ->sum('quantity_received');
        }

        if ($donationReceived <= 0) {
            return [
                'donation_received' => (float) $donationReceived,
                'donation_consumed_proxy' => 0.0,
                'donation_utilization_ratio' => null,
                'avg_days_to_first_consumption' => null,
                'low_utilization_flag' => false,
            ];
        }

        if ($totalConsumption <= 0) {
            return [
                'donation_received' => (float) $donationReceived,
                'donation_consumed_proxy' => 0.0,
                'donation_utilization_ratio' => 0.0,
                'avg_days_to_first_consumption' => null,
                'low_utilization_flag' => true,
            ];
        }

        $donationConsumedProxy = (float) min($donationReceived, $totalConsumption);
        $ratio = $donationConsumedProxy / $donationReceived;

        $avgDays = $this->avgDaysFromDonationToFirstIssue($item, $startDate, $endDate);

        $lowRatioLt = (float) config('inventory.donation_utilization.low_utilization_ratio_lt', 0.50);
        $afterDays = (int) config('inventory.donation_utilization.low_utilization_after_days', 90);

        $lowFlag = false;
        if ($ratio < $lowRatioLt) {
            $oldestDonation = Delivery::query()
                ->where('atc_code', $item->atc_code)
                ->where('source_type', 'donation')
                ->whereBetween('delivery_date', [$startDate->toDateString(), $endDate->toDateString()])
                ->orderBy('delivery_date')
                ->value('delivery_date');

            if ($oldestDonation) {
                $ageDays = Carbon::parse($oldestDonation)->diffInDays($endDate);
                $lowFlag = $ageDays >= $afterDays;
            }
        }

        return [
            'donation_received' => (float) $donationReceived,
            'donation_consumed_proxy' => $donationConsumedProxy,
            'donation_utilization_ratio' => $ratio,
            'avg_days_to_first_consumption' => $avgDays,
            'low_utilization_flag' => $lowFlag,
        ];
    }

    public function getBehaviorSummary(Item $item): array
    {
        $consumptionSeries = $this->getMonthlyConsumptionSeries($item, 12);
        $deliveriesSeries = $this->getMonthlyDeliveriesBySourceSeries($item, 12);
        $expiredSeries = $this->getMonthlyExpiredSeries($item, 12);
        $forReplacementSeries = $this->getMonthlyForReplacementSeries($item, 12);

        $totalConsumption = (float) array_sum($consumptionSeries['values']);

        $vol = $this->computeVolatilityMetrics($item, $consumptionSeries['values']);
        $petty = $this->computePettyCashDependency($item, $totalConsumption);
        $don = $this->computeDonationUtilization($item, $totalConsumption);
        $expired = $this->computeExpiredMetrics($item);
        $replacement = $this->computeReplacementMetrics($item);

        $flags = [];
        if (($vol['volatility_class'] ?? null) === 'HIGHLY_VOLATILE') {
            $flags[] = 'HIGH_VOLATILITY';
        }
        if (($petty['petty_cash_class'] ?? null) === 'HIGH') {
            $flags[] = 'HIGH_PETTY_CASH';
        }
        if (($don['low_utilization_flag'] ?? false) === true) {
            $flags[] = 'LOW_DONATION_UTILIZATION';
        }
        if (($expired['high_expiry_flag'] ?? false) === true) {
            $flags[] = 'HIGH_EXPIRY_RATE';
        }
        if (($replacement['slow_replacement_flag'] ?? false) === true) {
            $flags[] = 'SLOW_REPLACEMENT';
        }
        if (($replacement['low_fulfillment_flag'] ?? false) === true) {
            $flags[] = 'LOW_FULFILLMENT_RATE';
        }

        return [
            'item_code' => $item->item_code,
            'atc_code' => $item->atc_code,
            'medicine_name' => $item->molecule ?? $item->name,
            'monthly_consumption' => $consumptionSeries,
            'monthly_deliveries_by_source' => $deliveriesSeries,
            'monthly_expired' => $expiredSeries,
            'monthly_for_replacement' => $forReplacementSeries,
            'metrics' => [
                'avg_monthly_consumption' => $vol['avg_monthly_consumption'],
                'std_dev' => $vol['std_dev'],
                'cv' => $vol['cv'],
                'volatility_class' => $vol['volatility_class'],
                'non_zero_months' => $vol['non_zero_months'],
                'petty_cash_ratio' => $petty['petty_cash_ratio'],
                'petty_cash_class' => $petty['petty_cash_class'],
                'donation_utilization_ratio' => $don['donation_utilization_ratio'],
                'avg_days_donation_to_first_consumption' => $don['avg_days_to_first_consumption'],
                'total_expired_12m' => $expired['total_expired'],
                'expiry_rate' => $expired['expiry_rate'],
                'total_for_replacement_12m' => $replacement['total_for_replacement'],
                'replacement_fulfillment_rate' => $replacement['fulfillment_rate'],
                'avg_replacement_lag_days' => $replacement['avg_lag_days'],
            ],
            'flags' => $flags,
        ];
    }

    /**
     * Get monthly expired quantities for an item.
     */
    public function getMonthlyExpiredSeries(Item $item, int $months = 12): array
    {
        $endDate = Carbon::today();
        $startDate = $endDate->copy()->subMonths($months - 1)->startOfMonth();

        $labels = [];
        $keys = [];
        for ($i = $months - 1; $i >= 0; $i--) {
            $d = $endDate->copy()->subMonths($i);
            $labels[] = $d->format('M Y');
            $keys[] = $d->format('Y-m');
        }

        $monthlyData = DailyInventory::query()
            ->where('atc_code', $item->atc_code)
            ->whereBetween('inventory_date', [$startDate, $endDate])
            ->selectRaw('YEAR(inventory_date) as year, MONTH(inventory_date) as month, SUM(expired_quantity) as total_expired')
            ->groupBy(DB::raw('YEAR(inventory_date)'), DB::raw('MONTH(inventory_date)'))
            ->orderBy('year')
            ->orderBy('month')
            ->get()
            ->keyBy(fn($row) => $row->year . '-' . str_pad($row->month, 2, '0', STR_PAD_LEFT));

        $values = [];
        for ($i = $months - 1; $i >= 0; $i--) {
            $monthDate = $endDate->copy()->subMonths($i);
            $key = $monthDate->format('Y-m');
            $values[] = (int) ($monthlyData->get($key)?->total_expired ?? 0);
        }

        return [
            'labels' => $labels,
            'keys' => $keys,
            'values' => $values,
        ];
    }

    /**
     * Compute expired metrics for an item.
     */
    public function computeExpiredMetrics(Item $item, int $months = 12): array
    {
        $endDate = Carbon::today();
        $startDate = $endDate->copy()->subMonths($months)->startOfMonth();

        $data = DailyInventory::where('atc_code', $item->atc_code)
            ->whereBetween('inventory_date', [$startDate, $endDate])
            ->selectRaw('SUM(expired_quantity) as total_expired')
            ->selectRaw('SUM(issued_quantity) as total_issued')
            ->first();

        $totalExpired = (int) ($data->total_expired ?? 0);
        $totalIssued = (int) ($data->total_issued ?? 0);
        $totalOutflow = $totalExpired + $totalIssued;

        $expiryRate = $totalOutflow > 0 ? round(($totalExpired / $totalOutflow) * 100, 2) : 0;
        $highExpiryThreshold = (float) config('inventory.expiry.high_rate_threshold', 5.0);

        return [
            'total_expired' => $totalExpired,
            'total_issued' => $totalIssued,
            'total_outflow' => $totalOutflow,
            'expiry_rate' => $expiryRate,
            'high_expiry_flag' => $expiryRate >= $highExpiryThreshold && $totalExpired > 0,
        ];
    }

    /**
     * Get monthly for_replacement quantities for an item.
     */
    public function getMonthlyForReplacementSeries(Item $item, int $months = 12): array
    {
        $endDate = Carbon::today();
        $startDate = $endDate->copy()->subMonths($months - 1)->startOfMonth();

        $labels = [];
        $keys = [];
        for ($i = $months - 1; $i >= 0; $i--) {
            $d = $endDate->copy()->subMonths($i);
            $labels[] = $d->format('M Y');
            $keys[] = $d->format('Y-m');
        }

        $monthlyData = DailyInventory::query()
            ->where('atc_code', $item->atc_code)
            ->whereBetween('inventory_date', [$startDate, $endDate])
            ->selectRaw('YEAR(inventory_date) as year, MONTH(inventory_date) as month, SUM(for_replacement_quantity) as total')
            ->groupBy(DB::raw('YEAR(inventory_date)'), DB::raw('MONTH(inventory_date)'))
            ->orderBy('year')
            ->orderBy('month')
            ->get()
            ->keyBy(fn($row) => $row->year . '-' . str_pad($row->month, 2, '0', STR_PAD_LEFT));

        $values = [];
        for ($i = $months - 1; $i >= 0; $i--) {
            $monthDate = $endDate->copy()->subMonths($i);
            $key = $monthDate->format('Y-m');
            $values[] = (int) ($monthlyData->get($key)?->total ?? 0);
        }

        return [
            'labels' => $labels,
            'keys' => $keys,
            'values' => $values,
        ];
    }

    /**
     * Compute replacement metrics for an item.
     */
    public function computeReplacementMetrics(Item $item, int $months = 12): array
    {
        $endDate = Carbon::today();
        $startDate = $endDate->copy()->subMonths($months)->startOfMonth();

        // Total for_replacement from daily inventories
        $totalForReplacement = (int) DailyInventory::where('atc_code', $item->atc_code)
            ->whereBetween('inventory_date', [$startDate, $endDate])
            ->sum('for_replacement_quantity');

        // Replacement request metrics
        $requests = \App\Models\ReplacementRequest::where('item_id', $item->atc_code)
            ->whereBetween('request_date', [$startDate, $endDate])
            ->get();

        $totalRequested = $requests->sum('quantity_requested');
        $totalFulfilled = $requests->sum('quantity_fulfilled');
        $fulfillmentRate = $totalRequested > 0 ? round(($totalFulfilled / $totalRequested) * 100, 2) : null;

        // Average lag days
        $avgLag = \App\Models\ReplacementFulfillment::where('item_id', $item->atc_code)
            ->whereBetween('fulfillment_date', [$startDate, $endDate])
            ->avg('lag_days');

        $slowReplacementThreshold = 30;
        $lowFulfillmentThreshold = 80;

        return [
            'total_for_replacement' => $totalForReplacement,
            'total_requested' => (int) $totalRequested,
            'total_fulfilled' => (int) $totalFulfilled,
            'fulfillment_rate' => $fulfillmentRate,
            'avg_lag_days' => $avgLag !== null ? round($avgLag, 1) : null,
            'slow_replacement_flag' => $avgLag !== null && $avgLag >= $slowReplacementThreshold,
            'low_fulfillment_flag' => $fulfillmentRate !== null && $fulfillmentRate < $lowFulfillmentThreshold && $totalRequested > 0,
        ];
    }

    public function getAllItemsBehaviorSummary(): array
    {
        $endDate = Carbon::today();
        $startDate = $endDate->copy()->subMonths(11)->startOfMonth();

        $items = Item::query()
            ->where('is_active', true)
            ->orderBy('molecule')
            ->orderBy('name')
            ->get(['item_code', 'atc_code', 'molecule', 'name', 'month_1', 'month_2', 'month_3', 'month_4', 'month_5', 'month_6', 'month_7', 'month_8', 'month_9', 'month_10', 'month_11', 'month_12', 'monthly_consumption_last_12_months', 'average_consumption']);

        $consumptionRows = DailyInventory::query()
            ->whereBetween('inventory_date', [$startDate, $endDate])
            ->selectRaw('atc_code, YEAR(inventory_date) as year, MONTH(inventory_date) as month, SUM(issued_quantity) as total_issued')
            ->groupBy('atc_code', DB::raw('YEAR(inventory_date)'), DB::raw('MONTH(inventory_date)'))
            ->get();

        $consumptionMap = [];
        foreach ($consumptionRows as $r) {
            $key = $r->year . '-' . str_pad($r->month, 2, '0', STR_PAD_LEFT);
            $consumptionMap[$r->atc_code][$key] = (float) ($r->total_issued ?? 0);
        }

        $pettyMap = Delivery::query()
            ->where('source_type', 'petty_cash')
            ->whereBetween('delivery_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->selectRaw('atc_code, SUM(quantity_received) as qty')
            ->groupBy('atc_code')
            ->pluck('qty', 'atc_code')
            ->map(fn($v) => (float) $v)
            ->toArray();

        $donationMap = Delivery::query()
            ->where('source_type', 'donation')
            ->whereBetween('delivery_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->selectRaw('atc_code, SUM(quantity_received) as qty')
            ->groupBy('atc_code')
            ->pluck('qty', 'atc_code')
            ->map(fn($v) => (float) $v)
            ->toArray();

        $expiredMap = DailyInventory::query()
            ->whereBetween('inventory_date', [$startDate, $endDate])
            ->selectRaw('atc_code, SUM(expired_quantity) as total_expired, SUM(issued_quantity) as total_issued')
            ->groupBy('atc_code')
            ->get()
            ->keyBy('atc_code');

        $highExpiryThreshold = (float) config('inventory.expiry.high_rate_threshold', 5.0);

        $monthKeys = [];
        for ($i = 11; $i >= 0; $i--) {
            $monthKeys[] = $endDate->copy()->subMonths($i)->format('Y-m');
        }

        $rows = [];
        foreach ($items as $item) {
            $months = [];
            foreach ($monthKeys as $k) {
                $months[] = (float) ($consumptionMap[$item->atc_code][$k] ?? 0);
            }

            if (array_sum($months) === 0.0) {
                $monthColumns = [
                    $item->month_1, $item->month_2, $item->month_3, $item->month_4,
                    $item->month_5, $item->month_6, $item->month_7, $item->month_8,
                    $item->month_9, $item->month_10, $item->month_11, $item->month_12,
                ];

                $hasAnyMonth = collect($monthColumns)->filter(fn($v) => $v !== null)->count() > 0;
                if ($hasAnyMonth) {
                    $months = array_map(fn($v) => (float) ($v ?? 0), $monthColumns);
                } elseif ($item->monthly_consumption_last_12_months) {
                    $raw = $item->monthly_consumption_last_12_months;
                    if (is_string($raw)) {
                        $decoded = json_decode($raw, true);
                        if (is_array($decoded)) {
                            $months = $decoded;
                        }
                    } elseif (is_array($raw)) {
                        $months = $raw;
                    }
                } elseif ($item->average_consumption !== null && (float) $item->average_consumption > 0) {
                    $months = array_fill(0, 12, (float) $item->average_consumption);
                }
            }

            $totalConsumption = (float) array_sum($months);
            $vol = $this->computeVolatilityMetrics($item, $months);

            $pettyQty = (float) ($pettyMap[$item->atc_code] ?? 0);
            $petty = $this->computePettyCashDependency($item, $totalConsumption, $pettyQty);

            $donationReceived = (float) ($donationMap[$item->atc_code] ?? 0);
            $don = $this->computeDonationUtilization($item, $totalConsumption, $donationReceived);

            // Expired metrics
            $expiredData = $expiredMap->get($item->atc_code);
            $totalExpired = (int) ($expiredData->total_expired ?? 0);
            $totalIssuedForExpiry = (int) ($expiredData->total_issued ?? 0);
            $totalOutflow = $totalExpired + $totalIssuedForExpiry;
            $expiryRate = $totalOutflow > 0 ? round(($totalExpired / $totalOutflow) * 100, 2) : 0;
            $highExpiryFlag = $expiryRate >= $highExpiryThreshold && $totalExpired > 0;

            $flags = [];
            if (($vol['volatility_class'] ?? null) === 'HIGHLY_VOLATILE') {
                $flags[] = 'HIGH_VOLATILITY';
            }
            if (($petty['petty_cash_class'] ?? null) === 'HIGH') {
                $flags[] = 'HIGH_PETTY_CASH';
            }
            if (($don['low_utilization_flag'] ?? false) === true) {
                $flags[] = 'LOW_DONATION_UTILIZATION';
            }
            if ($highExpiryFlag) {
                $flags[] = 'HIGH_EXPIRY_RATE';
            }

            $rows[] = [
                'item_code' => $item->item_code,
                'atc_code' => $item->atc_code,
                'medicine_name' => $item->molecule ?? $item->name,
                'avg_monthly_consumption' => $vol['avg_monthly_consumption'],
                'std_dev' => $vol['std_dev'],
                'cv' => $vol['cv'],
                'volatility_class' => $vol['volatility_class'],
                'petty_cash_ratio' => $petty['petty_cash_ratio'],
                'donation_utilization_ratio' => $don['donation_utilization_ratio'],
                'total_expired_12m' => $totalExpired,
                'expiry_rate' => $expiryRate,
                'flags' => $flags,
            ];
        }

        usort($rows, function ($a, $b) {
            $rank = [
                'HIGHLY_VOLATILE' => 0,
                'VARIABLE' => 1,
                'STABLE' => 2,
                'INSUFFICIENT_DATA' => 3,
            ];
            $ra = $rank[$a['volatility_class']] ?? 99;
            $rb = $rank[$b['volatility_class']] ?? 99;
            if ($ra !== $rb) {
                return $ra <=> $rb;
            }
            return ($b['cv'] ?? -1) <=> ($a['cv'] ?? -1);
        });

        return $rows;
    }

    protected function avgDaysFromDonationToFirstIssue(Item $item, Carbon $startDate, Carbon $endDate): ?float
    {
        $donations = Delivery::query()
            ->where('atc_code', $item->atc_code)
            ->where('source_type', 'donation')
            ->whereBetween('delivery_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->orderBy('delivery_date')
            ->get(['delivery_date']);

        if ($donations->isEmpty()) {
            return null;
        }

        $diffs = [];
        foreach ($donations as $don) {
            $deliveryDate = Carbon::parse($don->delivery_date)->startOfDay();

            $firstIssue = DailyInventory::query()
                ->where('atc_code', $item->atc_code)
                ->where('issued_quantity', '>', 0)
                ->whereDate('inventory_date', '>=', $deliveryDate->toDateString())
                ->orderBy('inventory_date')
                ->value('inventory_date');

            if ($firstIssue) {
                $diffs[] = $deliveryDate->diffInDays(Carbon::parse($firstIssue));
            }
        }

        if (count($diffs) === 0) {
            return null;
        }

        return array_sum($diffs) / count($diffs);
    }
}
