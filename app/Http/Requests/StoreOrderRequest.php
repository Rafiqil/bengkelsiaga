<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'phone' => preg_replace('/[\s\-\.\(\)]/', '', (string) $this->input('phone')),
            'plate_number' => strtoupper(preg_replace('/\s+/', ' ', trim((string) $this->input('plate_number')))),
        ]);
    }

    public function rules(): array
    {
        return [
            'customer_name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'regex:/^(\+62|62|0)8\d{7,12}$/'],
            'email' => ['nullable', 'email:rfc', 'max:150'],
            'vehicle_type' => ['required', 'in:motor,mobil'],
            'vehicle_brand' => ['required', 'string', 'max:60'],
            'vehicle_model' => ['required', 'string', 'max:60'],
            'plate_number' => ['required', 'regex:/^[A-Z]{1,2} ?\d{1,4} ?[A-Z]{0,3}$/'],
            'service_category_id' => ['required', 'integer', 'exists:service_categories,id'],
            'problem_description' => ['required', 'string', 'min:10', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:500'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'address' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'max' => ':attribute maksimal :max karakter.',
            'min' => ':attribute minimal :min karakter.',
            'email' => 'Format email tidak valid.',
            'in' => ':attribute tidak valid.',
            'exists' => ':attribute tidak valid.',
            'phone.regex' => 'Nomor WhatsApp tidak valid. Contoh: 081234567890.',
            'plate_number.regex' => 'Format nomor polisi tidak valid. Contoh: BL 1234 AB.',
            'latitude.required' => 'Pilih lokasi Anda di peta atau tekan tombol "Lokasi Saya".',
            'longitude.required' => 'Pilih lokasi Anda di peta atau tekan tombol "Lokasi Saya".',
            'latitude.between' => 'Koordinat lokasi tidak valid.',
            'longitude.between' => 'Koordinat lokasi tidak valid.',
            'numeric' => 'Koordinat lokasi tidak valid.',
        ];
    }

    public function attributes(): array
    {
        return [
            'customer_name' => 'Nama pelanggan',
            'phone' => 'Nomor WhatsApp',
            'email' => 'Email',
            'vehicle_type' => 'Jenis kendaraan',
            'vehicle_brand' => 'Merek kendaraan',
            'vehicle_model' => 'Model kendaraan',
            'plate_number' => 'Nomor polisi',
            'service_category_id' => 'Kategori kerusakan',
            'problem_description' => 'Deskripsi kerusakan',
            'notes' => 'Catatan tambahan',
            'address' => 'Alamat',
        ];
    }
}