<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreItemRequest;
use App\Http\Requests\UpdateItemRequest;
use App\Models\Item;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ItemController extends Controller
{
    /**
     * Display item masterlist.
     */
    public function index(Request $request)
    {
        $query = Item::query();

        // Search functionality
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('item_code', 'like', "%{$search}%")
                  ->orWhere('molecule', 'like', "%{$search}%")
                  ->orWhere('atc_code', 'like', "%{$search}%")
                  ->orWhere('category', 'like', "%{$search}%");
            });
        }

        // Category filter
        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        // Status filter
        if ($request->filled('status')) {
            $query->where('is_active', $request->status === 'active');
        }

        // Stock status filter
        if ($request->filled('stock_status')) {
            // Get all items before stock filtering (only when needed)
            $allItems = $query->orderBy('name')->get();
            $stockStatus = $request->stock_status;
            $filteredItems = $allItems->filter(function ($item) use ($stockStatus) {
                // Get current stock for this item
                $latestInventory = \App\Models\DailyInventory::where('atc_code', $item->atc_code)
                    ->latest('inventory_date')
                    ->first();
                
                $currentStock = $latestInventory ? $latestInventory->closing_stock : ($item->on_hand ?? 0);
                
                // Determine stock status
                if ($currentStock == 0) {
                    $itemStatus = 'out_of_stock';
                } elseif ($currentStock <= $item->critical_level) {
                    $itemStatus = 'critical';
                } elseif ($currentStock <= $item->reorder_level) {
                    $itemStatus = 'low';
                } else {
                    $itemStatus = 'optimal';
                }
                
                return $itemStatus === $stockStatus;
            });
            
            // Paginate filtered collection
            $page = \Illuminate\Pagination\Paginator::resolveCurrentPage('page');
            $perPage = 20;
            $items = new \Illuminate\Pagination\LengthAwarePaginator(
                $filteredItems->forPage($page, $perPage),
                $filteredItems->count(),
                $perPage,
                $page,
                ['path' => \Illuminate\Pagination\Paginator::resolveCurrentPath(), 'query' => $request->except('page')]
            );
        } else {
            $items = $query->orderBy('name')->paginate(20)->appends($request->except('page'));
        }
        
        $categories = Item::distinct()->pluck('category')->filter();

        return view('items.index', compact('items', 'categories'));
    }

    /**
     * Show the form for creating a new item.
     */
    public function create()
    {
        return view('items.create');
    }

    /**
     * Store a newly created item.
     */
    public function store(StoreItemRequest $request)
    {
        try {
            Item::create($request->validated());

            return redirect()
                ->route('manager.items.index')
                ->with('success', 'Item created successfully.');
        } catch (\Exception $e) {
            return back()
                ->withInput()
                ->with('error', 'Failed to create item: ' . $e->getMessage());
        }
    }

    /**
     * Show the form for editing an item.
     */
    public function edit(Item $item)
    {
        // Calculate consumption statistics
        $consumptionStats = \App\Models\DailyInventory::where('atc_code', $item->atc_code)
            ->selectRaw('
                COUNT(DISTINCT DATE_FORMAT(inventory_date, "%Y-%m")) as months_with_consumption,
                SUM(issued_quantity) as total_consumption,
                AVG(issued_quantity) as average_daily_consumption,
                MAX(inventory_date) as last_consumption_date
            ')
            ->first();
        
        // Calculate average monthly consumption
        $monthsWithData = $consumptionStats->months_with_consumption ?? 0;
        $averageMonthlyConsumption = $monthsWithData > 0 
            ? ($consumptionStats->total_consumption / $monthsWithData) 
            : 0;
        
        return view('items.edit', compact('item', 'consumptionStats', 'averageMonthlyConsumption'));
    }

    /**
     * Update the specified item.
     */
    public function update(UpdateItemRequest $request, Item $item)
    {
        try {
            $item->update($request->validated());

            return redirect()
                ->route('manager.items.index')
                ->with('success', 'Item updated successfully.');
        } catch (\Exception $e) {
            return back()
                ->withInput()
                ->with('error', 'Failed to update item: ' . $e->getMessage());
        }
    }

    /**
     * Remove the specified item (soft delete).
     */
    public function destroy(Item $item)
    {
        try {
            $item->delete();

            return redirect()
                ->route('manager.items.index')
                ->with('success', 'Item deleted successfully.');
        } catch (\Exception $e) {
            return back()
                ->with('error', 'Failed to delete item: ' . $e->getMessage());
        }
    }

    public function showImportForm()
    {
        return view('items.import');
    }

    public function importCsv(Request $request)
    {
        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt|max:10240',
        ]);

        $filePath = $request->file('csv_file')->getRealPath();
        if (!$filePath) {
            return back()->with('error', 'Failed to read uploaded file.');
        }

        $requiredHeaders = [
            'generic name',
            'unit',
            'app quantity',
            'on hand',
            'month 1',
            'month 2',
            'month 3',
            'month 4',
            'month 5',
            'month 6',
            'month 7',
            'month 8',
            'month 9',
            'month 10',
            'month 11',
            'month 12',
            'average consumption',
        ];

        $optionalHeaders = [
            'atc code',
            'item code',
            'unit cost in peso',
            'unit cost',
        ];

        $handle = fopen($filePath, 'r');
        if ($handle === false) {
            return back()->with('error', 'Failed to open uploaded CSV.');
        }

        $rawHeaders = fgetcsv($handle, 0, ',');
        if (!$rawHeaders || count($rawHeaders) === 0) {
            fclose($handle);
            return back()->with('error', 'CSV file appears to be empty.');
        }

        $normalizedHeaders = array_map(function ($h) {
            $h = is_string($h) ? $h : '';
            $h = preg_replace('/\s+/', ' ', trim($h));
            return mb_strtolower($h);
        }, $rawHeaders);

        $headerIndex = [];
        foreach ($normalizedHeaders as $idx => $header) {
            if ($header !== '') {
                $headerIndex[$header] = $idx;
            }
        }

        $missing = [];
        foreach ($requiredHeaders as $h) {
            if (!array_key_exists($h, $headerIndex)) {
                $missing[] = $h;
            }
        }

        if (count($missing) > 0) {
            fclose($handle);
            return back()->with('error', 'Missing required column headers: ' . implode(', ', $missing));
        }

        $hasAtc = array_key_exists('atc code', $headerIndex);
        $hasItemCode = array_key_exists('item code', $headerIndex);
        if (!$hasAtc && !$hasItemCode && !array_key_exists('generic name', $headerIndex)) {
            fclose($handle);
            return back()->with('error', 'CSV must include at least one identifier column (ATC Code, Item Code, or Generic Name).');
        }

        $updated = 0;
        $created = 0;
        $skipped = 0;
        $errors = 0;
        $errorSamples = [];
        $rowNumber = 1;

        DB::beginTransaction();
        try {
            while (($row = fgetcsv($handle, 0, ',')) !== false) {
                $rowNumber++;

                $get = function (string $header) use ($headerIndex, $row) {
                    if (!array_key_exists($header, $headerIndex)) {
                        return null;
                    }
                    $idx = $headerIndex[$header];
                    if (!array_key_exists($idx, $row)) {
                        return null;
                    }
                    $val = is_string($row[$idx]) ? trim($row[$idx]) : $row[$idx];
                    return $val === '' ? null : $val;
                };

                $atcCode = $get('atc code');
                $itemCode = $get('item code');
                $genericName = $get('generic name');

                $query = Item::query();
                if ($atcCode) {
                    $query->where('atc_code', $atcCode);
                } elseif ($itemCode) {
                    $query->where('item_code', $itemCode);
                } elseif ($genericName) {
                    $query->where('molecule', $genericName);
                }

                $item = $query->first();
                $isNew = false;
                if (!$item) {
                    if (!$genericName) {
                        $skipped++;
                        continue;
                    }

                    $normalizedName = preg_replace('/\s+/', ' ', trim((string) $genericName));
                    $hash = substr(sha1(mb_strtolower($normalizedName)), 0, 17);

                    $generatedAtc = 'GEN' . $hash; // 20 chars
                    $generatedItemCode = 'ITM' . $hash; // 20 chars

                    $item = new Item();
                    $item->atc_code = $atcCode ?: $generatedAtc;
                    $item->item_code = $itemCode ?: $generatedItemCode;
                    $item->molecule = $normalizedName;
                    $item->name = $normalizedName;
                    $item->technical_specification = 'N/A';
                    $item->unit = 'Piece';
                    $item->is_active = true;
                    $isNew = true;
                }

                $toDecimal = function ($value) {
                    if ($value === null) {
                        return null;
                    }
                    if (is_numeric($value)) {
                        return (float) $value;
                    }
                    $clean = str_replace([',', ' '], '', (string) $value);
                    return is_numeric($clean) ? (float) $clean : null;
                };

                $unit = $get('unit');
                $unitCostPeso = $toDecimal($get('unit cost in peso') ?? $get('unit cost'));
                $appQuantity = $toDecimal($get('app quantity'));
                $onHand = $toDecimal($get('on hand'));
                $averageConsumption = $toDecimal($get('average consumption'));

                $month1 = $toDecimal($get('month 1'));
                $month2 = $toDecimal($get('month 2'));
                $month3 = $toDecimal($get('month 3'));
                $month4 = $toDecimal($get('month 4'));
                $month5 = $toDecimal($get('month 5'));
                $month6 = $toDecimal($get('month 6'));
                $month7 = $toDecimal($get('month 7'));
                $month8 = $toDecimal($get('month 8'));
                $month9 = $toDecimal($get('month 9'));
                $month10 = $toDecimal($get('month 10'));
                $month11 = $toDecimal($get('month 11'));
                $month12 = $toDecimal($get('month 12'));

                $months = [
                    (float) ($month1 ?? 0),
                    (float) ($month2 ?? 0),
                    (float) ($month3 ?? 0),
                    (float) ($month4 ?? 0),
                    (float) ($month5 ?? 0),
                    (float) ($month6 ?? 0),
                    (float) ($month7 ?? 0),
                    (float) ($month8 ?? 0),
                    (float) ($month9 ?? 0),
                    (float) ($month10 ?? 0),
                    (float) ($month11 ?? 0),
                    (float) ($month12 ?? 0),
                ];

                $nonZero = array_filter($months, fn($v) => $v > 0);
                $nonZeroCount = count($nonZero);
                $forecastMonthly = $nonZeroCount > 0 ? (array_sum($nonZero) / $nonZeroCount) : 0.0;

                // Policy: Critical Level = safety stock (1 month), Reorder Level = computed ROP
                $safetyStock = $forecastMonthly;
                $reorderPoint = (3 * $forecastMonthly) + $safetyStock;

                $item->molecule = $genericName ?? $item->molecule;
                $item->unit = $unit ?? $item->unit;
                $item->is_active = true;
                $item->unit_cost_peso = $unitCostPeso;
                $item->app_quantity = $appQuantity;
                $item->on_hand = $onHand;
                $item->month_1 = $month1;
                $item->month_2 = $month2;
                $item->month_3 = $month3;
                $item->month_4 = $month4;
                $item->month_5 = $month5;
                $item->month_6 = $month6;
                $item->month_7 = $month7;
                $item->month_8 = $month8;
                $item->month_9 = $month9;
                $item->month_10 = $month10;
                $item->month_11 = $month11;
                $item->month_12 = $month12;
                $item->average_consumption = $averageConsumption;
                $item->critical_level = $safetyStock;
                $item->reorder_level = $reorderPoint;
                $item->save();

                if ($isNew) {
                    $created++;
                } else {
                    $updated++;
                }
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            fclose($handle);
            return back()->with('error', 'Import failed: ' . $e->getMessage());
        }

        fclose($handle);

        return redirect()
            ->route('manager.items.index')
            ->with('success', "CSV import complete. Created: {$created}. Updated: {$updated}. Skipped: {$skipped}.");
    }
}
