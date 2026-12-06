<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // Checkout tidak punya pilihan tanggal; nilai dari halaman bisa basi jika form dibuka sebelum tengah malam.
        $this->merge(['pickup_date' => now('Asia/Jakarta')->toDateString()]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'student_id' => ['required', 'string', 'max:30'],
            'contact' => ['nullable', 'string', 'max:30'],
            'class_name' => ['nullable', 'string', 'max:50'],
            'pickup_date' => ['required', 'date', 'after_or_equal:today'],
            'pickup_session_id' => [
                'required', 'integer',
                Rule::exists('pickup_sessions', 'id')->where('is_active', true),
            ],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'idempotency_key' => ['nullable', 'uuid', 'max:64'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.paper_type_id' => [
                'required', 'integer', 'distinct',
                Rule::exists('paper_types', 'id')->where('is_active', true),
            ],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:50'],
        ];
    }
}
