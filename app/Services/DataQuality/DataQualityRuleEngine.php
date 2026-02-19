<?php

namespace App\Services\DataQuality;

use App\Models\DailyInventory;
use App\Models\Delivery;
use App\Models\Item;
use App\Models\ProcurementLine;
use App\Models\ReplacementRequest;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DataQualityRuleEngine
{
    public function __construct(
        protected MonthlyConsumptionReconciliationService $monthlyConsumptionReconciliationService
    ) {}

    /**
     * Run all data quality checks and return issues.
     */
    public function runAllChecks(): Collection
    {
        $issues = collect();

        $issues = $issues->merge($this->checkNegativeOnHand());
        $issues = $issues->merge($this->checkInvalidMOS());
        $issues = $issues->merge($this->checkOnHandVsLastClosingMismatch());
        $issues = $issues->merge($this->checkDuplicateDailyRecords());
        $issues = $issues->merge($this->checkNegativeClosingStockHistory());
        $issues = $issues->merge($this->checkDeliveryAnomalies());
        $issues = $issues->merge($this->checkProcurementAnomalies());
        $issues = $issues->merge($this->checkReplacementAnomalies());
        $issues = $issues->merge($this->checkMonthlyConsumptionReconciliation());

        return $issues;
    }

    /**
     * Get summary counts of issues by type.
     */
    public function getSummary(): array
    {
        return [
            'negative_on_hand' => $this->checkNegativeOnHand()->count(),
            'invalid_mos' => $this->checkInvalidMOS()->count(),
            'on_hand_mismatch' => $this->checkOnHandVsLastClosingMismatch()->count(),
            'duplicate_daily' => $this->checkDuplicateDailyRecords()->count(),
            'negative_closing_history' => $this->checkNegativeClosingStockHistory()->count(),
            'delivery_anomalies' => $this->checkDeliveryAnomalies()->count(),
            'procurement_anomalies' => $this->checkProcurementAnomalies()->count(),
            'replacement_anomalies' => $this->checkReplacementAnomalies()->count(),
            'monthly_consumption_mismatch' => $this->checkMonthlyConsumptionReconciliation()->count(),
        ];
    }

    public function checkMonthlyConsumptionReconciliation(): Collection
    {
        return $this->monthlyConsumptionReconciliationService->getIssuesForLatestSubmittedMonth();
    }

    /**
     * ISSUE 1: Items with negative on_hand.
     */
    public function checkNegativeOnHand(): Collection
    {
        return Item::where('on_hand', '<', 0)
            ->where('is_active', true)
            ->get()
            ->map(function ($item) {
                return [
                    'type' => 'NEGATIVE_ON_HAND',
                    'severity' => 'critical',
                    'entity_type' => 'item',
                    'entity_id' => $item->atc_code,
                    'entity_name' => $item->name,
                    'message' => "Item has negative on_hand: {$item->on_hand}",
                    'current_value' => $item->on_hand,
                    'expected_value' => '>= 0',
                    'suggested_action' => 'Create stock adjustment to correct on_hand',
                ];
            });
    }

    /**
     * ISSUE 2: Invalid MOS (negative or computed when forecast <= 0).
     */
    public function checkInvalidMOS(): Collection
    {
        $issues = collect();

        $items = Item::where('is_active', true)
            ->whereNotNull('on_hand')
            ->get();

        foreach ($items as $item) {
            $forecastMonthly = $this->getMonthlyForecast($item);
            
            if ($forecastMonthly <= 0 && $item->on_hand > 0) {
                $issues->push([
                    'type' => 'INVALID_MOS',
                    'severity' => 'warning',
                    'entity_type' => 'item',
                    'entity_id' => $item->atc_code,
                    'entity_name' => $item->name,
                    'message' => 'MOS cannot be computed: forecast monthly consumption is zero or negative',
                    'current_value' => $forecastMonthly,
                    'expected_value' => '> 0 for valid MOS',
                    'suggested_action' => 'Review consumption data or mark item as inactive',
                ]);
            }

            if ($item->on_hand < 0) {
                // Already covered by NEGATIVE_ON_HAND
                continue;
            }
        }

        return $issues;
    }

    /**
     * ISSUE 3: Mismatch between items.on_hand and latest daily closing_stock.
     */
    public function checkOnHandVsLastClosingMismatch(float $tolerance = 0.01): Collection
    {
        $issues = collect();

        $items = Item::where('is_active', true)
            ->whereNotNull('on_hand')
            ->get();

        foreach ($items as $item) {
            $latestInventory = DailyInventory::where('atc_code', $item->atc_code)
                ->whereNotNull('closing_stock')
                ->orderByDesc('inventory_date')
                ->first();

            if (!$latestInventory) {
                continue;
            }

            $difference = abs($item->on_hand - $latestInventory->closing_stock);
            
            if ($difference > $tolerance) {
                $issues->push([
                    'type' => 'ON_HAND_VS_LAST_CLOSING_MISMATCH',
                    'severity' => 'warning',
                    'entity_type' => 'item',
                    'entity_id' => $item->atc_code,
                    'entity_name' => $item->name,
                    'message' => "items.on_hand ({$item->on_hand}) != latest closing_stock ({$latestInventory->closing_stock})",
                    'current_value' => $item->on_hand,
                    'expected_value' => $latestInventory->closing_stock,
                    'inventory_date' => $latestInventory->inventory_date->toDateString(),
                    'suggested_action' => 'Sync on_hand with latest closing stock or create adjustment',
                ]);
            }
        }

        return $issues;
    }

    /**
     * ISSUE 4: Duplicate daily inventory records (same item/date).
     */
    public function checkDuplicateDailyRecords(): Collection
    {
        $duplicates = DB::table('daily_inventories')
            ->select('atc_code', 'inventory_date', DB::raw('COUNT(*) as count'))
            ->groupBy('atc_code', 'inventory_date')
            ->having('count', '>', 1)
            ->get();

        return $duplicates->map(function ($row) {
            $item = Item::where('atc_code', $row->atc_code)->first();
            return [
                'type' => 'DUPLICATE_DAILY_RECORD',
                'severity' => 'warning',
                'entity_type' => 'daily_inventory',
                'entity_id' => "{$row->atc_code}_{$row->inventory_date}",
                'entity_name' => $item->name ?? $row->atc_code,
                'message' => "Found {$row->count} records for {$row->atc_code} on {$row->inventory_date}",
                'current_value' => $row->count,
                'expected_value' => 1,
                'suggested_action' => 'Mark duplicate records as superseded',
            ];
        });
    }

    /**
     * ISSUE 5: Historical records with negative closing_stock.
     */
    public function checkNegativeClosingStockHistory(): Collection
    {
        return DailyInventory::where('closing_stock', '<', 0)
            ->with('item')
            ->orderByDesc('inventory_date')
            ->limit(100)
            ->get()
            ->map(function ($inv) {
                return [
                    'type' => 'NEGATIVE_CLOSING_STOCK',
                    'severity' => 'warning',
                    'entity_type' => 'daily_inventory',
                    'entity_id' => $inv->id,
                    'entity_name' => $inv->item->name ?? $inv->atc_code,
                    'message' => "Negative closing stock: {$inv->closing_stock} on {$inv->inventory_date->toDateString()}",
                    'current_value' => $inv->closing_stock,
                    'expected_value' => '>= 0',
                    'inventory_date' => $inv->inventory_date->toDateString(),
                    'suggested_action' => 'Review and correct historical data or mark as superseded',
                ];
            });
    }

    /**
     * ISSUE 6: Delivery anomalies.
     */
    public function checkDeliveryAnomalies(): Collection
    {
        $issues = collect();

        // Missing item references
        $missingItems = Delivery::whereNotExists(function ($query) {
            $query->select(DB::raw(1))
                ->from('items')
                ->whereColumn('items.atc_code', 'deliveries.atc_code');
        })
        ->limit(50)
        ->get();

        foreach ($missingItems as $delivery) {
            $issues->push([
                'type' => 'DELIVERY_MISSING_ITEM',
                'severity' => 'critical',
                'entity_type' => 'delivery',
                'entity_id' => $delivery->id,
                'entity_name' => $delivery->atc_code,
                'message' => "Delivery references non-existent item: {$delivery->atc_code}",
                'current_value' => $delivery->atc_code,
                'expected_value' => 'Valid item code',
                'suggested_action' => 'Void delivery or correct item code',
            ]);
        }

        // Invalid source types
        $invalidSource = Delivery::whereNotNull('source_type')
            ->whereNotIn('source_type', ['procurement', 'petty_cash', 'donation', 'replacement', 'transfer'])
            ->limit(50)
            ->get();

        foreach ($invalidSource as $delivery) {
            $issues->push([
                'type' => 'DELIVERY_INVALID_SOURCE',
                'severity' => 'warning',
                'entity_type' => 'delivery',
                'entity_id' => $delivery->id,
                'entity_name' => $delivery->atc_code,
                'message' => "Invalid source_type: {$delivery->source_type}",
                'current_value' => $delivery->source_type,
                'expected_value' => 'procurement|petty_cash|donation|replacement|transfer',
                'suggested_action' => 'Correct source type',
            ]);
        }

        return $issues;
    }

    /**
     * ISSUE 7: Procurement anomalies.
     */
    public function checkProcurementAnomalies(): Collection
    {
        $issues = collect();

        // Awarded without end_date
        $awardedNoEnd = ProcurementLine::where('outcome_status', 'awarded')
            ->whereNull('end_date')
            ->with('item')
            ->limit(50)
            ->get();

        foreach ($awardedNoEnd as $line) {
            $issues->push([
                'type' => 'PROCUREMENT_AWARDED_NO_END_DATE',
                'severity' => 'warning',
                'entity_type' => 'procurement_line',
                'entity_id' => $line->id,
                'entity_name' => $line->item->name ?? $line->item_id,
                'message' => 'Procurement line is awarded but has no end_date',
                'current_value' => null,
                'expected_value' => 'Valid end_date',
                'suggested_action' => 'Set end_date for awarded line',
            ]);
        }

        // End date before start date (if both exist)
        $endBeforeStart = ProcurementLine::whereNotNull('end_date')
            ->whereHas('batch', function ($q) {
                $q->whereNotNull('started_at');
            })
            ->with(['batch', 'item'])
            ->get()
            ->filter(function ($line) {
                if (!$line->batch->started_at || !$line->end_date) {
                    return false;
                }
                return Carbon::parse($line->end_date)->lt(Carbon::parse($line->batch->started_at)->toDateString());
            });

        foreach ($endBeforeStart as $line) {
            $issues->push([
                'type' => 'PROCUREMENT_END_BEFORE_START',
                'severity' => 'warning',
                'entity_type' => 'procurement_line',
                'entity_id' => $line->id,
                'entity_name' => $line->item->name ?? $line->item_id,
                'message' => "End date ({$line->end_date}) is before batch start ({$line->batch->started_at})",
                'current_value' => $line->end_date,
                'expected_value' => ">= {$line->batch->started_at}",
                'suggested_action' => 'Correct end_date',
            ]);
        }

        return $issues;
    }

    /**
     * ISSUE 8: Replacement request anomalies.
     */
    public function checkReplacementAnomalies(): Collection
    {
        $issues = collect();

        // Open requests older than 90 days
        $staleRequests = ReplacementRequest::where('status', 'open')
            ->where('created_at', '<', now()->subDays(90))
            ->with('item')
            ->limit(50)
            ->get();

        foreach ($staleRequests as $request) {
            $issues->push([
                'type' => 'REPLACEMENT_STALE_OPEN',
                'severity' => 'warning',
                'entity_type' => 'replacement_request',
                'entity_id' => $request->id,
                'entity_name' => $request->item->name ?? $request->item_id,
                'message' => "Open replacement request is {$request->created_at->diffInDays(now())} days old",
                'current_value' => $request->created_at->toDateString(),
                'expected_value' => 'Resolved within 90 days',
                'suggested_action' => 'Close or cancel stale request',
            ]);
        }

        // Over-fulfilled requests
        $overFulfilled = ReplacementRequest::whereRaw('quantity_fulfilled > quantity_requested')
            ->with('item')
            ->limit(50)
            ->get();

        foreach ($overFulfilled as $request) {
            $issues->push([
                'type' => 'REPLACEMENT_OVER_FULFILLED',
                'severity' => 'warning',
                'entity_type' => 'replacement_request',
                'entity_id' => $request->id,
                'entity_name' => $request->item->name ?? $request->item_id,
                'message' => "Fulfilled ({$request->quantity_fulfilled}) > Requested ({$request->quantity_requested})",
                'current_value' => $request->quantity_fulfilled,
                'expected_value' => "<= {$request->quantity_requested}",
                'suggested_action' => 'Review and adjust fulfillment records',
            ]);
        }

        return $issues;
    }

    /**
     * Get monthly forecast for an item.
     */
    protected function getMonthlyForecast(Item $item): float
    {
        // Simple average of last 3 months consumption
        $result = DailyInventory::where('atc_code', $item->atc_code)
            ->where('inventory_date', '>=', now()->subMonths(3)->toDateString())
            ->selectRaw('SUM(issued_quantity) as total, COUNT(DISTINCT DATE_FORMAT(inventory_date, "%Y-%m")) as months')
            ->first();

        if (!$result || !$result->months || $result->months == 0) {
            return 0;
        }

        return (float) $result->total / (float) $result->months;
    }

    /**
     * Get issues for a specific item.
     */
    public function getIssuesForItem(string $atcCode): Collection
    {
        return $this->runAllChecks()->filter(function ($issue) use ($atcCode) {
            return ($issue['entity_type'] === 'item' && $issue['entity_id'] === $atcCode) ||
                   (isset($issue['entity_name']) && $issue['entity_name'] === $atcCode);
        });
    }
}
