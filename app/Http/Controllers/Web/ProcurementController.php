<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\ProcurementBatch;
use App\Services\Procurement\PPMPExportService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ProcurementController extends Controller
{
    public function __construct(
        protected PPMPExportService $ppmpExportService
    ) {}

    public function index(Request $request)
    {
        $batch = ProcurementBatch::query()
            ->where('status', 'draft')
            ->orderByDesc('created_at')
            ->first();

        if (!$batch) {
            $batch = ProcurementBatch::create([
                'title' => 'Procurement - ' . Carbon::now()->format('M Y'),
                'status' => 'draft',
                'created_by' => $request->user()->id,
            ]);
        }

        return redirect()->route('manager.procurement.show', $batch);
    }

    public function batches()
    {
        $batches = ProcurementBatch::query()
            ->withCount('lines')
            ->orderByDesc('created_at')
            ->paginate(20);

        return view('procurement.batches.index', compact('batches'));
    }

    public function show(ProcurementBatch $batch)
    {
        $batch->load([
            'lines' => fn($q) => $q->orderBy('medicine_name_snapshot'),
            'creator',
            'finalizer',
        ]);

        $totalBudget = $batch->lines->sum('total_cost');
        $itemCount = $batch->lines->count();

        return view('procurement.batches.show', compact('batch', 'totalBudget', 'itemCount'));
    }

    public function store(Request $request)
    {
        $batch = ProcurementBatch::create([
            'title' => $request->input('title') ?: ('Procurement - ' . Carbon::now()->format('M Y')),
            'status' => 'draft',
            'created_by' => $request->user()->id,
            'notes' => $request->input('notes'),
        ]);

        return redirect()->route('manager.procurement.show', $batch)
            ->with('success', 'Procurement batch created.');
    }

    public function finalize(Request $request, ProcurementBatch $batch)
    {
        if ($batch->status === 'finalized') {
            return redirect()->route('manager.procurement.show', $batch);
        }

        $batch->status = 'finalized';
        $batch->started_at = now();
        $batch->finalized_by = $request->user()->id;
        $batch->finalized_at = now();
        $batch->save();

        return redirect()->route('manager.procurement.show', $batch)
            ->with('success', 'Procurement started. Batch finalized.');
    }

    public function export(Request $request, ProcurementBatch $batch)
    {
        $batch->load(['lines']);

        $startDate = $batch->started_at ? Carbon::parse($batch->started_at) : Carbon::today();

        try {
            return $this->ppmpExportService->download($batch, $startDate);
        } catch (\Throwable $e) {
            return redirect()
                ->route('manager.procurement.show', $batch)
                ->with('error', 'Export failed: ' . $e->getMessage());
        }
    }
}
