<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class TerminologyMapping extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'source_standard_id',
        'source_entry_id',
        'source_code',
        'source_name',
        'target_standard_id',
        'target_entry_id',
        'target_code',
        'target_name',
        'mapping_type',
        'confidence_level',
        'mapping_status',
        'notes',
        'system_atc_code',
        'mapping_batch_id',
        'mapped_by',
        'reviewed_by',
        'mapped_at',
        'reviewed_at',
    ];

    protected $casts = [
        'mapped_at' => 'datetime',
        'reviewed_at' => 'datetime',
    ];

    public function sourceStandard(): BelongsTo
    {
        return $this->belongsTo(TerminologyStandard::class, 'source_standard_id');
    }

    public function targetStandard(): BelongsTo
    {
        return $this->belongsTo(TerminologyStandard::class, 'target_standard_id');
    }

    public function sourceEntry(): BelongsTo
    {
        return $this->belongsTo(TerminologyEntry::class, 'source_entry_id');
    }

    public function targetEntry(): BelongsTo
    {
        return $this->belongsTo(TerminologyEntry::class, 'target_entry_id');
    }

    public function systemItem(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'system_atc_code', 'atc_code');
    }

    public function mappedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'mapped_by');
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
