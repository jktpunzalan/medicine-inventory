<?php

namespace App\Services\Monitor;

use App\Models\DailyInventory;
use App\Models\Delivery;
use App\Models\Item;
use App\Models\ProcurementLine;
use App\Services\Analytics\IntervalConsumptionService;
use App\Services\DataQuality\MonthlyConsumptionReconciliationService;
use App\Services\ForecastingService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ItemMonitorService
{
    public function __construct(
        protected ForecastingService $forecastingService,
        protected IntervalConsumptionService $intervalConsumptionService,
        protected MonthlyConsumptionReconciliationService $monthlyConsumptionReconciliationService,
    ) {}

    public function getSnapshot(Item $item, Carbon $now, ?string $mode = null): array
    {
        $endDate = $now->copy()->startOfDay();
        $startDate = $endDate->copy()->subMonths(11)->startOfMonth();

        $forecast = $this->forecastingService->forecastForItem($item);

        $issuedToday = (float) DailyInventory::query()
            ->where('atc_code', $item->atc_code)
            ->whereDate('inventory_date', $endDate->toDateString())
            ->sum('issued_quantity');

        $lastDelivery = Delivery::query()
            ->where('atc_code', $item->atc_code)
            ->orderByDesc('delivery_date')
            ->orderByDesc('created_at')
            ->first();

        $lastDeliveryPayload = null;
        if ($lastDelivery) {
            $lastDeliveryPayload = [
                'date' => Carbon::parse($lastDelivery->delivery_date)->format('Y-m-d'),
                'qty' => (float) $lastDelivery->quantity_received,
                'source_type' => $lastDelivery->source_type ?? null,
                'reference_no' => $lastDelivery->delivery_reference_no,
                'remarks' => $lastDelivery->remarks,
            ];
        }

        $observedLeadTimeDays = $this->forecastingService->getObservedLeadTimeDays($item->atc_code, 5);
        $observedLeadTimeMonths = $observedLeadTimeDays !== null ? $this->forecastingService->leadTimeDaysToMonths($observedLeadTimeDays) : 3;

        $mos = null;
        if ($forecast->forecastMonthly > 0) {
            $mos = (float) (((float) ($item->on_hand ?? 0)) / $forecast->forecastMonthly);
        }

        $action = 'OK';
        if ($forecast->reorderNow) {
            $action = 'ORDER_NOW';
        } elseif ($mos !== null && $mos <= $observedLeadTimeMonths) {
            $action = 'WATCH';
        }

        $stockoutDate = $this->forecastingService->getProjectedStockoutDate($forecast);
        $recommendedStart = null;
        if ($stockoutDate) {
            $recommendedStart = $stockoutDate->copy()->subMonths($observedLeadTimeMonths);
        }

        // Use ForecastingService methods to ensure identical data as Forecasting module
        $analytics = $this->forecastingService->getItemAnalytics($item);
        $monthlyConsumption = $analytics['monthly_consumption'];
        $monthlyDeliveries = $analytics['monthly_deliveries'];
        $monthlyPettyCash = $analytics['monthly_petty_cash'] ?? [];
        
        // Build delivery series matching Forecasting module structure
        $deliverySeries = [
            'procurement' => $monthlyDeliveries,
            'petty_cash' => $monthlyPettyCash,
            'donation' => array_fill(0, 12, 0), // Donation tracked separately if needed
        ];

        // Use labels/keys from analytics to ensure consistency
        $labels = $analytics['month_labels'];
        $monthKeys = $analytics['month_keys'];

        // Use procurement markers from analytics for consistency
        $procStartMarkers = $analytics['procurement_start_markers'] ?? [];
        $procStarts = array_map(fn($m) => ['date' => $m['date'], 'label' => 'START'], $procStartMarkers);
        $procEnds = $this->procurementEnds($item, $startDate, $endDate);

        $activity = $this->activity($item->atc_code, $now, 10);

        $freshness = $this->freshness($item->atc_code);

        $intervalSeries = $this->intervalConsumptionService->getIntervalSeries(
            $item,
            $endDate->copy()->subDays(60),
            $endDate
        );
        $intervalSeriesTail = array_slice($intervalSeries, -20);

        $reconciliationIssues = $this->monthlyConsumptionReconciliationService->getIssuesForLatestSubmittedMonth(200)
            ->filter(fn($issue) => ($issue['entity_type'] ?? null) === 'item' && ($issue['entity_id'] ?? null) === $item->atc_code)
            ->values()
            ->all();

        return [
            'meta' => [
                'generated_at' => $now->toIso8601String(),
                'mode' => $mode,
            ],
            'item' => [
                'item_code' => $item->item_code,
                'atc_code' => $item->atc_code,
                'name' => $item->molecule ?? $item->name,
                'unit' => $item->unit,
                'category' => $item->category,
            ],
            'cards' => [
                'on_hand' => (float) ($item->on_hand ?? 0),
                'mos' => $mos,
                'issued_today' => $issuedToday,
                'forecast_monthly' => (float) $forecast->forecastMonthly,
                'reorder_point' => (float) $forecast->reorderPoint,
                'suggested_order_qty' => (float) $forecast->suggestedOrderQty,
                'reorder_now' => (bool) $forecast->reorderNow,
                'confidence' => (string) $forecast->confidence,
                'non_zero_months' => (int) $forecast->nonZeroMonthCount,
                'observed_lead_time_days' => $observedLeadTimeDays !== null ? round($observedLeadTimeDays, 2) : null,
                'observed_lead_time_months' => $observedLeadTimeMonths,
                'last_delivery' => $lastDeliveryPayload,
                'action' => $action,
                'projected_stockout_date' => $stockoutDate?->format('Y-m-d'),
                'recommended_procurement_start_date' => $recommendedStart?->format('Y-m-d'),
                'data_freshness' => $freshness,
            ],
            'chart' => [
                'labels' => $labels,
                'month_keys' => $monthKeys,
                'series' => [
                    'consumption' => $monthlyConsumption,
                    'delivery_procurement' => $deliverySeries['procurement'],
                    'delivery_petty_cash' => $deliverySeries['petty_cash'],
                    'delivery_donation' => $deliverySeries['donation'],
                ],
                'annotations' => [
                    'procurement_starts' => $procStarts,
                    'procurement_ends' => $procEnds,
                ],
            ],
            'interval_consumption' => [
                'range_start' => $endDate->copy()->subDays(60)->toDateString(),
                'range_end' => $endDate->toDateString(),
                'intervals' => $intervalSeriesTail,
            ],
            'reconciliation' => [
                'issues' => $reconciliationIssues,
            ],
            'activity' => $activity,
        ];
    }

    private function monthlyIssued(string $atcCode, Carbon $startDate, Carbon $endDate): array
    {
        $monthlyData = DailyInventory::query()
            ->where('atc_code', $atcCode)
            ->whereBetween('inventory_date', [$startDate, $endDate])
            ->selectRaw('YEAR(inventory_date) as year, MONTH(inventory_date) as month, SUM(issued_quantity) as total_issued')
            ->groupBy(DB::raw('YEAR(inventory_date)'), DB::raw('MONTH(inventory_date)'))
            ->orderBy('year')
            ->orderBy('month')
            ->get()
            ->keyBy(fn($row) => $row->year . '-' . str_pad($row->month, 2, '0', STR_PAD_LEFT));

        $result = [];
        for ($i = 11; $i >= 0; $i--) {
            $monthDate = $endDate->copy()->subMonths($i);
            $key = $monthDate->format('Y-m');
            $result[] = (float) ($monthlyData->get($key)?->total_issued ?? 0);
        }

        return $result;
    }

    private function monthlyDeliveriesBySource(string $atcCode, Carbon $startDate, Carbon $endDate): array
    {
        $rows = Delivery::query()
            ->where('atc_code', $atcCode)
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

        for ($i = 11; $i >= 0; $i--) {
            $monthDate = $endDate->copy()->subMonths($i);
            $key = $monthDate->format('Y-m');
            $series['procurement'][] = (float) ($map[$key]['procurement'] ?? 0);
            $series['petty_cash'][] = (float) ($map[$key]['petty_cash'] ?? 0);
            $series['donation'][] = (float) ($map[$key]['donation'] ?? 0);
        }

        return $series;
    }

    private function procurementStarts(Item $item, Carbon $startDate, Carbon $endDate): array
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
            ->get(['procurement_batches.started_at as started_at', 'procurement_batches.id as batch_id']);

        return $rows->map(function ($r) {
            $d = Carbon::parse($r->started_at);
            return [
                'date' => $d->format('Y-m-d'),
                'label' => 'START',
            ];
        })->values()->all();
    }

    private function procurementEnds(Item $item, Carbon $startDate, Carbon $endDate): array
    {
        if (!Schema::hasTable('procurement_lines')) {
            return [];
        }

        $rows = ProcurementLine::query()
            ->where('item_id', $item->atc_code)
            ->whereNotNull('end_date')
            ->whereBetween('end_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->orderBy('end_date')
            ->get(['end_date', 'outcome_status']);

        return $rows->map(function ($r) {
            $d = Carbon::parse($r->end_date);
            return [
                'date' => $d->format('Y-m-d'),
                'label' => 'END',
            ];
        })->values()->all();
    }

    private function activity(string $atcCode, Carbon $now, int $limit = 10): array
    {
        $deliveryEvents = Delivery::query()
            ->where('atc_code', $atcCode)
            ->orderByDesc('delivery_date')
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get(['delivery_date', 'quantity_received', 'source_type', 'delivery_source', 'delivery_reference_no', 'remarks', 'created_at'])
            ->map(function ($d) {
                $src = $d->source_type;
                if ($src === null) {
                    $raw = strtolower((string) ($d->delivery_source ?? ''));
                    if (str_contains($raw, 'petty') && str_contains($raw, 'cash')) {
                        $src = 'petty_cash';
                    } elseif (str_contains($raw, 'donation')) {
                        $src = 'donation';
                    } else {
                        $src = 'procurement';
                    }
                }

                return [
                    'timestamp' => ($d->created_at ? Carbon::parse($d->created_at) : Carbon::parse($d->delivery_date))->toIso8601String(),
                    'date' => Carbon::parse($d->delivery_date)->format('Y-m-d'),
                    'type' => 'Delivery',
                    'quantity' => (float) $d->quantity_received,
                    'source_type' => $src,
                    'reference' => $d->delivery_reference_no,
                    'remarks' => $d->remarks,
                ];
            });

        $issueEvents = DailyInventory::query()
            ->where('atc_code', $atcCode)
            ->where('issued_quantity', '>', 0)
            ->orderByDesc('inventory_date')
            ->limit($limit)
            ->get(['inventory_date', 'issued_quantity', 'remarks', 'submitted_at'])
            ->map(function ($r) {
                return [
                    'timestamp' => ($r->submitted_at ? Carbon::parse($r->submitted_at) : Carbon::parse($r->inventory_date))->toIso8601String(),
                    'date' => Carbon::parse($r->inventory_date)->format('Y-m-d'),
                    'type' => 'Issue',
                    'quantity' => (float) $r->issued_quantity,
                    'source_type' => null,
                    'reference' => null,
                    'remarks' => $r->remarks,
                ];
            });

        return $deliveryEvents
            ->concat($issueEvents)
            ->sortByDesc('timestamp')
            ->take($limit)
            ->values()
            ->all();
    }

    private function freshness(string $atcCode): array
    {
        $lastInv = DailyInventory::query()
            ->where('atc_code', $atcCode)
            ->orderByDesc('inventory_date')
            ->first(['inventory_date', 'submitted_at', 'updated_at']);

        $lastDel = Delivery::query()
            ->where('atc_code', $atcCode)
            ->orderByDesc('delivery_date')
            ->orderByDesc('created_at')
            ->first(['delivery_date', 'created_at', 'updated_at']);

        $candidates = [];
        if ($lastInv) {
            $candidates[] = $lastInv->submitted_at;
            $candidates[] = $lastInv->updated_at;
            $candidates[] = $lastInv->inventory_date ? Carbon::parse($lastInv->inventory_date)->endOfDay() : null;
        }
        if ($lastDel) {
            $candidates[] = $lastDel->created_at;
            $candidates[] = $lastDel->updated_at;
            $candidates[] = $lastDel->delivery_date ? Carbon::parse($lastDel->delivery_date)->endOfDay() : null;
        }

        $candidates = array_values(array_filter($candidates));
        $max = null;
        foreach ($candidates as $dt) {
            $dtc = Carbon::parse($dt);
            if ($max === null || $dtc->gt($max)) {
                $max = $dtc;
            }
        }

        return [
            'last_update' => $max?->toIso8601String(),
        ];
    }
}
