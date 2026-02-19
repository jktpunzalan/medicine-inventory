<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Services\Imports\MonthlyConsumptionImportService;
use App\Services\Templates\MonthlyConsumptionTemplateService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MonthlyConsumptionController extends Controller
{
    public function template(Request $request, MonthlyConsumptionTemplateService $templateService): StreamedResponse
    {
        $validated = $request->validate([
            'month' => 'required|integer|min:1|max:12',
            'year' => 'required|integer|min:2000|max:2100',
            'format' => 'nullable|in:xlsx,csv',
        ]);

        $month = (int) $validated['month'];
        $year = (int) $validated['year'];
        $format = $validated['format'] ?? 'xlsx';

        return $templateService->downloadTemplate($month, $year, $format);
    }

    public function import(Request $request, MonthlyConsumptionImportService $importService)
    {
        $validated = $request->validate([
            'month' => 'required|integer|min:1|max:12',
            'year' => 'required|integer|min:2000|max:2100',
            'file' => 'required|file|max:10240',
            'dry_run' => 'nullable|boolean',
        ]);

        $month = (int) $validated['month'];
        $year = (int) $validated['year'];
        $dryRun = (bool) ($validated['dry_run'] ?? false);

        $report = $importService->import(
            file: $request->file('file'),
            month: $month,
            year: $year,
            userId: $request->user()->id,
            dryRun: $dryRun
        );

        return response()->json($report, $dryRun ? 200 : 201);
    }

    public function index(Request $request)
    {
        $validated = $request->validate([
            'month' => 'required|integer|min:1|max:12',
            'year' => 'required|integer|min:2000|max:2100',
        ]);

        $month = (int) $validated['month'];
        $year = (int) $validated['year'];

        $rows = \App\Models\MonthlyConsumption::with('item')
            ->where('month', $month)
            ->where('year', $year)
            ->orderBy('atc_code')
            ->get()
            ->map(function ($mc) {
                return [
                    'atc_code' => $mc->atc_code,
                    'generic_name' => $mc->item?->molecule,
                    'monthly_consumption' => (float) $mc->monthly_consumption,
                    'remarks' => $mc->remarks,
                    'uploaded_batch_id' => $mc->uploaded_batch_id,
                    'created_by' => $mc->created_by,
                    'updated_at' => $mc->updated_at,
                ];
            });

        return response()->json([
            'success' => true,
            'month' => $month,
            'year' => $year,
            'count' => $rows->count(),
            'data' => $rows,
        ]);
    }
}
