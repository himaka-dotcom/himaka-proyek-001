<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreManualOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canAccessAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'student_id' => ['required', 'string', 'max:30'],
            'contact' => ['nullable', 'string', 'max:30'],
            'pickup_date' => ['required', 'date', 'after_or_equal:today'],
            'pickup_session_id' => [
                'required',
                'integer',
                Rule::exists('pickup_sessions', 'id')->where('is_active', true),
            ],
            'quantity' => ['required', 'integer', 'min:1', 'max:50'],
            'idempotency_key' => ['nullable', 'uuid', 'max:64'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
