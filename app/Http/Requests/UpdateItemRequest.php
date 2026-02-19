<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateItemRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() && $this->user()->hasAnyRole(['manager', 'admin']);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $atcCode = $this->route('item'); // This will be the ATC code now

        return [
            'atc_code' => [
                'required',
                'string',
                'max:20',
                Rule::unique('items', 'atc_code')->ignore($atcCode, 'atc_code'),
            ],
            'item_code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('items', 'item_code')->ignoreModel($this->route('item')),
            ],
            'molecule' => 'required|string|max:255',
            'route' => 'nullable|string|max:100',
            'technical_specification' => 'required|string|max:500',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'level_1' => 'nullable|string|max:200',
            'level_2' => 'nullable|string|max:200',
            'level_3' => 'nullable|string|max:200',
            'level_4' => 'nullable|string|max:200',
            'category' => 'nullable|string|max:100',
            'unit' => 'required|string|max:20',
            'reorder_level' => 'required|numeric|min:0',
            'critical_level' => 'required|numeric|min:0|lte:reorder_level',
            'is_active' => 'boolean',
            'clinical_criticality' => 'nullable|string|in:life_saving,essential,supportive,elective',
            'clinical_notes' => 'nullable|string|max:500',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'atc_code.required' => 'ATC Code is required.',
            'atc_code.unique' => 'This ATC Code already exists in the masterlist.',
            'item_code.unique' => 'This item code already exists.',
            'molecule.required' => 'Molecule (generic name) is required.',
            'technical_specification.required' => 'Technical specification is required.',
            'critical_level.lte' => 'Critical level must be less than or equal to reorder level.',
        ];
    }
}
