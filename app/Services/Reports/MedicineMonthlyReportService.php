<?php

namespace App\Services\Reports;

use App\Models\Delivery;
use App\Models\DailyInventory;
use App\Models\Item;
use App\Services\ForecastingService;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class MedicineMonthlyReportService
{
    public function __construct(
        protected ForecastingService $forecastingService
    ) {}

    /**
     * Build a monthly report for a specific item and date range.
     */
    public function buildMonthlyReport(Item $item, Carbon $from, Carbon $to): array
    {
        $dailyRecords = DailyInventory::where('atc_code', $item->atc_code)
            ->whereBetween('inventory_date', [$from->startOfDay(), $to->endOfDay()])
            ->orderBy('inventory_date')
            ->get();

        $importedMonthly = $this->getImportedMonthlyConsumption($item, $to);

        // Summary calculations
        $summary = $this->calculateSummary($item, $dailyRecords, $from, $to, $importedMonthly);

        // Daily detail
        $dailyDetail = $dailyRecords->map(fn($record) => [
            'inventory_date' => $record->inventory_date->format('Y-m-d'),
            'opening_stock' => (float) $record->opening_stock,
            'received_quantity' => (float) $record->received_quantity,
            'issued_quantity' => (float) $record->issued_quantity,
            'closing_stock' => (float) $record->closing_stock,
            'physical_count' => $record->physical_count !== null ? (float) $record->physical_count : null,
            'variance' => (float) $record->variance,
            'entry_status' => $record->entry_status ?? 'normal',
            'delivery_reference_no' => $record->delivery_reference_no,
            'delivery_source' => $record->delivery_source,
            'remarks' => $record->remarks,
        ])->toArray();

        // Forecast snapshot
        $forecast = $this->forecastingService->forecastForItem($item);
        $forecastSnapshot = [
            'forecast_monthly' => $forecast->forecastMonthly,
            'demand_lead_time' => $forecast->demandLeadTime,
            'safety_stock' => $forecast->safetyStock,
            'reorder_point' => $forecast->reorderPoint,
            'months_of_stock' => $forecast->monthsOfStock,
            'reorder_now' => $forecast->reorderNow,
            'confidence' => $forecast->confidence,
        ];

        return [
            'item' => [
                'atc_code' => $item->atc_code,
                'generic_name' => $item->molecule ?? $item->name,
                'name' => $item->name,
                'unit' => $item->unit,
                'category' => $item->category,
            ],
            'period' => [
                'from' => $from->format('Y-m-d'),
                'to' => $to->format('Y-m-d'),
            ],
            'imported_monthly_consumption' => $importedMonthly,
            'summary' => $summary,
            'daily_detail' => $dailyDetail,
            'forecast_snapshot' => $forecastSnapshot,
        ];
    }

    /**
     * Calculate summary KPIs for the report period.
     */
    protected function calculateSummary(Item $item, Collection $dailyRecords, Carbon $from, Carbon $to, array $importedMonthly): array
    {
        // Beginning stock: opening stock of first day, or previous month's closing
        $beginningStock = 0.0;
        if ($dailyRecords->isNotEmpty()) {
            $beginningStock = (float) $dailyRecords->first()->opening_stock;
        } else {
            // Try to get previous day's closing stock
            $previousRecord = DailyInventory::where('atc_code', $item->atc_code)
                ->where('inventory_date', '<', $from)
                ->orderByDesc('inventory_date')
                ->first();
            $beginningStock = $previousRecord
                ? (float) $previousRecord->closing_stock
                : (float) ($item->on_hand ?? 0);
        }

        // Total delivered: prefer deliveries table, fallback to daily records
        $totalDelivered = (float) Delivery::where('atc_code', $item->atc_code)
            ->whereBetween('delivery_date', [$from->toDateString(), $to->toDateString()])
            ->sum('quantity_received');

        if ($totalDelivered <= 0 && $dailyRecords->isNotEmpty()) {
            $totalDelivered = (float) $dailyRecords->sum('received_quantity');
        }

        // Total issued: prefer imported monthly consumption (month_1..month_12) within the selected range.
        // Fallback to daily records only if imported months have no usable values for the range.
        $fromMonth = $from->copy()->startOfMonth();
        $toMonth = $to->copy()->startOfMonth();

        $totalIssuedImported = (float) collect($importedMonthly['months'])
            ->filter(fn($m) => Carbon::parse($m['month_start'])->betweenIncluded($fromMonth, $toMonth))
            ->sum('consumption');

        $totalIssuedDaily = (float) $dailyRecords->sum('issued_quantity');

        $totalIssued = $totalIssuedImported > 0 ? $totalIssuedImported : $totalIssuedDaily;

        // System closing stock
        $systemClosingStock = $beginningStock + $totalDelivered - $totalIssued;

        // Latest physical count in month
        $lastPhysicalRecord = $dailyRecords
            ->filter(fn($r) => $r->physical_count !== null)
            ->sortByDesc('inventory_date')
            ->first();
        $latestPhysicalCount = $lastPhysicalRecord ? (float) $lastPhysicalRecord->physical_count : null;

        // Variance
        $variance = $latestPhysicalCount !== null ? $latestPhysicalCount - $systemClosingStock : null;

        // Days with missing entries
        $daysMissingEntries = $dailyRecords->where('entry_status', 'missing')->count();

        // Expected days in period
        $expectedDays = $from->diffInDays($to) + 1;
        $actualEntries = $dailyRecords->count();
        $missingDays = max(0, $expectedDays - $actualEntries);

        return [
            'beginning_stock' => round($beginningStock, 2),
            'total_delivered' => round((float) $totalDelivered, 2),
            'total_issued' => round((float) $totalIssued, 2),
            'system_closing_stock' => round($systemClosingStock, 2),
            'latest_physical_count' => $latestPhysicalCount !== null ? round($latestPhysicalCount, 2) : null,
            'variance' => $variance !== null ? round($variance, 2) : null,
            'days_missing_entries' => $daysMissingEntries,
            'expected_days' => $expectedDays,
            'actual_entries' => $actualEntries,
            'missing_days' => $missingDays,
        ];
    }

    protected function getImportedMonthlyConsumption(Item $item, Carbon $anchorDate): array
    {
        $months = [];

        // CSV Month 1..12 are treated as rolling last 12 months where month_12 is the latest month.
        // Anchor mapping to the report end date so filtering by from/to months matches user selection.
        $anchorMonthStart = $anchorDate->copy()->startOfMonth();

        for ($n = 1; $n <= 12; $n++) {
            $monthsBack = 12 - $n;
            $monthStart = $anchorMonthStart->copy()->subMonths($monthsBack)->startOfMonth();
            $field = 'month_' . $n;

            $months[] = [
                'month_label' => $monthStart->format('M Y'),
                'month_start' => $monthStart->toDateString(),
                'field' => $field,
                'consumption' => (float) ($item->{$field} ?? 0),
            ];
        }

        return [
            'months' => $months,
            'total_12_months' => round(collect($months)->sum('consumption'), 2),
        ];
    }

    /**
     * Export report data as CSV content.
     */
    public function exportToCsv(array $reportData): string
    {
        $lines = [];

        // Summary section
        $lines[] = ['Medicine Monthly Report'];
        $lines[] = [''];
        $lines[] = ['Item Information'];
        $lines[] = ['ATC Code', $reportData['item']['atc_code']];
        $lines[] = ['Generic Name', $reportData['item']['generic_name']];
        $lines[] = ['Unit', $reportData['item']['unit']];
        $lines[] = ['Category', $reportData['item']['category'] ?? 'N/A'];
        $lines[] = [''];
        $lines[] = ['Report Period'];
        $lines[] = ['From', $reportData['period']['from']];
        $lines[] = ['To', $reportData['period']['to']];
        $lines[] = [''];
        $lines[] = ['Summary KPIs'];
        $lines[] = ['Beginning Stock', $reportData['summary']['beginning_stock']];
        $lines[] = ['Total Delivered', $reportData['summary']['total_delivered']];
        $lines[] = ['Total Issued/Consumption', $reportData['summary']['total_issued']];
        $lines[] = ['System Closing Stock', $reportData['summary']['system_closing_stock']];
        $lines[] = ['Latest Physical Count', $reportData['summary']['latest_physical_count'] ?? 'N/A'];
        $lines[] = ['Variance', $reportData['summary']['variance'] ?? 'N/A'];
        $lines[] = ['Days with Missing Entries', $reportData['summary']['days_missing_entries']];
        $lines[] = ['Expected Days', $reportData['summary']['expected_days']];
        $lines[] = ['Actual Entries', $reportData['summary']['actual_entries']];
        $lines[] = [''];
        $lines[] = ['Forecast Snapshot'];
        $lines[] = ['Forecast Monthly', $reportData['forecast_snapshot']['forecast_monthly']];
        $lines[] = ['Lead Time Demand', $reportData['forecast_snapshot']['demand_lead_time']];
        $lines[] = ['Safety Stock', $reportData['forecast_snapshot']['safety_stock']];
        $lines[] = ['Reorder Point', $reportData['forecast_snapshot']['reorder_point']];
        $lines[] = ['Months of Stock', $reportData['forecast_snapshot']['months_of_stock'] ?? 'N/A'];
        $lines[] = ['Reorder Now', $reportData['forecast_snapshot']['reorder_now'] ? 'Yes' : 'No'];
        $lines[] = ['Confidence', $reportData['forecast_snapshot']['confidence']];
        $lines[] = [''];
        $lines[] = [''];
        $lines[] = ['Daily Detail'];
        $lines[] = [
            'Date',
            'Opening Stock',
            'Received',
            'Issued',
            'Closing Stock',
            'Physical Count',
            'Variance',
            'Entry Status',
            'Delivery Ref',
            'Delivery Source',
            'Remarks',
        ];

        foreach ($reportData['daily_detail'] as $row) {
            $lines[] = [
                $row['inventory_date'],
                $row['opening_stock'],
                $row['received_quantity'],
                $row['issued_quantity'],
                $row['closing_stock'],
                $row['physical_count'] ?? '',
                $row['variance'],
                $row['entry_status'],
                $row['delivery_reference_no'] ?? '',
                $row['delivery_source'] ?? '',
                $row['remarks'] ?? '',
            ];
        }

        // Convert to CSV string
        $handle = fopen('php://temp', 'r+');
        foreach ($lines as $line) {
            fputcsv($handle, $line);
        }
        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return $csv;
    }
}
