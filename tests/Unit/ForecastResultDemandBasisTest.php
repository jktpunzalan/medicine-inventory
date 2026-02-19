<?php

namespace Tests\Unit;

use App\DTOs\ForecastResult;
use App\Models\Item;
use Tests\TestCase;

class ForecastResultDemandBasisTest extends TestCase
{
    public function test_demand_basis_passthrough_for_monthly_upload(): void
    {
        $item = new Item([
            'atc_code' => 'ATC-001',
            'item_code' => 'ITEM-001',
            'name' => 'Test Item',
            'unit' => 'pcs',
            'on_hand' => 0,
        ]);
        $item->setRelation('latestInventory', null);

        $months = array_fill(0, 12, 100.0);

        $result = ForecastResult::fromItem($item, $months, ['lead_time_months' => 3, 'safety_stock_months' => 1, 'target_months' => 3], 'MONTHLY_UPLOAD');

        $this->assertEquals('MONTHLY_UPLOAD', $result->demandBasis);
    }

    public function test_demand_basis_falls_back_to_masterlist_average_when_no_months(): void
    {
        $item = new Item([
            'atc_code' => 'ATC-002',
            'item_code' => 'ITEM-002',
            'name' => 'Test Item 2',
            'unit' => 'pcs',
            'average_consumption' => 50,
            'on_hand' => 0,
        ]);
        $item->setRelation('latestInventory', null);

        $result = ForecastResult::fromItem($item, [], ['lead_time_months' => 3, 'safety_stock_months' => 1, 'target_months' => 3], 'DERIVED');

        $this->assertEquals('MASTERLIST_AVERAGE', $result->demandBasis);
        $this->assertEquals(50.0, $result->forecastMonthly);
    }
}
