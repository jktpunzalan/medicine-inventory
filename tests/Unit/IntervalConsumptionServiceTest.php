<?php

namespace Tests\Unit;

use App\Models\Delivery;
use App\Models\Item;
use App\Models\User;
use App\Services\Analytics\IntervalConsumptionService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IntervalConsumptionServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_interval_series_computes_calendar_day_average_and_outflow(): void
    {
        $user = User::query()->create([
            'name' => 'Tester',
            'email' => 'tester2@example.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        $item = Item::query()->create([
            'atc_code' => 'ATC-IV',
            'item_code' => 'ITEM-IV',
            'molecule' => 'Interval Item',
            'technical_specification' => 'Spec',
            'name' => 'Interval Item',
            'unit' => 'pcs',
            'is_active' => true,
            'on_hand' => 0,
        ]);

        // t0 = 2026-02-01 closing/physical 100
        \App\Models\DailyInventory::query()->create([
            'atc_code' => $item->atc_code,
            'user_id' => $user->id,
            'inventory_date' => '2026-02-01',
            'opening_stock' => 0,
            'received_quantity' => 0,
            'issued_quantity' => 0,
            'closing_stock' => 100,
            'physical_count' => 100,
            'variance' => 0,
            'status' => 'submitted',
        ]);

        // delivery between t0 and t1
        Delivery::query()->create([
            'atc_code' => $item->atc_code,
            'delivery_date' => '2026-02-02',
            'quantity_received' => 30,
            'created_by' => $user->id,
        ]);

        // t1 = 2026-02-04 physical 90
        \App\Models\DailyInventory::query()->create([
            'atc_code' => $item->atc_code,
            'user_id' => $user->id,
            'inventory_date' => '2026-02-04',
            'opening_stock' => 0,
            'received_quantity' => 0,
            'issued_quantity' => 0,
            'closing_stock' => 90,
            'physical_count' => 90,
            'variance' => 0,
            'status' => 'submitted',
        ]);

        $svc = app(IntervalConsumptionService::class);
        $series = $svc->getIntervalSeries($item, Carbon::parse('2026-02-01'), Carbon::parse('2026-02-10'));

        $this->assertCount(1, $series);
        $iv = $series[0];

        // days: 3 (Feb 1 -> Feb 4)
        $this->assertEquals(3, $iv['interval_days']);

        // outflow = (100 + 30) - 90 = 40
        $this->assertEquals(40.0, (float) $iv['interval_outflow']);

        // avg daily = 40/3
        $this->assertEqualsWithDelta(13.3333, (float) $iv['avg_daily_consumption_interval'], 0.0002);
    }
}
