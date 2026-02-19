<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Item;
use App\Models\DailyInventory;

class RecalculateStockLevels extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'items:recalculate-levels';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Recalculate reorder and critical levels based on consumption data';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Recalculating reorder and critical levels for all items...');
        
        $items = Item::all();
        $updated = 0;
        $skipped = 0;
        
        $progressBar = $this->output->createProgressBar($items->count());
        
        foreach ($items as $item) {
            // Get consumption statistics
            $stats = DailyInventory::where('atc_code', $item->atc_code)
                ->where('issued_quantity', '>', 0)
                ->selectRaw('AVG(issued_quantity) as avg_daily_consumption')
                ->first();
            
            $avgDailyConsumption = $stats->avg_daily_consumption ?? 0;
            
            if ($avgDailyConsumption > 0) {
                // Calculate Reorder Level
                // Formula: (Avg Daily Consumption × 30 days Lead Time) + 50% Safety Stock
                $leadTimeDays = 30;
                $safetyStock = $avgDailyConsumption * $leadTimeDays * 0.5;
                $reorderLevel = ($avgDailyConsumption * $leadTimeDays) + $safetyStock;
                
                // Calculate Critical Level
                // Formula: Avg Daily Consumption × 7 days Emergency Lead Time
                $emergencyLeadTimeDays = 7;
                $criticalLevel = $avgDailyConsumption * $emergencyLeadTimeDays;
                
                // Update item
                $item->update([
                    'reorder_level' => max(50, round($reorderLevel)),
                    'critical_level' => max(25, round($criticalLevel)),
                ]);
                
                $updated++;
            } else {
                // No consumption data - keep defaults
                $skipped++;
            }
            
            $progressBar->advance();
        }
        
        $progressBar->finish();
        $this->newLine();
        
        $this->info("✓ Recalculation complete!");
        $this->info("  - Items updated: {$updated}");
        $this->info("  - Items skipped (no consumption data): {$skipped}");
        $this->newLine();
        
        $this->table(
            ['Formula', 'Value'],
            [
                ['Lead Time', '30 days'],
                ['Safety Stock', '50% of (Avg Daily × Lead Time)'],
                ['Emergency Lead Time', '7 days'],
                ['Reorder Level', '(Avg Daily × 30) + Safety Stock'],
                ['Critical Level', 'Avg Daily × 7'],
            ]
        );
        
        return 0;
    }
}
