<?php

namespace App\Services\Analytics;

use App\Models\Item;
use App\Models\ProcurementLine;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class LeadTimeAnalyticsService
{
    public function getLeadTimeStats(Item $item): array
    {
        $rows = ProcurementLine::query()
            ->join('procurement_batches', 'procurement_batches.id', '=', 'procurement_lines.procurement_batch_id')
            ->where('procurement_lines.item_id', $item->atc_code)
            ->where('procurement_lines.outcome_status', 'awarded')
            ->whereNotNull('procurement_lines.end_date')
            ->whereNotNull('procurement_batches.started_at')
            ->selectRaw('DATEDIFF(procurement_lines.end_date, DATE(procurement_batches.started_at)) as lead_time_days')
            ->get()
            ->pluck('lead_time_days')
            ->map(fn($v) => (int) $v)
            ->filter(fn($v) => $v >= 0)
            ->values()
            ->toArray();

        if (count($rows) === 0) {
            return [
                'count' => 0,
                'avg_lead_time_days' => null,
                'min_lead_time_days' => null,
                'max_lead_time_days' => null,
                'std_dev' => null,
                'avg_lead_time_months' => null,
            ];
        }

        $count = count($rows);
        $avg = array_sum($rows) / $count;
        $min = min($rows);
        $max = max($rows);

        $variance = 0.0;
        foreach ($rows as $v) {
            $variance += pow($v - $avg, 2);
        }
        $stdDev = sqrt($variance / $count);

        return [
            'count' => $count,
            'avg_lead_time_days' => round($avg, 1),
            'min_lead_time_days' => $min,
            'max_lead_time_days' => $max,
            'std_dev' => round($stdDev, 1),
            'avg_lead_time_months' => ceil($avg / 30),
        ];
    }

    public function getLeadTimeDistribution(Item $item): array
    {
        $rows = ProcurementLine::query()
            ->join('procurement_batches', 'procurement_batches.id', '=', 'procurement_lines.procurement_batch_id')
            ->where('procurement_lines.item_id', $item->atc_code)
            ->where('procurement_lines.outcome_status', 'awarded')
            ->whereNotNull('procurement_lines.end_date')
            ->whereNotNull('procurement_batches.started_at')
            ->selectRaw('DATEDIFF(procurement_lines.end_date, DATE(procurement_batches.started_at)) as lead_time_days')
            ->get()
            ->pluck('lead_time_days')
            ->map(fn($v) => (int) $v)
            ->filter(fn($v) => $v >= 0)
            ->values()
            ->toArray();

        $buckets = [
            '0-30' => 0,
            '31-60' => 0,
            '61-90' => 0,
            '91-120' => 0,
            '120+' => 0,
        ];

        foreach ($rows as $days) {
            if ($days <= 30) {
                $buckets['0-30']++;
            } elseif ($days <= 60) {
                $buckets['31-60']++;
            } elseif ($days <= 90) {
                $buckets['61-90']++;
            } elseif ($days <= 120) {
                $buckets['91-120']++;
            } else {
                $buckets['120+']++;
            }
        }

        return [
            'labels' => array_keys($buckets),
            'values' => array_values($buckets),
        ];
    }

    public function getSystemLeadTimeTrends(?int $limit = 20): array
    {
        $rows = ProcurementLine::query()
            ->join('procurement_batches', 'procurement_batches.id', '=', 'procurement_lines.procurement_batch_id')
            ->where('procurement_lines.outcome_status', 'awarded')
            ->whereNotNull('procurement_lines.end_date')
            ->whereNotNull('procurement_batches.started_at')
            ->selectRaw('procurement_batches.started_at as started_at')
            ->selectRaw('procurement_lines.end_date as end_date')
            ->selectRaw('DATEDIFF(procurement_lines.end_date, DATE(procurement_batches.started_at)) as lead_time_days')
            ->orderByDesc('procurement_batches.started_at')
            ->limit($limit)
            ->get();

        $labels = [];
        $values = [];

        foreach ($rows->reverse() as $r) {
            $labels[] = Carbon::parse($r->started_at)->format('M d, Y');
            $values[] = (int) $r->lead_time_days;
        }

        return [
            'labels' => $labels,
            'values' => $values,
        ];
    }

    public function getItemLeadTimeTrend(Item $item, ?int $limit = 10): array
    {
        $rows = ProcurementLine::query()
            ->join('procurement_batches', 'procurement_batches.id', '=', 'procurement_lines.procurement_batch_id')
            ->where('procurement_lines.item_id', $item->atc_code)
            ->where('procurement_lines.outcome_status', 'awarded')
            ->whereNotNull('procurement_lines.end_date')
            ->whereNotNull('procurement_batches.started_at')
            ->selectRaw('procurement_batches.started_at as started_at')
            ->selectRaw('procurement_lines.end_date as end_date')
            ->selectRaw('DATEDIFF(procurement_lines.end_date, DATE(procurement_batches.started_at)) as lead_time_days')
            ->orderByDesc('procurement_batches.started_at')
            ->limit($limit)
            ->get();

        $labels = [];
        $values = [];

        foreach ($rows->reverse() as $r) {
            $labels[] = Carbon::parse($r->started_at)->format('M Y');
            $values[] = (int) $r->lead_time_days;
        }

        return [
            'labels' => $labels,
            'values' => $values,
        ];
    }

    public function getAllItemsLeadTimeStats(): array
    {
        $rows = ProcurementLine::query()
            ->join('procurement_batches', 'procurement_batches.id', '=', 'procurement_lines.procurement_batch_id')
            ->join('items', 'items.atc_code', '=', 'procurement_lines.item_id')
            ->where('items.is_active', true)
            ->where('procurement_lines.outcome_status', 'awarded')
            ->whereNotNull('procurement_lines.end_date')
            ->whereNotNull('procurement_batches.started_at')
            ->groupBy('procurement_lines.item_id')
            ->selectRaw('procurement_lines.item_id')
            ->selectRaw('COUNT(*) as cnt')
            ->selectRaw('AVG(DATEDIFF(procurement_lines.end_date, DATE(procurement_batches.started_at))) as avg_days')
            ->selectRaw('STDDEV(DATEDIFF(procurement_lines.end_date, DATE(procurement_batches.started_at))) as std_dev')
            ->get();

        $results = [];
        foreach ($rows as $r) {
            $results[$r->item_id] = [
                'count' => (int) $r->cnt,
                'avg_lead_time_days' => $r->avg_days !== null ? round((float) $r->avg_days, 1) : null,
                'std_dev' => $r->std_dev !== null ? round((float) $r->std_dev, 1) : null,
            ];
        }

        return $results;
    }
}
