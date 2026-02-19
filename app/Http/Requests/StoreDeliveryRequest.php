<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreDeliveryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'atc_code' => ['required', 'string', 'exists:items,atc_code'],
            'delivery_date' => ['required', 'date'],
            'quantity_received' => ['required', 'integer', 'min:1'],
            'delivery_reference_no' => ['nullable', 'string', 'max:100'],
            'source_type' => ['required', 'in:procurement,petty_cash,donation,replacement'],
            'delivery_source' => ['nullable', 'string', 'max:150'],
            'procurement_batch_id' => ['nullable', 'integer', 'exists:procurement_batches,id'],
            'procurement_line_id' => ['nullable', 'integer', 'exists:procurement_lines,id'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ];
    }
}
