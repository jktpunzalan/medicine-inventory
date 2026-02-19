<?php

namespace App\Services\DataQuality;

use App\Models\Item;
use App\Models\MonthlyConsumption;
use App\Services\Analytics\IntervalConsumptionService;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class MonthlyConsumptionReconciliationService
{
    public function __construct(
        protected IntervalConsumptionService $intervalConsumptionService
    ) {}

    public function getIssuesForLatestSubmittedMonth(int $limit = 200): Collection
    {
        $latest = MonthlyConsumption::query()
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->first(['year', 'month']);

        if (!$latest) {
            return collect();
        }

        return $this->getIssuesForMonth((int) $latest->year, (int) $latest->month, $limit);
    }

    public function getIssuesForMonth(int $year, int $month, int $limit = 200): Collection
    {
        $warningRatio = (float) config('inventory.reconciliation.monthly_mismatch_warning_ratio', 0.25);
        $criticalRatio = (float) config('inventory.reconciliation.monthly_mismatch_critical_ratio', 0.50);

        $start = Carbon::create($year, $month, 1)->startOfDay();
        $end = $start->copy()->endOfMonth()->startOfDay();
        $from = $start->copy()->subDays(45);

        $rows = MonthlyConsumption::query()
            ->where('year', $year)
            ->where('month', $month)
            ->orderBy('atc_code')
            ->limit($limit)
            ->get(['atc_code', 'monthly_consumption']);

        if ($rows->isEmpty()) {
            return collect();
        }

        $items = Item::query()
            ->whereIn('atc_code', $rows->pluck('atc_code')->all())
            ->get(['atc_code', 'name', 'molecule']);

        $itemsByAtc = $items->keyBy('atc_code');

        $issues = collect();

        foreach ($rows as $row) {
            $item = $itemsByAtc->get($row->atc_code);
            if (!$item) {
                continue;
            }

            $submitted = (float) ($row->monthly_consumption ?? 0);

            $intervals = $this->intervalConsumptionService->getIntervalSeries(
                $item,
                $from,
                $end
            );

            $derived = 0.0;
            $hasNegativeInterval = false;

            foreach ($intervals as $iv) {
                $t1 = Carbon::parse($iv['t1']);
                if ((int) $t1->year !== $year || (int) $t1->month !== $month) {
                    continue;
                }

                $derived += (float) ($iv['interval_outflow'] ?? 0);
                if (!empty($iv['flags']['interval_outflow_negative'])) {
                    $hasNegativeInterval = true;
                }
            }

            if ($hasNegativeInterval) {
                $issues->push([
                    'type' => 'INTERVAL_OUTFLOW_NEGATIVE',
                    'severity' => 'warning',
                    'entity_type' => 'item',
                    'entity_id' => $item->atc_code,
                    'entity_name' => $item->molecule ?? $item->name,
                    'message' => 'Interval outflow computed negative in the selected month, indicating possible delivery/log mismatch.',
                    'current_value' => $derived,
                    'expected_value' => '>= 0 per interval',
                    'suggested_action' => 'Review deliveries and inventory logs around interval boundaries.',
                    'metadata' => [
                        'year' => $year,
                        'month' => $month,
                    ],
                ]);
            }

            $denom = max(1.0, $submitted);
            $diff = abs($submitted - $derived);
            $ratio = $diff / $denom;

            if ($ratio < $warningRatio) {
                continue;
            }

            $severity = $ratio >= $criticalRatio ? 'critical' : 'warning';

            $issues->push([
                'type' => 'MONTHLY_CONSUMPTION_MISMATCH',
                'severity' => $severity,
                'entity_type' => 'item',
                'entity_id' => $item->atc_code,
                'entity_name' => $item->molecule ?? $item->name,
                'message' => "Submitted monthly consumption does not reconcile with interval-derived outflow for {$year}-" . str_pad((string) $month, 2, '0', STR_PAD_LEFT) . '.',
                'current_value' => round($submitted, 2),
                'expected_value' => round($derived, 2),
                'suggested_action' => 'Check whether monthly template values, inventory counts, or deliveries are missing/incorrect for the month.',
                'metadata' => [
                    'year' => $year,
                    'month' => $month,
                    'submitted' => round($submitted, 2),
                    'derived_interval_outflow' => round($derived, 2),
                    'diff' => round($submitted - $derived, 2),
                    'diff_ratio' => round($ratio, 4),
                ],
            ]);
        }

        return $issues;
    }
}
