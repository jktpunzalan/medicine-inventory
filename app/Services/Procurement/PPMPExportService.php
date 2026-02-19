<?php

namespace App\Services\Procurement;

use App\Models\ProcurementBatch;
use Carbon\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PPMPExportService
{
    public function download(ProcurementBatch $batch, Carbon $startDate): StreamedResponse
    {
        $filename = 'PPMP_' . preg_replace('/[^a-zA-Z0-9_\-]/', '_', (string) ($batch->title ?? 'Procurement'))
            . '_' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($batch) {
            $handle = fopen('php://output', 'w');

            // Write CSV header
            fputcsv($handle, ['Medicine Name', 'Qty Needed', 'Unit Cost', 'Total Cost']);

            // Write data rows
            foreach ($batch->lines as $line) {
                fputcsv($handle, [
                    $line->medicine_name_snapshot,
                    (int) $line->quantity_needed,
                    number_format((float) $line->unit_cost, 2, '.', ''),
                    number_format((float) $line->total_cost, 2, '.', ''),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    }
}
