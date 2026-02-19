<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use App\Models\AuditLog;

class UploadController extends Controller
{
    public function index()
    {
        $referenceFiles = collect(Storage::files('uploads/reference-tables'))
            ->map(function ($file) {
                return [
                    'name' => basename($file),
                    'size' => Storage::size($file),
                    'uploaded_at' => Storage::lastModified($file),
                    'path' => $file,
                ];
            })
            ->sortByDesc('uploaded_at');

        $procurementFiles = collect(Storage::files('uploads/procurement-plans'))
            ->map(function ($file) {
                return [
                    'name' => basename($file),
                    'size' => Storage::size($file),
                    'uploaded_at' => Storage::lastModified($file),
                    'path' => $file,
                ];
            })
            ->sortByDesc('uploaded_at');

        $dailyMonitoringFiles = collect(Storage::files('uploads/daily-monitoring'))
            ->map(function ($file) {
                return [
                    'name' => basename($file),
                    'size' => Storage::size($file),
                    'uploaded_at' => Storage::lastModified($file),
                    'path' => $file,
                ];
            })
            ->sortByDesc('uploaded_at');

        return view('admin.uploads.index', compact('referenceFiles', 'procurementFiles', 'dailyMonitoringFiles'));
    }

    public function uploadReference(Request $request)
    {
        $request->validate([
            'reference_file' => 'required|file|mimes:csv,xlsx,xls|max:10240',
        ]);

        try {
            $file = $request->file('reference_file');
            $filename = time() . '_' . $file->getClientOriginalName();
            
            $path = $file->storeAs('uploads/reference-tables', $filename, 'local');

            AuditLog::log(
                'uploaded',
                'data_uploads',
                "Uploaded reference table: {$file->getClientOriginalName()}",
                null,
                null,
                null,
                ['filename' => $filename, 'path' => $path]
            );

            return redirect()
                ->route('admin.uploads.index')
                ->with('success', 'Reference table uploaded successfully: ' . $file->getClientOriginalName());
        } catch (\Exception $e) {
            return redirect()
                ->route('admin.uploads.index')
                ->with('error', 'Upload failed: ' . $e->getMessage());
        }
    }

    public function uploadProcurement(Request $request)
    {
        $request->validate([
            'procurement_file' => 'required|file|mimes:csv,xlsx,xls|max:10240',
        ]);

        try {
            $file = $request->file('procurement_file');
            $filename = time() . '_' . $file->getClientOriginalName();
            
            $path = $file->storeAs('uploads/procurement-plans', $filename, 'local');

            AuditLog::log(
                'uploaded',
                'data_uploads',
                "Uploaded procurement plan: {$file->getClientOriginalName()}",
                null,
                null,
                null,
                ['filename' => $filename, 'path' => $path]
            );

            return redirect()
                ->route('admin.uploads.index')
                ->with('success', 'Procurement plan uploaded successfully: ' . $file->getClientOriginalName());
        } catch (\Exception $e) {
            return redirect()
                ->route('admin.uploads.index')
                ->with('error', 'Upload failed: ' . $e->getMessage());
        }
    }

    public function uploadDailyMonitoring(Request $request)
    {
        $request->validate([
            'daily_monitoring_file' => 'required|file|mimes:csv,xlsx,xls|max:20480',
        ]);

        $file = $request->file('daily_monitoring_file');
        $filename = time() . '_' . str_replace(' ', '_', $file->getClientOriginalName());
        
        Storage::putFileAs('uploads/daily-monitoring', $file, $filename);

        AuditLog::log(
            'uploaded',
            'data_uploads',
            "Uploaded daily monitoring file: {$file->getClientOriginalName()}",
            null,
            null,
            null,
            ['filename' => $filename]
        );

        return redirect()
            ->route('admin.uploads.index')
            ->with('success', 'Daily monitoring file uploaded successfully!');
    }

    public function download($type, $filename)
    {
        $pathMap = [
            'reference' => "uploads/reference-tables/{$filename}",
            'procurement' => "uploads/procurement-plans/{$filename}",
            'daily-monitoring' => "uploads/daily-monitoring/{$filename}",
        ];

        $path = $pathMap[$type] ?? null;

        if (!$path || !Storage::exists($path)) {
            abort(404);
        }

        return Storage::download($path);
    }

