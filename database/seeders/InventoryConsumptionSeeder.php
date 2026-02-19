<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Item;
use App\Models\DailyInventory;
use App\Models\User;
use Carbon\Carbon;

class InventoryConsumptionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * Generates daily inventory records from Jan 2024 to Dec 2025
     * with realistic consumption patterns
     */
    public function run(): void
    {
        // Get a user to assign inventory records to
        $user = User::where('email', 'manager@example.com')->first();
        if (!$user) {
            $user = User::first();
        }
        
        if (!$user) {
            $this->command->error('No users found. Please run DatabaseSeeder first.');
            return;
        }

        // Get existing items or import from Reference Table
        $items = Item::limit(10)->get();
        
        if ($items->isEmpty()) {
            $this->command->info('No items found. Importing from Reference Table...');
            $imported = $this->importFromReferenceTable();
            if ($imported > 0) {
                $items = Item::limit(10)->get();
            } else {
                $this->command->info('Could not import from Reference Table. Creating sample items...');
                $this->createSampleItems();
                $items = Item::limit(10)->get();
            }
        }

        $this->command->info('Generating inventory and consumption data from Jan 2024 to Dec 2025...');

        $startDate = Carbon::create(2024, 1, 1);
        $endDate = Carbon::create(2025, 12, 31);
        $currentDate = $startDate->copy();

        $progressBar = $this->command->getOutput()->createProgressBar($endDate->diffInDays($startDate));

        foreach ($items as $item) {
            $currentDate = $startDate->copy();
            $previousClosingStock = rand(500, 1000); // Starting inventory

            while ($currentDate <= $endDate) {
                // Skip weekends for more realistic data
                if ($currentDate->isWeekend()) {
                    $currentDate->addDay();
                    continue;
                }

                // Generate consumption pattern
                $baseConsumption = $this->getBaseConsumption($item->atc_code);
                $dailyConsumption = $this->generateDailyConsumption($baseConsumption, $currentDate);
                
                // Occasional deliveries to replenish stock
                $receivedQuantity = 0;
                if ($previousClosingStock < 200 || rand(1, 30) == 1) {
                    $receivedQuantity = rand(300, 800);
                }

                $openingStock = $previousClosingStock;
                $closingStock = $openingStock + $receivedQuantity - $dailyConsumption;
                
                // Ensure stock doesn't go negative
                if ($closingStock < 0) {
                    $receivedQuantity += abs($closingStock) + rand(100, 300);
                    $closingStock = $openingStock + $receivedQuantity - $dailyConsumption;
                }

                DailyInventory::create([
                    'atc_code' => $item->atc_code,
                    'user_id' => $user->id,
                    'inventory_date' => $currentDate->format('Y-m-d'),
                    'opening_stock' => $openingStock,
                    'received_quantity' => $receivedQuantity,
                    'issued_quantity' => $dailyConsumption,
                    'closing_stock' => $closingStock,
                    'physical_count' => $closingStock,
                    'variance' => 0,
                    'status' => 'submitted',
                    'remarks' => 'Seeded data for ' . $currentDate->format('Y-m-d'),
                ]);

                $previousClosingStock = $closingStock;
                $currentDate->addDay();
                $progressBar->advance();
            }
        }

        $progressBar->finish();
        $this->command->newLine();
        $this->command->info('✓ Inventory and consumption data seeded successfully!');
        $this->command->info('  - Date range: Jan 2024 to Dec 2025');
        $this->command->info('  - Items seeded: ' . $items->count());
        $this->command->info('  - Total records: ~' . ($items->count() * 500) . ' daily inventory records');
    }

    /**
     * Get base consumption rate for item
     */
    private function getBaseConsumption($atcCode): int
    {
        // Different medicine types have different consumption rates
        $hash = crc32($atcCode);
        $rates = [5, 10, 15, 20, 25, 30, 40, 50];
        return $rates[$hash % count($rates)];
    }

    /**
     * Generate daily consumption with realistic variations
     */
    private function generateDailyConsumption(int $baseConsumption, Carbon $date): int
    {
        // Add seasonal variation (higher in winter months)
        $seasonalFactor = 1.0;
        if (in_array($date->month, [12, 1, 2])) {
            $seasonalFactor = 1.3; // 30% higher in winter
        } elseif (in_array($date->month, [6, 7, 8])) {
            $seasonalFactor = 1.1; // 10% higher in summer
        }

        // Add random daily variation (±30%)
        $variation = rand(70, 130) / 100;
        
        // Weekday factor (slightly higher consumption Mon-Wed)
        $weekdayFactor = 1.0;
        if (in_array($date->dayOfWeek, [1, 2, 3])) {
            $weekdayFactor = 1.1;
        }

        $consumption = $baseConsumption * $seasonalFactor * $variation * $weekdayFactor;
        
        return max(0, round($consumption));
    }

    /**
     * Import items from Reference Table CSV
     */
    private function importFromReferenceTable(): int
    {
        $csvPath = base_path('references/Reference Tables/PNF + ATC.xlsx - Sheet1.csv');
        
        if (!file_exists($csvPath)) {
            return 0;
        }

        $imported = 0;
        $handle = fopen($csvPath, 'r');
        
        if ($handle === false) {
            return 0;
        }

        // Skip header row
        fgetcsv($handle, 0, ',');
        
        // Import first 10 items
        while (($row = fgetcsv($handle, 0, ',')) !== false && $imported < 10) {
            if (count($row) < 8) {
                continue;
            }
            
            $molecule = trim($row[0] ?? '');
            $route = trim($row[1] ?? '');
            $specification = trim($row[2] ?? '');
            $level1 = trim($row[3] ?? '');
            $level2 = trim($row[4] ?? '');
            $level3 = trim($row[5] ?? '');
            $level4 = trim($row[6] ?? '');
            $atcCode = trim($row[7] ?? '');
            
            // Skip if ATC code or molecule is missing
            if (empty($atcCode) || empty($molecule)) {
                continue;
            }
            
            // Generate item code
            $itemCode = strtoupper(substr($molecule, 0, 3)) . '-' . $atcCode;
            
            // Build display name
            $displayName = $molecule;
            if ($route) {
                $displayName .= ' (' . str_replace(':', '', $route) . ')';
            }
            if ($specification) {
                $displayName .= ' - ' . $specification;
            }
            
            // Extract unit
            $unit = 'Piece';
            if (stripos($specification, 'tablet') !== false) $unit = 'Tablet';
            elseif (stripos($specification, 'capsule') !== false) $unit = 'Capsule';
            elseif (stripos($specification, 'vial') !== false) $unit = 'Vial';
            elseif (stripos($specification, 'ampul') !== false) $unit = 'Ampule';
            elseif (stripos($specification, 'bottle') !== false) $unit = 'Bottle';
            
            try {
                Item::create([
                    'atc_code' => $atcCode,
                    'item_code' => $itemCode,
                    'molecule' => $molecule,
                    'route' => $route,
                    'technical_specification' => $specification,
                    'name' => $displayName,
                    'description' => $specification,
                    'level_1' => $level1,
                    'level_2' => $level2,
                    'level_3' => $level3,
                    'level_4' => $level4,
                    'category' => $level2 ?: $level1,
                    'unit' => $unit,
                    'reorder_level' => 100,
                    'critical_level' => 50,
                    'is_active' => true,
                ]);
                
                $imported++;
            } catch (\Exception $e) {
                // Skip duplicates or errors
                continue;
            }
        }
        
        fclose($handle);
        
        if ($imported > 0) {
            $this->command->info("✓ Imported {$imported} items from Reference Table");
        }
        
        return $imported;
    }

    /**
     * Create sample items if none exist
     */
    private function createSampleItems(): void
    {
        $sampleItems = [
            [
                'atc_code' => 'N02BE01',
                'item_code' => 'PAR-N02BE01',
                'molecule' => 'Paracetamol',
                'name' => 'Paracetamol 500mg Tablet',
                'unit' => 'Tablet',
                'route' => 'Oral',
                'technical_specification' => '500mg Tablet',
            ],
            [
                'atc_code' => 'J01CA04',
                'item_code' => 'AMO-J01CA04',
                'molecule' => 'Amoxicillin',
                'name' => 'Amoxicillin 500mg Capsule',
                'unit' => 'Capsule',
                'route' => 'Oral',
                'technical_specification' => '500mg Capsule',
            ],
            [
                'atc_code' => 'R06AE07',
                'item_code' => 'CET-R06AE07',
                'molecule' => 'Cetirizine',
                'name' => 'Cetirizine 10mg Tablet',
                'unit' => 'Tablet',
                'route' => 'Oral',
                'technical_specification' => '10mg Tablet',
            ],
            [
                'atc_code' => 'A02BC01',
                'item_code' => 'OME-A02BC01',
                'molecule' => 'Omeprazole',
                'name' => 'Omeprazole 20mg Capsule',
                'unit' => 'Capsule',
                'route' => 'Oral',
                'technical_specification' => '20mg Capsule',
            ],
            [
                'atc_code' => 'C09AA05',
                'item_code' => 'RAM-C09AA05',
                'molecule' => 'Ramipril',
                'name' => 'Ramipril 5mg Tablet',
                'unit' => 'Tablet',
                'route' => 'Oral',
                'technical_specification' => '5mg Tablet',
            ],
            [
                'atc_code' => 'A10BA02',
                'item_code' => 'MET-A10BA02',
                'molecule' => 'Metformin',
                'name' => 'Metformin 500mg Tablet',
                'unit' => 'Tablet',
                'route' => 'Oral',
                'technical_specification' => '500mg Tablet',
            ],
            [
                'atc_code' => 'C10AA01',
                'item_code' => 'SIM-C10AA01',
                'molecule' => 'Simvastatin',
                'name' => 'Simvastatin 20mg Tablet',
                'unit' => 'Tablet',
                'route' => 'Oral',
                'technical_specification' => '20mg Tablet',
            ],
            [
                'atc_code' => 'N05BA01',
                'item_code' => 'DIA-N05BA01',
                'molecule' => 'Diazepam',
                'name' => 'Diazepam 5mg Tablet',
                'unit' => 'Tablet',
                'route' => 'Oral',
                'technical_specification' => '5mg Tablet',
            ],
            [
                'atc_code' => 'M01AE01',
                'item_code' => 'IBU-M01AE01',
                'molecule' => 'Ibuprofen',
                'name' => 'Ibuprofen 400mg Tablet',
                'unit' => 'Tablet',
                'route' => 'Oral',
                'technical_specification' => '400mg Tablet',
            ],
            [
                'atc_code' => 'R03AC02',
                'item_code' => 'SAL-R03AC02',
                'molecule' => 'Salbutamol',
                'name' => 'Salbutamol 100mcg Inhaler',
                'unit' => 'Inhaler',
                'route' => 'Inhalation',
                'technical_specification' => '100mcg Inhaler',
            ],
        ];

        foreach ($sampleItems as $itemData) {
            Item::create(array_merge($itemData, [
                'category' => 'Medicine',
                'reorder_level' => 100,
                'critical_level' => 50,
                'is_active' => true,
            ]));
        }

        $this->command->info('✓ Created ' . count($sampleItems) . ' sample items');
    }
}
