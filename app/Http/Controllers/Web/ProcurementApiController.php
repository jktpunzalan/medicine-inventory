<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\DailyInventory;
use App\Models\Item;
use App\Models\ProcurementBatch;
use App\Models\ProcurementLine;
use App\Services\ForecastingService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProcurementApiController extends Controller
{
    public function __construct(
        protected ForecastingService $forecastingService
    ) {}

    public function searchItems(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        if ($q === '') {
            return response()->json(['success' => true, 'data' => []]);
        }

        $items = Item::query()
            ->where('is_active', true)
            ->where(function ($query) use ($q) {
                $query->where('molecule', 'like', "%{$q}%")
                    ->orWhere('name', 'like', "%{$q}%")
                    ->orWhere('atc_code', 'like', "%{$q}%");
            })
            ->orderBy('molecule')
            ->limit(10)
            ->get(['atc_code', 'molecule', 'unit', 'on_hand', 'unit_cost_peso']);

        return response()->json(['success' => true, 'data' => $items]);
    }

    public function autoPopulate(Request $request, ProcurementBatch $batch)
    {
        if ($batch->status !== 'draft') {
            return response()->json(['success' => false, 'message' => 'Batch is finalized.'], 409);
        }

        $payload = $request->validate([
            'mode' => ['required', 'in:forecast,reorder_level'],
        ]);

        $existing = $batch->lines()->pluck('item_id')->all();
        $existingSet = array_fill_keys($existing, true);

        $itemsQuery = Item::query()->where('is_active', true);
        if ($payload['mode'] === 'reorder_level') {
            $itemsQuery->whereColumn('on_hand', '<=', 'reorder_level');
        }

        $prevMonthStart = Carbon::now()->subMonthNoOverflow()->startOfMonth();
        $prevMonthEnd = Carbon::now()->subMonthNoOverflow()->endOfMonth();

        $added = 0;
        $skipped = 0;

        DB::transaction(function () use (
            $itemsQuery,
            $payload,
            $batch,
            $existingSet,
            $prevMonthStart,
            $prevMonthEnd,
            $request,
            &$added,
            &$skipped
        ) {
            $itemsQuery
                ->orderBy('molecule')
                ->chunk(200, function ($items) use (
                    $payload,
                    $batch,
                    $existingSet,
                    $prevMonthStart,
                    $prevMonthEnd,
                    $request,
                    &$added,
                    &$skipped
                ) {
                    $atcCodes = $items->pluck('atc_code')->all();

                    $prevMonthByAtc = DailyInventory::query()
                        ->whereIn('atc_code', $atcCodes)
                        ->whereBetween('inventory_date', [$prevMonthStart, $prevMonthEnd])
                        ->selectRaw('atc_code, SUM(issued_quantity) as total_issued')
                        ->groupBy('atc_code')
                        ->pluck('total_issued', 'atc_code');

                    foreach ($items as $item) {
                        if (isset($existingSet[$item->atc_code])) {
                            $skipped++;
                            continue;
                        }

                        $forecast = $this->forecastingService->forecastForItem($item);
                        $qty = (int) ceil(max(0, (float) $forecast->suggestedOrderQty));

                        if ($payload['mode'] === 'forecast' && $qty <= 0) {
                            continue;
                        }

                        if ($payload['mode'] === 'reorder_level' && $qty <= 0) {
                            if (((float) $forecast->forecastMonthly) > 0) {
                                $qty = (int) ceil((float) $forecast->forecastMonthly);
                            }
                        }

                        $prev = (float) ($prevMonthByAtc[$item->atc_code] ?? 0);
                        if ($prev <= 0) {
                            $prev = (float) ($item->month_11 ?? 0);
                        }

                        try {
                            ProcurementLine::create([
                                'procurement_batch_id' => $batch->id,
                                'item_id' => $item->atc_code,
                                'medicine_name_snapshot' => $item->molecule ?? $item->name,
                                'unit' => $item->unit,
                                'on_hand_snapshot' => $item->on_hand,
                                'avg_monthly_consumption_snapshot' => $forecast->forecastMonthly,
                                'prev_month_consumption_snapshot' => $prev,
                                'quantity_needed' => $qty,
                                'unit_cost' => $item->unit_cost_peso,
                                'total_cost' => round(($item->unit_cost_peso ?? 0) * $qty, 2),
                                'created_by' => $request->user()->id,
                            ]);
                            $added++;
                        } catch (\Throwable $e) {
                            $skipped++;
                        }
                    }
                });
        });

        return response()->json([
            'success' => true,
            'message' => 'Auto-populate complete.',
            'added' => $added,
            'skipped' => $skipped,
        ]);
    }

    public function storeLine(Request $request, ProcurementBatch $batch)
    {
        if ($batch->status !== 'draft') {
            return response()->json(['success' => false, 'message' => 'Batch is finalized.'], 409);
        }

        $payload = $request->validate([
            'item_id' => ['required', 'string', 'exists:items,atc_code'],
        ]);

        $item = Item::findOrFail($payload['item_id']);

        $forecast = $this->forecastingService->forecastForItem($item);

        $prevMonthStart = Carbon::now()->subMonthNoOverflow()->startOfMonth();
        $prevMonthEnd = Carbon::now()->subMonthNoOverflow()->endOfMonth();

        $prevMonthConsumption = (float) DailyInventory::where('atc_code', $item->atc_code)
            ->whereBetween('inventory_date', [$prevMonthStart, $prevMonthEnd])
            ->sum('issued_quantity');

        if ($prevMonthConsumption <= 0) {
            $prevMonthConsumption = (float) ($item->month_11 ?? 0);
        }

        $quantityNeeded = (int) ceil(max(0, $forecast->suggestedOrderQty));

        try {
            $line = ProcurementLine::create([
                'procurement_batch_id' => $batch->id,
                'item_id' => $item->atc_code,
                'medicine_name_snapshot' => $item->molecule ?? $item->name,
                'unit' => $item->unit,
                'on_hand_snapshot' => $item->on_hand,
                'avg_monthly_consumption_snapshot' => $forecast->forecastMonthly,
                'prev_month_consumption_snapshot' => $prevMonthConsumption,
                'quantity_needed' => $quantityNeeded,
                'unit_cost' => $item->unit_cost_peso,
                'total_cost' => round(($item->unit_cost_peso ?? 0) * $quantityNeeded, 2),
                'created_by' => $request->user()->id,
            ]);
        } catch (\Throwable $e) {
            throw ValidationException::withMessages([
                'item_id' => ['Item already exists in this batch.'],
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Item added.',
            'data' => $line->fresh(),
        ], 201);
    }

    public function updateLine(Request $request, ProcurementLine $line)
    {
        $batch = $line->batch;

        $payload = $request->validate([
            'quantity_needed' => ['nullable', 'integer', 'min:0'],
            'unit_cost' => ['nullable', 'numeric', 'min:0'],
            'outcome_status' => ['nullable', 'in:pending,awarded,failed,cancelled'],
            'awarded_quantity' => ['nullable', 'integer', 'min:0'],
            'outcome_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $draftOnlyFieldsTouched = array_key_exists('quantity_needed', $payload) || array_key_exists('unit_cost', $payload);
        if ($draftOnlyFieldsTouched && $batch->status !== 'draft') {
            return response()->json(['success' => false, 'message' => 'Batch is finalized. Quantity and cost cannot be edited.'], 409);
        }

        $outcomeFieldsTouched = array_key_exists('outcome_status', $payload) || array_key_exists('awarded_quantity', $payload) || array_key_exists('outcome_notes', $payload);
        if ($outcomeFieldsTouched && $batch->status !== 'finalized') {
            return response()->json(['success' => false, 'message' => 'Outcome can only be updated after the batch is finalized.'], 409);
        }

        if (array_key_exists('quantity_needed', $payload) && $payload['quantity_needed'] !== null) {
            $line->quantity_needed = (int) $payload['quantity_needed'];
        }

        if (array_key_exists('unit_cost', $payload)) {
            $line->unit_cost = $payload['unit_cost'] !== null ? (float) $payload['unit_cost'] : null;
        }

        if (array_key_exists('outcome_status', $payload)) {
            $line->outcome_status = $payload['outcome_status'] !== null ? (string) $payload['outcome_status'] : $line->outcome_status;
            
            // Set end_date when outcome is awarded, failed, or cancelled
            if (in_array($line->outcome_status, ['awarded', 'failed', 'cancelled'])) {
                $line->end_date = $line->end_date ?? now()->toDateString();
            }
        }

        if (array_key_exists('awarded_quantity', $payload)) {
            $line->awarded_quantity = $payload['awarded_quantity'] !== null ? (int) $payload['awarded_quantity'] : null;
        }

        if (array_key_exists('outcome_notes', $payload)) {
            $line->outcome_notes = $payload['outcome_notes'] !== null ? (string) $payload['outcome_notes'] : null;
        }

        $line->total_cost = round(((float) ($line->unit_cost ?? 0)) * ((int) $line->quantity_needed), 2);
        $line->save();

        return response()->json([
            'success' => true,
            'message' => 'Line updated.',
            'data' => $line->fresh(),
        ]);
    }

    public function deleteLine(Request $request, ProcurementLine $line)
    {
        $batch = $line->batch;
        if ($batch->status !== 'draft') {
            return response()->json(['success' => false, 'message' => 'Batch is finalized.'], 409);
        }

        $line->delete();

        return response()->json([
            'success' => true,
            'message' => 'Line removed.',
        ]);
    }

    public function deleteAllLines(Request $request, ProcurementBatch $batch)
    {
        if ($batch->status !== 'draft') {
            return response()->json(['success' => false, 'message' => 'Batch is finalized.'], 409);
        }

        $count = $batch->lines()->count();
        $batch->lines()->delete();

        return response()->json([
            'success' => true,
            'message' => 'All lines removed.',
            'deleted' => $count,
        ]);
    }

    public function refreshSnapshots(Request $request, ProcurementBatch $batch)
    {
        if ($batch->status !== 'draft') {
            return response()->json(['success' => false, 'message' => 'Batch is finalized.'], 409);
        }

        $batch->load(['lines', 'lines.item']);

        $prevMonthStart = Carbon::now()->subMonthNoOverflow()->startOfMonth();
        $prevMonthEnd = Carbon::now()->subMonthNoOverflow()->endOfMonth();

        $prevMonthByAtc = DailyInventory::query()
            ->whereBetween('inventory_date', [$prevMonthStart, $prevMonthEnd])
            ->selectRaw('atc_code, SUM(issued_quantity) as total_issued')
            ->groupBy('atc_code')
            ->pluck('total_issued', 'atc_code');

        foreach ($batch->lines as $line) {
            $item = $line->item;
            if (!$item) {
                continue;
            }

            $forecast = $this->forecastingService->forecastForItem($item);
            $prev = (float) ($prevMonthByAtc[$item->atc_code] ?? 0);
            if ($prev <= 0) {
                $prev = (float) ($item->month_11 ?? 0);
            }

            $line->medicine_name_snapshot = $item->molecule ?? $item->name;
            $line->unit = $item->unit;
            $line->on_hand_snapshot = $item->on_hand;
            $line->avg_monthly_consumption_snapshot = $forecast->forecastMonthly;
            $line->prev_month_consumption_snapshot = $prev;
            $line->save();
        }

        return response()->json([
            'success' => true,
            'message' => 'Snapshots refreshed.',
        ]);
    }
}
