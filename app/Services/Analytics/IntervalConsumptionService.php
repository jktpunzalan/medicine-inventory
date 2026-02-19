<?php

namespace App\Services\Analytics;

use App\Models\DailyInventory;
use App\Models\Delivery;
use App\Models\Item;
use Carbon\Carbon;

class IntervalConsumptionService
{
    /**
     * Returns interval-based consumption series for an item using calendar-day intervals.
     *
     * Closing basis (per your choice A):
     * - if physical_count exists for a log date, use it
     * - else fallback to closing_stock
     *
     * Deliveries basis:
     * - sum deliveries with delivery_date in (t0, t1]
     */
    public function getIntervalSeries(Item $item, string|Carbon $fromDate, string|Carbon $toDate): array
    {
        $from = $fromDate instanceof Carbon ? $fromDate->copy()->startOfDay() : Carbon::parse($fromDate)->startOfDay();
        $to = $toDate instanceof Carbon ? $toDate->copy()->startOfDay() : Carbon::parse($toDate)->startOfDay();

        $logs = DailyInventory::query()
            ->where('atc_code', $item->atc_code)
            ->whereBetween('inventory_date', [$from->toDateString(), $to->toDateString()])
            ->orderBy('inventory_date')
            ->get([
                'inventory_date',
                'closing_stock',
                'physical_count',
            ])
            ->values();

        if ($logs->count() < 2) {
            return [];
        }

        $intervals = [];

        for ($i = 1; $i < $logs->count(); $i++) {
            $prev = $logs[$i - 1];
            $curr = $logs[$i];

            $t0 = Carbon::parse($prev->inventory_date)->startOfDay();
            $t1 = Carbon::parse($curr->inventory_date)->startOfDay();

            $intervalDays = $t0->diffInDays($t1);
            if ($intervalDays <= 0) {
                continue;
            }

            $closing0 = $this->closingBasis($prev);
            $closing1 = $this->closingBasis($curr);

            $deliveriesQty = (float) Delivery::query()
                ->where('atc_code', $item->atc_code)
                ->whereDate('delivery_date', '>', $t0->toDateString())
                ->whereDate('delivery_date', '<=', $t1->toDateString())
                ->sum('quantity_received');

            $intervalOutflow = ($closing0 + $deliveriesQty) - $closing1;
            $avgDaily = $intervalDays > 0 ? ($intervalOutflow / $intervalDays) : null;

            $intervals[] = [
                't0' => $t0->toDateString(),
                't1' => $t1->toDateString(),
                'interval_days' => $intervalDays,
                'deliveries_qty' => round($deliveriesQty, 2),
                'closing0' => round($closing0, 2),
                'closing1' => round($closing1, 2),
                'interval_outflow' => round($intervalOutflow, 2),
                'avg_daily_consumption_interval' => $avgDaily !== null ? round($avgDaily, 4) : null,
                'flags' => [
                    'interval_outflow_negative' => $intervalOutflow < 0,
                ],
            ];
        }

        return $intervals;
    }

    private function closingBasis(DailyInventory $log): float
    {
        if ($log->physical_count !== null) {
            return (float) $log->physical_count;
        }

        return (float) ($log->closing_stock ?? 0);
    }
}
