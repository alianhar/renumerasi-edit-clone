<?php

namespace App\Http\Requests\Master;

use App\Models\GolonganPangkat;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SimpanGolonganPangkatRequest extends FormRequest
{
    public function authorize(): bool
    {
        $golongan = $this->route('golonganPangkat');

        return $golongan instanceof GolonganPangkat
            ? $this->user()->can('update', $golongan)
            : $this->user()->can('create', GolonganPangkat::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $golongan = $this->route('golonganPangkat');

        return [
            'kode_golongan' => [
                'required', 'string', 'max:30',
                Rule::unique('golongan_pangkat', 'kode_golongan')->ignore($golongan?->getKey()),
            ],
            'updated_at' => $golongan ? ['required', 'date'] : ['nullable', 'prohibited'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'kode_golongan.required' => 'Kode golongan wajib diisi.',
            'kode_golongan.max' => 'Kode golongan maksimal 30 karakter.',
            'kode_golongan.unique' => 'Kode golongan ini sudah ada, termasuk pada data yang pernah dihapus.',
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('kode_golongan'))) {
            $this->merge(['kode_golongan' => trim($this->input('kode_golongan'))]);
        }
    }
}
