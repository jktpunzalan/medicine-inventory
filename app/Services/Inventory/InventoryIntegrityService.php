<?php

namespace App\Services\Inventory;

use App\DTOs\InventoryEvaluationResult;
use App\Models\DailyInventory;
use App\Models\Item;
use Illuminate\Support\Facades\Config;

class InventoryIntegrityService
{
    /**
     * Evaluate an inventory entry for integrity issues.
     */
    public function evaluate(array $payload, ?DailyInventory $previousDayRecord = null): InventoryEvaluationResult
    {
        $config = $this->getConfig();
        $flags = [];
        $blockReason = null;
        $severity = 'normal';

        // Extract values from payload
        $openingStock = (float) ($payload['opening_stock'] ?? 0);
        $receivedQuantity = (float) ($payload['received_quantity'] ?? 0);
        $issuedQuantity = (float) ($payload['issued_quantity'] ?? 0);
        $expiredQuantity = (float) ($payload['expired_quantity'] ?? 0);
        $forReplacementQuantity = (float) ($payload['for_replacement_quantity'] ?? 0);
        $physicalCount = isset($payload['physical_count']) ? (float) $payload['physical_count'] : null;

        // Calculate closing stock using existing formula
        $computedClosingStock = $openingStock + $receivedQuantity - $issuedQuantity - $expiredQuantity - $forReplacementQuantity;

        // Calculate variance if physical count provided
        $variance = null;
        $variancePercent = null;
        if ($physicalCount !== null) {
            $variance = $physicalCount - $computedClosingStock;
            
            // Calculate variance percent (handle divide-by-zero)
            if (abs($computedClosingStock) > 0.001) {
                $variancePercent = (abs($variance) / abs($computedClosingStock)) * 100;
            } elseif (abs($physicalCount) > 0.001) {
                // If closing is zero but physical count exists, use physical as base
                $variancePercent = 100; // 100% variance
            } else {
                $variancePercent = 0; // Both are zero, no variance
            }
        }

        // ========================================
        // C1) IMPOSSIBLE / ALWAYS BLOCK CHECKS
        // ========================================

        // Check for negative quantities
        if ($openingStock < 0) {
            $flags[] = 'negative_opening_stock';
            $severity = 'blocked';
            $blockReason = 'Opening stock cannot be negative.';
        }

        if ($receivedQuantity < 0) {
            $flags[] = 'negative_received_quantity';
            $severity = 'blocked';
            $blockReason = 'Received quantity cannot be negative.';
        }

        if ($issuedQuantity < 0) {
            $flags[] = 'negative_issued_quantity';
            $severity = 'blocked';
            $blockReason = 'Issued quantity cannot be negative.';
        }

        if ($expiredQuantity < 0) {
            $flags[] = 'negative_expired_quantity';
            $severity = 'blocked';
            $blockReason = 'Expired quantity cannot be negative.';
        }

        if ($forReplacementQuantity < 0) {
            $flags[] = 'negative_for_replacement_quantity';
            $severity = 'blocked';
            $blockReason = 'For replacement quantity cannot be negative.';
        }

        if ($physicalCount !== null && $physicalCount < 0) {
            $flags[] = 'negative_physical_count';
            $severity = 'blocked';
            $blockReason = 'Physical count cannot be negative.';
        }

        // Check max quantity bounds
        $maxQty = $config['max_quantity_per_entry'];
        if ($openingStock > $maxQty || $receivedQuantity > $maxQty || $issuedQuantity > $maxQty || 
            $expiredQuantity > $maxQty || $forReplacementQuantity > $maxQty || 
            ($physicalCount !== null && $physicalCount > $maxQty)) {
            $flags[] = 'exceeds_max_quantity';
            $severity = 'blocked';
            $blockReason = "Quantity exceeds maximum allowed value of {$maxQty}.";
        }

        // Check if expired + for_replacement exceeds available stock
        $availableStock = $openingStock + $receivedQuantity;
        $totalOutflow = $expiredQuantity + $forReplacementQuantity;
        if ($totalOutflow > $availableStock && $severity !== 'blocked') {
            $flags[] = 'outflow_exceeds_available';
            $severity = 'blocked';
            $blockReason = "Expired ({$expiredQuantity}) + For Replacement ({$forReplacementQuantity}) = {$totalOutflow} exceeds available stock ({$availableStock}).";
        }

        // Check negative closing stock (if blocking enabled)
        if ($config['block_negative_closing_stock'] && $computedClosingStock < 0 && $severity !== 'blocked') {
            $flags[] = 'negative_closing_stock';
            $severity = 'blocked';
            $blockReason = 'Entry would result in negative closing stock (' . round($computedClosingStock, 2) . ').';
        }

        // If already blocked, return early
        if ($severity === 'blocked') {
            return new InventoryEvaluationResult(
                $computedClosingStock,
                $variance,
                $variancePercent,
                $flags,
                $severity,
                $blockReason
            );
        }

        // ========================================
        // C2) SUSPICIOUS / FLAG OR REVIEW CHECKS
        // ========================================

        // Check if physical count is required but missing
        if ($config['require_physical_count'] && $physicalCount === null) {
            $flags[] = 'physical_count_required';
            $severity = 'blocked';
            $blockReason = 'Physical count is required but was not provided.';
            return new InventoryEvaluationResult($computedClosingStock, $variance, $variancePercent, $flags, $severity, $blockReason);
        }

        // Check opening stock mismatch with previous day
        if ($previousDayRecord !== null) {
            $previousClosing = (float) $previousDayRecord->closing_stock;
            $mismatch = abs($openingStock - $previousClosing);
            $tolerance = $config['opening_mismatch_tolerance'];

            if ($mismatch > $tolerance) {
                $flags[] = 'opening_stock_mismatch';
                
                if ($config['opening_mismatch_block']) {
                    $severity = 'blocked';
                    $blockReason = "Opening stock ({$openingStock}) doesn't match previous closing ({$previousClosing}).";
                } elseif ($config['opening_mismatch_warn'] && $severity === 'normal') {
                    $severity = 'flagged';
                }
            }
        }

        // Check variance thresholds
        if ($variance !== null) {
            $absVariance = abs($variance);
            $warnAbsolute = $config['variance_warn_absolute'];
            $warnPercent = $config['variance_warn_percent'];
            $blockAbsolute = $config['variance_block_absolute'];
            $blockPercent = $config['variance_block_percent'];

            // Check for blocking variance thresholds
            if ($absVariance >= $blockAbsolute || ($variancePercent !== null && $variancePercent >= $blockPercent)) {
                $flags[] = 'large_variance_requires_review';
                if ($config['enable_supervisor_review'] && $severity !== 'blocked') {
                    $severity = 'pending_review';
                }
            }
            // Check for warning variance thresholds
            elseif ($severity === 'normal') {
                if ($absVariance >= $warnAbsolute || ($variancePercent !== null && $variancePercent >= $warnPercent)) {
                    $flags[] = 'variance_exceeds_threshold';
                    $severity = 'flagged';
                }
            }
        }

        // Check for suspicious physical count (greater than expected without deliveries)
        if ($physicalCount !== null && $receivedQuantity === 0 && $physicalCount > $openingStock) {
            $flags[] = 'physical_count_exceeds_opening_without_delivery';
            if ($severity === 'normal') {
                $severity = 'flagged';
            }
        }

        return new InventoryEvaluationResult(
            $computedClosingStock,
            $variance,
            $variancePercent,
            $flags,
            $severity,
            $blockReason
        );
    }

