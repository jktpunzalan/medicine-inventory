<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TerminologyStandard;
use App\Models\TerminologyEntry;
use App\Models\TerminologyMapping;
use App\Models\Item;
use App\Models\AuditLog;
use App\Http\Requests\BulkTerminologyMappingRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;

class TerminologyController extends Controller
{
    public function index()
    {
        $standards = TerminologyStandard::withCount('entries')
            ->with('uploadedBy')
            ->latest()
            ->paginate(20);

        return view('admin.terminology.index', compact('standards'));
    }

    public function create()
    {
        return view('admin.terminology.create');
    }

    public function edit(TerminologyStandard $terminology)
    {
        $terminology->load('uploadedBy');

        return view('admin.terminology.edit', compact('terminology'));
    }

    public function update(Request $request, TerminologyStandard $terminology)
    {
        if ($request->input('action') === 'preview') {
            return $this->previewDiff($request, $terminology);
        }

        $validated = $request->validate([
            'standard_name' => 'required|string|max:255',
            'standard_code' => 'required|string|max:50|unique:terminology_standards,standard_code,' . $terminology->id,
            'description' => 'nullable|string',
            'version' => 'nullable|string|max:50',
            'is_active' => 'nullable|boolean',
            'terminology_file' => 'nullable|file|mimes:csv,xlsx,xls|max:20480',
        ]);

        try {
            DB::beginTransaction();

            $before = $terminology->getOriginal();

            $payload = [
                'standard_name' => $validated['standard_name'],
                'standard_code' => $validated['standard_code'],
                'description' => $validated['description'] ?? null,
                'version' => $validated['version'] ?? null,
                'is_active' => $request->boolean('is_active'),
            ];

            if ($request->hasFile('terminology_file')) {
                $file = $request->file('terminology_file');
                $filename = time() . '_' . str_replace(' ', '_', $file->getClientOriginalName());
                $path = $file->storeAs('uploads/terminologies', $filename, 'local');

                $payload['source_file'] = $path;
                $payload['file_type'] = $file->getClientOriginalExtension();
                $payload['uploaded_by'] = auth()->id();
                $payload['uploaded_at'] = now();
            }

            $terminology->update($payload);

            AuditLog::log(
                'updated',
                'terminology_standards',
                "Updated terminology standard: {$terminology->standard_name}",
                TerminologyStandard::class,
                $terminology->id,
                $before,
                $terminology->toArray()
            );

            DB::commit();

            return redirect()
                ->route('admin.terminology.index')
                ->with('success', 'Terminology standard updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()
                ->withInput()
                ->with('error', 'Failed to update terminology standard: ' . $e->getMessage());
        }
    }

    public function previewDiff(Request $request, TerminologyStandard $terminology)
    {
        $request->validate([
            'terminology_file' => 'required|file|mimetypes:text/plain,text/csv,application/csv,application/vnd.ms-excel|max:20480',
        ]);

        if (!$terminology->source_file || !Storage::exists($terminology->source_file)) {
            return back()->with('error', 'No existing source file found for comparison.');
        }

        $existingPath = Storage::path($terminology->source_file);
        $temporaryPath = $request->file('terminology_file')->getRealPath();

        $oldEntries = $this->parseTerminologyCsv($existingPath);
        $newEntries = $this->parseTerminologyCsv($temporaryPath);

        $addedEntries = [];
        foreach (array_diff_key($newEntries, $oldEntries) as $code => $entry) {
            $addedEntries[] = array_merge(['code' => $code], $entry);
        }

        $removedEntries = [];
        foreach (array_diff_key($oldEntries, $newEntries) as $code => $entry) {
            $removedEntries[] = array_merge(['code' => $code], $entry);
        }

        $changedEntries = [];
        $fieldsToCompare = ['name', 'brand_name', 'dosage_form', 'strength', 'route', 'classification', 'manufacturer'];

        foreach ($newEntries as $code => $newEntry) {
            if (!isset($oldEntries[$code])) {
                continue;
            }

            $differences = [];
            foreach ($fieldsToCompare as $field) {
                $oldValue = $oldEntries[$code][$field] ?? null;
                $newValue = $newEntry[$field] ?? null;

                if (($oldValue ?? '') !== ($newValue ?? '')) {
                    $differences[$field] = [
                        'old' => $oldValue,
                        'new' => $newValue,
                    ];
                }
            }

            if (!empty($differences)) {
                $changedEntries[] = [
                    'code' => $code,
                    'differences' => $differences,
                    'old' => $oldEntries[$code],
                    'new' => $newEntry,
                ];
            }
        }

        $summary = [
            'added' => count($addedEntries),
            'removed' => count($removedEntries),
            'changed' => count($changedEntries),
            'unchanged' => max(0, count($newEntries) - count($addedEntries) - count($changedEntries)),
        ];

        return view('admin.terminology.diff-preview', [
            'terminology' => $terminology,
            'summary' => $summary,
            'addedEntries' => $addedEntries,
            'removedEntries' => $removedEntries,
            'changedEntries' => $changedEntries,
            'fields' => $fieldsToCompare,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'standard_name' => 'required|string|max:255',
            'standard_code' => 'required|string|max:50|unique:terminology_standards',
            'description' => 'nullable|string',
            'version' => 'nullable|string|max:50',
            'terminology_file' => 'required|file|mimes:csv,xlsx,xls|max:20480',
        ]);

        try {
            DB::beginTransaction();

            $file = $request->file('terminology_file');
            $filename = time() . '_' . str_replace(' ', '_', $file->getClientOriginalName());
            $path = $file->storeAs('uploads/terminologies', $filename, 'local');

            $standard = TerminologyStandard::create([
                'standard_name' => $validated['standard_name'],
                'standard_code' => $validated['standard_code'],
                'description' => $validated['description'],
                'version' => $validated['version'],
                'source_file' => $path,
                'file_type' => $file->getClientOriginalExtension(),
                'uploaded_by' => auth()->id(),
                'uploaded_at' => now(),
                'is_active' => true,
                'total_records' => 0,
            ]);

            AuditLog::log(
                'created',
                'terminology_standards',
                "Created terminology standard: {$standard->standard_name}",
                TerminologyStandard::class,
                $standard->id,
                null,
                $standard->toArray()
            );

            DB::commit();

            return redirect()
                ->route('admin.terminology.show', $standard)
                ->with('success', 'Terminology standard created. Please import entries from the uploaded file.');
        } catch (\Exception $e) {
            DB::rollBack();
            
            return back()
                ->withInput()
                ->with('error', 'Failed to create terminology standard: ' . $e->getMessage());
        }
    }

    public function show(TerminologyStandard $terminology)
    {
        $entries = $terminology->entries()
            ->paginate(50);

        $mappingStats = [
            'total' => TerminologyMapping::where('source_standard_id', $terminology->id)
                ->orWhere('target_standard_id', $terminology->id)
                ->count(),
            'active' => TerminologyMapping::where('mapping_status', 'active')
                ->where(function ($q) use ($terminology) {
                    $q->where('source_standard_id', $terminology->id)
                      ->orWhere('target_standard_id', $terminology->id);
                })
                ->count(),
            'pending' => TerminologyMapping::where('mapping_status', 'pending_review')
                ->where(function ($q) use ($terminology) {
                    $q->where('source_standard_id', $terminology->id)
                      ->orWhere('target_standard_id', $terminology->id);
                })
                ->count(),
        ];

        return view('admin.terminology.show', compact('terminology', 'entries', 'mappingStats'));
    }

    public function importEntries(Request $request, TerminologyStandard $terminology)
    {
        if (!Storage::exists($terminology->source_file)) {
            return back()->with('error', 'Source file not found.');
        }

        $fullPath = Storage::path($terminology->source_file);
        $imported = 0;
        $skipped = 0;

        try {
            DB::beginTransaction();

            if (($handle = fopen($fullPath, 'r')) !== false) {
                $headers = fgetcsv($handle, 0, ',');

                $headerMap = $this->mapHeaders($headers);

                while (($row = fgetcsv($handle, 0, ',')) !== false) {
                    if (count($row) < 2) {
                        $skipped++;
                        continue;
                    }

                    $entryData = $this->extractEntryData($row, $headerMap);

                    if (empty($entryData['code']) || empty($entryData['name'])) {
                        $skipped++;
                        continue;
                    }

                    TerminologyEntry::updateOrCreate(
                        [
                            'standard_id' => $terminology->id,
                            'code' => $entryData['code'],
                        ],
                        $entryData
                    );

                    $imported++;
                }

                fclose($handle);
            }

            $terminology->update(['total_records' => $imported]);

            AuditLog::log(
                'imported',
                'terminology_entries',
                "Imported {$imported} entries into {$terminology->standard_name}",
                TerminologyStandard::class,
                $terminology->id
            );

            DB::commit();

            return back()->with('success', "Imported {$imported} entries successfully. Skipped: {$skipped}");
        } catch (\Exception $e) {
            DB::rollBack();
            
            return back()->with('error', 'Import failed: ' . $e->getMessage());
        }
    }

    public function mappings(Request $request)
    {
        $query = TerminologyMapping::with(['sourceStandard', 'targetStandard', 'mappedBy', 'systemItem']);

        if ($request->filled('source_standard')) {
            $query->where('source_standard_id', $request->source_standard);
        }

        if ($request->filled('target_standard')) {
            $query->where('target_standard_id', $request->target_standard);
        }

        if ($request->filled('status')) {
            $query->where('mapping_status', $request->status);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('source_name', 'like', "%{$search}%")
                  ->orWhere('target_name', 'like', "%{$search}%")
                  ->orWhere('source_code', 'like', "%{$search}%")
                  ->orWhere('target_code', 'like', "%{$search}%");
            });
        }

