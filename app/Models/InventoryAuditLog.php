<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryAuditLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'daily_inventory_id',
        'actor_user_id',
        'action',
        'before',
        'after',
        'reason',
    ];

    protected $casts = [
        'before' => 'array',
        'after' => 'array',
    ];

    /**
     * Get the daily inventory record this log belongs to.
     */
    public function dailyInventory(): BelongsTo
    {
        return $this->belongsTo(DailyInventory::class);
    }

    /**
     * Get the user who performed this action.
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }

    /**
     * Get human-readable action label.
     */
    public function getActionLabelAttribute(): string
    {
        return match ($this->action) {
            'create' => 'Created',
            'update' => 'Updated',
            'flag' => 'Flagged',
            'block' => 'Blocked',
            'submit_for_review' => 'Submitted for Review',
            'approve' => 'Approved',
            'reject' => 'Rejected',
            'resolve' => 'Resolved',
            default => ucfirst($this->action),
        };
    }

    /**
     * Get action badge color for UI.
     */
    public function getActionColorAttribute(): string
    {
        return match ($this->action) {
            'create' => 'primary',
            'update' => 'info',
            'flag' => 'warning',
            'block' => 'danger',
            'submit_for_review' => 'warning',
            'approve' => 'success',
            'reject' => 'danger',
            'resolve' => 'success',
            default => 'secondary',
        };
    }
}
