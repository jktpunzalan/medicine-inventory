<?php

namespace App\DTOs;

class ForecastResult
{
    public function __construct(
        public readonly string $atcCode,
        public readonly string $itemCode,
        public readonly string $genericName,
        public readonly string $unit,
        public readonly ?float $unitCostPeso,
        public readonly ?string $category,
        public readonly float $onHand,
        public readonly float $forecastMonthly,
        public readonly float $demandLeadTime,
        public readonly float $safetyStock,
        public readonly float $reorderPoint,
        public readonly bool $reorderNow,
        public readonly float $targetStock,
        public readonly float $suggestedOrderQty,
        public readonly ?float $monthsOfStock,
        public readonly string $confidence,
        public readonly int $nonZeroMonthCount,
        public readonly array $monthlyConsumption = [],
        public readonly string $demandBasis = 'DERIVED',
    ) {}

    public static function fromItem(\App\Models\Item $item, array $monthlyConsumption = [], array $settings = [], string $demandBasis = 'DERIVED'): self
    {
        $months = $monthlyConsumption;
        if (empty($months)) {
            // Prefer explicit Month 1..Month 12 columns if present
            $monthColumns = [
                $item->month_1, $item->month_2, $item->month_3, $item->month_4,
                $item->month_5, $item->month_6, $item->month_7, $item->month_8,
                $item->month_9, $item->month_10, $item->month_11, $item->month_12,
            ];

            $hasAnyMonth = collect($monthColumns)->filter(fn($v) => $v !== null)->count() > 0;
            if ($hasAnyMonth) {
                $months = array_map(fn($v) => (float) ($v ?? 0), $monthColumns);
            } elseif ($item->monthly_consumption_last_12_months) {
                // Backward compatibility: If stored as JSON array, parse it
                $raw = $item->monthly_consumption_last_12_months;
                if (is_string($raw)) {
                    $decoded = json_decode($raw, true);
                    $months = is_array($decoded) ? $decoded : [];
                } elseif (is_array($raw)) {
                    $months = $raw;
                }
                $demandBasis = 'LEGACY_JSON';
            }

            if (!empty($months) && $demandBasis === 'DERIVED') {
                $demandBasis = 'MASTERLIST_MONTH_COLUMNS';
            }
        }

        // Ensure we have 12 months of data (pad with zeros if needed)
        $months = array_pad(array_slice((array) $months, 0, 12), 12, 0.0);
        $months = array_map(fn($v) => (float) ($v ?? 0), $months);

        // Compute non-zero mean
        $nonZeroValues = array_filter($months, fn($v) => $v > 0);
        $nonZeroCount = count($nonZeroValues);
        $nonZeroMean = $nonZeroCount > 0 ? array_sum($nonZeroValues) / $nonZeroCount : 0.0;

        // Fallback: use average_consumption from masterlist if no monthly data
        if ($nonZeroMean == 0 && $item->average_consumption !== null && (float) $item->average_consumption > 0) {
            $nonZeroMean = (float) $item->average_consumption;
            $nonZeroCount = 1;
            $demandBasis = 'MASTERLIST_AVERAGE';
        }

        // Determine confidence
        if ($nonZeroCount === 0) {
            $confidence = 'LOW';
        } elseif ($nonZeroCount < 4) {
            $confidence = 'LOW';
        } elseif ($nonZeroCount < 8) {
            $confidence = 'MEDIUM';
        } else {
            $confidence = 'HIGH';
        }

        $leadTime = (int) ($settings['lead_time_months'] ?? 3);
        $safetyStockMonths = (int) ($settings['safety_stock_months'] ?? 1);
        $targetMonths = (int) ($settings['target_months'] ?? 3);

        // Forecast monthly = non-zero mean
        $forecastMonthly = $nonZeroMean;

        // Demand during lead time
        $demandLeadTime = $leadTime * $forecastMonthly;

        $safetyStock = $safetyStockMonths * $forecastMonthly;

        // Reorder point
        $reorderPoint = $demandLeadTime + $safetyStock;

        // On hand: prefer latest inventory closing_stock, fallback to item.on_hand
        $onHand = 0.0;
        $latestInventory = $item->latestInventory;
        if ($latestInventory && $latestInventory->closing_stock !== null) {
            $onHand = (float) $latestInventory->closing_stock;
        } elseif ($item->on_hand !== null) {
            $onHand = (float) $item->on_hand;
        }

        $unitCostPeso = $item->unit_cost_peso !== null ? (float) $item->unit_cost_peso : null;

        // Reorder now?
        $reorderNow = $onHand <= $reorderPoint;

        $targetStock = ($targetMonths * $forecastMonthly) + $safetyStock;

        // Suggested order quantity
        $suggestedOrderQty = max(0, $targetStock - $onHand);

        // Months of stock remaining
        $monthsOfStock = $forecastMonthly > 0 ? $onHand / $forecastMonthly : null;

        return new self(
            atcCode: $item->atc_code,
            itemCode: $item->item_code,
            genericName: $item->molecule ?? $item->name,
            unit: $item->unit ?? 'Piece',
            unitCostPeso: $unitCostPeso,
            category: $item->category,
            onHand: $onHand,
            forecastMonthly: round($forecastMonthly, 2),
            demandLeadTime: round($demandLeadTime, 2),
            safetyStock: round($safetyStock, 2),
            reorderPoint: round($reorderPoint, 2),
            reorderNow: $reorderNow,
            targetStock: round($targetStock, 2),
            suggestedOrderQty: round($suggestedOrderQty, 2),
            monthsOfStock: $monthsOfStock !== null ? round($monthsOfStock, 2) : null,
            confidence: $confidence,
            nonZeroMonthCount: $nonZeroCount,
            monthlyConsumption: $months,
            demandBasis: $demandBasis,
        );
    }

    public function toArray(): array
    {
        return [
            'atc_code' => $this->atcCode,
            'item_code' => $this->itemCode,
            'generic_name' => $this->genericName,
            'unit' => $this->unit,
            'unit_cost_peso' => $this->unitCostPeso,
            'category' => $this->category,
            'on_hand' => $this->onHand,
            'forecast_monthly' => $this->forecastMonthly,
            'demand_lead_time' => $this->demandLeadTime,
            'safety_stock' => $this->safetyStock,
            'reorder_point' => $this->reorderPoint,
            'reorder_now' => $this->reorderNow,
            'target_stock' => $this->targetStock,
            'suggested_order_qty' => $this->suggestedOrderQty,
            'months_of_stock' => $this->monthsOfStock,
            'confidence' => $this->confidence,
            'non_zero_month_count' => $this->nonZeroMonthCount,
            'monthly_consumption' => $this->monthlyConsumption,
            'demand_basis' => $this->demandBasis,
        ];
    }
}
