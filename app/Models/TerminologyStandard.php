<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class TerminologyStandard extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'standard_name',
        'standard_code',
        'description',
        'version',
        'source_file',
        'file_type',
        'total_records',
        'uploaded_by',
        'uploaded_at',
        'is_active',
        'metadata',
    ];

    protected $casts = [
        'uploaded_at' => 'datetime',
        'is_active' => 'boolean',
        'metadata' => 'array',
        'total_records' => 'integer',
    ];

    public function entries(): HasMany
    {
        return $this->hasMany(TerminologyEntry::class, 'standard_id');
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function sourceMappings(): HasMany
    {
        return $this->hasMany(TerminologyMapping::class, 'source_standard_id');
    }

    public function targetMappings(): HasMany
    {
        return $this->hasMany(TerminologyMapping::class, 'target_standard_id');
    }
}
