<?php

namespace App\Services\Monitoring;

use App\Models\Item;
use App\Services\Analytics\ClinicalRiskService;
use App\Services\Analytics\InventoryBehaviorService;
use App\Services\Analytics\LeadTimeAnalyticsService;
use App\Services\Analytics\ProcurementEffectivenessService;
use App\Services\ForecastingService;
use Carbon\Carbon;

class WatchlistService
{
    public function __construct(
        protected ForecastingService $forecastingService,
        protected InventoryBehaviorService $behaviorService,
        protected ProcurementEffectivenessService $effectivenessService,
        protected LeadTimeAnalyticsService $leadTimeService,
        protected ClinicalRiskService $clinicalRiskService,
    ) {}

    public function evaluateItem(Item $item): array
    {
        $triggers = [];
        $reasons = [];
        
        $forecast = $this->forecastingService->forecastForItem($item);
        $settings = $this->forecastingService->settings();
        
        $observedLeadTimeDays = $this->forecastingService->getObservedLeadTimeDays($item->atc_code);
        $leadTimeMonths = $observedLeadTimeDays !== null 
            ? $this->forecastingService->leadTimeDaysToMonths($observedLeadTimeDays)
            : $settings['lead_time_months'];
        
        $mos = $forecast->monthsOfStock;
        $stockoutDate = $this->forecastingService->getProjectedStockoutDate($forecast);
        
        if ($mos !== null && $mos < $leadTimeMonths) {
            $triggers[] = 'MOS_BELOW_LEAD_TIME';
            $reasons[] = "MOS ({$mos}) is below lead time ({$leadTimeMonths} months)";
        }
        
        if ($stockoutDate) {
            $leadTimeDays = $leadTimeMonths * 30;
            $daysUntilStockout = Carbon::today()->diffInDays($stockoutDate, false);
            if ($daysUntilStockout < $leadTimeDays) {
                $triggers[] = 'STOCKOUT_WITHIN_LEAD_TIME';
                $reasons[] = "Stockout projected within lead time window";
            }
        }
        
        $behaviorSummary = $this->behaviorService->getBehaviorSummary($item);
        $volatilityClass = $behaviorSummary['metrics']['volatility_class'] ?? 'INSUFFICIENT_DATA';
        $pettyCashRatio = $behaviorSummary['metrics']['petty_cash_ratio'] ?? null;
        
        if ($volatilityClass === 'HIGHLY_VOLATILE') {
            $triggers[] = 'HIGHLY_VOLATILE';
            $reasons[] = "Demand is highly volatile";
        }
        
        if ($pettyCashRatio !== null && $pettyCashRatio > 0.30) {
            $triggers[] = 'HIGH_PETTY_CASH';
            $reasons[] = "High petty cash dependency (" . round($pettyCashRatio * 100, 1) . "%)";
        }
        
        $outcomeStats = $this->effectivenessService->getItemOutcomeStats($item);
        $failureRate = $outcomeStats['failure_rate'] ?? null;
        
        if ($failureRate !== null && $failureRate > 0.20) {
            $triggers[] = 'HIGH_PROCUREMENT_FAILURE';
            $reasons[] = "High procurement failure rate (" . round($failureRate * 100, 1) . "%)";
        }
        
        $criticality = $item->clinical_criticality ?? 'essential';
        $clinicalRisk = $this->clinicalRiskService->computeItemClinicalRisk($item);
        $finalRisk = $clinicalRisk['final_clinical_risk'] ?? 'MEDIUM';
        
        if ($criticality === 'life_saving' && $finalRisk === 'HIGH') {
            $triggers[] = 'CRITICAL_CLINICAL_RISK';
            $reasons[] = "Life-saving medicine at high clinical risk";
        }
        
        $severity = $this->computeSeverity($triggers, $criticality);
        
        return [
            'item_id' => $item->atc_code,
            'item_code' => $item->item_code,
            'medicine_name' => $item->molecule ?? $item->name,
            'unit' => $item->unit,
            'clinical_criticality' => $criticality,
            'triggers' => $triggers,
            'watchlist_reasons' => $reasons,
            'severity' => $severity,
            'on_watchlist' => count($triggers) > 0,
            'supporting_data' => [
                'mos' => $mos !== null ? round($mos, 2) : null,
                'lead_time_months' => $leadTimeMonths,
                'stockout_date' => $stockoutDate?->format('Y-m-d'),
                'volatility_class' => $volatilityClass,
                'petty_cash_ratio' => $pettyCashRatio,
                'failure_rate' => $failureRate,
                'clinical_risk' => $finalRisk,
            ],
        ];
    }

    public function getActiveWatchlist(): array
    {
        $items = Item::with('latestInventory')->where('is_active', true)->get();
        
        $watchlist = [];
        foreach ($items as $item) {
            $evaluation = $this->evaluateItem($item);
            if ($evaluation['on_watchlist']) {
                $evaluation['first_detected_at'] = Carbon::now()->toDateTimeString();
                $evaluation['last_updated_at'] = Carbon::now()->toDateTimeString();
                $watchlist[] = $evaluation;
            }
        }
        
        usort($watchlist, function ($a, $b) {
            $sevRank = ['HIGH' => 0, 'MEDIUM' => 1, 'LOW' => 2];
            $critRank = ['life_saving' => 0, 'essential' => 1, 'supportive' => 2];
            
            $sa = $sevRank[$a['severity']] ?? 99;
            $sb = $sevRank[$b['severity']] ?? 99;
            
            if ($sa !== $sb) {
                return $sa <=> $sb;
            }
            
            $ca = $critRank[$a['clinical_criticality']] ?? 99;
            $cb = $critRank[$b['clinical_criticality']] ?? 99;
            
            return $ca <=> $cb;
        });
        
        return $watchlist;
    }

    public function getWatchlistSummary(): array
    {
        $watchlist = $this->getActiveWatchlist();
        
        $high = 0;
        $medium = 0;
        $low = 0;
        $lifeSaving = 0;
        
        foreach ($watchlist as $entry) {
            match ($entry['severity']) {
                'HIGH' => $high++,
                'MEDIUM' => $medium++,
                'LOW' => $low++,
                default => null,
            };
            
            if ($entry['clinical_criticality'] === 'life_saving') {
                $lifeSaving++;
            }
        }
        
        return [
            'total' => count($watchlist),
            'high_severity' => $high,
            'medium_severity' => $medium,
            'low_severity' => $low,
            'life_saving_count' => $lifeSaving,
            'items' => $watchlist,
        ];
    }

    protected function computeSeverity(array $triggers, string $criticality): string
    {
        $highTriggers = ['CRITICAL_CLINICAL_RISK', 'STOCKOUT_WITHIN_LEAD_TIME'];
        $mediumTriggers = ['MOS_BELOW_LEAD_TIME', 'HIGH_PROCUREMENT_FAILURE', 'HIGHLY_VOLATILE'];
        
        foreach ($triggers as $t) {
            if (in_array($t, $highTriggers)) {
                return 'HIGH';
            }
        }
        
        if ($criticality === 'life_saving' && count($triggers) > 0) {
            return 'HIGH';
        }
        
        foreach ($triggers as $t) {
            if (in_array($t, $mediumTriggers)) {
                return 'MEDIUM';
            }
        }
        
        return count($triggers) > 0 ? 'LOW' : 'LOW';
    }
}
