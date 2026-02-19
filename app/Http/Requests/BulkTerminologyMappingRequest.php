<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BulkTerminologyMappingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && $this->user()->hasRole('admin');
    }

    public function rules(): array
    {
        return [
            'mapping_batch_id' => 'nullable|uuid',
            'source_standard_id' => 'required|exists:terminology_standards,id',
            'target_standard_id' => 'required|exists:terminology_standards,id',
            'mappings' => 'required|array|min:1',
            'mappings.*.source_entry_id' => 'required|exists:terminology_entries,id',
            'mappings.*.target_entry_id' => 'required|exists:terminology_entries,id',
            'mappings.*.mapping_type' => 'required|in:exact,partial,related,custom',
            'mappings.*.confidence_level' => 'required|in:high,medium,low',
            'mappings.*.mapping_status' => 'nullable|in:active,pending_review,deprecated',
            'mappings.*.system_atc_code' => 'nullable|exists:items,atc_code',
            'mappings.*.notes' => 'nullable|string',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $sourceStandardId = (int) $this->input('source_standard_id');
            $targetStandardId = (int) $this->input('target_standard_id');

            foreach ($this->input('mappings', []) as $index => $mapping) {
                $row = $index + 1;
                if (!empty($mapping['source_entry_id'])) {
                    $entry = \App\Models\TerminologyEntry::find($mapping['source_entry_id']);
                    if (!$entry || (int) $entry->standard_id !== $sourceStandardId) {
                        $validator->errors()->add("mappings.{$index}.source_entry_id", "Row {$row}: Source entry does not belong to selected source standard.");
                    }
                }

                if (!empty($mapping['target_entry_id'])) {
                    $entry = \App\Models\TerminologyEntry::find($mapping['target_entry_id']);
                    if (!$entry || (int) $entry->standard_id !== $targetStandardId) {
                        $validator->errors()->add("mappings.{$index}.target_entry_id", "Row {$row}: Target entry does not belong to selected target standard.");
                    }
                }
            }
        });
    }
}
