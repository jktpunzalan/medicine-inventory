<?php

namespace App\Services\Inventory;

use App\Models\DailyInventory;
use App\Models\InventoryAuditLog;
use App\Models\User;
use Illuminate\Support\Facades\Config;

class InventoryAuditService
{
    /**
     * Log an inventory action.
     */
    public function log(
        DailyInventory $inventory,
        string $action,
        ?User $actor = null,
        ?array $before = null,
        ?array $after = null,
        ?string $reason = null
    ): ?InventoryAuditLog {
        if (!Config::get('inventory_controls.enable_audit_logging', true)) {
            return null;
        }

        return InventoryAuditLog::create([
            'daily_inventory_id' => $inventory->id,
            'actor_user_id' => $actor?->id,
            'action' => $action,
            'before' => $before,
            'after' => $after,
            'reason' => $reason,
        ]);
    }

    /**
     * Log inventory creation.
     */
    public function logCreate(DailyInventory $inventory, ?User $actor = null, ?string $reason = null): ?InventoryAuditLog
    {
        return $this->log(
            $inventory,
            'create',
            $actor,
            null,
            $this->getSnapshotData($inventory),
            $reason
        );
    }

    /**
     * Log inventory update.
     */
    public function logUpdate(DailyInventory $inventory, array $before, ?User $actor = null, ?string $reason = null): ?InventoryAuditLog
    {
        return $this->log(
            $inventory,
            'update',
            $actor,
            $before,
            $this->getSnapshotData($inventory),
            $reason
        );
    }

    /**
     * Log flagging action.
     */
    public function logFlag(DailyInventory $inventory, array $flags, ?User $actor = null): ?InventoryAuditLog
    {
        return $this->log(
            $inventory,
            'flag',
            $actor,
            null,
            ['flags' => $flags, 'variance_status' => $inventory->variance_status],
            'Entry flagged: ' . implode(', ', $flags)
        );
    }

    /**
     * Log blocking action.
     */
    public function logBlock(DailyInventory $inventory, string $blockReason, ?User $actor = null): ?InventoryAuditLog
    {
        return $this->log(
            $inventory,
            'block',
            $actor,
            null,
            ['variance_status' => 'blocked'],
            $blockReason
        );
    }

    /**
     * Log submission for review.
     */
    public function logSubmitForReview(DailyInventory $inventory, array $flags, ?User $actor = null): ?InventoryAuditLog
    {
        return $this->log(
            $inventory,
            'submit_for_review',
            $actor,
            null,
            ['flags' => $flags, 'variance_status' => 'pending_review'],
            'Entry submitted for supervisor review due to: ' . implode(', ', $flags)
        );
    }

    /**
     * Log approval action.
     */
    public function logApprove(DailyInventory $inventory, User $reviewer, ?string $notes = null): ?InventoryAuditLog
    {
        return $this->log(
            $inventory,
            'approve',
            $reviewer,
            ['variance_status' => $inventory->getOriginal('variance_status')],
            ['variance_status' => 'approved', 'reviewed_by' => $reviewer->id, 'review_notes' => $notes],
            $notes ?? 'Entry approved by supervisor.'
        );
    }

    /**
     * Log rejection action.
     */
    public function logReject(DailyInventory $inventory, User $reviewer, string $notes): ?InventoryAuditLog
    {
        return $this->log(
            $inventory,
            'reject',
            $reviewer,
            ['variance_status' => $inventory->getOriginal('variance_status')],
            ['variance_status' => 'rejected', 'reviewed_by' => $reviewer->id, 'review_notes' => $notes],
            $notes
        );
    }

    /**
     * Log resolution action.
     */
    public function logResolve(DailyInventory $inventory, User $actor, ?string $notes = null): ?InventoryAuditLog
    {
        return $this->log(
            $inventory,
            'resolve',
            $actor,
            ['variance_status' => $inventory->getOriginal('variance_status')],
            ['variance_status' => 'normal'],
            $notes ?? 'Issue resolved.'
        );
    }

    /**
     * Get audit logs for an inventory record.
     */
    public function getLogsForInventory(DailyInventory $inventory)
    {
        return InventoryAuditLog::where('daily_inventory_id', $inventory->id)
            ->with('actor')
            ->orderByDesc('created_at')
            ->get();
    }

    /**
     * Get snapshot data for logging.
     */
    protected function getSnapshotData(DailyInventory $inventory): array
    {
        return [
            'atc_code' => $inventory->atc_code,
            'inventory_date' => $inventory->inventory_date?->toDateString(),
            'opening_stock' => $inventory->opening_stock,
            'received_quantity' => $inventory->received_quantity,
            'issued_quantity' => $inventory->issued_quantity,
            'expired_quantity' => $inventory->expired_quantity,
            'for_replacement_quantity' => $inventory->for_replacement_quantity,
            'closing_stock' => $inventory->closing_stock,
            'physical_count' => $inventory->physical_count,
            'variance' => $inventory->variance,
            'variance_percent' => $inventory->variance_percent,
            'variance_status' => $inventory->variance_status,
            'flags' => $inventory->flags,
        ];
    }
}
