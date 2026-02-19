<?php

namespace App\Services\Reports;

use Illuminate\Support\Facades\DB;

class ProcurementPerformanceReportService
{
    public function build(string $startDate, string $endDate): array
    {
        $base = DB::table('procurement_lines')
            ->join('procurement_batches', 'procurement_batches.id', '=', 'procurement_lines.procurement_batch_id')
            ->whereBetween(DB::raw('DATE(procurement_batches.started_at)'), [$startDate, $endDate]);

        $summary = (clone $base)
            ->selectRaw("COUNT(*) as total")
            ->selectRaw("SUM(CASE WHEN procurement_lines.outcome_status = 'awarded' THEN 1 ELSE 0 END) as awarded")
            ->selectRaw("SUM(CASE WHEN procurement_lines.outcome_status = 'failed' THEN 1 ELSE 0 END) as failed")
            ->selectRaw("SUM(CASE WHEN procurement_lines.outcome_status = 'pending' THEN 1 ELSE 0 END) as pending")
            ->first();

        $successRate = null;
        if ($summary && (int) $summary->total > 0) {
            $successRate = ((int) $summary->awarded) / ((int) $summary->total);
        }

        $leadTimeStats = (clone $base)
            ->where('procurement_lines.outcome_status', 'awarded')
            ->whereNotNull('procurement_lines.decision_date')
            ->whereNotNull('procurement_batches.started_at')
            ->selectRaw('AVG(DATEDIFF(procurement_lines.decision_date, DATE(procurement_batches.started_at))) as avg_days')
            ->selectRaw('MIN(DATEDIFF(procurement_lines.decision_date, DATE(procurement_batches.started_at))) as min_days')
            ->selectRaw('MAX(DATEDIFF(procurement_lines.decision_date, DATE(procurement_batches.started_at))) as max_days')
            ->first();

        $byMonth = (clone $base)
            ->selectRaw("DATE_FORMAT(procurement_batches.started_at, '%Y-%m') as ym")
            ->selectRaw("COUNT(*) as total")
            ->selectRaw("SUM(CASE WHEN procurement_lines.outcome_status = 'awarded' THEN 1 ELSE 0 END) as awarded")
            ->selectRaw("SUM(CASE WHEN procurement_lines.outcome_status = 'failed' THEN 1 ELSE 0 END) as failed")
            ->selectRaw("SUM(CASE WHEN procurement_lines.outcome_status = 'pending' THEN 1 ELSE 0 END) as pending")
            ->groupBy('ym')
            ->orderBy('ym')
            ->get();

        return [
            'summary' => [
                'total' => (int) ($summary->total ?? 0),
                'awarded' => (int) ($summary->awarded ?? 0),
                'failed' => (int) ($summary->failed ?? 0),
                'pending' => (int) ($summary->pending ?? 0),
                'success_rate' => $successRate,
            ],
            'lead_time' => [
                'avg_days' => $leadTimeStats?->avg_days !== null ? (float) $leadTimeStats->avg_days : null,
                'min_days' => $leadTimeStats?->min_days !== null ? (float) $leadTimeStats->min_days : null,
                'max_days' => $leadTimeStats?->max_days !== null ? (float) $leadTimeStats->max_days : null,
            ],
            'by_month' => $byMonth,
        ];
    }
}
