<?php

namespace App\Services\Notifications;

use App\Models\DailyInventory;
use App\Models\Delivery;
use App\Models\User;
use App\Notifications\DataQualityNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class DataQualityNotificationService
{
    /**
     * Get managers/admins to notify.
     */
    protected function getNotifiableUsers()
    {
        return User::whereIn('role', ['manager', 'admin'])->get();
    }

    /**
     * Check if a similar notification already exists today.
     */
    protected function hasRecentNotification(string $issueCode, string $entityId, int $hoursWithin = 24): bool
    {
        $since = now()->subHours($hoursWithin);

        return DB::table('notifications')
            ->where('created_at', '>=', $since)
            ->where('data->issue_code', $issueCode)
            ->where('data->entity_id', $entityId)
            ->exists();
    }

    /**
     * Check if a reminder was already sent for this threshold.
     */
    protected function hasReminderForThreshold(string $entityId, int $thresholdDays): bool
    {
        return DB::table('notifications')
            ->where('data->issue_code', 'stale_issue_reminder')
            ->where('data->entity_id', $entityId)
            ->where('data->metadata->days_open', $thresholdDays)
            ->exists();
    }

    /**
     * Notify managers when a DailyInventory is flagged.
     */
    public function notifyOnFlaggedInventory(DailyInventory $inventory): void
    {
        if ($inventory->variance_status !== 'flagged') {
            return;
        }

        $entityId = (string) $inventory->id;
        
        if ($this->hasRecentNotification('inventory_flagged', $entityId)) {
            return;
        }

        $itemName = $inventory->item?->name ?? $inventory->atc_code;
        $inventoryDate = $inventory->inventory_date->format('M d, Y');

        $notification = DataQualityNotification::inventoryFlagged(
            $itemName,
            $inventory->atc_code,
            $inventoryDate,
            $inventory->flags ?? [],
            $inventory->variance,
            $inventory->variance_percent,
            $inventory->id
        );

        Notification::send($this->getNotifiableUsers(), $notification);
    }

    /**
     * Notify managers when a DailyInventory requires review.
     */
    public function notifyOnPendingReview(DailyInventory $inventory): void
    {
        if ($inventory->variance_status !== 'pending_review') {
            return;
        }

        $entityId = (string) $inventory->id;
        
        if ($this->hasRecentNotification('inventory_pending_review', $entityId)) {
            return;
        }

        $itemName = $inventory->item?->name ?? $inventory->atc_code;
        $inventoryDate = $inventory->inventory_date->format('M d, Y');

        $notification = DataQualityNotification::inventoryPendingReview(
            $itemName,
            $inventory->atc_code,
            $inventoryDate,
            $inventory->flags ?? [],
            $inventory->variance,
            $inventory->variance_percent,
            $inventory->id
        );

        Notification::send($this->getNotifiableUsers(), $notification);
    }

    /**
     * Notify managers of a data quality issue.
     */
    public function notifyOnNewDataQualityIssue(array $issue): void
    {
        $issueCode = strtolower($issue['type']);
        $entityId = (string) $issue['entity_id'];

        if ($this->hasRecentNotification($issueCode, $entityId)) {
            return;
        }

        $notification = match ($issue['type']) {
            'NEGATIVE_ON_HAND' => DataQualityNotification::negativeOnHand(
                $issue['entity_name'],
                $issue['entity_id'],
                $issue['current_value']
            ),
            'INVALID_MOS' => DataQualityNotification::invalidMOS(
                $issue['entity_name'],
                $issue['entity_id']
            ),
            'ON_HAND_VS_LAST_CLOSING_MISMATCH' => DataQualityNotification::onHandMismatch(
                $issue['entity_name'],
                $issue['entity_id'],
                $issue['current_value'],
                $issue['expected_value'],
                $issue['inventory_date'] ?? 'N/A'
            ),
            'DUPLICATE_DAILY_RECORD' => DataQualityNotification::duplicateDailyInventory(
                $issue['entity_name'],
                explode('_', $issue['entity_id'])[0] ?? $issue['entity_id'],
                $issue['inventory_date'] ?? explode('_', $issue['entity_id'])[1] ?? 'N/A',
                $issue['current_value']
            ),
            'MONTHLY_CONSUMPTION_MISMATCH' => new DataQualityNotification(
                title: 'Monthly consumption mismatch',
                message: $issue['message'],
                severity: $issue['severity'] === 'critical' ? 'critical' : 'warning',
                issueCode: 'monthly_consumption_mismatch',
                linkUrl: "/manager/data-quality/items/{$issue['entity_id']}",
                entityType: 'item',
                entityId: (string) $issue['entity_id'],
                metadata: $issue['metadata'] ?? []
            ),
            'INTERVAL_OUTFLOW_NEGATIVE' => new DataQualityNotification(
                title: 'Negative interval outflow detected',
                message: $issue['message'],
                severity: 'warning',
                issueCode: 'interval_outflow_negative',
                linkUrl: "/manager/data-quality/items/{$issue['entity_id']}",
                entityType: 'item',
                entityId: (string) $issue['entity_id'],
                metadata: $issue['metadata'] ?? []
            ),
            default => $this->createGenericNotification($issue),
        };

        if ($notification) {
            Notification::send($this->getNotifiableUsers(), $notification);
        }
    }

    /**
     * Create a generic notification for other issue types.
     */
    protected function createGenericNotification(array $issue): ?DataQualityNotification
    {
        $linkUrl = match ($issue['entity_type']) {
            'item' => "/manager/data-quality/items/{$issue['entity_id']}",
            'daily_inventory' => "/manager/data-quality/daily-inventories/{$issue['entity_id']}",
            'delivery' => "/manager/data-quality/deliveries/{$issue['entity_id']}",
            default => "/manager/data-quality",
        };

        return new DataQualityNotification(
            title: str_replace('_', ' ', $issue['type']),
            message: $issue['message'],
            severity: $issue['severity'] === 'critical' ? 'critical' : 'warning',
            issueCode: strtolower($issue['type']),
            linkUrl: $linkUrl,
            entityType: $issue['entity_type'],
            entityId: (string) $issue['entity_id'],
            metadata: []
        );
    }

    /**
     * Send reminder for stale unresolved issues.
     */
    public function notifyReminderOnStaleIssue(array $issue, int $thresholdDays): void
    {
        $entityId = "{$issue['type']}_{$issue['entity_id']}";

        if ($this->hasReminderForThreshold($entityId, $thresholdDays)) {
            return;
        }

        $linkUrl = match ($issue['entity_type']) {
            'item' => "/manager/data-quality/items/{$issue['entity_id']}",
            'daily_inventory' => "/manager/inventory/variance-review/{$issue['entity_id']}",
            'delivery' => "/manager/data-quality/deliveries/{$issue['entity_id']}",
            default => "/manager/data-quality",
        };

        $notification = DataQualityNotification::staleIssueReminder(
            str_replace('_', ' ', $issue['type']),
            $issue['entity_name'],
            $entityId,
            $thresholdDays,
            $linkUrl
        );

        Notification::send($this->getNotifiableUsers(), $notification);
    }

    /**
     * Notify on flagged delivery.
     */
    public function notifyOnFlaggedDelivery(Delivery $delivery): void
    {
        if ($delivery->integrity_status !== 'flagged') {
            return;
        }

        $entityId = (string) $delivery->id;
        
        if ($this->hasRecentNotification('delivery_flagged', $entityId)) {
            return;
        }

        $itemName = $delivery->item?->name ?? $delivery->atc_code;
        $deliveryDate = $delivery->delivery_date->format('M d, Y');

        $notification = new DataQualityNotification(
            title: 'Delivery entry flagged',
            message: "Delivery for {$itemName} on {$deliveryDate} was flagged for review.",
            severity: 'warning',
            issueCode: 'delivery_flagged',
            linkUrl: "/manager/data-quality/deliveries/{$delivery->id}",
            entityType: 'delivery',
            entityId: $entityId,
            metadata: [
                'atc_code' => $delivery->atc_code,
                'delivery_date' => $deliveryDate,
                'flags' => $delivery->flags ?? [],
            ]
        );

        Notification::send($this->getNotifiableUsers(), $notification);
    }
}
