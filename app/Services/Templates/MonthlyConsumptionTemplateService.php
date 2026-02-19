<?php

namespace App\Services\Templates;

use App\Models\Item;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Csv;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MonthlyConsumptionTemplateService
{
    public const HEADERS = [
        'ATC Code',
        'Item Code',
        'Generic Name',
        'Month',
        'Year',
        'Monthly Consumption',
        'Remarks',
    ];

    public function downloadTemplate(int $month, int $year, string $format = 'xlsx'): StreamedResponse
    {
        $items = Item::query()
            ->whereNotNull('atc_code')
            ->orderBy('molecule')
            ->orderBy('name')
            ->get(['atc_code', 'item_code', 'molecule', 'name']);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Monthly Consumption');

        $setCell = static function ($sheet, int $col, int $row, $value): void {
            $sheet->setCellValue([$col, $row], $value);
        };

        // Header row
        foreach (self::HEADERS as $i => $header) {
            $setCell($sheet, $i + 1, 1, $header);
        }

        $row = 2;
        foreach ($items as $item) {
            $setCell($sheet, 1, $row, (string) ($item->atc_code ?? ''));
            $setCell($sheet, 2, $row, (string) ($item->item_code ?? ''));
            $setCell($sheet, 3, $row, (string) ($item->molecule ?? $item->name ?? ''));
            $setCell($sheet, 4, $row, $month);
            $setCell($sheet, 5, $row, $year);
            $setCell($sheet, 6, $row, '');
            $setCell($sheet, 7, $row, '');
            $row++;
        }

        $filename = sprintf('monthly-consumption-template-%04d-%02d.%s', $year, $month, $format);

        return response()->streamDownload(function () use ($spreadsheet, $format) {
            if ($format === 'csv') {
                $writer = new Csv($spreadsheet);
                $writer->setUseBOM(true);
                $writer->save('php://output');
                return;
            }

            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => $format === 'csv'
                ? 'text/csv'
                : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
        ]);
    }
}
