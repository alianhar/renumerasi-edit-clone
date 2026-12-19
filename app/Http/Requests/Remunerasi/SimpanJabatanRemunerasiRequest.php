<?php

namespace App\Http\Requests\Remunerasi;

use App\Enums\AktorIki;
use App\Models\JabatanRemunerasi;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SimpanJabatanRemunerasiRequest extends FormRequest
{
    public function authorize(): bool
    {
        $jabatan = $this->route('jabatanRemunerasi');

        return $jabatan instanceof JabatanRemunerasi
            ? $this->user()->can('update', $jabatan)
            : $this->user()->can('create', JabatanRemunerasi::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $jabatan = $this->route('jabatanRemunerasi');

        return [
            'aktor' => ['required', Rule::enum(AktorIki::class)],
            'nama_jabatan' => [
                'required', 'string', 'max:150',
                Rule::unique('jabatan_remunerasi', 'nama_jabatan')
                    ->where(fn ($query) => $query->where('aktor', $this->input('aktor')))
                    ->ignore($jabatan?->getKey()),
            ],
            'updated_at' => $jabatan ? ['required', 'date'] : ['nullable', 'prohibited'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'aktor.required' => 'Pilih kategori pegawai.',
            'aktor.enum' => 'Kategori pegawai yang dipilih tidak valid.',
            'nama_jabatan.required' => 'Nama jabatan wajib diisi.',
            'nama_jabatan.max' => 'Nama jabatan maksimal 150 karakter.',
            'nama_jabatan.unique' => 'Nama jabatan ini sudah ada pada kategori tersebut (termasuk data yang pernah dihapus).',
            'updated_at.required' => 'Muat ulang data jabatan sebelum menyimpan perubahan.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'aktor' => 'kategori pegawai',
            'nama_jabatan' => 'nama jabatan',
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('nama_jabatan'))) {
            $this->merge(['nama_jabatan' => trim($this->input('nama_jabatan'))]);
        }
    }
}
