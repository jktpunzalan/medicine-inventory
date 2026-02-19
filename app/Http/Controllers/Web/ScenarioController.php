<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Services\Simulation\ScenarioSimulationService;
use Illuminate\Http\Request;

class ScenarioController extends Controller
{
    public function __construct(
        protected ScenarioSimulationService $service,
    ) {}

    public function index(Request $request)
    {
        $items = Item::where('is_active', true)
            ->orderBy('molecule')
            ->orderBy('name')
            ->get(['item_code', 'atc_code', 'molecule', 'name']);

        $scenarios = $this->service->getAvailableScenarios();

        return view('analytics.scenarios.index', [
            'items' => $items,
            'scenarios' => $scenarios,
        ]);
    }

    public function show(string $item)
    {
        $itemModel = Item::with('latestInventory')
            ->where('item_code', $item)
            ->orWhere('atc_code', $item)
            ->firstOrFail();

        $scenarios = $this->service->getAvailableScenarios();

        return view('analytics.scenarios.show', [
            'item' => $itemModel,
            'scenarios' => $scenarios,
        ]);
    }

    public function apiRun(Request $request)
    {
        $request->validate([
            'item' => 'required|string',
            'type' => 'required|string',
            'value' => 'required|numeric',
        ]);

        $itemModel = Item::with('latestInventory')
            ->where('item_code', $request->input('item'))
            ->orWhere('atc_code', $request->input('item'))
            ->first();

        if (!$itemModel) {
            return response()->json(['error' => 'Item not found'], 404);
        }

        $result = $this->service->simulate($itemModel, [
            'type' => $request->input('type'),
            'value' => $request->input('value'),
        ]);

        return response()->json($result);
    }
}
