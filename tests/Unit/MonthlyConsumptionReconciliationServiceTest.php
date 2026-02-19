<?php

namespace Tests\Unit;

use App\Models\Delivery;
use App\Models\Item;
use App\Models\MonthlyConsumption;
use App\Models\User;
use App\Services\DataQuality\MonthlyConsumptionReconciliationService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MonthlyConsumptionReconciliationServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_reconciliation_detects_mismatch(): void
    {
        $user = User::query()->create([
            'name' => 'Tester',
            'email' => 'tester@example.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        $item = Item::query()->create([
            'atc_code' => 'ATC-X',
            'item_code' => 'ITEM-X',
            'molecule' => 'Item X',
            'technical_specification' => 'Spec',
            'name' => 'Item X',
            'unit' => 'pcs',
            'is_active' => true,
            'on_hand' => 100,
        ]);

        $year = 2026;
        $month = 2;

        MonthlyConsumption::query()->create([
            'month' => $month,
            'year' => $year,
            'atc_code' => $item->atc_code,
            'monthly_consumption' => 500,
            'created_by' => $user->id,
        ]);

        // Create two inventory logs: Feb 1 closing 100, Feb 11 closing 80, with delivery 30 => outflow = 50 over interval.
        // Derived for month should be ~50, submitted is 500 => mismatch.
        \App\Models\DailyInventory::query()->create([
            'atc_code' => $item->atc_code,
            'user_id' => $user->id,
            'inventory_date' => Carbon::create(2026, 2, 1)->toDateString(),
            'opening_stock' => 100,
            'received_quantity' => 0,
            'issued_quantity' => 0,
            'closing_stock' => 100,
            'physical_count' => 100,
            'variance' => 0,
            'status' => 'submitted',
        ]);

        Delivery::query()->create([
            'atc_code' => $item->atc_code,
            'delivery_date' => Carbon::create(2026, 2, 5)->toDateString(),
            'quantity_received' => 30,
            'created_by' => $user->id,
        ]);

        \App\Models\DailyInventory::query()->create([
            'atc_code' => $item->atc_code,
            'user_id' => $user->id,
            'inventory_date' => Carbon::create(2026, 2, 11)->toDateString(),
            'opening_stock' => 0,
            'received_quantity' => 0,
            'issued_quantity' => 0,
            'closing_stock' => 80,
            'physical_count' => 80,
            'variance' => 0,
            'status' => 'submitted',
        ]);

        $svc = app(MonthlyConsumptionReconciliationService::class);
        $issues = $svc->getIssuesForMonth($year, $month);

        $this->assertTrue($issues->contains(fn($i) => $i['type'] === 'MONTHLY_CONSUMPTION_MISMATCH'));
    }
}
