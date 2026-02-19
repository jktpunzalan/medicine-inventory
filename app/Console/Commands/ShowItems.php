<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class ShowItems extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'items:show';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Show items with their units';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $items = \App\Models\Item::select('name', 'unit')->take(10)->get();
        
        foreach ($items as $item) {
            $this->line($item->name . ' : ' . $item->unit);
        }
        
        return 0;
    }
}
