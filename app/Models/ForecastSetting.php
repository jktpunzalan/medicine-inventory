<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ForecastSetting extends Model
{
    protected $fillable = [
        'lead_time_months',
        'safety_stock_months',
        'target_months',
    ];

    protected $casts = [
        'lead_time_months' => 'integer',
        'safety_stock_months' => 'integer',
        'target_months' => 'integer',
    ];
}
