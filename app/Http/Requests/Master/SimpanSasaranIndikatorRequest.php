<?php

namespace App\Http\Requests\Master;

use App\Models\SasaranIndikator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Dipakai untuk tambah (POST) dan ubah (PUT {sasaranIndikator}).
 */
class SimpanSasaranIndikatorRequest extends FormRequest
{
    public function authorize(): bool
    {
        $item = $this->route('sasaranIndikator');

        return $item instanceof SasaranIndikator
            ? $this->user()->can('update', $item)
            : $this->user()->can('create', SasaranIndikator::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $item = $this->route('sasaranIndikator');

        return [
            'nama' => [
                'required', 'string', 'max:255',
                // Termasuk data yang sudah dihapus (soft delete), sesuai unique index di database.
                Rule::unique('sasaran_indikator', 'nama')->ignore($item?->getKey()),
            ],
            // Optimistic lock: nilai updated_at yang dilihat pengguna saat membuka form ubah.
            'updated_at' => $item ? ['required', 'date'] : ['nullable', 'prohibited'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama.required' => 'Sasaran / indikator induk KONKIN wajib diisi.',
            'nama.max' => 'Sasaran / indikator induk KONKIN maksimal :max karakter.',
            'nama.unique' => 'Sasaran indikator ini sudah ada (mungkin pada data yang pernah dihapus).',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['nama' => 'sasaran indikator'];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('nama'))) {
            $this->merge(['nama' => trim($this->input('nama'))]);
        }
    }
}
