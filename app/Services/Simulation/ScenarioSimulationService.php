<?php

namespace App\Services\Simulation;

use App\Models\Item;
use App\Services\ForecastingService;
use Carbon\Carbon;

class ScenarioSimulationService
{
    public function __construct(
        protected ForecastingService $forecastingService,
    ) {}

    public function simulate(Item $item, array $scenarioParams): array
    {
        $forecast = $this->forecastingService->forecastForItem($item);
        $settings = $this->forecastingService->settings();
        
        $observedLeadTimeDays = $this->forecastingService->getObservedLeadTimeDays($item->atc_code);
        $baseLeadTimeMonths = $observedLeadTimeDays !== null 
            ? $this->forecastingService->leadTimeDaysToMonths($observedLeadTimeDays)
            : $settings['lead_time_months'];
        
        $safetyStockMonths = (float) config('inventory.safety_stock_months', 1);
        
        $baseForecastMonthly = $forecast->forecastMonthly;
        $baseOnHand = $forecast->onHand;
        $baseSafetyStock = $safetyStockMonths * $baseForecastMonthly;
        $baseRop = ($baseLeadTimeMonths * $baseForecastMonthly) + $baseSafetyStock;
        $baseMos = $baseForecastMonthly > 0 ? $baseOnHand / $baseForecastMonthly : null;
        $baseStockoutDate = $this->computeStockoutDate($baseOnHand, $baseForecastMonthly);
        
        $scenarioType = $scenarioParams['type'] ?? 'lead_time_increase';
        $scenarioValue = (float) ($scenarioParams['value'] ?? 0);
        
        $simForecastMonthly = $baseForecastMonthly;
        $simLeadTimeMonths = $baseLeadTimeMonths;
        $supplyInterruptionMonths = 0;
        
        switch ($scenarioType) {
            case 'lead_time_increase':
                $simLeadTimeMonths = $baseLeadTimeMonths * (1 + $scenarioValue / 100);
                break;
                
            case 'demand_surge':
                $simForecastMonthly = $baseForecastMonthly * (1 + $scenarioValue / 100);
                break;
                
            case 'supply_interruption':
                $supplyInterruptionMonths = (int) $scenarioValue;
                break;
                
            case 'donation_cessation':
                break;
        }
        
        $simSafetyStock = $safetyStockMonths * $simForecastMonthly;
        $simRop = ($simLeadTimeMonths * $simForecastMonthly) + $simSafetyStock;
        $simMos = $simForecastMonthly > 0 ? $baseOnHand / $simForecastMonthly : null;
        $simStockoutDate = $this->computeStockoutDate($baseOnHand, $simForecastMonthly);
        
        if ($supplyInterruptionMonths > 0) {
            $effectiveOnHand = max(0, $baseOnHand - ($supplyInterruptionMonths * $simForecastMonthly));
            $simMos = $simForecastMonthly > 0 ? $effectiveOnHand / $simForecastMonthly : null;
            $simStockoutDate = $this->computeStockoutDate($effectiveOnHand, $simForecastMonthly);
        }
        
        $stockoutDelta = null;
        if ($baseStockoutDate && $simStockoutDate) {
            // Delta convention: simulated - baseline (positive means later, negative means earlier)
            $stockoutDelta = Carbon::parse($baseStockoutDate)->diffInDays(Carbon::parse($simStockoutDate), false);
        }
        
        $riskOutcome = $this->assessRiskOutcome($simMos, $simLeadTimeMonths, $stockoutDelta);
        
        $procurementDeadline = $this->computeProcurementDeadline($simStockoutDate, $simLeadTimeMonths);
        
        $depletionSeries = $this->computeDepletionSeries($baseOnHand, $baseForecastMonthly, $simForecastMonthly, 6);
        
        return [
            'item' => [
                'atc_code' => $item->atc_code,
                'item_code' => $item->item_code,
                'medicine_name' => $item->molecule ?? $item->name,
                'unit' => $item->unit,
            ],
            'scenario' => [
                'type' => $scenarioType,
                'value' => $scenarioValue,
                'label' => $this->getScenarioLabel($scenarioType, $scenarioValue),
            ],
            'baseline' => [
                'forecast_monthly' => round($baseForecastMonthly, 2),
                'lead_time_months' => $baseLeadTimeMonths,
                'on_hand' => $baseOnHand,
                'safety_stock' => round($baseSafetyStock, 2),
                'rop' => round($baseRop, 2),
                'mos' => $baseMos !== null ? round($baseMos, 2) : null,
                'stockout_date' => $baseStockoutDate,
            ],
            'simulated' => [
                'forecast_monthly' => round($simForecastMonthly, 2),
                'lead_time_months' => round($simLeadTimeMonths, 1),
                'on_hand' => $baseOnHand,
                'safety_stock' => round($simSafetyStock, 2),
                'rop' => round($simRop, 2),
                'mos' => $simMos !== null ? round($simMos, 2) : null,
                'stockout_date' => $simStockoutDate,
            ],
            'delta' => [
                'stockout_days' => $stockoutDelta,
                'rop_change' => round($simRop - $baseRop, 2),
                'mos_change' => $baseMos !== null && $simMos !== null ? round($simMos - $baseMos, 2) : null,
            ],
            'risk_outcome' => $riskOutcome,
            'procurement_deadline' => $procurementDeadline,
            'interpretation' => $this->generateInterpretation($scenarioType, $stockoutDelta, $procurementDeadline, $riskOutcome),
            'depletion_series' => $depletionSeries,
        ];
    }

