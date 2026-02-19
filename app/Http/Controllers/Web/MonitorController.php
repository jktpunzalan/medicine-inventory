<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Services\Monitor\ItemMonitorService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class MonitorController extends Controller
{
    public function __construct(
        protected ItemMonitorService $monitorService
    ) {}

    public function show(string $itemCode)
    {
        $item = Item::query()
            ->where('item_code', $itemCode)
            ->orWhere('atc_code', $itemCode)
            ->firstOrFail();

        // Get all active items for the switcher dropdown
        $allItems = Item::query()
            ->where('is_active', true)
            ->orderBy('molecule')
            ->orderBy('name')
            ->get(['item_code', 'atc_code', 'molecule', 'name']);

        return view('manager.monitor.show', [
            'item' => $item,
            'allItems' => $allItems,
            'mode' => 'manager',
        ]);
    }

    public function snapshot(Request $request, string $itemCode)
    {
        $item = Item::query()
            ->where('item_code', $itemCode)
            ->orWhere('atc_code', $itemCode)
            ->firstOrFail();

        return response()->json($this->monitorService->getSnapshot($item, Carbon::now(), 'manager'));
    }
}
