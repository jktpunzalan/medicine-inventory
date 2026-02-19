<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Delivery extends Model
{
    public const SOURCE_TYPES = ['procurement', 'petty_cash', 'donation', 'replacement'];

    protected $fillable = [
        'atc_code',
        'delivery_date',
        'quantity_received',
        'delivery_reference_no',
        'delivery_source',
        'source_type',
        'procurement_batch_id',
        'procurement_line_id',
        'remarks',
        'flags',
        'integrity_status',
        'created_by',
    ];

    protected $casts = [
        'delivery_date' => 'date',
        'quantity_received' => 'integer',
        'flags' => 'array',
    ];

    /**
     * Check if this delivery is flagged.
     */
    public function isFlagged(): bool
    {
        return $this->integrity_status === 'flagged';
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'atc_code', 'atc_code');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function replacementFulfillments(): HasMany
    {
        return $this->hasMany(ReplacementFulfillment::class);
    }

    public function isReplacement(): bool
    {
        return $this->source_type === 'replacement';
    }
}
