<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

class UpdatePaperTypesBatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $rows = $this->input('rows');

        if (! is_array($rows)) {
            return;
        }

        foreach ($rows as $index => $row) {
            if (! is_array($row)) {
                continue;
            }

            foreach (['name', 'course', 'unit'] as $field) {
                if (isset($row[$field]) && is_string($row[$field])) {
                    $rows[$index][$field] = trim($row[$field]);
                }
            }

            foreach (['specification', 'description'] as $field) {
                if (! array_key_exists($field, $row)) {
                    continue;
                }

                $value = $row[$field];
                $rows[$index][$field] = is_string($value) && trim($value) === ''
                    ? null
                    : (is_string($value) ? trim($value) : $value);
            }
        }

        $this->merge(['rows' => $rows]);
    }

    public function rules(): array
    {
        return [
            'rows' => ['required', 'array', 'min:1'],
            'rows.*.id' => ['required', 'integer', 'distinct', 'exists:paper_types,id'],
            'rows.*.name' => ['required', 'string', 'max:255'],
            'rows.*.course' => ['required', 'string', 'max:255'],
            'rows.*.specification' => ['nullable', 'string', 'max:255'],
            'rows.*.description' => ['nullable', 'string', 'max:2000'],
            'rows.*.price' => ['required', 'numeric', 'min:0', 'max:99999999.99', 'decimal:0,2'],
            'rows.*.unit' => ['required', 'string', 'max:20'],
            'rows.*.stock' => ['required', 'integer', 'min:0', 'max:4294967295'],
            'rows.*.stock_before' => ['required', 'integer', 'min:0', 'max:4294967295'],
            'rows.*.is_active' => ['required', 'boolean'],
            'rows.*.image' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if ($value === null) {
                        return;
                    }

                    if (! $value instanceof UploadedFile || @getimagesize($value->getRealPath()) === false) {
                        $fail('Gambar produk tidak valid atau rusak.');
                    }
                },
            ],
            'stock_note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return [
            'rows.*.id' => 'produk',
            'rows.*.name' => 'nama produk',
            'rows.*.course' => 'jenis praktikum',
            'rows.*.specification' => 'spesifikasi',
            'rows.*.description' => 'deskripsi',
            'rows.*.price' => 'harga',
            'rows.*.unit' => 'satuan',
            'rows.*.stock' => 'stok',
            'rows.*.stock_before' => 'stok awal',
            'rows.*.is_active' => 'status aktif',
            'rows.*.image' => 'gambar produk',
            'stock_note' => 'catatan stok',
        ];
    }
}
