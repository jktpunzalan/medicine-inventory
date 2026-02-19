<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\DailyInventory;
use App\Models\Delivery;
use App\Models\InventoryAdjustment;
use App\Models\Item;
use App\Services\DataQuality\DataQualityCorrectionService;
use App\Services\DataQuality\DataQualityRuleEngine;
use Illuminate\Http\Request;

class DataQualityController extends Controller
{
    protected DataQualityRuleEngine $ruleEngine;
    protected DataQualityCorrectionService $correctionService;

    public function __construct(
        DataQualityRuleEngine $ruleEngine,
        DataQualityCorrectionService $correctionService
    ) {
        $this->ruleEngine = $ruleEngine;
        $this->correctionService = $correctionService;
    }

    /**
     * Display data quality overview.
     */
    public function index(Request $request)
    {
        $summary = $this->ruleEngine->getSummary();
        $issues = $this->ruleEngine->runAllChecks();
        
        // Apply filter if provided
        if ($request->filled('filter')) {
            $issues = $issues->filter(fn($issue) => $issue['type'] === $request->filter);
        }
        
        // Group issues by type
        $issuesByType = $issues->groupBy('type');
        
        // Recent adjustments
        $recentAdjustments = InventoryAdjustment::with(['item', 'creator'])
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        return view('manager.data-quality.index', compact('summary', 'issues', 'issuesByType', 'recentAdjustments'));
    }

    /**
     * Show data quality issues for a specific item.
     */
    public function showItem(string $itemCode)
    {
        $item = Item::where('atc_code', $itemCode)->firstOrFail();
        $issues = $this->ruleEngine->getIssuesForItem($itemCode);
        
        // Get recent inventory records
        $recentInventory = DailyInventory::where('atc_code', $itemCode)
            ->orderByDesc('inventory_date')
            ->limit(30)
            ->get();
        
        // Get recent deliveries
        $recentDeliveries = Delivery::where('atc_code', $itemCode)
            ->orderByDesc('delivery_date')
            ->limit(20)
            ->get();
        
        // Get adjustments
        $adjustments = InventoryAdjustment::where('atc_code', $itemCode)
            ->orderByDesc('created_at')
            ->limit(20)
            ->get();

        return view('manager.data-quality.item', compact('item', 'issues', 'recentInventory', 'recentDeliveries', 'adjustments'));
    }

    /**
     * Show data quality issues for a specific daily inventory record.
     */
    public function showDailyInventory(DailyInventory $dailyInventory)
    {
        $dailyInventory->load(['item', 'user', 'reviewer']);
        
        return view('manager.data-quality.daily-inventory', compact('dailyInventory'));
    }

    /**
     * Show data quality issues for a specific delivery.
     */
    public function showDelivery(Delivery $delivery)
    {
        $delivery->load(['item', 'creator']);
        
        return view('manager.data-quality.delivery', compact('delivery'));
    }

    /**
     * Create stock adjustment.
     */
    public function createAdjustment(Request $request)
    {
        $request->validate([
            'atc_code' => 'required|exists:items,atc_code',
            'adjustment_type' => 'required|in:increase,decrease,correction',
            'quantity' => 'required|numeric|min:0',
            'reason' => 'required|string|max:255',
            'notes' => 'nullable|string|max:500',
        ]);

        try {
            $adjustment = $this->correctionService->createStockAdjustment(
                $request->atc_code,
                (float) $request->quantity,
                $request->adjustment_type,
                $request->reason,
                auth()->user(),
                $request->notes
            );

            return redirect()->route('manager.data-quality.item', $request->atc_code)
                ->with('success', "Stock adjustment created. New on_hand: {$adjustment->after_on_hand}");
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    /**
     * Mark daily inventory as superseded.
     */
    public function supersedeDailyInventory(Request $request, DailyInventory $dailyInventory)
    {
        $request->validate([
            'reason' => 'nullable|string|max:255',
        ]);

        try {
            $this->correctionService->markDailyInventorySuperseded(
                $dailyInventory,
                auth()->user(),
                $request->reason
            );

            return redirect()->route('manager.data-quality.index')
                ->with('success', 'Daily inventory record marked as superseded.');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Void a delivery.
     */
    public function voidDelivery(Request $request, Delivery $delivery)
    {
        $request->validate([
            'reason' => 'required|string|max:255',
        ]);

        try {
            $this->correctionService->voidDelivery(
                $delivery,
                auth()->user(),
                $request->reason
            );

            return redirect()->route('manager.data-quality.index')
                ->with('success', 'Delivery voided and stock reversed.');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Sync item on_hand with latest closing stock.
     */
    public function syncOnHand(Request $request)
    {
        $request->validate([
            'atc_code' => 'required|exists:items,atc_code',
        ]);

        try {
            $adjustment = $this->correctionService->syncOnHandWithLatestClosing(
                $request->atc_code,
                auth()->user()
            );

            if ($adjustment) {
                return redirect()->route('manager.data-quality.item', $request->atc_code)
                    ->with('success', "Synced on_hand to {$adjustment->after_on_hand}");
            } else {
                return redirect()->route('manager.data-quality.item', $request->atc_code)
                    ->with('info', 'on_hand is already synced with latest closing stock.');
            }
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
