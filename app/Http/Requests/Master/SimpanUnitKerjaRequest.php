<?php

namespace App\Http\Requests\Master;

use App\Models\UnitKerja;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Dipakai untuk tambah (POST) dan ubah (PUT {unitKerja}).
 */
class SimpanUnitKerjaRequest extends FormRequest
{
    public function authorize(): bool
    {
        $unit = $this->route('unitKerja');

        return $unit instanceof UnitKerja
            ? $this->user()->can('update', $unit)
            : $this->user()->can('create', UnitKerja::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $unit = $this->route('unitKerja');

        return [
            'kode_unit' => [
                'required', 'string', 'max:30',
                // Termasuk data yang sudah dihapus (soft delete), sesuai unique index di database.
                Rule::unique('unit_kerja', 'kode_unit')->ignore($unit?->getKey()),
            ],
            'nama_unit' => ['required', 'string', 'max:150'],
            // Optimistic lock: nilai updated_at yang dilihat pengguna saat membuka form ubah.
            'updated_at' => $unit ? ['required', 'date'] : ['nullable', 'prohibited'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kode_unit.required' => 'Kode unit wajib diisi.',
            'kode_unit.max' => 'Kode unit maksimal 30 karakter.',
            'kode_unit.unique' => 'Kode unit ini sudah ada (mungkin pada data yang pernah dihapus).',
            'nama_unit.required' => 'Nama unit wajib diisi.',
            'nama_unit.max' => 'Nama unit maksimal 150 karakter.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['kode_unit' => 'kode unit', 'nama_unit' => 'nama unit'];
    }

    protected function prepareForValidation(): void
    {
        foreach (['kode_unit', 'nama_unit'] as $kolom) {
            if (is_string($this->input($kolom))) {
                $this->merge([$kolom => trim($this->input($kolom))]);
            }
        }
    }
}
