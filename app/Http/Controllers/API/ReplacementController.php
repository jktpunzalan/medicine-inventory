<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Services\Replacement\ReplacementService;
use Illuminate\Http\Request;

class ReplacementController extends Controller
{
    public function __construct(
        protected ReplacementService $replacementService
    ) {}

    /**
     * Get outstanding replacement balance for an item.
     */
    public function outstanding(Request $request)
    {
        $request->validate([
            'item_id' => ['required', 'string', 'exists:items,atc_code'],
        ]);

        $balance = $this->replacementService->getOutstandingBalance($request->string('item_id'));

        return response()->json([
            'success' => true,
            'data' => $balance,
        ]);
    }

    /**
     * Get system-wide replacement summary.
     */
    public function summary()
    {
        $summary = $this->replacementService->getSystemReplacementSummary();

        return response()->json([
            'success' => true,
            'data' => $summary,
        ]);
    }
}
