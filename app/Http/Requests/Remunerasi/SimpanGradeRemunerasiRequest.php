<?php

namespace App\Http\Requests\Remunerasi;

use App\Models\GradeRemunerasi;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SimpanGradeRemunerasiRequest extends FormRequest
{
    public function authorize(): bool
    {
        $grade = $this->route('gradeRemunerasi');

        return $grade instanceof GradeRemunerasi
            ? $this->user()->can('update', $grade)
            : $this->user()->can('create', GradeRemunerasi::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $grade = $this->route('gradeRemunerasi');

        return [
            'nama' => [
                'required', 'string', 'max:50',
                Rule::unique('grade_remunerasi', 'nama')->ignore($grade?->getKey()),
            ],
            'nilai_min' => ['required', 'integer', 'between:1,99'],
            'nilai_max' => ['required', 'integer', 'between:1,99', 'gte:nilai_min'],
            'updated_at' => $grade ? ['required', 'date'] : ['nullable', 'prohibited'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'nama.required' => 'Nama grade wajib diisi.',
            'nama.max' => 'Nama grade maksimal 50 karakter.',
            'nama.unique' => 'Nama grade ini sudah ada.',
            'nilai_min.required' => 'Nilai grade terendah wajib diisi.',
            'nilai_min.between' => 'Nilai grade terendah harus antara 1 dan 99.',
            'nilai_max.required' => 'Nilai grade tertinggi wajib diisi.',
            'nilai_max.between' => 'Nilai grade tertinggi harus antara 1 dan 99.',
            'nilai_max.gte' => 'Nilai grade tertinggi tidak boleh lebih kecil dari nilai terendah.',
            'updated_at.required' => 'Muat ulang data grade sebelum menyimpan perubahan.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'nama' => 'nama grade',
            'nilai_min' => 'nilai grade terendah',
            'nilai_max' => 'nilai grade tertinggi',
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('nama'))) {
            $this->merge(['nama' => trim($this->input('nama'))]);
        }
    }
}
