<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class MechanicRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // dijaga middleware role:admin
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'username' => strtolower(trim((string) $this->input('username'))),
            'email' => strtolower(trim((string) $this->input('email'))),
            'phone' => preg_replace('/[\s\-\.\(\)]/', '', (string) $this->input('phone')),
        ]);
    }

    public function rules(): array
    {
        $mechanic = $this->route('mechanic'); // null saat tambah
        $userId = $mechanic?->user_id;

        return [
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'min:3', 'max:50', 'alpha_dash:ascii',
                Rule::unique('users', 'username')->ignore($userId)],
            'email' => ['required', 'email:rfc', 'max:150', Rule::unique('users', 'email')->ignore($userId)],
            'phone' => ['required', 'regex:/^(\+62|62|0)8\d{7,12}$/'],
            'address' => ['nullable', 'string', 'max:300'],
            'specialization' => ['nullable', 'string', 'max:100'],
            'commission_rate' => ['required', 'numeric', 'between:0,100'],
            'password' => [$mechanic ? 'nullable' : 'required', 'string', Password::min(8)->letters()->numbers()],
            'is_active' => ['nullable', 'boolean'],
            'is_available' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'max' => ':attribute maksimal :max karakter.',
            'min' => ':attribute minimal :min karakter.',
            'email' => 'Format email tidak valid.',
            'unique' => ':attribute sudah digunakan.',
            'alpha_dash' => 'Username hanya boleh berisi huruf, angka, strip, dan garis bawah.',
            'phone.regex' => 'Nomor telepon tidak valid. Contoh: 081234567890.',
            'numeric' => ':attribute harus berupa angka.',
            'between' => ':attribute harus antara :min sampai :max.',
            'password.min' => 'Kata sandi minimal :min karakter.',
            'password.letters' => 'Kata sandi harus mengandung huruf.',
            'password.numbers' => 'Kata sandi harus mengandung angka.',
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'Nama lengkap',
            'username' => 'Username',
            'email' => 'Email',
            'phone' => 'Nomor telepon',
            'address' => 'Alamat',
            'specialization' => 'Spesialisasi',
            'commission_rate' => 'Persentase komisi',
            'password' => 'Kata sandi',
        ];
    }
}