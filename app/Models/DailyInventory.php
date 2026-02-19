<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyInventory extends Model
{
    use HasFactory;

    protected $fillable = [
        'atc_code',
        'user_id',
        'inventory_date',
        'opening_stock',
        'received_quantity',
        'issued_quantity',
        'expired_quantity',
        'expired_remarks',
        'for_replacement_quantity',
        'for_replacement_remarks',
        'closing_stock',
        'physical_count',
        'variance',
        'variance_status',
        'variance_percent',
        'flags',
        'reviewed_by',
        'reviewed_at',
        'review_notes',
        'remarks',
        'status',
        'entry_status',
        'delivery_reference_no',
        'delivery_source',
        'submitted_at',
    ];

    protected $casts = [
        'inventory_date' => 'date',
        'opening_stock' => 'decimal:2',
        'received_quantity' => 'decimal:2',
        'issued_quantity' => 'decimal:2',
        'expired_quantity' => 'integer',
        'for_replacement_quantity' => 'integer',
        'closing_stock' => 'decimal:2',
        'physical_count' => 'decimal:2',
        'variance' => 'decimal:2',
        'variance_percent' => 'decimal:2',
        'flags' => 'array',
        'reviewed_at' => 'datetime',
        'submitted_at' => 'datetime',
        'entry_status' => 'string',
    ];

    /**
     * Get the item for this inventory.
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'atc_code', 'atc_code');
    }

    /**
     * Get the user who submitted this inventory.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the reviewer who approved/rejected this inventory.
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * Get audit logs for this inventory.
     */
    public function auditLogs()
    {
        return $this->hasMany(\App\Models\InventoryAuditLog::class);
    }

    /**
     * Check if this inventory requires review.
     */
    public function requiresReview(): bool
    {
        return $this->variance_status === 'pending_review';
    }

    /**
     * Check if this inventory is flagged.
     */
    public function isFlagged(): bool
    {
        return $this->variance_status === 'flagged';
    }

    /**
     * Get variance status badge color for UI.
     */
    public function getVarianceStatusColorAttribute(): string
    {
        return match ($this->variance_status) {
            'normal' => 'success',
            'flagged' => 'warning',
            'blocked' => 'danger',
            'pending_review' => 'warning',
            'approved' => 'success',
            'rejected' => 'danger',
            default => 'secondary',
        };
    }

    /**
     * Get variance status label for UI.
     */
    public function getVarianceStatusLabelAttribute(): string
    {
        return match ($this->variance_status) {
            'normal' => 'Normal',
            'flagged' => 'Flagged',
            'blocked' => 'Blocked',
            'pending_review' => 'Pending Review',
            'approved' => 'Approved',
            'rejected' => 'Rejected',
            default => ucfirst($this->variance_status ?? 'Unknown'),
        };
    }

    /**
     * Calculate closing stock automatically.
     */
    public function calculateClosingStock(): float
    {
        $expired = (float) ($this->expired_quantity ?? 0);
        $forReplacement = (float) ($this->for_replacement_quantity ?? 0);
        return $this->opening_stock + $this->received_quantity - $this->issued_quantity - $expired - $forReplacement;
    }

    /**
     * Calculate total outflow (issued + expired).
     */
    public function getTotalOutflow(): float
    {
        return (float) $this->issued_quantity + (float) ($this->expired_quantity ?? 0) + (float) ($this->for_replacement_quantity ?? 0);
    }

    /**
     * Calculate variance automatically.
     */
    public function calculateVariance(): float
    {
        if (is_null($this->physical_count)) {
            return 0;
        }
        return $this->physical_count - $this->closing_stock;
    }

    /**
     * Boot method to auto-calculate fields.
     */
    protected static function boot()
    {
        parent::boot();

        static::saving(function ($inventory) {
            // If physical_count is provided, closing_stock = physical_count (ground truth)
            // Otherwise, calculate closing_stock from the flow formula
            if (!is_null($inventory->physical_count)) {
                $inventory->closing_stock = (float) $inventory->physical_count;
                $inventory->variance = 0; // No variance when using physical count as closing
            } else {
                $inventory->closing_stock = $inventory->calculateClosingStock();
            }
        });
    }
}
