<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Item;
use Illuminate\Http\Request;

class ItemController extends Controller
{
    /**
     * GET /api/items
     * Get all active items for inventory form.
     * 
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        try {
            $query = Item::where('is_active', true);

            // Optional filters
            if ($request->has('category')) {
                $query->where('category', $request->category);
            }

            if ($request->has('search')) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('item_code', 'like', "%{$search}%");
                });
            }

            $items = $query->orderBy('name')->get();

            return response()->json([
                'success' => true,
                'data' => $items,
                'count' => $items->count(),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve items',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * GET /api/items/{id}
     * Get single item details.
     * 
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function show($id)
    {
        try {
            $item = Item::with('latestInventory')->findOrFail($id);

            return response()->json([
                'success' => true,
                'data' => $item,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Item not found',
                'error' => $e->getMessage(),
            ], 404);
        }
    }

    /**
     * GET /api/items/lookup
     * Lookup item by exact atc_code or item_code match.
     */
    public function lookup(Request $request)
    {
        $atcCode = $request->query('atc_code');
        $itemCode = $request->query('item_code');

        if (!$atcCode && !$itemCode) {
            return response()->json([
                'success' => false,
                'message' => 'Please provide atc_code or item_code',
            ], 400);
        }

        $query = Item::where('is_active', true);

        if ($atcCode) {
            $query->where('atc_code', $atcCode);
        } elseif ($itemCode) {
            $query->where('item_code', $itemCode);
        }

        $item = $query->first();

        if (!$item) {
            return response()->json([
                'success' => false,
                'message' => 'Item not found',
                'data' => null,
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $item->id,
                'atc_code' => $item->atc_code,
                'item_code' => $item->item_code,
                'molecule' => $item->molecule,
                'name' => $item->name,
                'unit' => $item->unit,
            ],
        ]);
    }

    /**
     * GET /api/items/search
     * Search items by query string (molecule, name, item_code).
     */
    public function search(Request $request)
    {
        $q = trim($request->query('q', ''));

        if (strlen($q) < 1) {
            return response()->json([
                'success' => true,
                'data' => [],
            ]);
        }

        $normalized = strtoupper(preg_replace('/\s+/', ' ', $q));

        $items = Item::where('is_active', true)
            ->where(function ($query) use ($q, $normalized) {
                $query->whereRaw('UPPER(molecule) LIKE ?', ["%{$normalized}%"])
                    ->orWhereRaw('UPPER(name) LIKE ?', ["%{$normalized}%"])
                    ->orWhereRaw('UPPER(item_code) LIKE ?', ["%{$normalized}%"])
                    ->orWhereRaw('UPPER(atc_code) LIKE ?', ["%{$normalized}%"]);
            })
            ->orderByRaw("CASE 
                WHEN UPPER(molecule) LIKE ? THEN 1
                WHEN UPPER(name) LIKE ? THEN 2
                WHEN UPPER(item_code) = ? THEN 3
                ELSE 4 
            END", ["{$normalized}%", "{$normalized}%", $normalized])
            ->limit(10)
            ->get(['id', 'atc_code', 'item_code', 'molecule', 'name', 'unit']);

        return response()->json([
            'success' => true,
            'data' => $items,
        ]);
    }
}
