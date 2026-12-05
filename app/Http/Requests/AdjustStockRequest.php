<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdjustStockRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'paper_type_id' => ['required', 'integer', 'exists:paper_types,id'],
            'type' => ['required', Rule::in(['restock', 'opname'])],
            'amount' => ['required', 'integer', 'min:'.($this->input('type') === 'opname' ? 0 : 1)],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }
}
