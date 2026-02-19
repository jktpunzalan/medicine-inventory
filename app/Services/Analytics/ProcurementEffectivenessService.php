<?php

namespace App\Services\Analytics;

use App\Models\Item;
use App\Models\ProcurementBatch;
use App\Models\ProcurementLine;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ProcurementEffectivenessService
{
    public function getOutcomeSummary(?string $from = null, ?string $to = null): array
    {
        $query = ProcurementLine::query()
            ->join('procurement_batches', 'procurement_batches.id', '=', 'procurement_lines.procurement_batch_id');

        if ($from) {
            $query->whereDate('procurement_batches.started_at', '>=', $from);
        }
        if ($to) {
            $query->whereDate('procurement_batches.started_at', '<=', $to);
        }

        $counts = (clone $query)
            ->selectRaw("COUNT(*) as total")
            ->selectRaw("SUM(CASE WHEN outcome_status = 'awarded' THEN 1 ELSE 0 END) as awarded")
            ->selectRaw("SUM(CASE WHEN outcome_status = 'failed' THEN 1 ELSE 0 END) as failed")
            ->selectRaw("SUM(CASE WHEN outcome_status = 'cancelled' THEN 1 ELSE 0 END) as cancelled")
            ->selectRaw("SUM(CASE WHEN outcome_status = 'pending' OR outcome_status IS NULL THEN 1 ELSE 0 END) as pending")
            ->first();

        $budgets = (clone $query)
            ->selectRaw("SUM(CASE WHEN outcome_status = 'awarded' THEN total_cost ELSE 0 END) as budget_awarded")
            ->selectRaw("SUM(CASE WHEN outcome_status = 'failed' THEN total_cost ELSE 0 END) as budget_failed")
            ->selectRaw("SUM(CASE WHEN outcome_status = 'cancelled' THEN total_cost ELSE 0 END) as budget_cancelled")
            ->selectRaw("SUM(CASE WHEN outcome_status = 'pending' OR outcome_status IS NULL THEN total_cost ELSE 0 END) as budget_pending")
            ->first();

        $total = (int) ($counts->total ?? 0);
        $awarded = (int) ($counts->awarded ?? 0);
        $failed = (int) ($counts->failed ?? 0);
        $cancelled = (int) ($counts->cancelled ?? 0);
        $pending = (int) ($counts->pending ?? 0);

        $decided = $awarded + $failed + $cancelled;

        return [
            'total' => $total,
            'awarded' => $awarded,
            'failed' => $failed,
            'cancelled' => $cancelled,
            'pending' => $pending,
            'award_rate' => $decided > 0 ? ($awarded / $decided) : null,
            'failure_rate' => $decided > 0 ? ($failed / $decided) : null,
            'cancellation_rate' => $decided > 0 ? ($cancelled / $decided) : null,
            'pending_rate' => $total > 0 ? ($pending / $total) : null,
            'budget_awarded' => (float) ($budgets->budget_awarded ?? 0),
            'budget_failed' => (float) ($budgets->budget_failed ?? 0),
            'budget_cancelled' => (float) ($budgets->budget_cancelled ?? 0),
            'budget_pending' => (float) ($budgets->budget_pending ?? 0),
        ];
    }

    public function getItemOutcomeStats(Item $item): array
    {
        $counts = ProcurementLine::query()
            ->where('item_id', $item->atc_code)
            ->selectRaw("COUNT(*) as total")
            ->selectRaw("SUM(CASE WHEN outcome_status = 'awarded' THEN 1 ELSE 0 END) as awarded")
            ->selectRaw("SUM(CASE WHEN outcome_status = 'failed' THEN 1 ELSE 0 END) as failed")
            ->selectRaw("SUM(CASE WHEN outcome_status = 'cancelled' THEN 1 ELSE 0 END) as cancelled")
            ->selectRaw("SUM(CASE WHEN outcome_status = 'pending' OR outcome_status IS NULL THEN 1 ELSE 0 END) as pending")
            ->first();

        $total = (int) ($counts->total ?? 0);
        $awarded = (int) ($counts->awarded ?? 0);
        $failed = (int) ($counts->failed ?? 0);
        $cancelled = (int) ($counts->cancelled ?? 0);
        $pending = (int) ($counts->pending ?? 0);
        $decided = $awarded + $failed + $cancelled;

        return [
            'item_code' => $item->item_code,
            'atc_code' => $item->atc_code,
            'medicine_name' => $item->molecule ?? $item->name,
            'total' => $total,
            'awarded' => $awarded,
            'failed' => $failed,
            'cancelled' => $cancelled,
            'pending' => $pending,
            'award_rate' => $decided > 0 ? ($awarded / $decided) : null,
            'failure_rate' => $decided > 0 ? ($failed / $decided) : null,
            'cancellation_rate' => $decided > 0 ? ($cancelled / $decided) : null,
        ];
    }

    public function getAwardFailureRates(): array
    {
        $rows = ProcurementLine::query()
            ->join('items', 'items.atc_code', '=', 'procurement_lines.item_id')
            ->where('items.is_active', true)
            ->groupBy('procurement_lines.item_id')
            ->selectRaw('procurement_lines.item_id')
            ->selectRaw("COUNT(*) as total")
            ->selectRaw("SUM(CASE WHEN outcome_status = 'awarded' THEN 1 ELSE 0 END) as awarded")
            ->selectRaw("SUM(CASE WHEN outcome_status = 'failed' THEN 1 ELSE 0 END) as failed")
            ->selectRaw("SUM(CASE WHEN outcome_status = 'cancelled' THEN 1 ELSE 0 END) as cancelled")
            ->get();

        $results = [];
        foreach ($rows as $r) {
            $decided = (int) $r->awarded + (int) $r->failed + (int) $r->cancelled;
            $results[$r->item_id] = [
                'total' => (int) $r->total,
                'awarded' => (int) $r->awarded,
                'failed' => (int) $r->failed,
                'cancelled' => (int) $r->cancelled,
                'award_rate' => $decided > 0 ? ((int) $r->awarded / $decided) : null,
                'failure_rate' => $decided > 0 ? ((int) $r->failed / $decided) : null,
                'cancellation_rate' => $decided > 0 ? ((int) $r->cancelled / $decided) : null,
            ];
        }

        return $results;
    }

    public function getMonthlyOutcomeTrend(?string $from = null, ?string $to = null): array
    {
        $from = $from ?? Carbon::today()->subMonths(11)->startOfMonth()->toDateString();
        $to = $to ?? Carbon::today()->toDateString();

        $rows = ProcurementLine::query()
            ->join('procurement_batches', 'procurement_batches.id', '=', 'procurement_lines.procurement_batch_id')
            ->whereDate('procurement_batches.started_at', '>=', $from)
            ->whereDate('procurement_batches.started_at', '<=', $to)
            ->selectRaw("DATE_FORMAT(procurement_batches.started_at, '%Y-%m') as ym")
            ->selectRaw("SUM(CASE WHEN outcome_status = 'awarded' THEN 1 ELSE 0 END) as awarded")
            ->selectRaw("SUM(CASE WHEN outcome_status = 'failed' THEN 1 ELSE 0 END) as failed")
            ->selectRaw("SUM(CASE WHEN outcome_status = 'cancelled' THEN 1 ELSE 0 END) as cancelled")
            ->groupBy('ym')
            ->orderBy('ym')
            ->get();

        $labels = [];
        $awarded = [];
        $failed = [];
        $cancelled = [];

        foreach ($rows as $r) {
            $labels[] = Carbon::parse($r->ym . '-01')->format('M Y');
            $awarded[] = (int) $r->awarded;
            $failed[] = (int) $r->failed;
            $cancelled[] = (int) $r->cancelled;
        }

        return [
            'labels' => $labels,
            'awarded' => $awarded,
            'failed' => $failed,
            'cancelled' => $cancelled,
        ];
    }
}
