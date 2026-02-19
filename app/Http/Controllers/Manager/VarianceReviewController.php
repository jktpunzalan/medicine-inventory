<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\DailyInventory;
use App\Models\User;
use App\Services\Inventory\InventoryAuditService;
use Illuminate\Http\Request;
use Carbon\Carbon;

class VarianceReviewController extends Controller
{
    protected InventoryAuditService $auditService;

    public function __construct(InventoryAuditService $auditService)
    {
        $this->auditService = $auditService;
    }

    /**
     * Display list of inventory entries requiring review.
     */
    public function index(Request $request)
    {
        $query = DailyInventory::with(['item', 'user', 'reviewer'])
            ->whereIn('variance_status', ['pending_review', 'flagged', 'rejected']);

        // Filter by status
        if ($request->filled('status')) {
            $query->where('variance_status', $request->status);
        }

        // Filter by date range
        if ($request->filled('date_from')) {
            $query->where('inventory_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->where('inventory_date', '<=', $request->date_to);
        }

        // Filter by item
        if ($request->filled('atc_code')) {
            $query->where('atc_code', $request->atc_code);
        }

        // Filter by submitted by
        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        $inventories = $query->orderByDesc('inventory_date')
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString();

        // Get filter options
        $users = User::whereHas('dailyInventories', function ($q) {
            $q->whereIn('variance_status', ['pending_review', 'flagged', 'rejected']);
        })->get(['id', 'name']);

        // Get summary counts
        $counts = [
            'pending_review' => DailyInventory::where('variance_status', 'pending_review')->count(),
            'flagged' => DailyInventory::where('variance_status', 'flagged')->count(),
            'rejected' => DailyInventory::where('variance_status', 'rejected')->count(),
        ];

        return view('manager.inventory.variance-review.index', compact('inventories', 'users', 'counts'));
    }

    /**
     * Show details for a specific inventory entry.
     */
    public function show(DailyInventory $dailyInventory)
    {
        $dailyInventory->load(['item', 'user', 'reviewer']);
        
        // Get audit logs
        $auditLogs = $this->auditService->getLogsForInventory($dailyInventory);

        // Get previous day's record for comparison
        $previousDate = $dailyInventory->inventory_date->copy()->subDay()->toDateString();
        $previousRecord = DailyInventory::where('atc_code', $dailyInventory->atc_code)
            ->where('inventory_date', $previousDate)
            ->first();

        return view('manager.inventory.variance-review.show', compact('dailyInventory', 'auditLogs', 'previousRecord'));
    }

    /**
     * Approve an inventory entry.
     */
    public function approve(Request $request, DailyInventory $dailyInventory)
    {
        $request->validate([
            'notes' => 'nullable|string|max:500',
        ]);

        if (!in_array($dailyInventory->variance_status, ['pending_review', 'flagged'])) {
            return back()->with('error', 'This entry cannot be approved in its current state.');
        }

        $dailyInventory->update([
            'variance_status' => 'approved',
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
            'review_notes' => $request->notes,
        ]);

        $this->auditService->logApprove($dailyInventory, auth()->user(), $request->notes);

        return redirect()->route('manager.inventory.variance-review.index')
            ->with('success', 'Inventory entry approved successfully.');
    }

    /**
     * Reject an inventory entry.
     */
    public function reject(Request $request, DailyInventory $dailyInventory)
    {
        $request->validate([
            'notes' => 'required|string|max:500',
        ]);

        if (!in_array($dailyInventory->variance_status, ['pending_review', 'flagged'])) {
            return back()->with('error', 'This entry cannot be rejected in its current state.');
        }

        $dailyInventory->update([
            'variance_status' => 'rejected',
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
            'review_notes' => $request->notes,
        ]);

        $this->auditService->logReject($dailyInventory, auth()->user(), $request->notes);

        return redirect()->route('manager.inventory.variance-review.index')
            ->with('success', 'Inventory entry rejected.');
    }

    /**
     * Mark a flagged entry as resolved (normal).
     */
    public function resolve(Request $request, DailyInventory $dailyInventory)
    {
        $request->validate([
            'notes' => 'nullable|string|max:500',
        ]);

        if (!in_array($dailyInventory->variance_status, ['flagged', 'rejected'])) {
            return back()->with('error', 'This entry cannot be resolved in its current state.');
        }

        $dailyInventory->update([
            'variance_status' => 'normal',
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
            'review_notes' => $request->notes,
        ]);

        $this->auditService->logResolve($dailyInventory, auth()->user(), $request->notes);

        return redirect()->route('manager.inventory.variance-review.index')
            ->with('success', 'Inventory entry resolved and marked as normal.');
    }
}
