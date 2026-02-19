<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReplacementRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'item_id',
        'request_date',
        'quantity_requested',
        'quantity_fulfilled',
        'status',
        'created_by',
        'remarks',
    ];

    protected $casts = [
        'request_date' => 'date',
        'quantity_requested' => 'integer',
        'quantity_fulfilled' => 'integer',
    ];

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'item_id', 'atc_code');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function fulfillments(): HasMany
    {
        return $this->hasMany(ReplacementFulfillment::class);
    }

    public function getOutstandingQuantityAttribute(): int
    {
        return max(0, $this->quantity_requested - $this->quantity_fulfilled);
    }

    public function isOpen(): bool
    {
        return in_array($this->status, ['open', 'partial']);
    }

    public function updateStatus(): void
    {
        if ($this->quantity_fulfilled >= $this->quantity_requested) {
            $this->status = 'fulfilled';
        } elseif ($this->quantity_fulfilled > 0) {
            $this->status = 'partial';
        } else {
            $this->status = 'open';
        }
        $this->save();
    }
}
