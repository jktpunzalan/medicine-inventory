<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class TerminologyEntry extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'standard_id',
        'code',
        'name',
        'brand_name',
        'dosage_form',
        'strength',
        'route',
        'description',
        'classification',
        'manufacturer',
        'registration_number',
        'registration_date',
        'expiry_date',
        'additional_fields',
        'is_active',
    ];

    protected $casts = [
        'registration_date' => 'date',
        'expiry_date' => 'date',
        'additional_fields' => 'array',
        'is_active' => 'boolean',
    ];

    public function standard(): BelongsTo
    {
        return $this->belongsTo(TerminologyStandard::class, 'standard_id');
    }

    public function getFullNameAttribute(): string
    {
        $parts = [];
        
        if ($this->name) $parts[] = $this->name;
        if ($this->strength) $parts[] = $this->strength;
        if ($this->dosage_form) $parts[] = $this->dosage_form;
        
        return implode(' ', $parts);
    }
}
