<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDeliveryRequest;
use App\Models\Delivery;
use App\Services\DeliveryService;
use Illuminate\Http\Request;

class DeliveryController extends Controller
{
    public function __construct(
        protected DeliveryService $deliveryService
    ) {}

    public function index(Request $request)
    {
        $query = Delivery::with(['item', 'creator']);

        if ($request->filled('from')) {
            $query->whereDate('delivery_date', '>=', $request->string('from'));
        }

        if ($request->filled('to')) {
            $query->whereDate('delivery_date', '<=', $request->string('to'));
        }

        if ($request->filled('atc_code')) {
            $query->where('atc_code', $request->string('atc_code'));
        }

        $deliveries = $query
            ->orderByDesc('delivery_date')
            ->orderByDesc('created_at')
            ->paginate((int) $request->query('per_page', 50));

        return response()->json([
            'success' => true,
            'data' => $deliveries,
        ]);
    }

    public function store(StoreDeliveryRequest $request)
    {
        $delivery = $this->deliveryService->createDelivery($request->user(), $request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Delivery recorded.',
            'data' => $delivery,
        ], 201);
    }

    public function show(Delivery $delivery)
    {
        return response()->json([
            'success' => true,
            'data' => $delivery->load(['item', 'creator']),
        ]);
    }
}
