<?php

namespace App\Http\Requests\Master;

use App\Models\KelompokIndikator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Dipakai untuk tambah (POST) dan ubah (PUT {kelompokIndikator}).
 */
class SimpanKelompokIndikatorRequest extends FormRequest
{
    public function authorize(): bool
    {
        $item = $this->route('kelompokIndikator');

        return $item instanceof KelompokIndikator
            ? $this->user()->can('update', $item)
            : $this->user()->can('create', KelompokIndikator::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $item = $this->route('kelompokIndikator');

        return [
            'nama' => [
                'required', 'string', 'max:150',
                // Termasuk data yang sudah dihapus (soft delete), sesuai unique index di database.
                Rule::unique('kelompok_indikator', 'nama')->ignore($item?->getKey()),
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
            'nama.required' => 'Nama kelompok indikator wajib diisi.',
            'nama.max' => 'Nama kelompok indikator maksimal :max karakter.',
            'nama.unique' => 'Kelompok indikator ini sudah ada (mungkin pada data yang pernah dihapus).',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['nama' => 'kelompok indikator'];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('nama'))) {
            $this->merge(['nama' => trim($this->input('nama'))]);
        }
    }
}
