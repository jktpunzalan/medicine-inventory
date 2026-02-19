<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class UploadController extends Controller
{
    /**
     * Display the upload interface
     */
    public function index()
    {
        // Get existing uploads from storage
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

        return view('uploads.index', compact('referenceFiles', 'procurementFiles', 'dailyMonitoringFiles'));
    }

    /**
     * Handle reference table upload
     */
    public function uploadReference(Request $request)
    {
        $request->validate([
            'reference_file' => 'required|file|mimes:csv,xlsx,xls|max:10240', // 10MB max
        ]);

        try {
            $file = $request->file('reference_file');
            $filename = time() . '_' . $file->getClientOriginalName();
            
            // Store file
            $path = $file->storeAs('uploads/reference-tables', $filename, 'local');

            return redirect()
                ->route('manager.uploads.index')
                ->with('success', 'Reference table uploaded successfully: ' . $file->getClientOriginalName());
        } catch (\Exception $e) {
            return redirect()
                ->route('manager.uploads.index')
                ->with('error', 'Upload failed: ' . $e->getMessage());
        }
    }

    /**
     * Handle procurement plan upload
     */
    public function uploadProcurement(Request $request)
    {
        $request->validate([
            'procurement_file' => 'required|file|mimes:csv,xlsx,xls|max:10240', // 10MB max
        ]);

        try {
            $file = $request->file('procurement_file');
            $filename = time() . '_' . $file->getClientOriginalName();
            
            // Store file
            $path = $file->storeAs('uploads/procurement-plans', $filename, 'local');

            return redirect()
                ->route('manager.uploads.index')
                ->with('success', 'Procurement plan uploaded successfully: ' . $file->getClientOriginalName());
        } catch (\Exception $e) {
            return redirect()
                ->route('manager.uploads.index')
                ->with('error', 'Upload failed: ' . $e->getMessage());
        }
    }

    /**
     * Download uploaded file
     */
    public function download($type, $filename)
    {
        $path = $type === 'reference' 
            ? "uploads/reference-tables/{$filename}"
            : "uploads/procurement-plans/{$filename}";

        if (!Storage::exists($path)) {
            abort(404);
        }

        return Storage::download($path);
    }

    /**
     * Delete uploaded file
     */
    public function delete(Request $request)
    {
        $path = $request->input('path');

        if (!Storage::exists($path)) {
            return redirect()
                ->route('manager.uploads.index')
                ->with('error', 'File not found');
        }

        Storage::delete($path);

        return redirect()
            ->route('manager.uploads.index')
            ->with('success', 'File deleted successfully');
    }

    /**
     * View uploaded file contents
     */
    public function view($type, $filename)
    {
        $path = $type === 'reference' 
            ? "uploads/reference-tables/{$filename}"
            : "uploads/procurement-plans/{$filename}";

        if (!Storage::exists($path)) {
            abort(404);
        }

        $fullPath = Storage::path($path);
        $data = $this->parseCSV($fullPath);
        
        return view('uploads.view', compact('data', 'filename', 'type'));
    }

    /**
     * Download CSV template
     */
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

        // Create CSV content
        $csv = [];
        $csv[] = $template['headers'];
        foreach ($template['sample'] as $row) {
            $csv[] = $row;
        }

        // Generate CSV file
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

    /**
     * Parse CSV file
     */
    private function parseCSV($filePath, $limit = 100)
    {
        $data = [];
        $headers = [];
        
        if (($handle = fopen($filePath, 'r')) !== false) {
            // Read headers
            if (($row = fgetcsv($handle, 0, ',')) !== false) {
                $headers = $row;
            }
            
            // Read data rows (limit to first 100 rows for preview)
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

    /**
     * Import reference table to Item Masterlist
     * Uses ATC Code as primary key from the uploaded reference table
     */
    public function importToItems(Request $request)
    {
        $filename = $request->input('filename');
        $path = "uploads/reference-tables/{$filename}";

        if (!Storage::exists($path)) {
            return redirect()
                ->route('manager.uploads.index')
                ->with('error', 'File not found');
        }

        $fullPath = Storage::path($path);
        $imported = 0;
        $updated = 0;
        $skipped = 0;

        if (($handle = fopen($fullPath, 'r')) !== false) {
            // Read headers to verify format
            $headers = fgetcsv($handle, 0, ',');
            
            // Import data rows
            while (($row = fgetcsv($handle, 0, ',')) !== false) {
                if (count($row) < 8) {
                    $skipped++;
                    continue;
                }
                
                $molecule = trim($row[0] ?? '');
                $route = trim($row[1] ?? '');
                $specification = trim($row[2] ?? '');
                $level1 = trim($row[3] ?? '');
                $level2 = trim($row[4] ?? '');
                $level3 = trim($row[5] ?? '');
                $level4 = trim($row[6] ?? '');
                $atcCode = trim($row[7] ?? '');
                
                // Skip if ATC code or molecule is missing
                if (empty($atcCode) || empty($molecule)) {
                    $skipped++;
                    continue;
                }
                
                // Generate item code for backward compatibility
                $itemCode = strtoupper(substr($molecule, 0, 3)) . '-' . $atcCode;
                
                // Build full display name
                $displayName = $molecule;
                if ($route) {
                    $displayName .= ' (' . str_replace(':', '', $route) . ')';
                }
                if ($specification) {
                    $displayName .= ' - ' . $specification;
                }
                
                // Check if item already exists by ATC code
                $item = \App\Models\Item::find($atcCode);
                
                $itemData = [
                    'atc_code' => $atcCode,
                    'item_code' => $itemCode,
                    'molecule' => $molecule,
                    'route' => $route,
                    'technical_specification' => $specification,
                    'name' => $displayName,
                    'description' => $specification,
                    'level_1' => $level1,
                    'level_2' => $level2,
                    'level_3' => $level3,
                    'level_4' => $level4,
                    'category' => $level2 ?: $level1,
                    'unit' => $this->extractUnit($specification),
                    'reorder_level' => $this->calculateReorderLevel($atcCode),
                    'critical_level' => $this->calculateCriticalLevel($atcCode),
                    'is_active' => true,
                ];
                
                if ($item) {
                    // Update existing item
                    $item->update($itemData);
                    $updated++;
                } else {
                    // Create new item
                    \App\Models\Item::create($itemData);
                    $imported++;
                }
            }
            
            fclose($handle);
        }

        $message = "Import completed: {$imported} new items added, {$updated} items updated";
        if ($skipped > 0) {
            $message .= ", {$skipped} rows skipped";
        }

        return redirect()
            ->route('manager.items.index')
            ->with('success', $message);
    }

    /**
     * Extract unit from specification
     */
    private function extractUnit($specification)
    {
        if (stripos($specification, 'tablet') !== false) return 'Tablet';
        if (stripos($specification, 'capsule') !== false) return 'Capsule';
        if (stripos($specification, 'vial') !== false) return 'Vial';
        if (stripos($specification, 'ampul') !== false || stripos($specification, 'ampoule') !== false) return 'Ampule';
        if (stripos($specification, 'bottle') !== false) return 'Bottle';
        if (stripos($specification, 'tube') !== false) return 'Tube';
        if (stripos($specification, 'sachet') !== false) return 'Sachet';
        if (stripos($specification, 'drops') !== false) return 'Bottle';
        if (stripos($specification, 'suspension') !== false) return 'Bottle';
        if (stripos($specification, 'syrup') !== false) return 'Bottle';
        return 'Piece';
    }

    /**
     * Handle daily monitoring file upload
     */
    public function uploadDailyMonitoring(Request $request)
    {
        $request->validate([
            'daily_monitoring_file' => 'required|file|mimes:csv,xlsx,xls|max:20480', // 20MB max
        ]);

        $file = $request->file('daily_monitoring_file');
        $filename = time() . '_' . str_replace(' ', '_', $file->getClientOriginalName());
        
        Storage::putFileAs('uploads/daily-monitoring', $file, $filename);

        return redirect()
            ->route('manager.uploads.index')
            ->with('success', 'Daily monitoring file uploaded successfully! Click the import button to process the data.');
    }

    /**
     * Import daily monitoring data to Daily Inventories
     * Maps medicines by name to Item Masterlist (ATC codes)
     * Calculates consumption and deliveries from day-to-day changes
     */
    public function importDailyMonitoring(Request $request)
    {
        $filename = $request->input('filename');
        $path = "uploads/daily-monitoring/{$filename}";

        if (!Storage::exists($path)) {
            return redirect()
                ->route('manager.uploads.index')
                ->with('error', 'File not found');
        }

        $fullPath = Storage::path($path);
        $imported = 0;
        $skipped = 0;
        $missingItems = [];
        $mappingReport = [];

        if (($handle = fopen($fullPath, 'r')) !== false) {
            // Read first two rows
            $firstRow = fgetcsv($handle, 0, ','); // Empty row
            $dateRow = fgetcsv($handle, 0, ','); // Row with dates
            
            // Extract dates (skip first column which is "MEDICINES")
            $dates = array_slice($dateRow, 1);
            $dates = array_filter($dates, function($d) { return !empty(trim($d)); });
            
            // Parse data rows
            while (($row = fgetcsv($handle, 0, ',')) !== false) {
                $medicineName = trim($row[0] ?? '');
                
                if (empty($medicineName)) {
                    continue;
                }
                
                // Try to match medicine name to Item Masterlist
                $item = $this->findItemByName($medicineName);
                
                if (!$item) {
                    $missingItems[] = $medicineName;
                    $skipped++;
                    continue;
                }
                
                $mappingReport[] = [
                    'daily_monitoring_name' => $medicineName,
                    'matched_item' => $item->name,
                    'atc_code' => $item->atc_code
                ];
                
                // Process each date column
                $previousStock = null;
                $dateIndex = 0;
                
                foreach (array_slice($row, 1) as $stockValue) {
                    if ($dateIndex >= count($dates)) break;
                    
                    $dateString = $dates[$dateIndex];
                    $stockValue = str_replace(',', '', trim($stockValue));
                    
                    if (!is_numeric($stockValue)) {
                        $dateIndex++;
                        continue;
                    }
                    
                    $currentStock = (float)$stockValue;
                    
                    // Parse date - handle various formats
                    $inventoryDate = $this->parseDate($dateString);
                    
                    if (!$inventoryDate) {
                        $dateIndex++;
                        continue;
                    }
                    
                    // Calculate issued/received
                    $issuedQuantity = 0;
                    $receivedQuantity = 0;
                    $openingStock = $previousStock ?? $currentStock;
                    
                    if ($previousStock !== null) {
                        $difference = $previousStock - $currentStock;
                        
                        if ($difference > 0) {
                            // Stock decreased = consumption/issued
                            $issuedQuantity = $difference;
                        } else if ($difference < 0) {
                            // Stock increased = delivery/received
                            $receivedQuantity = abs($difference);
                        }
                    }
                    
                    // Create or update daily inventory record
                    \App\Models\DailyInventory::updateOrCreate(
                        [
                            'atc_code' => $item->atc_code,
                            'inventory_date' => $inventoryDate,
                        ],
                        [
                            'user_id' => auth()->id(),
                            'opening_stock' => $openingStock,
                            'received_quantity' => $receivedQuantity,
                            'issued_quantity' => $issuedQuantity,
                            'closing_stock' => $currentStock,
                            'physical_count' => $currentStock,
                            'variance' => 0,
                            'status' => 'submitted',
                            'remarks' => 'Imported from daily monitoring',
                        ]
                    );
                    
                    $imported++;
                    $previousStock = $currentStock;
                    $dateIndex++;
                }
            }
            
            fclose($handle);
        }

        // Store mapping report in session
        session(['daily_monitoring_mapping' => [
            'missing' => $missingItems,
            'mapped' => $mappingReport
        ]]);

        $message = "Import completed: {$imported} inventory records created/updated";
        if ($skipped > 0) {
            $message .= ", {$skipped} medicines skipped (not found in Item Masterlist)";
        }

        return redirect()
            ->route('manager.uploads.index')
            ->with('success', $message)
            ->with('warning', count($missingItems) > 0 ? 'Some medicines could not be matched. Check the mapping report.' : null);
    }

    /**
     * Find item by matching medicine name
     */
    private function findItemByName($medicineName)
    {
        $medicineName = trim(strtolower($medicineName));
        
        // Try exact match first
        $item = \App\Models\Item::whereRaw('LOWER(molecule) = ?', [$medicineName])->first();
        if ($item) return $item;
        
        // Try exact match on name field
        $item = \App\Models\Item::whereRaw('LOWER(name) = ?', [$medicineName])->first();
        if ($item) return $item;
        
        // Try partial match on molecule
        $item = \App\Models\Item::whereRaw('LOWER(molecule) LIKE ?', ["%{$medicineName}%"])->first();
        if ($item) return $item;
        
        // Try partial match on name
        $item = \App\Models\Item::whereRaw('LOWER(name) LIKE ?', ["%{$medicineName}%"])->first();
        if ($item) return $item;
        
        return null;
    }

    /**
     * Parse date from various formats
     */
    private function parseDate($dateString)
    {
        try {
            // Try common formats
            if (preg_match('/^(\d{1,2})\/(\d{1,2})$/', $dateString, $matches)) {
                // Format: M/D or MM/DD (assume current year)
                $month = (int)$matches[1];
                $day = (int)$matches[2];
                $year = date('Y');
                return sprintf('%04d-%02d-%02d', $year, $month, $day);
            }
            
            return null;
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Calculate reorder level based on consumption data
     * Formula: (Average Daily Consumption × Lead Time) + Safety Stock
     * Default: Lead Time = 30 days, Safety Stock = 50% of consumption
     */
    private function calculateReorderLevel($atcCode)
    {
        $stats = \App\Models\DailyInventory::where('atc_code', $atcCode)
            ->where('issued_quantity', '>', 0)
            ->selectRaw('AVG(issued_quantity) as avg_daily_consumption')
            ->first();
        
        $avgDailyConsumption = $stats->avg_daily_consumption ?? 0;
        
        if ($avgDailyConsumption == 0) {
            return 100; // Default if no consumption data
        }
        
        $leadTimeDays = 30; // Default lead time
        $safetyStock = $avgDailyConsumption * $leadTimeDays * 0.5; // 50% safety stock
        $reorderLevel = ($avgDailyConsumption * $leadTimeDays) + $safetyStock;
        
        return max(50, round($reorderLevel)); // Minimum 50
    }

    /**
     * Calculate critical level based on consumption data
     * Formula: Average Daily Consumption × Emergency Lead Time
     * Default: Emergency Lead Time = 7 days
     */
    private function calculateCriticalLevel($atcCode)
    {
        $stats = \App\Models\DailyInventory::where('atc_code', $atcCode)
            ->where('issued_quantity', '>', 0)
            ->selectRaw('AVG(issued_quantity) as avg_daily_consumption')
            ->first();
        
        $avgDailyConsumption = $stats->avg_daily_consumption ?? 0;
        
        if ($avgDailyConsumption == 0) {
            return 50; // Default if no consumption data
        }
        
        $emergencyLeadTimeDays = 7; // Default emergency lead time
        $criticalLevel = $avgDailyConsumption * $emergencyLeadTimeDays;
        
        return max(25, round($criticalLevel)); // Minimum 25
    }
}
