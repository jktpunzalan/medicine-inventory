<?php

namespace App\Services\Analytics;

use App\Models\DailyInventory;
use App\Models\ForecastSnapshot;
use App\Models\Item;
use App\Models\ProcurementBatch;
use App\Models\ProcurementLine;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ForecastAccuracyService
{
    public function compareForecastVsActual(Item $item, int $procurementBatchId): ?array
    {
        $snapshot = ForecastSnapshot::query()
            ->where('procurement_batch_id', $procurementBatchId)
            ->where('item_id', $item->atc_code)
            ->first();

        if (!$snapshot) {
            return null;
        }

        $batch = ProcurementBatch::find($procurementBatchId);
        if (!$batch || !$batch->started_at) {
            return null;
        }

        $forecastMonths = 3;
        $startDate = Carbon::parse($batch->started_at)->startOfMonth();
        $endDate = $startDate->copy()->addMonths($forecastMonths)->subDay();

        $actualConsumption = (float) DailyInventory::query()
            ->where('atc_code', $item->atc_code)
            ->whereBetween('inventory_date', [$startDate, $endDate])
            ->sum('issued_quantity');

        $forecastedConsumption = (float) $snapshot->forecast_monthly * $forecastMonths;

        $error = $actualConsumption - $forecastedConsumption;
        $percentError = $forecastedConsumption != 0 ? ($error / $forecastedConsumption) * 100 : null;
        $absPercentError = $percentError !== null ? abs($percentError) : null;

        return [
            'procurement_batch_id' => $procurementBatchId,
            'batch_started_at' => $batch->started_at->toDateString(),
            'forecast_monthly' => (float) $snapshot->forecast_monthly,
            'forecast_total' => $forecastedConsumption,
            'actual_consumption' => $actualConsumption,
            'forecast_error' => $error,
            'percent_error' => $percentError !== null ? round($percentError, 1) : null,
            'abs_percent_error' => $absPercentError !== null ? round($absPercentError, 1) : null,
            'within_20_pct' => $absPercentError !== null && $absPercentError <= 20,
        ];
    }

    public function getForecastErrorSeries(Item $item): array
    {
        $snapshots = ForecastSnapshot::query()
            ->where('item_id', $item->atc_code)
            ->join('procurement_batches', 'procurement_batches.id', '=', 'forecast_snapshots.procurement_batch_id')
            ->orderBy('procurement_batches.started_at')
            ->select('forecast_snapshots.*', 'procurement_batches.started_at')
            ->get();

        $labels = [];
        $forecasted = [];
        $actual = [];
        $errors = [];

        foreach ($snapshots as $snap) {
            $result = $this->compareForecastVsActual($item, $snap->procurement_batch_id);
            if ($result) {
                $labels[] = Carbon::parse($snap->started_at)->format('M Y');
                $forecasted[] = $result['forecast_total'];
                $actual[] = $result['actual_consumption'];
                $errors[] = $result['percent_error'];
            }
        }

        return [
            'labels' => $labels,
            'forecasted' => $forecasted,
            'actual' => $actual,
            'errors' => $errors,
        ];
    }

    public function getItemForecastAccuracySummary(Item $item): array
    {
        $snapshots = ForecastSnapshot::query()
            ->where('item_id', $item->atc_code)
            ->join('procurement_batches', 'procurement_batches.id', '=', 'forecast_snapshots.procurement_batch_id')
            ->orderBy('procurement_batches.started_at')
            ->select('forecast_snapshots.*', 'procurement_batches.started_at')
            ->get();

        if ($snapshots->isEmpty()) {
            return [
                'has_data' => false,
                'comparison_count' => 0,
                'avg_percent_error' => null,
                'mape' => null,
                'within_20_pct_rate' => null,
                'bias' => null,
            ];
        }

        $errors = [];
        $absErrors = [];
        $within20 = 0;

        foreach ($snapshots as $snap) {
            $result = $this->compareForecastVsActual($item, $snap->procurement_batch_id);
            if ($result && $result['percent_error'] !== null) {
                $errors[] = $result['percent_error'];
                $absErrors[] = $result['abs_percent_error'];
                if ($result['within_20_pct']) {
                    $within20++;
                }
            }
        }

        if (count($errors) === 0) {
            return [
                'has_data' => false,
                'comparison_count' => 0,
                'avg_percent_error' => null,
                'mape' => null,
                'within_20_pct_rate' => null,
                'bias' => null,
            ];
        }

        $avgError = array_sum($errors) / count($errors);
        $mape = array_sum($absErrors) / count($absErrors);
        $within20Rate = $within20 / count($errors);

        $bias = 'NEUTRAL';
        if ($avgError > 10) {
            $bias = 'UNDER_FORECAST';
        } elseif ($avgError < -10) {
            $bias = 'OVER_FORECAST';
        }

        return [
            'has_data' => true,
            'comparison_count' => count($errors),
            'avg_percent_error' => round($avgError, 1),
            'mape' => round($mape, 1),
            'within_20_pct_rate' => round($within20Rate * 100, 1),
            'bias' => $bias,
        ];
    }

    public function getSystemForecastAccuracySummary(): array
    {
        $snapshots = ForecastSnapshot::query()
            ->join('procurement_batches', 'procurement_batches.id', '=', 'forecast_snapshots.procurement_batch_id')
            ->join('items', 'items.atc_code', '=', 'forecast_snapshots.item_id')
            ->where('items.is_active', true)
            ->select('forecast_snapshots.*', 'procurement_batches.started_at')
            ->get();

        if ($snapshots->isEmpty()) {
            return [
                'has_data' => false,
                'total_comparisons' => 0,
                'within_20_pct_rate' => null,
                'mape' => null,
            ];
        }

        $absErrors = [];
        $within20 = 0;
        $total = 0;

        foreach ($snapshots as $snap) {
            $item = Item::where('atc_code', $snap->item_id)->first();
            if (!$item) continue;

            $result = $this->compareForecastVsActual($item, $snap->procurement_batch_id);
            if ($result && $result['abs_percent_error'] !== null) {
                $absErrors[] = $result['abs_percent_error'];
                if ($result['within_20_pct']) {
                    $within20++;
                }
                $total++;
            }
        }

        if ($total === 0) {
            return [
                'has_data' => false,
                'total_comparisons' => 0,
                'within_20_pct_rate' => null,
                'mape' => null,
            ];
        }

        return [
            'has_data' => true,
            'total_comparisons' => $total,
            'within_20_pct_rate' => round(($within20 / $total) * 100, 1),
            'mape' => round(array_sum($absErrors) / count($absErrors), 1),
        ];
    }

    public function getAllItemsForecastAccuracy(): array
    {
        $itemIds = ForecastSnapshot::query()
            ->distinct()
            ->pluck('item_id');

        $results = [];
        foreach ($itemIds as $itemId) {
            $item = Item::where('atc_code', $itemId)->where('is_active', true)->first();
            if (!$item) continue;

            $summary = $this->getItemForecastAccuracySummary($item);
            if ($summary['has_data']) {
                $results[$itemId] = $summary;
            }
        }

        return $results;
    }
}
