<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDailyInventoryRequest;
use App\Models\DailyInventory;
use App\Models\Delivery;
use App\Services\InventoryService;
use Illuminate\Http\Request;
use Carbon\Carbon;

class InventoryController extends Controller
{
    protected $inventoryService;

    public function __construct(InventoryService $inventoryService)
    {
        $this->inventoryService = $inventoryService;
    }

    /**
     * GET /api/inventory/today
     * Get today's submitted inventory values.
     * 
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getTodayInventory(Request $request)
    {
        $date = $request->query('date', Carbon::today()->toDateString());

        try {
            $inventories = $this->inventoryService->getTodayInventory($date);

            return response()->json([
                'success' => true,
                'date' => $date,
                'data' => $inventories,
                'count' => $inventories->count(),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve inventory',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * POST /api/inventory/daily
     * Submit daily inventory for multiple items.
     * 
     * @param  \App\Http\Requests\StoreDailyInventoryRequest  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function submitDailyInventory(StoreDailyInventoryRequest $request)
    {
        try {
            $results = $this->inventoryService->submitDailyInventory(
                $request->validated(),
                $request->user()->id
            );

            // Check if any items are pending review or flagged
            $hasPendingReview = false;
            $hasFlagged = false;
            $evaluations = [];

            foreach ($results as $result) {
                $inventory = $result['inventory'];
                $evaluation = $result['evaluation'];
                $evaluations[] = $evaluation;

                if ($inventory->variance_status === 'pending_review') {
                    $hasPendingReview = true;
                } elseif ($inventory->variance_status === 'flagged') {
                    $hasFlagged = true;
                }
            }

            $message = 'Daily inventory submitted successfully';
            if ($hasPendingReview) {
                $message = 'Inventory submitted for supervisor review due to large discrepancy.';
            } elseif ($hasFlagged) {
                $message = 'Inventory submitted with warnings. Please verify the data is correct.';
            }

            return response()->json([
                'success' => true,
                'message' => $message,
                'data' => array_map(fn($r) => $r['inventory'], $results),
                'evaluations' => $evaluations,
                'count' => count($results),
                'has_pending_review' => $hasPendingReview,
                'has_flagged' => $hasFlagged,
            ], 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            // Handle blocked entries
            $errors = $e->errors();
            return response()->json([
                'success' => false,
                'message' => $errors['message'][0] ?? 'One or more entries were blocked.',
                'blocked_items' => $errors['blocked_items'] ?? [],
                'error_type' => 'blocked',
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to submit inventory',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * GET /api/inventory/stock-status
     * Get current stock status for all items.
     * 
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getStockStatus(Request $request)
    {
        $date = $request->query('date', Carbon::today()->toDateString());

        try {
            $stockStatus = $this->inventoryService->getStockStatus($date);

            return response()->json([
                'success' => true,
                'date' => $date,
                'data' => $stockStatus,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve stock status',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * GET /api/inventory/today-log
     * Get today's combined log of inventory submissions and deliveries, sorted by most recent first.
     * 
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getTodayLog(Request $request)
    {
        $date = $request->query('date', Carbon::today()->toDateString());

        try {
            $inventories = DailyInventory::with(['item', 'user'])
                ->whereDate('inventory_date', $date)
                ->get()
                ->map(function ($inv) {
                    return [
                        'type' => 'inventory',
                        'id' => $inv->id,
                        'atc_code' => $inv->atc_code,
                        'medicine_name' => $inv->item?->molecule ?? $inv->item?->name ?? $inv->atc_code,
                        'unit' => $inv->item?->unit ?? 'unit',
                        'details' => [
                            'opening_stock' => $inv->opening_stock,
                            'received_quantity' => $inv->received_quantity,
                            'issued_quantity' => $inv->issued_quantity,
                            'physical_count' => $inv->physical_count,
                        ],
                        'remarks' => $inv->remarks,
                        'submitted_by' => $inv->user?->name ?? 'Unknown',
                        'timestamp' => $inv->submitted_at ?? $inv->updated_at ?? $inv->created_at,
                    ];
                });

            $deliveries = Delivery::with(['item', 'creator'])
                ->whereDate('delivery_date', $date)
                ->get()
                ->map(function ($del) {
                    return [
                        'type' => 'delivery',
                        'id' => $del->id,
                        'atc_code' => $del->atc_code,
                        'medicine_name' => $del->item?->molecule ?? $del->item?->name ?? $del->atc_code,
                        'unit' => $del->item?->unit ?? 'unit',
                        'details' => [
                            'quantity_received' => $del->quantity_received,
                            'source_type' => $del->source_type,
                            'supplier' => $del->supplier,
                            'batch_number' => $del->batch_number,
                            'expiry_date' => $del->expiry_date,
                        ],
                        'remarks' => $del->remarks,
                        'submitted_by' => $del->creator?->name ?? 'Unknown',
                        'timestamp' => $del->created_at,
                    ];
                });

            $combined = $inventories->concat($deliveries)
                ->sortByDesc('timestamp')
                ->values();

            return response()->json([
                'success' => true,
                'date' => $date,
                'data' => $combined,
                'count' => $combined->count(),
                'inventory_count' => $inventories->count(),
                'delivery_count' => $deliveries->count(),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve today\'s log',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
