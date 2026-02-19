<?php

namespace App\Services\Analytics;

use App\Models\Item;
use App\Services\ForecastingService;
use Illuminate\Support\Facades\Schema;

class ClinicalRiskService
{
    public function __construct(
        protected ForecastingService $forecastingService,
        protected InventoryBehaviorService $behaviorService,
        protected ProcurementEffectivenessService $effectivenessService,
        protected LeadTimeAnalyticsService $leadTimeService,
    ) {}

    public function computeItemClinicalRisk(Item $item): array
    {
        $forecast = $this->forecastingService->forecastForItem($item);
        
        $onHand = $forecast->onHand;
        $mos = $forecast->monthsOfStock;
        $rop = $forecast->reorderPoint;
        $stockoutDate = $this->forecastingService->getProjectedStockoutDate($forecast)?->format('Y-m-d');
        
        $observedLeadTimeDays = $this->forecastingService->getObservedLeadTimeDays($item->atc_code);
        $observedLeadTimeMonths = $observedLeadTimeDays !== null 
            ? $this->forecastingService->leadTimeDaysToMonths($observedLeadTimeDays) 
            : null;
        
        $behaviorSummary = $this->behaviorService->getBehaviorSummary($item);
        $pettyCashRatio = $behaviorSummary['metrics']['petty_cash_ratio'] ?? null;
        $volatilityClass = $behaviorSummary['metrics']['volatility_class'] ?? 'INSUFFICIENT_DATA';
        
        $outcomeStats = $this->effectivenessService->getItemOutcomeStats($item);
        $failureRate = $outcomeStats['failure_rate'] ?? null;
        
        $criticality = $item->clinical_criticality ?? 'essential';
        
        $baseRiskMap = [
            'life_saving' => 'HIGH',
            'essential' => 'MEDIUM',
            'supportive' => 'LOW',
            'elective' => 'LOW',
        ];
        $baseRisk = $baseRiskMap[$criticality] ?? 'MEDIUM';
        
        $escalationFactors = [];
        $riskLevel = $baseRisk;
        
        $defaultLeadTimeMonths = $this->forecastingService->settings()['lead_time_months'];
        $effectiveLeadTimeMonths = $observedLeadTimeMonths ?? $defaultLeadTimeMonths;
        
        if ($mos !== null && $mos < $effectiveLeadTimeMonths) {
            $escalationFactors[] = 'MOS below lead time';
            $riskLevel = $this->escalateRisk($riskLevel);
        }
        
        if ($onHand <= $rop) {
            $escalationFactors[] = 'On hand at or below ROP';
            $riskLevel = $this->escalateRisk($riskLevel);
        }
        
        if ($pettyCashRatio !== null && $pettyCashRatio > 0.30) {
            $escalationFactors[] = 'High petty cash dependency (>30%)';
            $riskLevel = $this->escalateRisk($riskLevel);
        }
        
        if ($failureRate !== null && $failureRate > 0.20) {
            $escalationFactors[] = 'High procurement failure rate (>20%)';
            $riskLevel = $this->escalateRisk($riskLevel);
        }
        
        $actionHint = $this->getActionHint($riskLevel, $criticality, $escalationFactors);
        
        return [
            'item_code' => $item->item_code,
            'atc_code' => $item->atc_code,
            'medicine_name' => $item->molecule ?? $item->name,
            'clinical_criticality' => $criticality,
            'clinical_notes' => $item->clinical_notes,
            'base_risk' => $baseRisk,
            'escalation_factors' => $escalationFactors,
            'final_clinical_risk' => $riskLevel,
            'action_hint' => $actionHint,
            'supporting_metrics' => [
                'on_hand' => $onHand,
                'mos' => $mos,
                'rop' => $rop,
                'stockout_date' => $stockoutDate,
                'observed_lead_time_days' => $observedLeadTimeDays,
                'observed_lead_time_months' => $observedLeadTimeMonths,
                'petty_cash_ratio' => $pettyCashRatio,
                'volatility_class' => $volatilityClass,
                'procurement_failure_rate' => $failureRate,
            ],
        ];
    }

    public function getAllItemsClinicalRiskSummary(): array
    {
        $items = Item::with('latestInventory')->where('is_active', true)->orderBy('molecule')->get();
        
        $rows = [];
        foreach ($items as $item) {
            $rows[] = $this->computeItemClinicalRisk($item);
        }
        
        usort($rows, function ($a, $b) {
            $riskRank = ['HIGH' => 0, 'MEDIUM' => 1, 'LOW' => 2];
            $critRank = ['life_saving' => 0, 'essential' => 1, 'supportive' => 2, 'elective' => 3];
            
            $ra = $riskRank[$a['final_clinical_risk']] ?? 99;
            $rb = $riskRank[$b['final_clinical_risk']] ?? 99;
            
            if ($ra !== $rb) {
                return $ra <=> $rb;
            }
            
            $ca = $critRank[$a['clinical_criticality']] ?? 99;
            $cb = $critRank[$b['clinical_criticality']] ?? 99;
            
            return $ca <=> $cb;
        });
        
        return $rows;
    }

    protected function escalateRisk(string $currentRisk): string
    {
        if ($currentRisk === 'LOW') {
            return 'MEDIUM';
        }
        if ($currentRisk === 'MEDIUM') {
            return 'HIGH';
        }
        return 'HIGH';
    }

    protected function getActionHint(string $riskLevel, string $criticality, array $factors): string
    {
        if ($riskLevel === 'HIGH' && $criticality === 'life_saving') {
            return 'Immediate procurement review required';
        }
        if ($riskLevel === 'HIGH') {
            return 'Urgent attention needed';
        }
        if ($riskLevel === 'MEDIUM' && in_array('MOS below lead time', $factors)) {
            return 'Monitor closely; consider early reorder';
        }
        if ($riskLevel === 'MEDIUM') {
            return 'Review within this week';
        }
        return 'No immediate action required';
    }
}
