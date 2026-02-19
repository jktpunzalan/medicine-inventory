<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreDailyInventoryRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() && $this->user()->hasAnyRole(['warehouse_staff', 'admin']);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'inventory_date' => 'required|date|before_or_equal:today',
            'items' => 'required|array|min:1',
            'items.*.atc_code' => 'required|exists:items,atc_code',
            'items.*.opening_stock' => 'required|numeric|min:0',
            'items.*.received_quantity' => 'nullable|numeric|min:0',
            'items.*.issued_quantity' => 'nullable|numeric|min:0',
            'items.*.physical_count' => 'nullable|numeric|min:0',
            'items.*.expired_quantity' => 'nullable|integer|min:0',
            'items.*.expired_remarks' => 'nullable|string|max:255',
            'items.*.for_replacement_quantity' => 'nullable|integer|min:0',
            'items.*.for_replacement_remarks' => 'nullable|string|max:255',
            'items.*.remarks' => 'nullable|string|max:500',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'inventory_date.before_or_equal' => 'Cannot submit inventory for future dates.',
            'items.required' => 'At least one item must be included in the inventory.',
            'items.*.atc_code.exists' => 'One or more items do not exist.',
            'items.*.opening_stock.required' => 'Opening stock is required for all items.',
            'items.*.opening_stock.min' => 'Opening stock cannot be negative.',
        ];
    }
}
