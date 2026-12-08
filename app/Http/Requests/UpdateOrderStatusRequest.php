<?php

namespace App\Http\Requests;

use App\Enums\OrderStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateOrderStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canAccessAdmin() ?? false;
    }
public function rules(): array
    {
        $cancelling = $this->input('status') === \App\Enums\OrderStatus::Cancelled->value;

        return [
            'status' => ['required', Rule::enum(OrderStatus::class)],
            'cancelled_reason' => [
                'nullable',
                'string',
                'max:1000',
                // wajib hanya saat membatalkan; string kosong sudah jadi null
                // oleh middleware ConvertEmptyStringsToNull
                Rule::requiredIf($cancelling),
                'min:3',
            ],
        ];  
    }
}