    /**
     * Get configuration values.
     */
    protected function getConfig(): array
    {
        return [
            'block_negative_closing_stock' => Config::get('inventory_controls.block_negative_closing_stock', true),
            'block_negative_on_hand' => Config::get('inventory_controls.block_negative_on_hand', true),
            'require_physical_count' => Config::get('inventory_controls.require_physical_count', false),
            'max_quantity_per_field' => Config::get('inventory_controls.max_quantity_per_field', 100000),
            'allow_decimal_quantities' => Config::get('inventory_controls.allow_decimal_quantities', false),
            'variance_warn_percent' => Config::get('inventory_controls.variance_warn_percent', 5),
            'variance_block_percent' => Config::get('inventory_controls.variance_block_percent', 20),
            'variance_warn_absolute' => Config::get('inventory_controls.variance_warn_absolute', 10),
            'variance_block_absolute' => Config::get('inventory_controls.variance_block_absolute', 50),
            'opening_mismatch_warn' => Config::get('inventory_controls.opening_mismatch_warn', true),
            'opening_mismatch_block' => Config::get('inventory_controls.opening_mismatch_block', false),
            'opening_mismatch_tolerance' => Config::get('inventory_controls.opening_mismatch_tolerance', 0),
            'enable_supervisor_review' => Config::get('inventory_controls.enable_supervisor_review', true),
        ];
    }

    /**
     * Get previous day's inventory record for an item.
     */
    public function getPreviousDayRecord(string $atcCode, string $currentDate): ?DailyInventory
    {
        $previousDate = \Carbon\Carbon::parse($currentDate)->subDay()->toDateString();
        
        return DailyInventory::where('atc_code', $atcCode)
            ->where('inventory_date', $previousDate)
            ->first();
    }

    /**
     * Calculate variance percent safely (handle divide by zero).
     */
    public static function calculateVariancePercent(float $variance, float $closingStock, ?float $physicalCount = null): ?float
    {
        if (abs($closingStock) > 0.001) {
            return (abs($variance) / abs($closingStock)) * 100;
        }
        
        if ($physicalCount !== null && abs($physicalCount) > 0.001) {
            return 100; // 100% variance when closing is zero
        }
        
        return null;
    }
}
