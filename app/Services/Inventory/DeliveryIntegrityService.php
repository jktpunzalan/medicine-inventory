<?php

namespace App\Services\Inventory;

use App\Models\Delivery;
use App\Models\Item;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;

class DeliveryIntegrityService
{
    /**
     * Evaluate a delivery entry for integrity issues.
     */
    public function evaluate(array $payload): array
    {
        $config = $this->getConfig();
        $flags = [];
        $blockReason = null;
        $severity = 'normal'; // normal, flagged, blocked

        $atcCode = $payload['atc_code'] ?? null;
        $quantityReceived = (float) ($payload['quantity_received'] ?? 0);
        $referenceNo = $payload['delivery_reference_no'] ?? null;
        $deliveryDate = $payload['delivery_date'] ?? now()->toDateString();
        $sourceType = $payload['source_type'] ?? null;

        // ========================================
        // BLOCKING CHECKS
        // ========================================

        // Check for missing item
        if (empty($atcCode)) {
            $flags[] = 'missing_item_code';
            $severity = 'blocked';
            $blockReason = 'Item code (atc_code) is required.';
        }

        // Check item exists
        if ($atcCode && !Item::where('atc_code', $atcCode)->exists()) {
            $flags[] = 'invalid_item_code';
            $severity = 'blocked';
            $blockReason = "Item with code '{$atcCode}' does not exist.";
        }

        // Check for negative quantity
        if ($quantityReceived < 0) {
            $flags[] = 'negative_quantity';
            $severity = 'blocked';
            $blockReason = 'Quantity received cannot be negative.';
        }

        // Check for absurd quantity
        $maxQty = $config['max_quantity_per_field'];
        if ($quantityReceived > $maxQty) {
            $flags[] = 'exceeds_max_quantity';
            $severity = 'blocked';
            $blockReason = "Quantity ({$quantityReceived}) exceeds maximum allowed ({$maxQty}).";
        }

        // Check for valid source type
        $validSourceTypes = ['procurement', 'petty_cash', 'donation', 'replacement', 'transfer'];
        if ($sourceType && !in_array($sourceType, $validSourceTypes)) {
            $flags[] = 'invalid_source_type';
            $severity = 'blocked';
            $blockReason = "Invalid source type: '{$sourceType}'.";
        }

        // If blocked, return early
        if ($severity === 'blocked') {
            return [
                'severity' => $severity,
                'flags' => $flags,
                'block_reason' => $blockReason,
            ];
        }

        // ========================================
        // WARNING CHECKS
        // ========================================

        // Check for duplicate reference number
        if ($referenceNo && $config['delivery_duplicate_ref_warn']) {
            $duplicateExists = Delivery::where('atc_code', $atcCode)
                ->where('delivery_reference_no', $referenceNo)
                ->whereDate('delivery_date', $deliveryDate)
                ->exists();

            if ($duplicateExists) {
                $flags[] = 'duplicate_reference_number';
                
                if ($config['delivery_duplicate_ref_block']) {
                    $severity = 'blocked';
                    $blockReason = "Duplicate delivery reference '{$referenceNo}' for this item on this date.";
                } elseif ($severity === 'normal') {
                    $severity = 'flagged';
                }
            }
        }

        // Check for unusually large delivery
        if ($atcCode && $quantityReceived > 0) {
            $avgMonthlyConsumption = $this->getAverageMonthlyConsumption($atcCode);
            $multiplier = $config['delivery_large_quantity_multiplier'];
            
            if ($avgMonthlyConsumption > 0 && $quantityReceived > ($avgMonthlyConsumption * $multiplier)) {
                $flags[] = 'unusually_large_delivery';
                if ($severity === 'normal') {
                    $severity = 'flagged';
                }
            }
        }

        return [
            'severity' => $severity,
            'flags' => $flags,
            'block_reason' => $blockReason,
        ];
    }

    /**
     * Get average monthly consumption for an item.
     */
    protected function getAverageMonthlyConsumption(string $atcCode): float
    {
        $result = DB::table('daily_inventories')
            ->where('atc_code', $atcCode)
            ->where('inventory_date', '>=', now()->subMonths(3)->toDateString())
            ->selectRaw('SUM(issued_quantity) as total, COUNT(DISTINCT DATE_FORMAT(inventory_date, "%Y-%m")) as months')
            ->first();

        if (!$result || !$result->months || $result->months == 0) {
            return 0;
        }

        return (float) $result->total / (float) $result->months;
    }

    /**
     * Get configuration values.
     */
    protected function getConfig(): array
    {
        return [
            'max_quantity_per_field' => Config::get('inventory_controls.max_quantity_per_field', 100000),
            'delivery_duplicate_ref_warn' => Config::get('inventory_controls.delivery_duplicate_ref_warn', true),
            'delivery_duplicate_ref_block' => Config::get('inventory_controls.delivery_duplicate_ref_block', false),
            'delivery_large_quantity_multiplier' => Config::get('inventory_controls.delivery_large_quantity_multiplier', 5),
        ];
    }
}
