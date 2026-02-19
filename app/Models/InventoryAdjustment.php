<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryAdjustment extends Model
{
    protected $fillable = [
        'atc_code',
        'adjustment_date',
        'adjustment_type',
        'quantity',
        'before_on_hand',
        'after_on_hand',
        'reason',
        'notes',
        'reference_type',
        'reference_id',
        'created_by',
        'approved_by',
        'approved_at',
        'status',
    ];

    protected $casts = [
        'adjustment_date' => 'date',
        'quantity' => 'decimal:2',
        'before_on_hand' => 'decimal:2',
        'after_on_hand' => 'decimal:2',
        'approved_at' => 'datetime',
    ];

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'atc_code', 'atc_code');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function getAdjustmentTypeLabelAttribute(): string
    {
        return match ($this->adjustment_type) {
            'increase' => 'Stock Increase',
            'decrease' => 'Stock Decrease',
            'correction' => 'Correction',
            default => ucfirst($this->adjustment_type),
        };
    }

    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            'pending' => 'warning',
            'approved' => 'success',
            'rejected' => 'danger',
            default => 'secondary',
        };
    }
}
