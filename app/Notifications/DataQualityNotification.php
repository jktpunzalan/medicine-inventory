<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class DataQualityNotification extends Notification
{
    use Queueable;

    protected string $title;
    protected string $message;
    protected string $severity;
    protected string $issueCode;
    protected string $linkUrl;
    protected ?string $entityType;
    protected ?string $entityId;
    protected array $metadata;

    /**
     * Create a new notification instance.
     */
    public function __construct(
        string $title,
        string $message,
        string $severity,
        string $issueCode,
        string $linkUrl,
        ?string $entityType = null,
        ?string $entityId = null,
        array $metadata = []
    ) {
        $this->title = $title;
        $this->message = $message;
        $this->severity = $severity;
        $this->issueCode = $issueCode;
        $this->linkUrl = $linkUrl;
        $this->entityType = $entityType;
        $this->entityId = $entityId;
        $this->metadata = $metadata;
    }

    /**
     * Get the notification's delivery channels.
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Get the array representation of the notification.
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'message' => $this->message,
            'severity' => $this->severity,
            'issue_code' => $this->issueCode,
            'link_url' => $this->linkUrl,
            'entity_type' => $this->entityType,
            'entity_id' => $this->entityId,
            'metadata' => $this->metadata,
        ];
    }

    /**
     * Create notification for flagged inventory.
     */
    public static function inventoryFlagged(
        string $itemName,
        string $atcCode,
        string $inventoryDate,
        array $flags,
        ?float $variance,
        ?float $variancePercent,
        int $inventoryId
    ): self {
        $flagsText = implode(', ', array_map(fn($f) => str_replace('_', ' ', $f), $flags));
        
        return new self(
            title: 'Inventory entry flagged',
            message: "Variance threshold exceeded for {$itemName} ({$inventoryDate}). Flags: {$flagsText}",
            severity: 'warning',
            issueCode: 'inventory_flagged',
            linkUrl: "/manager/inventory/variance-review/{$inventoryId}",
            entityType: 'daily_inventory',
            entityId: (string) $inventoryId,
            metadata: [
                'atc_code' => $atcCode,
                'inventory_date' => $inventoryDate,
                'flags' => $flags,
                'variance' => $variance,
                'variance_percent' => $variancePercent,
            ]
        );
    }

    /**
     * Create notification for pending review inventory.
     */
    public static function inventoryPendingReview(
        string $itemName,
        string $atcCode,
        string $inventoryDate,
        array $flags,
        ?float $variance,
        ?float $variancePercent,
        int $inventoryId
    ): self {
        return new self(
            title: 'Inventory requires review',
            message: "Large variance detected for {$itemName} ({$inventoryDate}). Supervisor review required.",
            severity: 'critical',
            issueCode: 'inventory_pending_review',
            linkUrl: "/manager/inventory/variance-review/{$inventoryId}",
            entityType: 'daily_inventory',
            entityId: (string) $inventoryId,
            metadata: [
                'atc_code' => $atcCode,
                'inventory_date' => $inventoryDate,
                'flags' => $flags,
                'variance' => $variance,
                'variance_percent' => $variancePercent,
            ]
        );
    }

    /**
     * Create notification for negative on-hand.
     */
    public static function negativeOnHand(string $itemName, string $atcCode, float $onHand): self
    {
        return new self(
            title: 'Negative stock detected',
            message: "{$itemName} has on-hand below zero ({$onHand}). Review and correct baseline.",
            severity: 'critical',
            issueCode: 'negative_on_hand',
            linkUrl: "/manager/data-quality/items/{$atcCode}",
            entityType: 'item',
            entityId: $atcCode,
            metadata: ['on_hand' => $onHand]
        );
    }

    /**
     * Create notification for invalid MOS.
     */
    public static function invalidMOS(string $itemName, string $atcCode): self
    {
        return new self(
            title: 'Invalid MOS detected',
            message: "{$itemName} has invalid MOS calculation (forecast is zero or negative).",
            severity: 'warning',
            issueCode: 'invalid_mos',
            linkUrl: "/manager/data-quality/items/{$atcCode}",
            entityType: 'item',
            entityId: $atcCode,
            metadata: []
        );
    }

    /**
     * Create notification for on-hand mismatch.
     */
    public static function onHandMismatch(
        string $itemName,
        string $atcCode,
        float $onHand,
        float $lastClosing,
        string $inventoryDate
    ): self {
        return new self(
            title: 'Stock mismatch detected',
            message: "{$itemName} on-hand ({$onHand}) doesn't match last closing ({$lastClosing}) from {$inventoryDate}.",
            severity: 'warning',
            issueCode: 'on_hand_mismatch',
            linkUrl: "/manager/data-quality/items/{$atcCode}",
            entityType: 'item',
            entityId: $atcCode,
            metadata: [
                'on_hand' => $onHand,
                'last_closing' => $lastClosing,
                'inventory_date' => $inventoryDate,
            ]
        );
    }

    /**
     * Create notification for duplicate daily inventory.
     */
    public static function duplicateDailyInventory(
        string $itemName,
        string $atcCode,
        string $inventoryDate,
        int $count
    ): self {
        return new self(
            title: 'Duplicate daily inventory found',
            message: "Multiple entries ({$count}) for {$itemName} on {$inventoryDate}.",
            severity: 'warning',
            issueCode: 'duplicate_daily_inventory',
            linkUrl: "/manager/data-quality/items/{$atcCode}",
            entityType: 'item',
            entityId: "{$atcCode}_{$inventoryDate}",
            metadata: [
                'inventory_date' => $inventoryDate,
                'count' => $count,
            ]
        );
    }

    /**
     * Create notification for stale issue reminder.
     */
    public static function staleIssueReminder(
        string $issueType,
        string $entityName,
        string $entityId,
        int $daysOpen,
        string $linkUrl
    ): self {
        $severity = $daysOpen >= 7 ? 'critical' : 'warning';
        
        return new self(
            title: "Unresolved issue ({$daysOpen} days)",
            message: "{$issueType} for {$entityName} has been open for {$daysOpen} days. Please review.",
            severity: $severity,
            issueCode: 'stale_issue_reminder',
            linkUrl: $linkUrl,
            entityType: 'issue',
            entityId: $entityId,
            metadata: [
                'days_open' => $daysOpen,
                'original_issue_type' => $issueType,
            ]
        );
    }
}
