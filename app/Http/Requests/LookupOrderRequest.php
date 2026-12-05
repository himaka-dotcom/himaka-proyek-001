<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LookupOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // halaman publik
    }

    public function rules(): array
    {
        return [
            'code' => ['nullable', 'string', 'max:32'],
            'student_id' => ['nullable', 'string', 'max:30'],
        ];
    }
}
