<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    /**
     * Pengguna tamu boleh mencoba masuk.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Aturan validasi kredensial masuk.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
            'remember' => ['nullable', 'boolean'],
        ];
    }

    /**
     * Pesan validasi berbahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'login.required' => 'Username atau email belum diisi.',
            'login.string' => 'Username atau email tidak valid.',
            'login.max' => 'Username atau email maksimal 255 karakter.',
            'password.required' => 'Kata sandi belum diisi.',
            'password.string' => 'Kata sandi tidak valid.',
            'remember.boolean' => 'Pilihan ingat saya tidak valid.',
        ];
    }
}
