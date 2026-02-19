<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MonthlyConsumptionUploadBatch extends Model
{
    protected $fillable = [
        'month',
        'year',
        'original_filename',
        'uploaded_by',
        'uploaded_at',
        'status',
        'error_summary',
    ];

    protected $casts = [
        'month' => 'integer',
        'year' => 'integer',
        'uploaded_at' => 'datetime',
    ];

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function consumptions(): HasMany
    {
        return $this->hasMany(MonthlyConsumption::class, 'uploaded_batch_id');
    }
}
