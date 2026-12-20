<?php

namespace App\Http\Requests\Remunerasi;

use App\Models\AppSetting;
use Illuminate\Foundation\Http\FormRequest;

class SimpanAppSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        $setting = $this->route('appSetting');

        return $setting instanceof AppSetting && $this->user()->can('update', $setting);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'pir' => ['required', 'numeric', 'gt:0', 'max:100000'],
            'p2_plafon_persen' => ['required', 'numeric', 'gt:0', 'max:200'],
            'bkd_min_total_sks' => ['required', 'numeric', 'min:0', 'lt:bkd_max_total_sks'],
            'bkd_max_total_sks' => ['required', 'numeric', 'gt:bkd_min_total_sks', 'max:30'],
            'bkd_min_pendidikan_sks' => ['required', 'numeric', 'min:0', 'max:30'],
            'bkd_min_penelitian_sks' => ['required', 'numeric', 'min:0', 'max:30'],
            'bkd_min_pkm_sks' => ['required', 'numeric', 'min:0', 'max:30'],
            'bkd_min_penunjang_sks' => ['required', 'numeric', 'min:0', 'max:30'],
            'bkd_dm_min_dik_lit_sks' => ['required', 'numeric', 'min:0', 'max:30'],
            'updated_at' => ['required', 'date'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'pir.required' => 'PIR wajib diisi.',
            'pir.numeric' => 'PIR harus berupa angka.',
            'pir.gt' => 'PIR harus lebih besar dari 0.',
            'pir.max' => 'PIR maksimal 100.000.',
            'p2_plafon_persen.required' => 'Plafon P2 wajib diisi.',
            'p2_plafon_persen.max' => 'Plafon P2 tidak boleh lebih dari 200%.',
            'bkd_min_total_sks.lt' => 'Batas minimum total SKS harus lebih kecil daripada batas maksimum.',
            'bkd_max_total_sks.gt' => 'Batas maksimum total SKS harus lebih besar daripada batas minimum.',
            'updated_at.required' => 'Data pengaturan perlu dimuat ulang sebelum disimpan.',
        ];
    }

    protected function prepareForValidation(): void
    {
        foreach ([
            'pir',
            'p2_plafon_persen',
            'bkd_min_total_sks',
            'bkd_max_total_sks',
            'bkd_min_pendidikan_sks',
            'bkd_min_penelitian_sks',
            'bkd_min_pkm_sks',
            'bkd_min_penunjang_sks',
            'bkd_dm_min_dik_lit_sks',
        ] as $field) {
            if (is_string($this->input($field))) {
                $this->merge([$field => trim($this->input($field))]);
            }
        }
    }
}
