<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Item extends Model
{
    use HasFactory, SoftDeletes;

    protected $primaryKey = 'atc_code';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'atc_code',
        'item_code',
        'molecule',
        'route',
        'technical_specification',
        'name',
        'description',
        'level_1',
        'level_2',
        'level_3',
        'level_4',
        'category',
        'unit',
        'unit_cost_peso',
        'app_quantity',
        'on_hand',
        'monthly_consumption_last_12_months',
        'month_1',
        'month_2',
        'month_3',
        'month_4',
        'month_5',
        'month_6',
        'month_7',
        'month_8',
        'month_9',
        'month_10',
        'month_11',
        'month_12',
        'average_consumption',
        'reorder_level',
        'critical_level',
        'is_active',
        'clinical_criticality',
        'clinical_notes',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'unit_cost_peso' => 'decimal:2',
        'app_quantity' => 'decimal:2',
        'on_hand' => 'decimal:2',
        'monthly_consumption_last_12_months' => 'decimal:2',
        'month_1' => 'decimal:2',
        'month_2' => 'decimal:2',
        'month_3' => 'decimal:2',
        'month_4' => 'decimal:2',
        'month_5' => 'decimal:2',
        'month_6' => 'decimal:2',
        'month_7' => 'decimal:2',
        'month_8' => 'decimal:2',
        'month_9' => 'decimal:2',
        'month_10' => 'decimal:2',
        'month_11' => 'decimal:2',
        'month_12' => 'decimal:2',
        'average_consumption' => 'decimal:2',
        'reorder_level' => 'decimal:2',
        'critical_level' => 'decimal:2',
    ];

    /**
     * Get the daily inventories for this item.
     */
    public function dailyInventories(): HasMany
    {
        return $this->hasMany(DailyInventory::class, 'atc_code', 'atc_code');
    }

    /**
     * Get the latest inventory record for this item.
     */
    public function latestInventory()
    {
        return $this->hasOne(DailyInventory::class, 'atc_code', 'atc_code')
            ->latestOfMany('inventory_date');
    }

    /**
     * Get inventory for a specific date.
     */
    public function inventoryForDate(string $date)
    {
        return $this->dailyInventories()
            ->where('inventory_date', $date)
            ->first();
    }

    /**
     * Check if item is below reorder level.
     */
    public function isBelowReorderLevel(): bool
    {
        $latest = $this->latestInventory;
        return $latest && $latest->closing_stock <= $this->reorder_level;
    }

    /**
     * Check if item is at critical level.
     */
    public function isCritical(): bool
    {
        $latest = $this->latestInventory;
        return $latest && $latest->closing_stock <= $this->critical_level;
    }
}
