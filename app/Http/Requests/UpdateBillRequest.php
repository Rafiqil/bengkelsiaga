<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateBillRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // kepemilikan order diperiksa di MechanicJobService
    }

    public function rules(): array
    {
        return [
            'services' => ['nullable', 'array'],
            'services.*' => ['nullable', 'integer', 'min:0', 'max:99'],
            'parts' => ['nullable', 'array'],
            'parts.*' => ['nullable', 'integer', 'min:0', 'max:99'],
            'labor_cost' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'additional_cost' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'additional_cost_note' => ['nullable', 'string', 'max:150'],
            'mechanic_notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'integer' => ':attribute harus berupa bilangan bulat.',
            'numeric' => ':attribute harus berupa angka.',
            'min' => ':attribute tidak boleh kurang dari :min.',
            'max' => ':attribute melebihi batas yang diizinkan.',
        ];
    }

    public function attributes(): array
    {
        return [
            'services.*' => 'Jumlah jasa',
            'parts.*' => 'Jumlah suku cadang',
            'labor_cost' => 'Ongkos kerja',
            'additional_cost' => 'Biaya tambahan',
            'additional_cost_note' => 'Keterangan biaya tambahan',
            'mechanic_notes' => 'Catatan mekanik',
        ];
    }
}