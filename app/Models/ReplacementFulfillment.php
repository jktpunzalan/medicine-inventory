<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReplacementFulfillment extends Model
{
    use HasFactory;

    protected $fillable = [
        'replacement_request_id',
        'delivery_id',
        'item_id',
        'quantity_applied',
        'fulfillment_date',
        'lag_days',
    ];

    protected $casts = [
        'fulfillment_date' => 'date',
        'quantity_applied' => 'integer',
        'lag_days' => 'integer',
    ];

    public function replacementRequest(): BelongsTo
    {
        return $this->belongsTo(ReplacementRequest::class);
    }

    public function delivery(): BelongsTo
    {
        return $this->belongsTo(Delivery::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'item_id', 'atc_code');
    }
}
