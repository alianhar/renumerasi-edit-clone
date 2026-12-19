<?php

namespace App\Http\Requests\Iki;

use App\Enums\AktorIki;
use App\Models\Iki;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Validasi input Kalkulator Simulasi Skor IKI (tidak menyimpan ke database).
 */
class SimulasiIkiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('viewAny', Iki::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'aktor' => ['required', Rule::enum(AktorIki::class)],
            'klaster' => ['nullable', 'array'],
            'sub' => ['nullable', 'array'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'aktor.required' => 'Pilih kategori pegawai (Dosen atau Tendik) terlebih dahulu.',
        ];
    }
}
