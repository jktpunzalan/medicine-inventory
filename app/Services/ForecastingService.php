<?php

namespace App\Services;

use App\DTOs\ForecastResult;
use App\Models\Delivery;
use App\Models\DailyInventory;
use App\Models\ForecastSetting;
use App\Models\Item;
use App\Models\MonthlyConsumption;
use App\Models\ProcurementLine;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ForecastingService
{
    const LEAD_TIME_MONTHS = 3;
    const TARGET_MONTHS = 3;
    const FAST_MOVER_TOP_PERCENT = 20;
    const MOS_CRITICAL_THRESHOLD = 3; // Less than lead time

    public function settings(): array
    {
        $s = ForecastSetting::query()->first();

        return [
            'lead_time_months' => (int) ($s?->lead_time_months ?? self::LEAD_TIME_MONTHS),
            'safety_stock_months' => (int) ($s?->safety_stock_months ?? 1),
            'target_months' => (int) ($s?->target_months ?? self::TARGET_MONTHS),
        ];
    }

    public function getObservedLeadTimeDays(string $atcCode, int $limit = 20, int $minCount = 3): ?float
    {
        if (!Schema::hasTable('procurement_lines') || !Schema::hasTable('procurement_batches')) {
            return null;
        }

        $rows = ProcurementLine::query()
            ->join('procurement_batches', 'procurement_batches.id', '=', 'procurement_lines.procurement_batch_id')
            ->where('procurement_lines.item_id', $atcCode)
            ->where('procurement_lines.outcome_status', 'awarded')
            ->whereNotNull('procurement_lines.end_date')
            ->whereNotNull('procurement_batches.started_at')
            ->orderByDesc('procurement_batches.started_at')
            ->limit($limit)
            ->selectRaw('DATEDIFF(procurement_lines.end_date, DATE(procurement_batches.started_at)) as lead_days')
            ->get();

        $leadDays = $rows
            ->pluck('lead_days')
            ->filter(fn($v) => $v !== null)
            ->map(fn($v) => (float) $v)
            ->filter(fn($v) => $v >= 0)
            ->values();

        if ($leadDays->count() < $minCount) {
            return null;
        }

        return $leadDays->avg();
    }

    public function leadTimeDaysToMonths(float $days): int
    {
        $months = (int) ceil($days / 30);
        return max(1, $months);
    }

    /**
     * Compute non-zero mean from an array of monthly values.
     */
    public function computeNonZeroMean(array $months): float
    {
        $nonZeroValues = array_filter($months, fn($v) => ((float) $v) > 0);
        $count = count($nonZeroValues);
        
        if ($count === 0) {
            return 0.0;
        }
        
        return array_sum($nonZeroValues) / $count;
    }

    /**
     * Get monthly consumption data for an item from daily_inventories.
     * Returns an array of 12 values for the last 12 calendar months.
     */
    public function getMonthlyConsumptionFromInventory(string $atcCode, ?Carbon $endDate = null): array
    {
        $endDate = $endDate ?? Carbon::today();
        $startDate = $endDate->copy()->subMonths(11)->startOfMonth();

        $monthlyData = DailyInventory::where('atc_code', $atcCode)
            ->whereBetween('inventory_date', [$startDate, $endDate])
            ->selectRaw('YEAR(inventory_date) as year, MONTH(inventory_date) as month, SUM(issued_quantity) as total_issued')
            ->groupBy(DB::raw('YEAR(inventory_date)'), DB::raw('MONTH(inventory_date)'))
            ->orderBy('year')
            ->orderBy('month')
            ->get()
            ->keyBy(fn($row) => $row->year . '-' . str_pad($row->month, 2, '0', STR_PAD_LEFT));

        // Build array for last 12 months
        $result = [];
        for ($i = 11; $i >= 0; $i--) {
            $monthDate = $endDate->copy()->subMonths($i);
            $key = $monthDate->format('Y-m');
            $result[] = (float) ($monthlyData->get($key)?->total_issued ?? 0);
        }

        return $result;
    }

    /**
     * Get monthly consumption for an item from the monthly_consumptions table.
     * Returns an array of 12 values for the last 12 calendar months.
     */
    public function getMonthlyConsumptionFromMonthlyTable(string $atcCode, ?Carbon $endDate = null): array
    {
        $endDate = $endDate ?? Carbon::today();

        $monthKeys = [];
        for ($i = 11; $i >= 0; $i--) {
            $monthKeys[] = $endDate->copy()->subMonths($i)->format('Y-m');
        }

        $start = Carbon::parse($monthKeys[0] . '-01')->startOfMonth();
        $end = $endDate->copy()->endOfMonth();

        $rows = MonthlyConsumption::query()
            ->where('atc_code', $atcCode)
            ->whereBetween(DB::raw("STR_TO_DATE(CONCAT(year,'-',LPAD(month,2,'0'),'-01'), '%Y-%m-%d')"), [$start->toDateString(), $end->toDateString()])
            ->get(['year', 'month', 'monthly_consumption']);

        $map = [];
        foreach ($rows as $r) {
            $key = (int) $r->year . '-' . str_pad((string) (int) $r->month, 2, '0', STR_PAD_LEFT);
            $map[$key] = (float) ($r->monthly_consumption ?? 0);
        }

        $values = [];
        foreach ($monthKeys as $key) {
            $values[] = (float) ($map[$key] ?? 0);
        }

        return $values;
    }

    public function getMonthlyPettyCashFromDeliveries(string $atcCode, ?Carbon $endDate = null): array
    {
        $endDate = $endDate ?? Carbon::today();
        $startDate = $endDate->copy()->subMonths(11)->startOfMonth();

        $monthlyData = Delivery::where('atc_code', $atcCode)
            ->where('source_type', 'petty_cash')
            ->whereBetween('delivery_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->selectRaw('YEAR(delivery_date) as year, MONTH(delivery_date) as month, SUM(quantity_received) as total_received')
            ->groupBy(DB::raw('YEAR(delivery_date)'), DB::raw('MONTH(delivery_date)'))
            ->orderBy('year')
            ->orderBy('month')
            ->get()
            ->keyBy(fn($row) => $row->year . '-' . str_pad($row->month, 2, '0', STR_PAD_LEFT));

        $result = [];
        for ($i = 11; $i >= 0; $i--) {
            $monthDate = $endDate->copy()->subMonths($i);
            $key = $monthDate->format('Y-m');
            $result[] = (float) ($monthlyData->get($key)?->total_received ?? 0);
        }

        return $result;
    }

    /**
     * Get monthly deliveries (received_quantity) for an item.
     */
    public function getMonthlyDeliveriesFromInventory(string $atcCode, ?Carbon $endDate = null): array
    {
        $endDate = $endDate ?? Carbon::today();
        $startDate = $endDate->copy()->subMonths(11)->startOfMonth();

        // Prefer deliveries table (warehouse delivery transactions)
        $monthlyData = Delivery::where('atc_code', $atcCode)
            ->where(function ($q) {
                $q->whereNull('source_type')
                  ->orWhere('source_type', '!=', 'petty_cash');
            })
            ->whereBetween('delivery_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->selectRaw('YEAR(delivery_date) as year, MONTH(delivery_date) as month, SUM(quantity_received) as total_received')
            ->groupBy(DB::raw('YEAR(delivery_date)'), DB::raw('MONTH(delivery_date)'))
            ->orderBy('year')
            ->orderBy('month')
            ->get()
            ->keyBy(fn($row) => $row->year . '-' . str_pad($row->month, 2, '0', STR_PAD_LEFT));

        // Backward compatibility: if there are no delivery rows at all for the range,
        // fallback to daily_inventories received_quantity.
        if ($monthlyData->count() === 0) {
            $monthlyData = DailyInventory::where('atc_code', $atcCode)
                ->whereBetween('inventory_date', [$startDate, $endDate])
                ->selectRaw('YEAR(inventory_date) as year, MONTH(inventory_date) as month, SUM(received_quantity) as total_received')
                ->groupBy(DB::raw('YEAR(inventory_date)'), DB::raw('MONTH(inventory_date)'))
                ->orderBy('year')
                ->orderBy('month')
                ->get()
                ->keyBy(fn($row) => $row->year . '-' . str_pad($row->month, 2, '0', STR_PAD_LEFT));
        }

        $result = [];
        for ($i = 11; $i >= 0; $i--) {
            $monthDate = $endDate->copy()->subMonths($i);
            $key = $monthDate->format('Y-m');
            $result[] = (float) ($monthlyData->get($key)?->total_received ?? 0);
        }

        return $result;
    }

    /**
     * Get month labels for the last 12 months.
     */
    public function getMonthLabels(?Carbon $endDate = null): array
    {
        $endDate = $endDate ?? Carbon::today();
        $labels = [];
        
        for ($i = 11; $i >= 0; $i--) {
            $monthDate = $endDate->copy()->subMonths($i);
            $labels[] = $monthDate->format('M Y');
        }

        return $labels;
    }

    public function getMonthKeys(?Carbon $endDate = null): array
    {
        $endDate = $endDate ?? Carbon::today();
        $keys = [];

        for ($i = 11; $i >= 0; $i--) {
            $monthDate = $endDate->copy()->subMonths($i);
            $keys[] = $monthDate->format('Y-m');
        }

        return $keys;
    }

    public function getProcurementDeliveryMarkers(string $atcCode, Carbon $startDate, Carbon $endDate): array
    {
        $rows = Delivery::where('atc_code', $atcCode)
            ->where(function ($q) {
                $q->where('source_type', 'procurement')
                  ->orWhere(function ($q2) {
                      $q2->whereNull('source_type')
                         ->whereNotNull('delivery_source')
                         ->whereRaw("LOWER(delivery_source) LIKE '%procurement%'");
                  })
                  ->orWhere(function ($q2) {
                      $q2->whereNull('source_type')
                         ->whereNull('delivery_source');
                  });
            })
            ->whereBetween('delivery_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->orderBy('delivery_date')
            ->get(['delivery_date']);

        $byMonth = [];
        foreach ($rows as $row) {
            $key = Carbon::parse($row->delivery_date)->format('Y-m');
            if (!array_key_exists($key, $byMonth)) {
                $byMonth[$key] = Carbon::parse($row->delivery_date)->format('Y-m-d');
            }
        }

        $markers = [];
        foreach ($byMonth as $monthKey => $date) {
            $markers[] = [
                'month_key' => $monthKey,
                'date' => $date,
            ];
        }

        return $markers;
    }

    public function getProcurementStartMarkers(Item $item, Carbon $startDate, Carbon $endDate): array
    {
        if (!Schema::hasTable('procurement_lines') || !Schema::hasTable('procurement_batches')) {
            return [];
        }

        $rows = ProcurementLine::query()
            ->join('procurement_batches', 'procurement_batches.id', '=', 'procurement_lines.procurement_batch_id')
            ->where('procurement_lines.item_id', $item->atc_code)
            ->whereNotNull('procurement_batches.started_at')
            ->whereBetween(DB::raw('DATE(procurement_batches.started_at)'), [$startDate->toDateString(), $endDate->toDateString()])
            ->orderBy('procurement_batches.started_at')
            ->get(['procurement_batches.started_at as started_at']);

        $byMonth = [];
        foreach ($rows as $row) {
            $key = Carbon::parse($row->started_at)->format('Y-m');
            if (!array_key_exists($key, $byMonth)) {
                $byMonth[$key] = Carbon::parse($row->started_at)->format('Y-m-d');
            }
        }

        $markers = [];
        foreach ($byMonth as $monthKey => $date) {
            $markers[] = [
                'month_key' => $monthKey,
                'date' => $date,
            ];
        }

        return $markers;
    }

    /**
     * Compute forecast for a single item.
     */
    public function forecastForItem(Item $item, ?array $monthlyConsumption = null): ForecastResult
    {
        // Prefer monthly_consumptions table, then fallback to daily_inventories, then legacy stored fields
        $basis = 'DERIVED';
        if ($monthlyConsumption === null) {
            $monthlyConsumption = $this->getMonthlyConsumptionFromMonthlyTable($item->atc_code);

            if (array_sum($monthlyConsumption) > 0.0) {
                $basis = 'MONTHLY_UPLOAD';
            }

            if (array_sum($monthlyConsumption) === 0.0) {
                $monthlyConsumption = $this->getMonthlyConsumptionFromInventory($item->atc_code);

                if (array_sum($monthlyConsumption) > 0.0) {
                    $basis = 'ISSUED_FROM_LOGS';
                }
            }
            
            // If no data from daily_inventories, check if item has stored month_1..month_12 values
            if (array_sum($monthlyConsumption) === 0.0) {
                $basis = 'MASTERLIST_MONTH_COLUMNS';
                $monthColumns = [
                    $item->month_1, $item->month_2, $item->month_3, $item->month_4,
                    $item->month_5, $item->month_6, $item->month_7, $item->month_8,
                    $item->month_9, $item->month_10, $item->month_11, $item->month_12,
                ];

                $hasAnyMonth = collect($monthColumns)->filter(fn($v) => $v !== null)->count() > 0;
                if ($hasAnyMonth) {
                    $monthlyConsumption = array_map(fn($v) => (float) ($v ?? 0), $monthColumns);
                } elseif ($item->monthly_consumption_last_12_months) {
                    $basis = 'LEGACY_JSON';
                    // Backward compatibility: support JSON array stored in monthly_consumption_last_12_months
                    $raw = $item->monthly_consumption_last_12_months;
                    if (is_string($raw)) {
                        $decoded = json_decode($raw, true);
                        if (is_array($decoded)) {
                            $monthlyConsumption = $decoded;
                        }
                    } elseif (is_array($raw)) {
                        $monthlyConsumption = $raw;
                    }
                }
            }
        }

        $settings = $this->settings();
        $observedLeadTimeDays = $this->getObservedLeadTimeDays($item->atc_code);
        if ($observedLeadTimeDays !== null) {
            $settings['lead_time_months'] = $this->leadTimeDaysToMonths($observedLeadTimeDays);
        }
        return ForecastResult::fromItem($item, $monthlyConsumption, $settings, $basis);
    }

    /**
     * Get all items with their forecast data.
     */
    public function getAllForecasts(): Collection
    {
        return Item::with('latestInventory')
            ->where('is_active', true)
            ->get()
            ->map(fn(Item $item) => $this->forecastForItem($item));
    }

    /**
     * Get items that need reordering now (ReorderNow = true).
     */
    public function getDashboardProcurementList(?string $search = null, ?string $category = null): Collection
    {
        $query = Item::with('latestInventory')->where('is_active', true);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('molecule', 'like', "%{$search}%")
                  ->orWhere('name', 'like', "%{$search}%")
                  ->orWhere('atc_code', 'like', "%{$search}%");
            });
        }

        if ($category) {
            $query->where('category', $category);
        }

        return $query->get()
            ->map(fn(Item $item) => $this->forecastForItem($item))
            ->filter(fn(ForecastResult $f) => $f->reorderNow)
            ->sortBy('monthsOfStock')
            ->values();
    }

    /**
     * Get fast-moving items (top 20% by forecast monthly consumption).
     */
    public function getFastMovingList(): Collection
    {
        $allForecasts = $this->getAllForecasts()
            ->filter(fn(ForecastResult $f) => $f->forecastMonthly > 0)
            ->sortByDesc('forecastMonthly')
            ->values();

        $count = $allForecasts->count();
        $topCount = max(1, (int) ceil($count * (self::FAST_MOVER_TOP_PERCENT / 100)));

        $fastMovers = $allForecasts->take($topCount);

        // Add last delivery date for each
        return $fastMovers->map(function (ForecastResult $forecast) {
            $lastDelivery = Delivery::where('atc_code', $forecast->atcCode)
                ->orderByDesc('delivery_date')
                ->orderByDesc('created_at')
                ->first();

            if (!$lastDelivery) {
                $lastDelivery = DailyInventory::where('atc_code', $forecast->atcCode)
                    ->where('received_quantity', '>', 0)
                    ->orderByDesc('inventory_date')
                    ->first();
            }

            $mosStatus = 'OK';
            if ($forecast->monthsOfStock !== null) {
                if ($forecast->monthsOfStock <= 1) {
                    $mosStatus = 'Critical';
                } elseif ($forecast->monthsOfStock <= self::MOS_CRITICAL_THRESHOLD) {
                    $mosStatus = 'Watch';
                }
            } elseif ($forecast->onHand <= 0) {
                $mosStatus = 'Critical';
            }

            return [
                'forecast' => $forecast,
                'last_delivery_date' => $lastDelivery?->delivery_date?->format('Y-m-d') ?? $lastDelivery?->inventory_date?->format('Y-m-d'),
                'mos_status' => $mosStatus,
            ];
        });
    }

    /**
     * Get items with demand spikes in a specific month (1-12).
     */
    public function getDemandByMonth(int $monthIndex): Collection
    {
        if ($monthIndex < 1 || $monthIndex > 12) {
            return collect();
        }

        // Month index is 1-based, array is 0-based
        $arrayIndex = $monthIndex - 1;

        return Item::with('latestInventory')
            ->where('is_active', true)
            ->get()
            ->map(function (Item $item) use ($arrayIndex) {
                $consumption = $this->getMonthlyConsumptionFromInventory($item->atc_code);
                
                // Fallback to stored Month 1..Month 12 values if no inventory data
                if (array_sum($consumption) === 0.0) {
                    $monthColumns = [
                        $item->month_1, $item->month_2, $item->month_3, $item->month_4,
                        $item->month_5, $item->month_6, $item->month_7, $item->month_8,
                        $item->month_9, $item->month_10, $item->month_11, $item->month_12,
                    ];

                    $hasAnyMonth = collect($monthColumns)->filter(fn($v) => $v !== null)->count() > 0;
                    if ($hasAnyMonth) {
                        $consumption = array_map(fn($v) => (float) ($v ?? 0), $monthColumns);
                    } elseif ($item->monthly_consumption_last_12_months) {
                        // Backward compatibility: support JSON array stored in monthly_consumption_last_12_months
                        $raw = $item->monthly_consumption_last_12_months;
                        if (is_string($raw)) {
                            $decoded = json_decode($raw, true);
                            $consumption = is_array($decoded) ? $decoded : [];
                        } elseif (is_array($raw)) {
                            $consumption = $raw;
                        }
                    }
                }

                $consumption = array_pad(array_slice((array) $consumption, 0, 12), 12, 0.0);
                $consumption = array_map(fn($v) => (float) ($v ?? 0), $consumption);

                $nonZeroMean = $this->computeNonZeroMean($consumption);
                $monthValue = $consumption[$arrayIndex] ?? 0;
                
                // Spike threshold: max of (nonZeroMean * 1.5, 1)
                $spikeThreshold = max($nonZeroMean * 1.5, 1);
                $isSpike = $monthValue >= $spikeThreshold;

                return [
                    'atc_code' => $item->atc_code,
                    'generic_name' => $item->molecule ?? $item->name,
                    'unit' => $item->unit,
                    'month_consumption' => $monthValue,
                    'non_zero_mean' => round($nonZeroMean, 2),
                    'spike_threshold' => round($spikeThreshold, 2),
                    'is_spike' => $isSpike,
                ];
            })
            ->filter(fn($data) => $data['is_spike'])
            ->sortByDesc('month_consumption')
            ->values();
    }

    /**
     * Calculate projected procurement date.
     */
    public function getProjectedProcurementDate(ForecastResult $forecast): ?Carbon
    {
        if ($forecast->reorderNow) {
            return Carbon::today();
        }

        if ($forecast->forecastMonthly <= 0) {
            return null;
        }

        $monthsUntilRop = ($forecast->onHand - $forecast->reorderPoint) / $forecast->forecastMonthly;
        
        if ($monthsUntilRop <= 0) {
            return Carbon::today();
        }

        return Carbon::today()->addMonths((int) ceil($monthsUntilRop));
    }

    /**
     * Calculate projected stockout date.
     */
    public function getProjectedStockoutDate(ForecastResult $forecast): ?Carbon
    {
        if ($forecast->forecastMonthly <= 0) {
            return null;
        }

        if ($forecast->onHand <= 0) {
            return Carbon::today();
        }

        $monthsUntilStockout = $forecast->onHand / $forecast->forecastMonthly;

        return Carbon::today()->addMonths((int) floor($monthsUntilStockout));
    }

    /**
     * Get detailed analytics for a single item.
     */
    public function getItemAnalytics(Item $item): array
    {
        $endDate = Carbon::today();
        $startDate = $endDate->copy()->subMonths(11)->startOfMonth();

        $monthlyConsumption = $this->getMonthlyConsumptionFromMonthlyTable($item->atc_code, $endDate);
        if (array_sum($monthlyConsumption) === 0.0) {
            $monthlyConsumption = $this->getMonthlyConsumptionFromInventory($item->atc_code, $endDate);
        }
        $monthlyDeliveries = $this->getMonthlyDeliveriesFromInventory($item->atc_code, $endDate);
        $monthlyPettyCash = $this->getMonthlyPettyCashFromDeliveries($item->atc_code, $endDate);
        $monthlyExpired = $this->getMonthlyExpiredFromInventory($item->atc_code, $endDate);
        $monthlyForReplacement = $this->getMonthlyForReplacementFromInventory($item->atc_code, $endDate);
        $monthlyReplacementDeliveries = $this->getMonthlyReplacementDeliveriesFromDeliveries($item->atc_code, $endDate);
        $monthLabels = $this->getMonthLabels($endDate);
        $monthKeys = $this->getMonthKeys($endDate);
        $procurementMarkers = $this->getProcurementDeliveryMarkers($item->atc_code, $startDate, $endDate);
        $procurementStartMarkers = $this->getProcurementStartMarkers($item, $startDate, $endDate);

        // Use stored Month 1..Month 12 values as fallback if no monthly table or daily inventory data
        if (array_sum($monthlyConsumption) === 0.0) {
            $monthColumns = [
                $item->month_1, $item->month_2, $item->month_3, $item->month_4,
                $item->month_5, $item->month_6, $item->month_7, $item->month_8,
                $item->month_9, $item->month_10, $item->month_11, $item->month_12,
            ];

            $hasAnyMonth = collect($monthColumns)->filter(fn($v) => $v !== null)->count() > 0;
            if ($hasAnyMonth) {
                $monthlyConsumption = array_map(fn($v) => (float) ($v ?? 0), $monthColumns);
            } elseif ($item->monthly_consumption_last_12_months) {
                $raw = $item->monthly_consumption_last_12_months;
                if (is_string($raw)) {
                    $decoded = json_decode($raw, true);
                    if (is_array($decoded)) {
                        $monthlyConsumption = $decoded;
                    }
                } elseif (is_array($raw)) {
                    $monthlyConsumption = $raw;
                }
            }
        }

        $forecast = $this->forecastForItem($item, $monthlyConsumption);
        $projectedProcurementDate = $this->getProjectedProcurementDate($forecast);
        $projectedStockoutDate = $this->getProjectedStockoutDate($forecast);

        $observedLeadTimeDays = $this->getObservedLeadTimeDays($item->atc_code);
        $observedLeadTimeMonths = $observedLeadTimeDays !== null ? $this->leadTimeDaysToMonths($observedLeadTimeDays) : null;

        return [
            'item' => $item,
            'forecast' => $forecast,
            'monthly_consumption' => $monthlyConsumption,
            'monthly_deliveries' => $monthlyDeliveries,
            'monthly_petty_cash' => $monthlyPettyCash,
            'monthly_expired' => $monthlyExpired,
            'monthly_for_replacement' => $monthlyForReplacement,
            'monthly_replacement_deliveries' => $monthlyReplacementDeliveries,
            'month_labels' => $monthLabels,
            'month_keys' => $monthKeys,
            'range_start' => $startDate->toDateString(),
            'range_end' => $endDate->toDateString(),
            'procurement_markers' => $procurementMarkers,
            'procurement_start_markers' => $procurementStartMarkers,
            'observed_lead_time_days' => $observedLeadTimeDays !== null ? round($observedLeadTimeDays, 2) : null,
            'observed_lead_time_months' => $observedLeadTimeMonths,
            'projected_procurement_date' => $projectedProcurementDate?->format('Y-m-d'),
            'projected_stockout_date' => $projectedStockoutDate?->format('Y-m-d'),
        ];
    }

    /**
     * Get monthly expired quantities for an item from daily_inventories.
     */
    public function getMonthlyExpiredFromInventory(string $atcCode, ?Carbon $endDate = null): array
    {
        $endDate = $endDate ?? Carbon::today();
        $startDate = $endDate->copy()->subMonths(11)->startOfMonth();

        $monthlyData = DailyInventory::where('atc_code', $atcCode)
            ->whereBetween('inventory_date', [$startDate, $endDate])
            ->selectRaw('YEAR(inventory_date) as year, MONTH(inventory_date) as month, SUM(expired_quantity) as total_expired')
            ->groupBy(DB::raw('YEAR(inventory_date)'), DB::raw('MONTH(inventory_date)'))
            ->orderBy('year')
            ->orderBy('month')
            ->get()
            ->keyBy(fn($row) => $row->year . '-' . str_pad($row->month, 2, '0', STR_PAD_LEFT));

        $result = [];
        for ($i = 11; $i >= 0; $i--) {
            $monthDate = $endDate->copy()->subMonths($i);
            $key = $monthDate->format('Y-m');
            $result[] = (int) ($monthlyData->get($key)?->total_expired ?? 0);
        }

        return $result;
    }

    /**
     * Get monthly for_replacement quantities for an item from daily_inventories.
     */
    public function getMonthlyForReplacementFromInventory(string $atcCode, ?Carbon $endDate = null): array
    {
        $endDate = $endDate ?? Carbon::today();
        $startDate = $endDate->copy()->subMonths(11)->startOfMonth();

        $monthlyData = DailyInventory::where('atc_code', $atcCode)
            ->whereBetween('inventory_date', [$startDate, $endDate])
            ->selectRaw('YEAR(inventory_date) as year, MONTH(inventory_date) as month, SUM(for_replacement_quantity) as total')
            ->groupBy(DB::raw('YEAR(inventory_date)'), DB::raw('MONTH(inventory_date)'))
            ->orderBy('year')
            ->orderBy('month')
            ->get()
            ->keyBy(fn($row) => $row->year . '-' . str_pad($row->month, 2, '0', STR_PAD_LEFT));

        $result = [];
        for ($i = 11; $i >= 0; $i--) {
            $monthDate = $endDate->copy()->subMonths($i);
            $key = $monthDate->format('Y-m');
            $result[] = (int) ($monthlyData->get($key)?->total ?? 0);
        }

        return $result;
    }

    /**
     * Get monthly replacement deliveries for an item.
     */
    public function getMonthlyReplacementDeliveriesFromDeliveries(string $atcCode, ?Carbon $endDate = null): array
    {
        $endDate = $endDate ?? Carbon::today();
        $startDate = $endDate->copy()->subMonths(11)->startOfMonth();

        $monthlyData = Delivery::where('atc_code', $atcCode)
            ->where('source_type', 'replacement')
            ->whereBetween('delivery_date', [$startDate, $endDate])
            ->selectRaw('YEAR(delivery_date) as year, MONTH(delivery_date) as month, SUM(quantity_received) as total')
            ->groupBy(DB::raw('YEAR(delivery_date)'), DB::raw('MONTH(delivery_date)'))
            ->orderBy('year')
            ->orderBy('month')
            ->get()
            ->keyBy(fn($row) => $row->year . '-' . str_pad($row->month, 2, '0', STR_PAD_LEFT));

        $result = [];
        for ($i = 11; $i >= 0; $i--) {
            $monthDate = $endDate->copy()->subMonths($i);
            $key = $monthDate->format('Y-m');
            $result[] = (int) ($monthlyData->get($key)?->total ?? 0);
        }

        return $result;
    }
}
