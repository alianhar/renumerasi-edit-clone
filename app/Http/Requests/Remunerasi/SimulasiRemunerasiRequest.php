<?php

namespace App\Http\Requests\Remunerasi;

use App\Enums\AktorIki;
use App\Enums\StatusBkd;
use App\Models\RubrikRemunerasi;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class SimulasiRemunerasiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('simulate', RubrikRemunerasi::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'aktor' => ['required', Rule::enum(AktorIki::class)],
            'tarif_id' => ['required', 'uuid'],
            'nama_skenario' => ['nullable', 'string', 'max:120'],
            'status_bkd' => ['required', Rule::enum(StatusBkd::class)],
            'syarat_200_terpenuhi' => ['nullable', 'boolean'],
            'klaster' => ['nullable', 'array', 'max:50'],
            'klaster.*' => ['nullable'],
            'sub' => ['nullable', 'array', 'max:100'],
            'sub.*' => ['nullable'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'aktor.required' => 'Pilih kategori pegawai terlebih dahulu.',
            'tarif_id.required' => 'Pilih jabatan atau grade untuk simulasi.',
            'status_bkd.required' => 'Pilih status BKD semester berjalan.',
        ];
    }
}
