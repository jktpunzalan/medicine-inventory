<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ForecastSnapshot extends Model
{
    protected $fillable = [
        'procurement_batch_id',
        'item_id',
        'forecast_monthly',
        'rop',
        'suggested_order_qty',
    ];

    protected $casts = [
        'forecast_monthly' => 'decimal:2',
        'rop' => 'decimal:2',
        'suggested_order_qty' => 'decimal:2',
    ];

    public function batch(): BelongsTo
    {
        return $this->belongsTo(ProcurementBatch::class, 'procurement_batch_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'item_id', 'atc_code');
    }
}
