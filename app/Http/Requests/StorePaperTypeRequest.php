<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

class StorePaperTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->has('unit')) {
            $this->merge(['unit' => 'lembar']);
        }

        $name = $this->input('name');
        $course = $this->input('course');
        $specification = $this->input('specification');
        $description = $this->input('description');
        $unit = $this->input('unit');

        $this->merge([
            'name' => is_string($name) ? trim($name) : $name,
            'course' => is_string($course) ? trim($course) : $course,
            'specification' => is_string($specification) && trim($specification) === '' ? null : (is_string($specification) ? trim($specification) : $specification),
            'description' => is_string($description) && trim($description) === '' ? null : (is_string($description) ? trim($description) : $description),
            'unit' => is_string($unit) ? trim($unit) : $unit,
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'course' => ['required', 'string', 'max:255'],
            'specification' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'price' => ['required', 'numeric', 'min:0', 'max:99999999.99', 'decimal:0,2'],
            'unit' => ['required', 'string', 'max:20'],
            'image' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! $value instanceof UploadedFile || @getimagesize($value->getRealPath()) === false) {
                        $fail('Gambar produk tidak valid atau rusak.');
                    }
                },
            ],
        ];
    }
}
