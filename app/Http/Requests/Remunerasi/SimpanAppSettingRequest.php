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
            'updated_at.required' => 'Data pengaturan perlu dimuat ulang sebelum disimpan.',
        ];
    }

    protected function prepareForValidation(): void
    {
        foreach (['pir', 'p2_plafon_persen'] as $field) {
            if (is_string($this->input($field))) {
                $this->merge([$field => trim($this->input($field))]);
            }
        }
    }
}