    public function delete(Request $request)
    {
        $path = $request->input('path');

        // Validate path is within allowed upload directories (prevent path traversal)
        $allowedPrefixes = ['uploads/reference-tables/', 'uploads/procurement-plans/', 'uploads/daily-monitoring/'];
        $isAllowed = false;
        foreach ($allowedPrefixes as $prefix) {
            if (str_starts_with($path, $prefix)) {
                $isAllowed = true;
                break;
            }
        }

        if (!$isAllowed || str_contains($path, '..')) {
            return redirect()
                ->route('admin.uploads.index')
                ->with('error', 'Invalid file path');
        }

        if (!Storage::exists($path)) {
            return redirect()
                ->route('admin.uploads.index')
                ->with('error', 'File not found');
        }

        $filename = basename($path);
        Storage::delete($path);

        AuditLog::log(
            'deleted',
            'data_uploads',
            "Deleted file: {$filename}",
            null,
            null,
            ['path' => $path],
            null
        );

        return redirect()
            ->route('admin.uploads.index')
            ->with('success', 'File deleted successfully');
    }

    public function view($type, $filename)
    {
        $pathMap = [
            'reference' => "uploads/reference-tables/{$filename}",
            'procurement' => "uploads/procurement-plans/{$filename}",
            'daily-monitoring' => "uploads/daily-monitoring/{$filename}",
        ];

        $path = $pathMap[$type] ?? null;

        if (!$path || !Storage::exists($path)) {
            abort(404);
        }

        $fullPath = Storage::path($path);
        $data = $this->parseCSV($fullPath);
        
        return view('admin.uploads.view', compact('data', 'filename', 'type'));
    }

    public function downloadTemplate($type)
    {
        $templates = [
            'reference' => [
                'filename' => 'reference_table_template.csv',
                'headers' => ['Molecule', 'Route', 'Technical Specification', 'Level 1', 'Level 2', 'Level 3', 'Level 4', 'ATC Code'],
                'sample' => [
                    ['Paracetamol', 'Oral', '500 mg Tablet', 'NERVOUS SYSTEM', 'ANALGESICS', 'ANTIPYRETICS', 'Aniline derivatives', 'N02BE01'],
                    ['Amoxicillin', 'Oral', '500 mg Capsule', 'ANTIINFECTIVES FOR SYSTEMIC USE', 'ANTIBACTERIALS FOR SYSTEMIC USE', 'BETA-LACTAM ANTIBACTERIALS', 'Penicillins', 'J01CA04'],
                ]
            ],
            'procurement' => [
                'filename' => 'procurement_plan_template.csv',
                'headers' => ['CODE (PAP)', 'Technical Specifications', 'CATEGORY', 'QUANTITY', 'Remaining Quantity', 'UNIT', 'NOA DATE', 'DATE PREPARED (PO)', 'PO NO.', 'SUPPLIER', 'PO QUANTITY', 'STATUS', 'PROCUREMENT METHOD', 'ABC', 'PROJECT ID'],
                'sample' => [
                    ['1', 'Paracetamol 500mg Tablet', 'Drugs and Medicines', '10,000', '8,000', 'Tablet', '2025-01-15', '2025-01-20', 'PO-2025-001', 'ABC Pharma Inc.', '10,000', 'Purchase Order', 'Sec. 10 Competitive Bidding', '5.50', '2025-GOODS-01'],
                ]
            ]
        ];

        if (!isset($templates[$type])) {
            abort(404);
        }

        $template = $templates[$type];
        $filename = $template['filename'];

        $csv = [];
        $csv[] = $template['headers'];
        foreach ($template['sample'] as $row) {
            $csv[] = $row;
        }

        $handle = fopen('php://temp', 'r+');
        foreach ($csv as $row) {
            fputcsv($handle, $row);
        }
        rewind($handle);
        $content = stream_get_contents($handle);
        fclose($handle);

        return response($content)
            ->header('Content-Type', 'text/csv')
            ->header('Content-Disposition', 'attachment; filename="' . $filename . '"');
    }

    private function parseCSV($filePath, $limit = 100)
    {
        $data = [];
        $headers = [];
        
        if (($handle = fopen($filePath, 'r')) !== false) {
            if (($row = fgetcsv($handle, 0, ',')) !== false) {
                $headers = $row;
            }
            
            $count = 0;
            while (($row = fgetcsv($handle, 0, ',')) !== false && $count < $limit) {
                $data[] = $row;
                $count++;
            }
            
            fclose($handle);
        }
        
        return [
            'headers' => $headers,
            'rows' => $data,
            'total_rows' => $count,
        ];
    }

    public function importToItems(Request $request)
    {
        $filename = $request->input('filename');
        $controller = new \App\Http\Controllers\Web\UploadController();
        
        return $controller->importToItems($request);
    }

    public function importDailyMonitoring(Request $request)
    {
        $filename = $request->input('filename');
        $controller = new \App\Http\Controllers\Web\UploadController();
        
        return $controller->importDailyMonitoring($request);
    }
}
