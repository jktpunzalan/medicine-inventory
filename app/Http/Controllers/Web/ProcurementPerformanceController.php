<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Services\Analytics\ForecastAccuracyService;
use App\Services\Analytics\LeadTimeAnalyticsService;
use App\Services\Analytics\ProcurementEffectivenessService;
use Illuminate\Http\Request;

class ProcurementPerformanceController extends Controller
{
    public function __construct(
        protected ProcurementEffectivenessService $effectivenessService,
        protected LeadTimeAnalyticsService $leadTimeService,
        protected ForecastAccuracyService $forecastAccuracyService,
    ) {}

    public function index(Request $request)
    {
        $from = $request->query('from');
        $to = $request->query('to');

        $outcomeSummary = $this->effectivenessService->getOutcomeSummary($from, $to);
        $outcomeTrend = $this->effectivenessService->getMonthlyOutcomeTrend($from, $to);
        $leadTimeTrend = $this->leadTimeService->getSystemLeadTimeTrends(20);
        $forecastAccuracy = $this->forecastAccuracyService->getSystemForecastAccuracySummary();

        $awardRates = $this->effectivenessService->getAwardFailureRates();
        $leadTimeStats = $this->leadTimeService->getAllItemsLeadTimeStats();
        $forecastAccuracyByItem = $this->forecastAccuracyService->getAllItemsForecastAccuracy();

        $items = Item::where('is_active', true)->orderBy('molecule')->get(['item_code', 'atc_code', 'molecule', 'name']);

        $rows = [];
        foreach ($items as $item) {
            $atc = $item->atc_code;
            $ar = $awardRates[$atc] ?? null;
            $lt = $leadTimeStats[$atc] ?? null;
            $fa = $forecastAccuracyByItem[$atc] ?? null;

            if (!$ar && !$lt && !$fa) {
                continue;
            }

            $flags = [];
            if ($ar && $ar['failure_rate'] !== null && $ar['failure_rate'] >= 0.3) {
                $flags[] = 'HIGH_FAILURE_RATE';
            }
            if ($lt && $lt['std_dev'] !== null && $lt['std_dev'] >= 30) {
                $flags[] = 'HIGH_LEAD_TIME_VARIABILITY';
            }
            if ($fa && $fa['bias'] !== null && $fa['bias'] !== 'NEUTRAL') {
                $flags[] = 'FORECAST_BIAS';
            }

            $rows[] = [
                'item_code' => $item->item_code,
                'atc_code' => $atc,
                'medicine_name' => $item->molecule ?? $item->name,
                'total_procurements' => $ar['total'] ?? 0,
                'award_rate' => $ar['award_rate'] ?? null,
                'avg_lead_time_days' => $lt['avg_lead_time_days'] ?? null,
                'forecast_error_pct' => $fa['avg_percent_error'] ?? null,
                'flags' => $flags,
            ];
        }

        usort($rows, fn($a, $b) => ($b['total_procurements'] ?? 0) <=> ($a['total_procurements'] ?? 0));

        $avgLeadTimeDays = null;
        if (!empty($leadTimeStats)) {
            $sum = 0;
            $cnt = 0;
            foreach ($leadTimeStats as $lt) {
                if ($lt['avg_lead_time_days'] !== null) {
                    $sum += $lt['avg_lead_time_days'] * $lt['count'];
                    $cnt += $lt['count'];
                }
            }
            $avgLeadTimeDays = $cnt > 0 ? round($sum / $cnt, 1) : null;
        }

        return view('analytics.procurement-performance.index', [
            'outcomeSummary' => $outcomeSummary,
            'outcomeTrend' => $outcomeTrend,
            'leadTimeTrend' => $leadTimeTrend,
            'forecastAccuracy' => $forecastAccuracy,
            'avgLeadTimeDays' => $avgLeadTimeDays,
            'rows' => $rows,
            'filters' => [
                'from' => $from,
                'to' => $to,
            ],
        ]);
    }

    public function show(string $item)
    {
        $itemModel = Item::query()
            ->where('item_code', $item)
            ->orWhere('atc_code', $item)
            ->firstOrFail();

        $outcomeStats = $this->effectivenessService->getItemOutcomeStats($itemModel);
        $leadTimeStats = $this->leadTimeService->getLeadTimeStats($itemModel);
        $leadTimeDistribution = $this->leadTimeService->getLeadTimeDistribution($itemModel);
        $leadTimeTrend = $this->leadTimeService->getItemLeadTimeTrend($itemModel, 10);
        $forecastAccuracy = $this->forecastAccuracyService->getItemForecastAccuracySummary($itemModel);
        $forecastErrorSeries = $this->forecastAccuracyService->getForecastErrorSeries($itemModel);

        $interpretations = [];

        if ($leadTimeStats['count'] >= 2 && count($leadTimeTrend['values']) >= 2) {
            $vals = $leadTimeTrend['values'];
            $first = array_slice($vals, 0, (int) ceil(count($vals) / 2));
            $second = array_slice($vals, (int) ceil(count($vals) / 2));
            $avgFirst = count($first) > 0 ? array_sum($first) / count($first) : 0;
            $avgSecond = count($second) > 0 ? array_sum($second) / count($second) : 0;
            if ($avgSecond > $avgFirst * 1.2) {
                $interpretations[] = 'Lead time is increasing over recent procurements.';
            } elseif ($avgSecond < $avgFirst * 0.8) {
                $interpretations[] = 'Lead time is decreasing over recent procurements.';
            }
        }

        if ($forecastAccuracy['has_data'] && $forecastAccuracy['bias'] === 'UNDER_FORECAST') {
            $interpretations[] = 'Forecast consistently underestimates demand.';
        } elseif ($forecastAccuracy['has_data'] && $forecastAccuracy['bias'] === 'OVER_FORECAST') {
            $interpretations[] = 'Forecast consistently overestimates demand.';
        }

        if ($outcomeStats['failure_rate'] !== null && $outcomeStats['failure_rate'] >= 0.3) {
            $interpretations[] = 'High failure rate suggests supplier risk or specification issues.';
        }

        return view('analytics.procurement-performance.show', [
            'item' => $itemModel,
            'outcomeStats' => $outcomeStats,
            'leadTimeStats' => $leadTimeStats,
            'leadTimeDistribution' => $leadTimeDistribution,
            'leadTimeTrend' => $leadTimeTrend,
            'forecastAccuracy' => $forecastAccuracy,
            'forecastErrorSeries' => $forecastErrorSeries,
            'interpretations' => $interpretations,
        ]);
    }
}
