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
            'updated_at.required' => 'Muat ulang data grade sebelum menyimpan perubahan.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'nama' => 'nama grade',
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('nama'))) {
            $this->merge(['nama' => trim($this->input('nama'))]);
        }
    }
}