    protected function computeStockoutDate(float $onHand, float $forecastMonthly): ?string
    {
        if ($forecastMonthly <= 0) {
            return null;
        }
        $forecastDaily = $forecastMonthly / 30;
        $daysUntilStockout = $forecastDaily > 0 ? $onHand / $forecastDaily : 0;
        return Carbon::today()->addDays((int) $daysUntilStockout)->format('Y-m-d');
    }

    protected function computeProcurementDeadline(?string $stockoutDate, float $leadTimeMonths): ?string
    {
        if (!$stockoutDate) {
            return null;
        }
        $leadTimeDays = $leadTimeMonths * 30;
        return Carbon::parse($stockoutDate)->subDays((int) $leadTimeDays)->format('Y-m-d');
    }

    protected function assessRiskOutcome(?float $mos, float $leadTimeMonths, ?int $stockoutDelta): string
    {
        if ($mos !== null && $mos < $leadTimeMonths) {
            return 'HIGH';
        }
        if ($stockoutDelta !== null && $stockoutDelta < -30) {
            return 'HIGH';
        }
        if ($stockoutDelta !== null && $stockoutDelta < -14) {
            return 'MEDIUM';
        }
        if ($mos !== null && $mos < $leadTimeMonths * 1.5) {
            return 'MEDIUM';
        }
        return 'LOW';
    }

    protected function getScenarioLabel(string $type, float $value): string
    {
        return match ($type) {
            'lead_time_increase' => "Lead Time +{$value}%",
            'demand_surge' => "Demand +{$value}%",
            'supply_interruption' => "No Supply for " . (int) $value . " month(s)",
            'donation_cessation' => "Donations Removed",
            default => "Custom Scenario",
        };
    }

    protected function generateInterpretation(string $type, ?int $stockoutDelta, ?string $procurementDeadline, string $riskOutcome): array
    {
        $lines = [];
        
        if ($stockoutDelta !== null) {
            if ($stockoutDelta < 0) {
                $lines[] = "Under this scenario, stockout advances by " . abs($stockoutDelta) . " days.";
            } elseif ($stockoutDelta > 0) {
                $lines[] = "Under this scenario, stockout is delayed by {$stockoutDelta} days.";
            } else {
                $lines[] = "Stockout date remains unchanged.";
            }
        }
        
        if ($procurementDeadline) {
            $deadline = Carbon::parse($procurementDeadline);
            if ($deadline->isPast()) {
                $lines[] = "CRITICAL: Procurement should have started already to avoid stockout.";
            } elseif ($deadline->diffInDays(Carbon::today()) <= 7) {
                $lines[] = "URGENT: Procurement must start within 7 days to avoid stockout.";
            } else {
                $lines[] = "Procurement should start by {$procurementDeadline} to avoid stockout.";
            }
        }
        
        if ($riskOutcome === 'HIGH') {
            $lines[] = "Immediate action recommended.";
        } elseif ($riskOutcome === 'MEDIUM') {
            $lines[] = "Monitor closely and prepare contingency.";
        }
        
        return $lines;
    }

    protected function computeDepletionSeries(float $onHand, float $baseForecast, float $simForecast, int $months): array
    {
        $labels = [];
        $baseline = [];
        $simulated = [];
        
        $baseStock = $onHand;
        $simStock = $onHand;
        
        for ($i = 0; $i <= $months; $i++) {
            $labels[] = $i === 0 ? 'Now' : "Month {$i}";
            $baseline[] = max(0, round($baseStock, 0));
            $simulated[] = max(0, round($simStock, 0));
            
            $baseStock -= $baseForecast;
            $simStock -= $simForecast;
        }
        
        return [
            'labels' => $labels,
            'baseline' => $baseline,
            'simulated' => $simulated,
        ];
    }

    public function getAvailableScenarios(): array
    {
        return [
            [
                'type' => 'lead_time_increase',
                'label' => 'Lead Time Increase',
                'options' => [
                    ['value' => 25, 'label' => '+25%'],
                    ['value' => 50, 'label' => '+50%'],
                    ['value' => 100, 'label' => '+100%'],
                ],
            ],
            [
                'type' => 'demand_surge',
                'label' => 'Demand Surge',
                'options' => [
                    ['value' => 20, 'label' => '+20%'],
                    ['value' => 50, 'label' => '+50%'],
                    ['value' => 100, 'label' => '+100%'],
                ],
            ],
            [
                'type' => 'supply_interruption',
                'label' => 'Supply Interruption',
                'options' => [
                    ['value' => 1, 'label' => '1 Month'],
                    ['value' => 2, 'label' => '2 Months'],
                    ['value' => 3, 'label' => '3 Months'],
                ],
            ],
            [
                'type' => 'donation_cessation',
                'label' => 'Donation Cessation',
                'options' => [
                    ['value' => 1, 'label' => 'Remove Donations'],
                ],
            ],
        ];
    }
}
