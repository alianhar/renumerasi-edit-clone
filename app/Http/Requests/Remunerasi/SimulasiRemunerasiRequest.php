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
            'jabatan_id' => ['required', 'uuid', Rule::exists('jabatan', 'id')->whereNull('deleted_at')],
            'nama_skenario' => ['nullable', 'string', 'max:120'],
            'status_bkd' => ['required', Rule::enum(StatusBkd::class)],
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
            'jabatan_id.required' => 'Pilih jabatan untuk simulasi.',
            'jabatan_id.exists' => 'Jabatan yang dipilih tidak tersedia.',
            'status_bkd.required' => 'Pilih status BKD semester berjalan.',
        ];
    }
}
