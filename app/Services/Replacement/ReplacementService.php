<?php

namespace App\Services\Replacement;

use App\Models\DailyInventory;
use App\Models\Delivery;
use App\Models\ReplacementFulfillment;
use App\Models\ReplacementRequest;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ReplacementService
{
    /**
     * Create a replacement request from a daily inventory entry.
     */
    public function createRequestFromDailyInventory(DailyInventory $dailyInventory): ?ReplacementRequest
    {
        $forReplacementQty = (int) ($dailyInventory->for_replacement_quantity ?? 0);

        if ($forReplacementQty <= 0) {
            return null;
        }

        return ReplacementRequest::create([
            'item_id' => $dailyInventory->atc_code,
            'request_date' => $dailyInventory->inventory_date,
            'quantity_requested' => $forReplacementQty,
            'quantity_fulfilled' => 0,
            'status' => 'open',
            'created_by' => $dailyInventory->user_id,
            'remarks' => $dailyInventory->for_replacement_remarks,
        ]);
    }

    /**
     * Apply a replacement delivery to open replacement requests (FIFO).
     */
    public function applyReplacementDelivery(Delivery $delivery): array
    {
        if ($delivery->source_type !== 'replacement') {
            return ['applied' => 0, 'fulfillments' => []];
        }

        $itemId = $delivery->atc_code;
        $deliveryQty = (int) $delivery->quantity_received;
        $deliveryDate = $delivery->delivery_date;
        $remainingQty = $deliveryQty;
        $fulfillments = [];

        // Get open replacement requests for this item, ordered by request_date (FIFO)
        $openRequests = ReplacementRequest::where('item_id', $itemId)
            ->whereIn('status', ['open', 'partial'])
            ->orderBy('request_date', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        foreach ($openRequests as $request) {
            if ($remainingQty <= 0) {
                break;
            }

            $outstanding = $request->outstanding_quantity;
            if ($outstanding <= 0) {
                continue;
            }

            $applyQty = min($remainingQty, $outstanding);
            $lagDays = Carbon::parse($request->request_date)->diffInDays(Carbon::parse($deliveryDate));

            // Create fulfillment record
            $fulfillment = ReplacementFulfillment::create([
                'replacement_request_id' => $request->id,
                'delivery_id' => $delivery->id,
                'item_id' => $itemId,
                'quantity_applied' => $applyQty,
                'fulfillment_date' => $deliveryDate,
                'lag_days' => $lagDays,
            ]);

            // Update request
            $request->quantity_fulfilled += $applyQty;
            $request->updateStatus();

            $fulfillments[] = $fulfillment;
            $remainingQty -= $applyQty;
        }

        return [
            'applied' => $deliveryQty - $remainingQty,
            'excess' => $remainingQty,
            'fulfillments' => $fulfillments,
        ];
    }

    /**
     * Get outstanding replacement balance for an item.
     */
    public function getOutstandingBalance(string $itemId): array
    {
        $openRequests = ReplacementRequest::where('item_id', $itemId)
            ->whereIn('status', ['open', 'partial'])
            ->get();

        $totalOutstanding = $openRequests->sum(fn($r) => $r->outstanding_quantity);
        $oldestRequest = $openRequests->sortBy('request_date')->first();

        return [
            'outstanding_qty' => $totalOutstanding,
            'open_requests_count' => $openRequests->count(),
            'oldest_request_date' => $oldestRequest?->request_date?->toDateString(),
        ];
    }

    /**
     * Get replacement metrics for analytics.
     */
    public function getReplacementMetrics(string $itemId, int $months = 12): array
    {
        $endDate = Carbon::today();
        $startDate = $endDate->copy()->subMonths($months)->startOfMonth();

        $requests = ReplacementRequest::where('item_id', $itemId)
            ->whereBetween('request_date', [$startDate, $endDate])
            ->get();

        $totalRequested = $requests->sum('quantity_requested');
        $totalFulfilled = $requests->sum('quantity_fulfilled');

        $fulfillments = ReplacementFulfillment::where('item_id', $itemId)
            ->whereBetween('fulfillment_date', [$startDate, $endDate])
            ->get();

        $avgLagDays = $fulfillments->avg('lag_days');

        return [
            'total_requested' => (int) $totalRequested,
            'total_fulfilled' => (int) $totalFulfilled,
            'fulfillment_rate' => $totalRequested > 0 ? round(($totalFulfilled / $totalRequested) * 100, 2) : null,
            'avg_lag_days' => $avgLagDays !== null ? round($avgLagDays, 1) : null,
            'outstanding' => $this->getOutstandingBalance($itemId),
        ];
    }

    /**
     * Get system-wide replacement summary.
     */
    public function getSystemReplacementSummary(int $months = 12): array
    {
        $endDate = Carbon::today();
        $startDate = $endDate->copy()->subMonths($months)->startOfMonth();
        $lastMonthStart = $endDate->copy()->subMonth()->startOfMonth();
        $lastMonthEnd = $endDate->copy()->subMonth()->endOfMonth();

        // Total for replacement last 12 months
        $total12m = DB::table('daily_inventories')
            ->whereBetween('inventory_date', [$startDate, $endDate])
            ->sum('for_replacement_quantity');

        // Total for replacement last month
        $totalLastMonth = DB::table('daily_inventories')
            ->whereBetween('inventory_date', [$lastMonthStart, $lastMonthEnd])
            ->sum('for_replacement_quantity');

        // Replacement deliveries last 12 months
        $replacementDeliveries12m = Delivery::where('source_type', 'replacement')
            ->whereBetween('delivery_date', [$startDate, $endDate])
            ->sum('quantity_received');

        // Open requests
        $openRequests = ReplacementRequest::whereIn('status', ['open', 'partial'])->get();
        $totalOutstanding = $openRequests->sum(fn($r) => $r->outstanding_quantity);

        // Average lag days
        $avgLag = ReplacementFulfillment::whereBetween('fulfillment_date', [$startDate, $endDate])
            ->avg('lag_days');

        return [
            'for_replacement_12m' => (int) $total12m,
            'for_replacement_last_month' => (int) $totalLastMonth,
            'replacement_deliveries_12m' => (int) $replacementDeliveries12m,
            'open_requests_count' => $openRequests->count(),
            'outstanding_qty' => (int) $totalOutstanding,
            'avg_lag_days' => $avgLag !== null ? round($avgLag, 1) : null,
        ];
    }
}
