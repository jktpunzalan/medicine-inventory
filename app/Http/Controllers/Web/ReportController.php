<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Services\InventoryService;
use App\Services\AnalyticsService;
use App\Services\Reports\MedicineMonthlyReportService;
use App\Services\Reports\ProcurementPerformanceReportService;
use Illuminate\Http\Request;
use Carbon\Carbon;

class ReportController extends Controller
{
    protected $inventoryService;
    protected $analyticsService;
    protected $medicineMonthlyReportService;
    protected $procurementPerformanceReportService;

    public function __construct(
        InventoryService $inventoryService,
        AnalyticsService $analyticsService,
        MedicineMonthlyReportService $medicineMonthlyReportService,
        ProcurementPerformanceReportService $procurementPerformanceReportService
    ) {
        $this->inventoryService = $inventoryService;
        $this->analyticsService = $analyticsService;
        $this->medicineMonthlyReportService = $medicineMonthlyReportService;
        $this->procurementPerformanceReportService = $procurementPerformanceReportService;
    }

    /**
     * Display inventory history page.
     */
    public function history(Request $request)
    {
        $filters = [
            'start_date' => $request->query('start_date', Carbon::now()->subDays(30)->toDateString()),
            'end_date' => $request->query('end_date', Carbon::today()->toDateString()),
            'atc_code' => $request->query('atc_code'),
            'status' => $request->query('status'),
            'per_page' => 50,
        ];

        $inventories = $this->inventoryService->getInventoryHistory($filters);

        return view('reports.history', [
            'inventories' => $inventories,
            'filters' => $filters,
        ]);
    }

    /**
     * Display detailed reports page.
     */
    public function detailed(Request $request)
    {
        $month = $request->query('month', Carbon::now()->month);
        $year = $request->query('year', Carbon::now()->year);

        $monthlyReport = $this->analyticsService->getMonthlyConsumptionReport($month, $year);

        return view('reports.detailed', [
            'report' => $monthlyReport,
            'month' => $month,
            'year' => $year,
        ]);
    }

    /**
     * Display consumption trends for a specific item.
     */
    public function trends(Request $request, $atcCode)
    {
        $days = $request->query('days', 30);

        $trends = $this->analyticsService->getConsumptionTrends($atcCode, $days);

        return view('reports.trends', compact('trends'));
    }

    /**
     * Display medicine monthly report page.
     */
    public function medicineMonthly(Request $request)
    {
        $items = Item::where('is_active', true)->orderBy('molecule')->get();
        $reportData = null;

        if ($request->filled('item_id')) {
            $item = Item::find($request->item_id);
            if ($item) {
                $from = $request->filled('from') 
                    ? Carbon::parse($request->from)->startOfDay()
                    : Carbon::now()->startOfMonth();
                $to = $request->filled('to')
                    ? Carbon::parse($request->to)->endOfDay()
                    : Carbon::now()->endOfMonth();

                $reportData = $this->medicineMonthlyReportService->buildMonthlyReport($item, $from, $to);
            }
        }

        return view('reports.medicine-monthly', [
            'items' => $items,
            'reportData' => $reportData,
            'selectedItemId' => $request->item_id,
            'from' => $request->from ?? Carbon::now()->startOfMonth()->format('Y-m-d'),
            'to' => $request->to ?? Carbon::now()->endOfMonth()->format('Y-m-d'),
        ]);
    }

    /**
     * Export medicine monthly report as CSV.
     */
    public function exportMedicineMonthly(Request $request)
    {
        $request->validate([
            'item_id' => 'required|exists:items,atc_code',
            'from' => 'required|date',
            'to' => 'required|date|after_or_equal:from',
        ]);

        $item = Item::findOrFail($request->item_id);
        $from = Carbon::parse($request->from)->startOfDay();
        $to = Carbon::parse($request->to)->endOfDay();

        $reportData = $this->medicineMonthlyReportService->buildMonthlyReport($item, $from, $to);
        $csvContent = $this->medicineMonthlyReportService->exportToCsv($reportData);

        $filename = sprintf(
            'medicine_report_%s_%s_to_%s.csv',
            preg_replace('/[^a-zA-Z0-9]/', '_', $item->molecule ?? $item->atc_code),
            $from->format('Ymd'),
            $to->format('Ymd')
        );

        return response($csvContent)
            ->header('Content-Type', 'text/csv')
            ->header('Content-Disposition', 'attachment; filename="' . $filename . '"');
    }

    public function procurementPerformance(Request $request)
    {
        $filters = [
            'start_date' => $request->query('start_date', Carbon::now()->subMonths(6)->startOfDay()->toDateString()),
            'end_date' => $request->query('end_date', Carbon::today()->endOfDay()->toDateString()),
        ];

        $data = $this->procurementPerformanceReportService->build($filters['start_date'], $filters['end_date']);

        return view('reports.procurement-performance', [
            'filters' => $filters,
            'data' => $data,
        ]);
    }
}
