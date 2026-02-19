<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MonthlyConsumption extends Model
{
    protected $fillable = [
        'month',
        'year',
        'atc_code',
        'monthly_consumption',
        'remarks',
        'uploaded_batch_id',
        'created_by',
    ];

    protected $casts = [
        'month' => 'integer',
        'year' => 'integer',
        'monthly_consumption' => 'decimal:2',
    ];

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'atc_code', 'atc_code');
    }

    public function uploadBatch(): BelongsTo
    {
        return $this->belongsTo(MonthlyConsumptionUploadBatch::class, 'uploaded_batch_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
