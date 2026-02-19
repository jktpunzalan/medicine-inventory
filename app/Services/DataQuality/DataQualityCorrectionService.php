<?php

namespace App\Services\DataQuality;

use App\Models\DailyInventory;
use App\Models\Delivery;
use App\Models\InventoryAdjustment;
use App\Models\InventoryAuditLog;
use App\Models\Item;
use App\Models\ProcurementLine;
use App\Models\ReplacementRequest;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DataQualityCorrectionService
{
    /**
     * Create a stock adjustment to correct on_hand.
     */
    public function createStockAdjustment(
        string $atcCode,
        float $quantity,
        string $type, // 'increase', 'decrease', 'correction'
        string $reason,
        User $actor,
        ?string $notes = null,
        ?string $referenceType = null,
        ?int $referenceId = null
    ): InventoryAdjustment {
        return DB::transaction(function () use ($atcCode, $quantity, $type, $reason, $actor, $notes, $referenceType, $referenceId) {
            $item = Item::where('atc_code', $atcCode)->lockForUpdate()->firstOrFail();
            $beforeOnHand = (float) $item->on_hand;

            // Calculate new on_hand based on type
            $afterOnHand = match ($type) {
                'increase' => $beforeOnHand + abs($quantity),
                'decrease' => $beforeOnHand - abs($quantity),
                'correction' => $quantity, // Direct set
                default => throw new \InvalidArgumentException("Invalid adjustment type: {$type}"),
            };

            // Create adjustment record
            $adjustment = InventoryAdjustment::create([
                'atc_code' => $atcCode,
                'adjustment_date' => now()->toDateString(),
                'adjustment_type' => $type,
                'quantity' => abs($quantity),
                'before_on_hand' => $beforeOnHand,
                'after_on_hand' => $afterOnHand,
                'reason' => $reason,
                'notes' => $notes,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'created_by' => $actor->id,
                'approved_by' => $actor->id, // Auto-approved for managers
                'approved_at' => now(),
                'status' => 'approved',
            ]);

            // Update item on_hand
            $item->update(['on_hand' => $afterOnHand]);

            return $adjustment;
        });
    }

    /**
     * Mark a daily inventory record as superseded (for duplicates).
     */
    public function markDailyInventorySuperseded(
        DailyInventory $inventory,
        User $actor,
        ?string $reason = null
    ): DailyInventory {
        return DB::transaction(function () use ($inventory, $actor, $reason) {
            $before = $inventory->toArray();

            $inventory->update(['is_superseded' => true]);

            // Log the action
            InventoryAuditLog::create([
                'daily_inventory_id' => $inventory->id,
                'actor_user_id' => $actor->id,
                'action' => 'update',
                'before' => $before,
                'after' => ['is_superseded' => true],
                'reason' => $reason ?? 'Marked as superseded (duplicate record)',
            ]);

            return $inventory->fresh();
        });
    }

    /**
     * Void a delivery with stock reversal.
     */
    public function voidDelivery(
        Delivery $delivery,
        User $actor,
        string $reason
    ): Delivery {
        return DB::transaction(function () use ($delivery, $actor, $reason) {
            if ($delivery->is_voided) {
                throw new \InvalidArgumentException('Delivery is already voided.');
            }

            // Get item and reverse the stock
            $item = Item::where('atc_code', $delivery->atc_code)->lockForUpdate()->first();
            
            if ($item) {
                $beforeOnHand = (float) $item->on_hand;
                $afterOnHand = $beforeOnHand - (float) $delivery->quantity_received;

                // Create reversal adjustment
                InventoryAdjustment::create([
                    'atc_code' => $delivery->atc_code,
                    'adjustment_date' => now()->toDateString(),
                    'adjustment_type' => 'decrease',
                    'quantity' => $delivery->quantity_received,
                    'before_on_hand' => $beforeOnHand,
                    'after_on_hand' => $afterOnHand,
                    'reason' => "Reversal for voided delivery #{$delivery->id}",
                    'notes' => $reason,
                    'reference_type' => 'delivery',
                    'reference_id' => $delivery->id,
                    'created_by' => $actor->id,
                    'approved_by' => $actor->id,
                    'approved_at' => now(),
                    'status' => 'approved',
                ]);

                $item->update(['on_hand' => $afterOnHand]);
            }

            // Mark delivery as voided
            $delivery->update([
                'is_voided' => true,
                'voided_by' => $actor->id,
                'voided_at' => now(),
                'void_reason' => $reason,
            ]);

            return $delivery->fresh();
        });
    }

    /**
     * Fix procurement line dates/status.
     */
    public function fixProcurementLine(
        ProcurementLine $line,
        array $updates,
        User $actor,
        string $reason
    ): ProcurementLine {
        return DB::transaction(function () use ($line, $updates, $actor, $reason) {
            $before = $line->toArray();

            // Only allow specific fields to be updated
            $allowedFields = ['end_date', 'outcome_status', 'decision_date'];
            $filteredUpdates = array_intersect_key($updates, array_flip($allowedFields));

            $line->update($filteredUpdates);

            // Log to inventory_audit_logs (using a generic approach)
            DB::table('inventory_audit_logs')->insert([
                'daily_inventory_id' => 0, // Placeholder - would need schema update for other entity types
                'actor_user_id' => $actor->id,
                'action' => 'update',
                'before' => json_encode(['procurement_line' => $before]),
                'after' => json_encode(['procurement_line' => $filteredUpdates]),
                'reason' => $reason,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return $line->fresh();
        });
    }

    /**
     * Close or cancel a stale replacement request.
     */
    public function closeReplacementRequest(
        ReplacementRequest $request,
        User $actor,
        string $reason,
        string $newStatus = 'cancelled'
    ): ReplacementRequest {
        return DB::transaction(function () use ($request, $actor, $reason, $newStatus) {
            if (!in_array($newStatus, ['fulfilled', 'cancelled', 'closed'])) {
                throw new \InvalidArgumentException("Invalid status: {$newStatus}");
            }

            $request->update([
                'status' => $newStatus,
                'remarks' => ($request->remarks ? $request->remarks . "\n\n" : '') . 
                          "[" . now()->toDateTimeString() . "] Closed by {$actor->name}: {$reason}",
            ]);

            return $request->fresh();
        });
    }

    /**
     * Sync item on_hand with latest closing stock.
     */
    public function syncOnHandWithLatestClosing(
        string $atcCode,
        User $actor,
        ?string $reason = null
    ): ?InventoryAdjustment {
        $item = Item::where('atc_code', $atcCode)->first();
        if (!$item) {
            return null;
        }

        $latestInventory = DailyInventory::where('atc_code', $atcCode)
            ->where('is_superseded', false)
            ->whereNotNull('closing_stock')
            ->orderByDesc('inventory_date')
            ->first();

        if (!$latestInventory) {
            return null;
        }

        $difference = abs($item->on_hand - $latestInventory->closing_stock);
        if ($difference < 0.01) {
            return null; // Already synced
        }

        return $this->createStockAdjustment(
            $atcCode,
            $latestInventory->closing_stock,
            'correction',
            $reason ?? "Sync with latest closing stock from {$latestInventory->inventory_date->toDateString()}",
            $actor,
            "Before: {$item->on_hand}, After: {$latestInventory->closing_stock}",
            'daily_inventory',
            $latestInventory->id
        );
    }
}
