<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SparePartRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // dijaga middleware role:admin
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['sku' => strtoupper(trim((string) $this->input('sku')))]);
    }

    public function rules(): array
    {
        $part = $this->route('part'); // null saat tambah

        $rules = [
            'sku' => ['required', 'string', 'max:40', 'alpha_dash:ascii', Rule::unique('spare_parts', 'sku')->ignore($part?->id)],
            'name' => ['required', 'string', 'max:150'],
            'vehicle_type' => ['required', 'in:motor,mobil,semua'],
            'price' => ['required', 'numeric', 'between:0,99999999'],
            'min_stock' => ['required', 'integer', 'between:0,100000'],
            'is_active' => ['nullable', 'boolean'],
        ];

        // Stok awal hanya saat tambah. Perubahan stok selalu lewat mutasi agar tercatat.
        if ($this->isMethod('POST')) {
            $rules['stock'] = ['required', 'integer', 'between:0,1000000'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'max' => ':attribute maksimal :max karakter.',
            'unique' => ':attribute sudah digunakan.',
            'alpha_dash' => 'SKU hanya boleh berisi huruf, angka, strip, dan garis bawah.',
            'in' => ':attribute tidak valid.',
            'numeric' => ':attribute harus berupa angka.',
            'integer' => ':attribute harus berupa bilangan bulat.',
            'between' => ':attribute harus antara :min sampai :max.',
        ];
    }

    public function attributes(): array
    {
        return [
            'sku' => 'SKU',
            'name' => 'Nama suku cadang',
            'vehicle_type' => 'Jenis kendaraan',
            'price' => 'Harga',
            'min_stock' => 'Batas stok minimum',
            'stock' => 'Stok awal',
        ];
    }
}