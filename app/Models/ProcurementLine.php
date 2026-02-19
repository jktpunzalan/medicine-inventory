<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProcurementLine extends Model
{
    protected $fillable = [
        'procurement_batch_id',
        'item_id',
        'medicine_name_snapshot',
        'unit',
        'on_hand_snapshot',
        'avg_monthly_consumption_snapshot',
        'prev_month_consumption_snapshot',
        'quantity_needed',
        'unit_cost',
        'total_cost',
        'outcome_status',
        'decision_date',
        'end_date',
        'awarded_quantity',
        'outcome_notes',
        'created_by',
    ];

    protected $casts = [
        'on_hand_snapshot' => 'decimal:2',
        'avg_monthly_consumption_snapshot' => 'decimal:2',
        'prev_month_consumption_snapshot' => 'decimal:2',
        'unit_cost' => 'decimal:2',
        'total_cost' => 'decimal:2',
        'decision_date' => 'date',
        'end_date' => 'date',
    ];

    public function batch(): BelongsTo
    {
        return $this->belongsTo(ProcurementBatch::class, 'procurement_batch_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'item_id', 'atc_code');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
