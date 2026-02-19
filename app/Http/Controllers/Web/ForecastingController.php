<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Models\ForecastSetting;
use App\Services\ForecastingService;
use Illuminate\Http\Request;

class ForecastingController extends Controller
{
    public function __construct(
        protected ForecastingService $forecastingService
    ) {}

    /**
     * Display forecasting list with all items and their forecast summary.
     */
    public function index(Request $request)
    {
        $query = Item::where('is_active', true);

        // Search functionality
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('molecule', 'like', "%{$search}%")
                  ->orWhere('name', 'like', "%{$search}%")
                  ->orWhere('atc_code', 'like', "%{$search}%");
            });
        }

        // Category filter
        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        // Reorder filter
        if ($request->filled('reorder_status')) {
            // We'll filter after computing forecasts
        }

        $items = $query->orderBy('molecule')->get();

        // Compute forecasts for all items
        $forecasts = $items->map(fn(Item $item) => $this->forecastingService->forecastForItem($item));

        // Apply reorder status filter if needed
        if ($request->filled('reorder_status')) {
            if ($request->reorder_status === 'reorder') {
                $forecasts = $forecasts->filter(fn($f) => $f->reorderNow);
            } elseif ($request->reorder_status === 'ok') {
                $forecasts = $forecasts->filter(fn($f) => !$f->reorderNow);
            }
        }

        // Paginate manually
        $page = $request->get('page', 1);
        $perPage = 20;
        $total = $forecasts->count();
        $paginatedForecasts = $forecasts->slice(($page - 1) * $perPage, $perPage)->values();

        $pagination = new \Illuminate\Pagination\LengthAwarePaginator(
            $paginatedForecasts,
            $total,
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->except('page')]
        );

        $categories = Item::where('is_active', true)->distinct()->pluck('category')->filter();

        $settings = ForecastSetting::query()->first();

        return view('forecasting.index', [
            'forecasts' => $pagination,
            'categories' => $categories,
            'settings' => (object) [
                'lead_time_months' => (int) ($settings?->lead_time_months ?? 3),
                'safety_stock_months' => (int) ($settings?->safety_stock_months ?? 1),
                'target_months' => (int) ($settings?->target_months ?? 3),
            ],
        ]);
    }

    /**
     * Display detailed analytics for a specific item.
     */
    public function show(string $itemCode)
    {
        $item = Item::query()->where('item_code', $itemCode)->firstOrFail();
        $analytics = $this->forecastingService->getItemAnalytics($item);

        $settings = ForecastSetting::query()->first();
        $formula = [
            'lead_time_months' => (int) ($settings?->lead_time_months ?? 3),
            'safety_stock_months' => (int) ($settings?->safety_stock_months ?? 1),
            'target_months' => (int) ($settings?->target_months ?? 3),
        ];

        return view('forecasting.show', [
            'item' => $item,
            'forecast' => $analytics['forecast'],
            'monthlyConsumption' => $analytics['monthly_consumption'],
            'monthlyDeliveries' => $analytics['monthly_deliveries'],
            'monthlyPettyCash' => $analytics['monthly_petty_cash'] ?? [],
            'monthlyExpired' => $analytics['monthly_expired'] ?? [],
            'monthlyForReplacement' => $analytics['monthly_for_replacement'] ?? [],
            'monthlyReplacementDeliveries' => $analytics['monthly_replacement_deliveries'] ?? [],
            'monthLabels' => $analytics['month_labels'],
            'monthKeys' => $analytics['month_keys'] ?? [],
            'rangeStart' => $analytics['range_start'] ?? null,
            'rangeEnd' => $analytics['range_end'] ?? null,
            'procurementMarkers' => $analytics['procurement_markers'] ?? [],
            'procurementStartMarkers' => $analytics['procurement_start_markers'] ?? [],
            'observedLeadTimeDays' => $analytics['observed_lead_time_days'] ?? null,
            'observedLeadTimeMonths' => $analytics['observed_lead_time_months'] ?? null,
            'projectedProcurementDate' => $analytics['projected_procurement_date'],
            'projectedStockoutDate' => $analytics['projected_stockout_date'],
            'formula' => $formula,
        ]);
    }

    public function showByAtc(Item $item)
    {
        return $this->show($item->item_code);
    }
}
