<?php

namespace App\Services;

use App\Models\Delivery;
use App\Models\DailyInventory;
use App\Models\Item;
use App\Models\ProcurementLine;
use App\Models\User;
use App\Services\Replacement\ReplacementService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DeliveryService
{
    public function createDelivery(User $user, array $payload): Delivery
    {
        return DB::transaction(function () use ($user, $payload) {
            $sourceType = $payload['source_type'] ?? null;
            if (!$sourceType) {
                $raw = mb_strtolower((string) ($payload['delivery_source'] ?? ''));
                if (str_contains($raw, 'petty') && str_contains($raw, 'cash')) {
                    $sourceType = 'petty_cash';
                } elseif (str_contains($raw, 'donation')) {
                    $sourceType = 'donation';
                } else {
                    $sourceType = 'procurement';
                }
            }

            $delivery = Delivery::create([
                'atc_code' => $payload['atc_code'],
                'delivery_date' => $payload['delivery_date'],
                'quantity_received' => $payload['quantity_received'],
                'delivery_reference_no' => $payload['delivery_reference_no'] ?? null,
                'delivery_source' => $payload['delivery_source'] ?? null,
                'source_type' => $sourceType,
                'procurement_batch_id' => $payload['procurement_batch_id'] ?? null,
                'procurement_line_id' => $payload['procurement_line_id'] ?? null,
                'remarks' => $payload['remarks'] ?? null,
                'created_by' => $user->id,
            ]);

            $qtyReceived = (int) $payload['quantity_received'];
            $beforeOnHand = (float) (Item::where('atc_code', $payload['atc_code'])->lockForUpdate()->value('on_hand') ?? 0);

            Item::where('atc_code', $payload['atc_code'])
                ->update([
                    'on_hand' => DB::raw('COALESCE(on_hand, 0) + ' . $qtyReceived),
                ]);

            if ($delivery->source_type === 'petty_cash') {
                Item::where('atc_code', $payload['atc_code'])
                    ->update([
                        'on_hand' => $beforeOnHand,
                    ]);

                $invDate = Carbon::parse($delivery->delivery_date)->toDateString();

                $inventory = DailyInventory::updateOrCreate(
                    [
                        'atc_code' => $delivery->atc_code,
                        'inventory_date' => $invDate,
                    ],
                    [
                        'user_id' => $user->id,
                        'opening_stock' => $beforeOnHand,
                        'received_quantity' => 0,
                        'issued_quantity' => 0,
                        'physical_count' => null,
                        'remarks' => null,
                        'status' => 'submitted',
                        'entry_status' => 'normal',
                        'delivery_reference_no' => $delivery->delivery_reference_no,
                        'delivery_source' => 'petty_cash',
                        'submitted_at' => now(),
                    ]
                );

                $inventory->received_quantity = (float) ($inventory->received_quantity ?? 0) + $qtyReceived;
                $inventory->issued_quantity = (float) ($inventory->issued_quantity ?? 0) + $qtyReceived;
                $inventory->save();
            }

            // Handle replacement delivery matching
            if ($delivery->source_type === 'replacement') {
                $replacementService = app(ReplacementService::class);
                $replacementService->applyReplacementDelivery($delivery);
            }

            if ($delivery->source_type === 'procurement') {
                $line = null;
                if ($delivery->procurement_line_id) {
                    $line = ProcurementLine::query()->with('batch')->find($delivery->procurement_line_id);
                }

                if (!$line) {
                    $line = ProcurementLine::query()
                        ->where('item_id', $delivery->atc_code)
                        ->where('outcome_status', 'pending')
                        ->whereHas('batch', function ($q) {
                            $q->whereNotNull('started_at');
                        })
                        ->join('procurement_batches', 'procurement_batches.id', '=', 'procurement_lines.procurement_batch_id')
                        ->orderByDesc('procurement_batches.started_at')
                        ->select('procurement_lines.*')
                        ->first();
                }

                if ($line) {
                    $received = (int) $delivery->quantity_received;
                    $currentAwarded = (int) ($line->awarded_quantity ?? 0);
                    $newAwarded = $currentAwarded + $received;

                    if ($newAwarded > (int) $line->quantity_needed) {
                        $newAwarded = (int) $line->quantity_needed;
                    }

                    $line->awarded_quantity = $newAwarded;

                    if (!$line->decision_date) {
                        $line->decision_date = Carbon::parse($delivery->delivery_date)->toDateString();
                    }

                    if ($newAwarded >= (int) $line->quantity_needed) {
                        $line->outcome_status = 'awarded';
                        $line->end_date = Carbon::parse($delivery->delivery_date)->toDateString();
                    }

                    $line->save();

                    if (!$delivery->procurement_line_id) {
                        $delivery->procurement_line_id = $line->id;
                    }
                    if (!$delivery->procurement_batch_id) {
                        $delivery->procurement_batch_id = $line->procurement_batch_id;
                    }
                    $delivery->save();
                }
            }

            logger()->info('Delivery recorded', [
                'delivery_id' => $delivery->id,
                'atc_code' => $delivery->atc_code,
                'quantity_received' => $delivery->quantity_received,
                'created_by' => $user->id,
            ]);

            return $delivery->load(['item', 'creator']);
        });
    }
}