        $mappings = $query->latest()->paginate(50)->appends($request->except('page'));
        $standards = TerminologyStandard::where('is_active', true)->get();

        return view('admin.terminology.mappings', compact('mappings', 'standards'));
    }

    public function createMapping()
    {
        $standards = TerminologyStandard::where('is_active', true)->get();
        $items = Item::orderBy('name')->get();
        
        return view('admin.terminology.create-mapping', compact('standards', 'items'));
    }

    public function storeMapping(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'source_standard_id' => 'required|exists:terminology_standards,id',
            'source_code' => 'required|string',
            'source_name' => 'required|string',
            'target_standard_id' => 'required|exists:terminology_standards,id',
            'target_code' => 'required|string',
            'target_name' => 'required|string',
            'mapping_type' => 'required|in:exact,partial,related,custom',
            'confidence_level' => 'required|in:high,medium,low',
            'system_atc_code' => 'nullable|exists:items,atc_code',
            'notes' => 'nullable|string',
            'source_entry_id' => 'nullable|exists:terminology_entries,id',
            'target_entry_id' => 'nullable|exists:terminology_entries,id',
        ]);

        $validator->after(function ($validator) use ($request) {
            if ($request->filled('source_entry_id')) {
                $entry = TerminologyEntry::find($request->input('source_entry_id'));
                if (!$entry || (int) $entry->standard_id !== (int) $request->input('source_standard_id')) {
                    $validator->errors()->add('source_entry_id', 'Selected source entry does not belong to the chosen source standard.');
                }
            }

            if ($request->filled('target_entry_id')) {
                $entry = TerminologyEntry::find($request->input('target_entry_id'));
                if (!$entry || (int) $entry->standard_id !== (int) $request->input('target_standard_id')) {
                    $validator->errors()->add('target_entry_id', 'Selected target entry does not belong to the chosen target standard.');
                }
            }
        });

        $validated = $validator->validate();

        try {
            $mapping = TerminologyMapping::create([
                ...$validated,
                'mapping_status' => 'active',
                'mapped_by' => auth()->id(),
                'mapped_at' => now(),
            ]);

            AuditLog::log(
                'created',
                'terminology_mappings',
                "Created mapping: {$mapping->source_name} → {$mapping->target_name}",
                TerminologyMapping::class,
                $mapping->id,
                null,
                $mapping->toArray()
            );

            return redirect()
                ->route('admin.terminology.mappings')
                ->with('success', 'Terminology mapping created successfully.');
        } catch (\Exception $e) {
            return back()
                ->withInput()
                ->with('error', 'Failed to create mapping: ' . $e->getMessage());
        }
    }

    public function editMapping(TerminologyMapping $mapping)
    {
        $mapping->load(['sourceEntry', 'targetEntry']);

        $standards = TerminologyStandard::where(function ($query) use ($mapping) {
            $query->where('is_active', true)
                ->orWhere('id', $mapping->source_standard_id)
                ->orWhere('id', $mapping->target_standard_id);
        })->get();

        $items = Item::orderBy('name')->get();

        return view('admin.terminology.edit-mapping', compact('mapping', 'standards', 'items'));
    }

    public function mappingWorkspace(Request $request)
    {
        $selectedStandardIds = collect([
            $request->input('source_standard_id'),
            $request->input('target_standard_id'),
        ])->filter()->unique();

        $standards = TerminologyStandard::where(function ($query) use ($selectedStandardIds) {
                $query->where('is_active', true);

                if ($selectedStandardIds->isNotEmpty()) {
                    $query->orWhereIn('id', $selectedStandardIds);
                }
            })
            ->orderBy('standard_name')
            ->get(['id', 'standard_name', 'standard_code', 'description']);

        $items = Item::orderBy('name')->get(['atc_code', 'name']);

        $existingMappingsQuery = TerminologyMapping::with('targetEntry')
            ->whereNotNull('source_entry_id')
            ->whereNotNull('target_entry_id');

        if ($request->filled('mapping_batch_id')) {
            $existingMappingsQuery->where('mapping_batch_id', $request->input('mapping_batch_id'));
        }

        $existingMappings = $existingMappingsQuery
            ->get()
            ->groupBy('source_entry_id')
            ->map(function ($mappings) {
                return $mappings->map(function (TerminologyMapping $mapping) {
                    return [
                        'target_entry_id' => $mapping->target_entry_id,
                        'target_standard_id' => $mapping->target_standard_id,
                        'mapping_type' => $mapping->mapping_type,
                        'confidence_level' => $mapping->confidence_level,
                        'mapping_status' => $mapping->mapping_status,
                        'system_atc_code' => $mapping->system_atc_code,
                        'notes' => $mapping->notes,
                        'mapping_batch_id' => $mapping->mapping_batch_id,
                    ];
                })->values();
            })
            ->toArray();

        $initialState = [
            'source_standard_id' => $request->input('source_standard_id'),
            'target_standard_id' => $request->input('target_standard_id'),
            'source_entry_id' => $request->input('source_entry_id'),
            'mapping_batch_id' => $request->input('mapping_batch_id'),
        ];

        return view('admin.terminology.mapping-workspace', compact('standards', 'items', 'existingMappings', 'initialState'));
    }

    public function bulkStoreMappings(BulkTerminologyMappingRequest $request)
    {
        $validated = $request->validated();

        $sourceStandard = TerminologyStandard::find($validated['source_standard_id']);
        $targetStandard = TerminologyStandard::find($validated['target_standard_id']);

        $batchId = $validated['mapping_batch_id'] ?? (string) Str::uuid();

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $results = [];

        foreach ($validated['mappings'] as $mappingData) {
            $sourceEntry = TerminologyEntry::find($mappingData['source_entry_id'] ?? null);
            $targetEntry = TerminologyEntry::find($mappingData['target_entry_id'] ?? null);

            if (!$sourceEntry || !$targetEntry) {
                $skipped++;
                continue;
            }

            $payload = [
                'source_standard_id' => $sourceStandard->id,
                'target_standard_id' => $targetStandard->id,
                'source_entry_id' => $sourceEntry->id,
                'target_entry_id' => $targetEntry->id,
                'source_code' => $sourceEntry->code,
                'source_name' => $sourceEntry->name,
                'target_code' => $targetEntry->code,
                'target_name' => $targetEntry->name,
                'mapping_type' => $mappingData['mapping_type'],
                'confidence_level' => $mappingData['confidence_level'],
                'mapping_status' => $mappingData['mapping_status'] ?? 'pending_review',
                'system_atc_code' => $mappingData['system_atc_code'] ?? null,
                'notes' => $mappingData['notes'] ?? null,
                'mapping_batch_id' => $batchId,
            ];

            $existing = TerminologyMapping::where('source_entry_id', $sourceEntry->id)
                ->where('target_entry_id', $targetEntry->id)
                ->first();

            if ($existing) {
                $before = $existing->getOriginal();
                $existing->fill($payload);
                if ($payload['mapping_status'] === 'active') {
                    $existing->reviewed_by = auth()->id();
                    $existing->reviewed_at = now();
                }
                $existing->save();

                AuditLog::log(
                    'updated',
                    'terminology_mappings',
                    "Updated mapping via bulk workspace: {$existing->source_name} → {$existing->target_name}",
                    TerminologyMapping::class,
                    $existing->id,
                    $before,
                    $existing->toArray()
                );

                $updated++;
                $results[] = $existing->fresh();
                continue;
            }

            $mapping = TerminologyMapping::create([
                ...$payload,
                'mapping_status' => $payload['mapping_status'] ?? 'pending_review',
                'mapped_by' => auth()->id(),
                'mapped_at' => now(),
            ]);

            if ($mapping->mapping_status === 'active') {
                $mapping->reviewed_by = auth()->id();
                $mapping->reviewed_at = now();
                $mapping->save();
            }

            AuditLog::log(
                'created',
                'terminology_mappings',
                "Created mapping via bulk workspace: {$mapping->source_name} → {$mapping->target_name}",
                TerminologyMapping::class,
                $mapping->id,
                null,
                $mapping->toArray()
            );

            $created++;
            $results[] = $mapping;
        }

        return response()->json([
            'message' => 'Mappings processed successfully.',
            'mapping_batch_id' => $batchId,
            'created' => $created,
            'updated' => $updated,
            'skipped' => $skipped,
            'total' => $created + $updated,
            'mappings' => collect($results)->map(function (TerminologyMapping $mapping) {
                return [
                    'id' => $mapping->id,
                    'source' => [
                        'code' => $mapping->source_code,
                        'name' => $mapping->source_name,
                    ],
                    'target' => [
                        'code' => $mapping->target_code,
                        'name' => $mapping->target_name,
                    ],
                    'mapping_type' => $mapping->mapping_type,
                    'confidence_level' => $mapping->confidence_level,
                    'status' => $mapping->mapping_status,
                    'mapping_batch_id' => $mapping->mapping_batch_id,
                ];
            })->all(),
        ]);
    }

    public function updateMapping(Request $request, TerminologyMapping $mapping)
    {
        $validator = Validator::make($request->all(), [
            'source_standard_id' => 'required|exists:terminology_standards,id',
            'source_code' => 'required|string',
            'source_name' => 'required|string',
            'target_standard_id' => 'required|exists:terminology_standards,id',
            'target_code' => 'required|string',
            'target_name' => 'required|string',
            'mapping_type' => 'required|in:exact,partial,related,custom',
            'confidence_level' => 'required|in:high,medium,low',
            'mapping_status' => 'required|in:active,pending_review,deprecated',
            'system_atc_code' => 'nullable|exists:items,atc_code',
            'notes' => 'nullable|string',
            'source_entry_id' => 'nullable|exists:terminology_entries,id',
            'target_entry_id' => 'nullable|exists:terminology_entries,id',
        ]);

        $validator->after(function ($validator) use ($request) {
            if ($request->filled('source_entry_id')) {
                $entry = TerminologyEntry::find($request->input('source_entry_id'));
                if (!$entry || (int) $entry->standard_id !== (int) $request->input('source_standard_id')) {
                    $validator->errors()->add('source_entry_id', 'Selected source entry does not belong to the chosen source standard.');
                }
            }

            if ($request->filled('target_entry_id')) {
                $entry = TerminologyEntry::find($request->input('target_entry_id'));
                if (!$entry || (int) $entry->standard_id !== (int) $request->input('target_standard_id')) {
                    $validator->errors()->add('target_entry_id', 'Selected target entry does not belong to the chosen target standard.');
                }
            }
        });

        $validated = $validator->validate();

        try {
            $original = $mapping->getOriginal();

            $mapping->fill([
                'source_standard_id' => $validated['source_standard_id'],
                'source_code' => $validated['source_code'],
                'source_name' => $validated['source_name'],
                'source_entry_id' => $validated['source_entry_id'] ?? null,
                'target_standard_id' => $validated['target_standard_id'],
                'target_code' => $validated['target_code'],
                'target_name' => $validated['target_name'],
                'target_entry_id' => $validated['target_entry_id'] ?? null,
                'mapping_type' => $validated['mapping_type'],
                'confidence_level' => $validated['confidence_level'],
                'mapping_status' => $validated['mapping_status'],
                'system_atc_code' => $validated['system_atc_code'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]);

            if ($validated['mapping_status'] === 'active') {
                $mapping->reviewed_by = auth()->id();
                $mapping->reviewed_at = now();
            } elseif ($validated['mapping_status'] === 'pending_review') {
                $mapping->reviewed_by = null;
                $mapping->reviewed_at = null;
            }

            $mapping->save();

            AuditLog::log(
                'updated',
                'terminology_mappings',
                "Updated mapping: {$mapping->source_name} → {$mapping->target_name}",
                TerminologyMapping::class,
                $mapping->id,
                $original,
                $mapping->toArray()
            );

            return redirect()
                ->route('admin.terminology.mappings')
                ->with('success', 'Terminology mapping updated successfully.');
        } catch (\Exception $e) {
            return back()
                ->withInput()
                ->with('error', 'Failed to update mapping: ' . $e->getMessage());
        }
    }

    public function searchEntries(Request $request)
    {
        $standardId = $request->input('standard_id');
        $search = $request->input('search');
        $limit = $request->integer('limit', 100);
        $limit = max(1, min($limit, 2000));

        $entries = TerminologyEntry::where('standard_id', $standardId)
            ->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%")
                  ->orWhere('brand_name', 'like', "%{$search}%");
            })
            ->limit($limit)
            ->get();

        return response()->json($entries);
    }

    private function mapHeaders(array $headers): array
    {
        $headerMap = [];

        foreach ($headers as $index => $header) {
            $label = trim((string) $header);
            if ($label === '') {
                continue;
            }

            $normalized = $this->normalizeHeader($label);

            if ($normalized === '') {
                continue;
            }

            // Ensure we don't overwrite duplicate normalized headers
            $key = $normalized;
            $counter = 2;
            while (isset($headerMap[$key])) {
                $key = $normalized . '_' . $counter;
                $counter++;
            }

            $headerMap[$key] = [
                'index' => $index,
                'label' => $label,
                'normalized' => $normalized,
            ];
        }

        return $headerMap;
    }

    private function extractEntryData(array $row, array $headerMap): array
    {
        $normalizedValues = [];
        $additionalFields = [];

        foreach ($headerMap as $key => $meta) {
            $value = isset($row[$meta['index']]) ? trim((string) $row[$meta['index']]) : '';
            $normalizedValues[$meta['normalized']] = $value;
            $additionalFields[$meta['label']] = $value;
        }

        $entryData = [
            'code' => $this->getFirstNonEmptyValue($normalizedValues, ['code', 'atc_code', 'item_code', 'registration_number', 'product_code']),
            'name' => $this->getFirstNonEmptyValue($normalizedValues, ['name', 'generic_name', 'molecule', 'drug_name', 'product_name']),
            'brand_name' => $this->nullableValue($this->getFirstNonEmptyValue($normalizedValues, ['brand_name', 'brand', 'trade_name'])),
            'dosage_form' => $this->nullableValue($this->getFirstNonEmptyValue($normalizedValues, ['dosage_form', 'form', 'formulation'])),
            'strength' => $this->nullableValue($this->getFirstNonEmptyValue($normalizedValues, ['strength', 'dose', 'concentration'])),
            'route' => $this->nullableValue($this->getFirstNonEmptyValue($normalizedValues, ['route', 'route_of_administration'])),
            'description' => $this->nullableValue($this->getFirstNonEmptyValue($normalizedValues, ['description', 'technical_specification'])),
            'classification' => $this->nullableValue($this->getFirstNonEmptyValue($normalizedValues, ['classification', 'category', 'therapeutic_class'])),
            'manufacturer' => $this->nullableValue($this->getFirstNonEmptyValue($normalizedValues, ['manufacturer', 'supplier', 'company'])),
            'registration_number' => $this->nullableValue($this->getFirstNonEmptyValue($normalizedValues, ['registration_number', 'fda_cpr'])),
            'registration_date' => $this->normalizeDate($this->getFirstNonEmptyValue($normalizedValues, ['registration_date'])),
            'expiry_date' => $this->normalizeDate($this->getFirstNonEmptyValue($normalizedValues, ['expiry_date', 'expiration_date'])),
            'is_active' => true,
        ];

        if (!empty($additionalFields)) {
            $entryData['additional_fields'] = $additionalFields;
        }

        // Ensure code/name are strings even if null (so caller can validate)
        $entryData['code'] = $entryData['code'] ?? '';
        $entryData['name'] = $entryData['name'] ?? '';

        return $entryData;
    }

    private function parseTerminologyCsv(string $path): array
    {
        if (!is_readable($path)) {
            return [];
        }

        if (($handle = fopen($path, 'r')) === false) {
            return [];
        }

        $headers = fgetcsv($handle, 0, ',');
        if (!$headers) {
            fclose($handle);
            return [];
        }

        $headerMap = $this->mapHeaders($headers);
        $entries = [];

        while (($row = fgetcsv($handle, 0, ',')) !== false) {
            if (!$row || count($row) === 0) {
                continue;
            }

            $entryData = $this->extractEntryData($row, $headerMap);
            $code = $entryData['code'] ?? null;

            if (!$code) {
                continue;
            }

            $entries[$code] = [
                'name' => $entryData['name'] ?? null,
                'brand_name' => $entryData['brand_name'] ?? null,
                'dosage_form' => $entryData['dosage_form'] ?? null,
                'strength' => $entryData['strength'] ?? null,
                'route' => $entryData['route'] ?? null,
                'classification' => $entryData['classification'] ?? null,
                'manufacturer' => $entryData['manufacturer'] ?? null,
            ];
        }

        fclose($handle);

        return $entries;
    }

    private function normalizeHeader(string $header): string
    {
        $normalized = Str::slug($header, '_');
        return trim($normalized, '_');
    }

    private function getFirstNonEmptyValue(array $values, array $preferredKeys): ?string
    {
        foreach ($preferredKeys as $key) {
            $normalizedKey = $this->normalizeHeader($key);
            if (array_key_exists($normalizedKey, $values)) {
                $value = trim((string) $values[$normalizedKey]);
                if ($value !== '') {
                    return $value;
                }
            }
        }

        return null;
    }

    private function nullableValue(?string $value): ?string
    {
        return ($value === null || $value === '') ? null : $value;
    }

    private function normalizeDate(?string $value): ?string
    {
        if (!$value) {
            return null;
        }

        $timestamp = strtotime($value);

        return $timestamp ? date('Y-m-d', $timestamp) : $value;
    }
}
