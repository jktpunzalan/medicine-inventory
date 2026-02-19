<?php

namespace App\Services\Imports;

use App\Models\Item;
use App\Models\MonthlyConsumption;
use App\Models\MonthlyConsumptionUploadBatch;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;

class MonthlyConsumptionImportService
{
    public function import(UploadedFile $file, int $month, int $year, int $userId, bool $dryRun = false): array
    {
        $ext = strtolower($file->getClientOriginalExtension() ?: '');
        $allowed = ['xlsx', 'xls', 'csv'];
        if (!in_array($ext, $allowed, true)) {
            return [
                'success' => false,
                'message' => 'Unsupported file type. Please upload XLSX or CSV.',
                'errors' => [
                    ['row' => null, 'field' => 'file', 'message' => 'Unsupported file extension: ' . $ext],
                ],
            ];
        }

        $originalFilename = $file->getClientOriginalName() ?: 'upload';

        $spreadsheet = IOFactory::load($file->getRealPath());
        $sheet = $spreadsheet->getActiveSheet();
        $highestRow = (int) $sheet->getHighestRow();
        $highestCol = (int) \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($sheet->getHighestColumn());

        $headerMap = $this->readHeaderMap($sheet, $highestCol);
        $errors = [];

        // Required columns by spec (support old template without ATC/Item Code)
        $requiredHeaders = [
            'generic name' => 'Generic Name',
            'month' => 'Month',
            'year' => 'Year',
            'monthly consumption' => 'Monthly Consumption',
        ];

        foreach ($requiredHeaders as $key => $display) {
            if (!isset($headerMap[$key])) {
                $errors[] = ['row' => 1, 'field' => $display, 'message' => 'Missing required header: ' . $display];
            }
        }

        $batch = null;
        if (!$dryRun) {
            $batch = MonthlyConsumptionUploadBatch::create([
                'month' => $month,
                'year' => $year,
                'original_filename' => $originalFilename,
                'uploaded_by' => $userId,
                'uploaded_at' => now(),
                'status' => 'processed',
                'error_summary' => null,
            ]);
        }

        if (!empty($errors)) {
            if ($batch) {
                $batch->update([
                    'status' => 'failed',
                    'error_summary' => json_encode([
                        'message' => 'Invalid template headers.',
                        'errors_count' => count($errors),
                    ]),
                ]);
            }

            return [
                'success' => false,
                'message' => 'Invalid template headers.',
                'errors' => $errors,
                'batch' => $batch ? ['id' => $batch->id] : null,
            ];
        }

        $rows = [];
        $preview = [];
        $created = 0;
        $updated = 0;
        $skipped = 0;

        // Preload items for matching
        $items = Item::query()
            ->where('is_active', true)
            ->get(['atc_code', 'item_code', 'molecule']);

        $itemsByAtc = $items->keyBy(fn($i) => strtoupper(trim((string) $i->atc_code)));
        $itemsByItemCode = $items->keyBy(fn($i) => strtoupper(trim((string) $i->item_code)));
        $itemsByGeneric = $items->keyBy(fn($i) => $this->normalizeGeneric((string) $i->molecule));

        for ($r = 2; $r <= $highestRow; $r++) {
            $genericName = (string) $this->cell($sheet, $r, $headerMap['generic name']);
            $fileMonth = (int) $this->cell($sheet, $r, $headerMap['month']);
            $fileYear = (int) $this->cell($sheet, $r, $headerMap['year']);
            $monthlyConsumptionRaw = $this->cell($sheet, $r, $headerMap['monthly consumption']);
            $remarks = isset($headerMap['remarks']) ? (string) $this->cell($sheet, $r, $headerMap['remarks']) : null;

            if ($genericName === '' && ($monthlyConsumptionRaw === null || $monthlyConsumptionRaw === '')) {
                $skipped++;
                continue;
            }

            if ($fileMonth !== $month || $fileYear !== $year) {
                $errors[] = [
                    'row' => $r,
                    'field' => 'Month/Year',
                    'message' => "Row month/year ({$fileMonth}/{$fileYear}) does not match selected ({$month}/{$year}).",
                ];
                continue;
            }

            $monthlyConsumption = is_numeric($monthlyConsumptionRaw) ? (float) $monthlyConsumptionRaw : null;
            if ($monthlyConsumption === null || $monthlyConsumption < 0) {
                $errors[] = [
                    'row' => $r,
                    'field' => 'Monthly Consumption',
                    'message' => 'Monthly consumption must be numeric and >= 0.',
                ];
                continue;
            }

            // Optional match columns (new template provides both)
            $atcCode = isset($headerMap['atc code']) ? strtoupper(trim((string) $this->cell($sheet, $r, $headerMap['atc code']))) : '';
            $itemCode = isset($headerMap['item code']) ? strtoupper(trim((string) $this->cell($sheet, $r, $headerMap['item code']))) : '';

            $resolved = null;
            if ($atcCode !== '' && isset($itemsByAtc[$atcCode])) {
                $resolved = $itemsByAtc[$atcCode];
            } elseif ($itemCode !== '' && isset($itemsByItemCode[$itemCode])) {
                $resolved = $itemsByItemCode[$itemCode];
            } else {
                $norm = $this->normalizeGeneric($genericName);
                if ($norm !== '' && isset($itemsByGeneric[$norm])) {
                    $resolved = $itemsByGeneric[$norm];
                }
            }

            if (!$resolved) {
                $errors[] = [
                    'row' => $r,
                    'field' => 'Generic Name',
                    'message' => 'No matching item found for this row.',
                ];
                continue;
            }

            $rowData = [
                'row' => $r,
                'atc_code' => (string) $resolved->atc_code,
                'generic_name' => (string) ($resolved->molecule ?? $genericName),
                'month' => $month,
                'year' => $year,
                'monthly_consumption' => $monthlyConsumption,
                'remarks' => $remarks,
            ];

            $rows[] = $rowData;

            if (count($preview) < 20) {
                $preview[] = $rowData;
            }
        }

        if (!empty($errors)) {
            if ($batch) {
                $batch->update([
                    'status' => 'failed',
                    'error_summary' => json_encode([
                        'message' => 'Import contains errors. Please fix and re-upload.',
                        'rows_parsed' => count($rows),
                        'skipped' => $skipped,
                        'errors_count' => count($errors),
                    ]),
                ]);
            }

            return [
                'success' => false,
                'message' => 'Import contains errors. Please fix and re-upload.',
                'dry_run' => $dryRun,
                'preview' => $preview,
                'errors' => $errors,
                'batch' => $batch ? ['id' => $batch->id, 'status' => $batch->status] : null,
                'stats' => [
                    'rows_parsed' => count($rows),
                    'skipped' => $skipped,
                ],
            ];
        }

        if ($dryRun) {
            return [
                'success' => true,
                'message' => 'Preview generated. No data was saved (dry_run).',
                'dry_run' => true,
                'preview' => $preview,
                'stats' => [
                    'rows_parsed' => count($rows),
                    'skipped' => $skipped,
                ],
            ];
        }

        DB::beginTransaction();
        try {
            if (!$batch) {
                $batch = MonthlyConsumptionUploadBatch::create([
                    'month' => $month,
                    'year' => $year,
                    'original_filename' => $originalFilename,
                    'uploaded_by' => $userId,
                    'uploaded_at' => now(),
                    'status' => 'processed',
                    'error_summary' => null,
                ]);
            }

            foreach ($rows as $rowData) {
                $existing = MonthlyConsumption::query()
                    ->where('year', $year)
                    ->where('month', $month)
                    ->where('atc_code', $rowData['atc_code'])
                    ->first();

                if ($existing) {
                    $existing->update([
                        'monthly_consumption' => $rowData['monthly_consumption'],
                        'remarks' => $rowData['remarks'],
                        'uploaded_batch_id' => $batch->id,
                    ]);
                    $updated++;
                } else {
                    MonthlyConsumption::create([
                        'month' => $month,
                        'year' => $year,
                        'atc_code' => $rowData['atc_code'],
                        'monthly_consumption' => $rowData['monthly_consumption'],
                        'remarks' => $rowData['remarks'],
                        'uploaded_batch_id' => $batch->id,
                        'created_by' => $userId,
                    ]);
                    $created++;
                }
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();

            if ($batch) {
                $batch->update([
                    'status' => 'failed',
                    'error_summary' => json_encode([
                        'message' => $e->getMessage(),
                        'rows_parsed' => count($rows),
                        'created' => $created,
                        'updated' => $updated,
                        'skipped' => $skipped,
                    ]),
                ]);
            }

            return [
                'success' => false,
                'message' => 'Import failed.',
                'error' => $e->getMessage(),
            ];
        }

        return [
            'success' => true,
            'message' => 'Monthly consumption imported successfully.',
            'dry_run' => false,
            'batch' => [
                'id' => $batch->id,
                'month' => $batch->month,
                'year' => $batch->year,
                'status' => $batch->status,
                'uploaded_at' => $batch->uploaded_at,
                'original_filename' => $batch->original_filename,
            ],
            'stats' => [
                'rows_imported' => count($rows),
                'created' => $created,
                'updated' => $updated,
                'skipped' => $skipped,
            ],
            'preview' => $preview,
        ];
    }

    private function readHeaderMap($sheet, int $highestCol): array
    {
        $map = [];
        for ($c = 1; $c <= $highestCol; $c++) {
            $val = (string) $sheet->getCell([$c, 1])->getValue();
            $key = strtolower(trim($val));
            $key = preg_replace('/\s+/', ' ', $key) ?? $key;
            if ($key === '') {
                continue;
            }

            $map[$key] = $c;
        }

        // Normalize common variants
        if (isset($map['atc_code']) && !isset($map['atc code'])) {
            $map['atc code'] = $map['atc_code'];
        }
        if (isset($map['item_code']) && !isset($map['item code'])) {
            $map['item code'] = $map['item_code'];
        }
        if (isset($map['monthly_consumption']) && !isset($map['monthly consumption'])) {
            $map['monthly consumption'] = $map['monthly_consumption'];
        }
        if (isset($map['generic_name']) && !isset($map['generic name'])) {
            $map['generic name'] = $map['generic_name'];
        }

        return $map;
    }

    private function cell($sheet, int $row, int $col)
    {
        return $sheet->getCell([$col, $row])->getCalculatedValue();
    }

    private function normalizeGeneric(string $name): string
    {
        $v = strtoupper(trim($name));
        $v = preg_replace('/\s+/', ' ', $v) ?? $v;
        return $v;
    }
}
