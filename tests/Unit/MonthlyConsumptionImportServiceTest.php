<?php

namespace Tests\Unit;

use App\Models\Item;
use App\Models\MonthlyConsumption;
use App\Models\MonthlyConsumptionUploadBatch;
use App\Models\User;
use App\Services\Imports\MonthlyConsumptionImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class MonthlyConsumptionImportServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_import_creates_and_updates_rows(): void
    {
        $user = User::query()->create([
            'name' => 'Importer',
            'email' => 'importer@example.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        $item = Item::query()->create([
            'atc_code' => 'ATC-IMP',
            'item_code' => 'ITEM-IMP',
            'molecule' => 'Import Item',
            'technical_specification' => 'Spec',
            'name' => 'Import Item',
            'unit' => 'pcs',
            'is_active' => true,
            'on_hand' => 0,
        ]);

        $month = 2;
        $year = 2026;

        $csv = implode("\n", [
            'ATC Code,Item Code,Generic Name,Month,Year,Monthly Consumption,Remarks',
            "{$item->atc_code},{$item->item_code},{$item->molecule},{$month},{$year},100,",
        ]);

        $file = UploadedFile::fake()->createWithContent('monthly.csv', $csv);

        $svc = app(MonthlyConsumptionImportService::class);
        $report1 = $svc->import($file, $month, $year, $user->id, false);

        $this->assertTrue($report1['success']);
        $this->assertEquals(1, MonthlyConsumption::query()->count());
        $this->assertEquals(1, MonthlyConsumptionUploadBatch::query()->count());

        $mc = MonthlyConsumption::query()->first();
        $this->assertEquals(100.0, (float) $mc->monthly_consumption);

        // Re-import with a different value; should update existing row
        $csv2 = implode("\n", [
            'ATC Code,Item Code,Generic Name,Month,Year,Monthly Consumption,Remarks',
            "{$item->atc_code},{$item->item_code},{$item->molecule},{$month},{$year},250,",
        ]);
        $file2 = UploadedFile::fake()->createWithContent('monthly2.csv', $csv2);

        $report2 = $svc->import($file2, $month, $year, $user->id, false);

        $this->assertTrue($report2['success']);
        $this->assertEquals(1, MonthlyConsumption::query()->count());
        $this->assertEquals(2, MonthlyConsumptionUploadBatch::query()->count());

        $mc2 = MonthlyConsumption::query()->first();
        $this->assertEquals(250.0, (float) $mc2->monthly_consumption);
    }
}
