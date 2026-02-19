<?php

namespace App\Services;

use App\DTOs\InventoryEvaluationResult;
use App\Models\DailyInventory;
use App\Models\Item;
use App\Models\User;
use App\Services\Inventory\InventoryAuditService;
use App\Services\Inventory\InventoryIntegrityService;
use App\Services\Replacement\ReplacementService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;

class InventoryService
{
    protected InventoryIntegrityService $integrityService;
    protected InventoryAuditService $auditService;

    public function __construct(
        InventoryIntegrityService $integrityService,
        InventoryAuditService $auditService
    ) {
        $this->integrityService = $integrityService;
        $this->auditService = $auditService;
    }
    /**
     * Get today's inventory records.
     */
    public function getTodayInventory(string $date = null)
    {
        $date = $date ?? Carbon::today()->toDateString();

        return DailyInventory::with(['item', 'user'])
            ->where('inventory_date', $date)
            ->get();
    }

    /**
     * Submit daily inventory for multiple items.
     * Auto-calculates opening_stock, received_quantity, and issued_quantity.
     * Applies integrity checks and returns evaluation results.
     *
     * @throws ValidationException if any entry is blocked
     */
    public function submitDailyInventory(array $inventoryData, int $userId): array
    {
        $date = $inventoryData['inventory_date'] ?? Carbon::today()->toDateString();
        $previousDate = Carbon::parse($date)->subDay()->toDateString();
        $user = User::find($userId);

        // First pass: evaluate all items and check for blocks
        $evaluations = [];
        $blockedItems = [];

        foreach ($inventoryData['items'] as $index => $itemData) {
            $atcCode = $itemData['atc_code'];
            $physicalCount = (float) ($itemData['physical_count'] ?? 0);
            $expiredQty = (float) ($itemData['expired_quantity'] ?? 0);
            $forReplacementQty = (float) ($itemData['for_replacement_quantity'] ?? 0);

            // Get opening stock from previous day's closing or item's on_hand
            $openingStock = $this->getOpeningStock($atcCode, $previousDate);

            // Get today's deliveries for this item
            $receivedQuantity = $this->getTodayDeliveries($atcCode, $date);

            // Calculate issued quantity (consumption)
            $calculatedIssued = $openingStock + $receivedQuantity - $physicalCount - $expiredQty - $forReplacementQty;
            $issuedQuantity = max(0, $calculatedIssued);

            // Prepare payload for evaluation
            $payload = [
                'atc_code' => $atcCode,
                'opening_stock' => $openingStock,
                'received_quantity' => $receivedQuantity,
                'issued_quantity' => $issuedQuantity,
                'expired_quantity' => $expiredQty,
                'for_replacement_quantity' => $forReplacementQty,
                'physical_count' => $physicalCount,
            ];

            // Get previous day's record for integrity check
            $previousRecord = $this->integrityService->getPreviousDayRecord($atcCode, $date);

            // Evaluate integrity
            $evaluation = $this->integrityService->evaluate($payload, $previousRecord);

            $evaluations[$index] = [
                'atc_code' => $atcCode,
                'payload' => $payload,
                'evaluation' => $evaluation,
                'item_data' => $itemData,
            ];

            if ($evaluation->isBlocked()) {
                $blockedItems[] = [
                    'atc_code' => $atcCode,
                    'item_name' => Item::where('atc_code', $atcCode)->value('name') ?? $atcCode,
                    'reason' => $evaluation->blockReason,
                    'flags' => $evaluation->flags,
                    'evaluation' => $evaluation->toArray(),
                ];
            }
        }

        // If any items are blocked, throw validation exception
        if (!empty($blockedItems)) {
            throw ValidationException::withMessages([
                'blocked_items' => $blockedItems,
                'message' => 'One or more entries were blocked due to validation errors.',
            ]);
        }

        // Second pass: save all items
        DB::beginTransaction();
        
        try {
            $results = [];

            foreach ($evaluations as $evalData) {
                $atcCode = $evalData['atc_code'];
                $payload = $evalData['payload'];
                $evaluation = $evalData['evaluation'];
                $itemData = $evalData['item_data'];

                $isNew = !DailyInventory::where('atc_code', $atcCode)
                    ->where('inventory_date', $date)
                    ->exists();

                $inventory = DailyInventory::updateOrCreate(
                    [
                        'atc_code' => $atcCode,
                        'inventory_date' => $date,
                    ],
                    [
                        'user_id' => $userId,
                        'opening_stock' => $payload['opening_stock'],
                        'received_quantity' => $payload['received_quantity'],
                        'issued_quantity' => $payload['issued_quantity'],
                        'expired_quantity' => (int) $payload['expired_quantity'],
                        'expired_remarks' => $itemData['expired_remarks'] ?? null,
                        'for_replacement_quantity' => (int) $payload['for_replacement_quantity'],
                        'for_replacement_remarks' => $itemData['for_replacement_remarks'] ?? null,
                        'physical_count' => $payload['physical_count'],
                        'variance_status' => $evaluation->severity,
                        'variance_percent' => $evaluation->variancePercent,
                        'flags' => !empty($evaluation->flags) ? $evaluation->flags : null,
                        'remarks' => $itemData['remarks'] ?? null,
                        'status' => 'submitted',
                        'submitted_at' => now(),
                    ]
                );

                // Log audit entry
                if ($isNew) {
                    $this->auditService->logCreate($inventory, $user);
                }

                if ($evaluation->requiresReview()) {
                    $this->auditService->logSubmitForReview($inventory, $evaluation->flags, $user);
                    // Send notification to managers
                    app(\App\Services\Notifications\DataQualityNotificationService::class)
                        ->notifyOnPendingReview($inventory);
                } elseif ($evaluation->isFlagged()) {
                    $this->auditService->logFlag($inventory, $evaluation->flags, $user);
                    // Send notification to managers
                    app(\App\Services\Notifications\DataQualityNotificationService::class)
                        ->notifyOnFlaggedInventory($inventory);
                }

                // Update item's on_hand to match physical count
                Item::where('atc_code', $atcCode)->update(['on_hand' => $payload['physical_count']]);

                // Create replacement request if for_replacement_quantity > 0
                if ($payload['for_replacement_quantity'] > 0) {
                    $replacementService = app(ReplacementService::class);
                    $replacementService->createRequestFromDailyInventory($inventory);
                }

                $inventory->load('item');
                $results[] = [
                    'inventory' => $inventory,
                    'evaluation' => $evaluation->toArray(),
                ];
            }

            DB::commit();
            return $results;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Get opening stock for an item on a given date.
     * Uses previous day's closing stock, or item's on_hand as fallback.
     */
    private function getOpeningStock(string $atcCode, string $previousDate): float
    {
        // Try to get previous day's closing stock
        $previousInventory = DailyInventory::where('atc_code', $atcCode)
            ->where('inventory_date', $previousDate)
            ->first();

        if ($previousInventory && $previousInventory->closing_stock !== null) {
            return (float) $previousInventory->closing_stock;
        }

        // Fallback: get the most recent closing stock
        $lastInventory = DailyInventory::where('atc_code', $atcCode)
            ->whereNotNull('closing_stock')
            ->orderByDesc('inventory_date')
            ->first();

        if ($lastInventory) {
            return (float) $lastInventory->closing_stock;
        }

        // Final fallback: use item's on_hand
        $item = Item::where('atc_code', $atcCode)->first();
        return (float) ($item?->on_hand ?? 0);
    }

    /**
     * Get total deliveries for an item on a given date.
     */
    private function getTodayDeliveries(string $atcCode, string $date): float
    {
        return (float) \App\Models\Delivery::where('atc_code', $atcCode)
            ->whereDate('delivery_date', $date)
            ->sum('quantity_received');
    }

    /**
     * Get inventory history with filters.
     */
    public function getInventoryHistory(array $filters = [])
    {
        $query = DailyInventory::with(['item', 'user']);

        if (isset($filters['start_date'])) {
            $query->where('inventory_date', '>=', $filters['start_date']);
        }

        if (isset($filters['end_date'])) {
            $query->where('inventory_date', '<=', $filters['end_date']);
        }

        if (isset($filters['atc_code'])) {
            $query->where('atc_code', $filters['atc_code']);
        }

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return $query->orderBy('inventory_date', 'desc')
            ->orderBy('created_at', 'desc')
            ->paginate($filters['per_page'] ?? 50);
    }

    /**
     * Get items with stock status for a specific date.
     */
    public function getStockStatus(string $date = null)
    {
        $date = $date ?? Carbon::today()->toDateString();

        return Item::with(['dailyInventories' => function ($query) use ($date) {
            $query->where('inventory_date', $date);
        }])
        ->where('is_active', true)
        ->get()
        ->map(function ($item) use ($date) {
            $inventory = $item->dailyInventories->first();
            
            return [
                'atc_code' => $item->atc_code,
                'item_code' => $item->item_code,
                'item_name' => $item->name,
                'category' => $item->category,
                'unit' => $item->unit,
                'closing_stock' => $inventory->closing_stock ?? 0,
                'reorder_level' => $item->reorder_level,
                'critical_level' => $item->critical_level,
                'status' => $this->determineStockStatus($item, $inventory),
                'variance' => $inventory->variance ?? 0,
            ];
        });
    }

    /**
     * Determine stock status based on levels.
     */
    private function determineStockStatus(Item $item, $inventory = null): string
    {
        if (!$inventory) {
            return 'no_data';
        }

        if ($inventory->closing_stock <= $item->critical_level) {
            return 'critical';
        }

        if ($inventory->closing_stock <= $item->reorder_level) {
            return 'low';
        }

        return 'normal';
    }

    /**
     * Prepare next day's opening stock (copy from today's closing).
     */
    public function prepareNextDayOpening(string $date = null): void
    {
        $date = $date ?? Carbon::today()->toDateString();
        $nextDate = Carbon::parse($date)->addDay()->toDateString();

        $todayInventories = DailyInventory::where('inventory_date', $date)->get();

        foreach ($todayInventories as $inventory) {
            DailyInventory::updateOrCreate(
                [
                    'atc_code' => $inventory->atc_code,
                    'inventory_date' => $nextDate,
                ],
                [
                    'opening_stock' => $inventory->closing_stock,
                    'user_id' => $inventory->user_id,
                    'status' => 'draft',
                ]
            );
        }
    }
}
