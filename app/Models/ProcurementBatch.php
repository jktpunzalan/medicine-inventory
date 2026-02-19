<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProcurementBatch extends Model
{
    protected $fillable = [
        'title',
        'status',
        'started_at',
        'created_by',
        'finalized_by',
        'finalized_at',
        'notes',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'finalized_at' => 'datetime',
    ];

    public function lines(): HasMany
    {
        return $this->hasMany(ProcurementLine::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function finalizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finalized_by');
    }
}
