<?php

namespace App\Http\Requests\Master;

use App\Models\UnitKerja;
use Illuminate\Foundation\Http\FormRequest;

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
            'sub_komponen' => ['nullable', 'string', 'max:4'],
            'nama_unit' => ['required', 'string', 'max:100'],
            'nip' => ['nullable', 'string', 'max:50'],
            'namapejabat' => ['nullable', 'string', 'max:100'],
            'alamat' => ['nullable', 'string', 'max:200'],
            'jabatan' => ['nullable', 'string', 'max:50'],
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
            'sub_komponen.max' => 'Sub komponen maksimal 4 karakter.',
            'nama_unit.required' => 'Nama unit wajib diisi.',
            'nama_unit.max' => 'Nama unit maksimal 100 karakter.',
            'nip.max' => 'NIP maksimal 50 karakter.',
            'namapejabat.max' => 'Nama pejabat maksimal 100 karakter.',
            'alamat.max' => 'Alamat maksimal 200 karakter.',
            'jabatan.max' => 'Jabatan maksimal 50 karakter.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'sub_komponen' => 'sub komponen',
            'nama_unit' => 'nama unit',
            'nip' => 'NIP',
            'namapejabat' => 'nama pejabat',
            'alamat' => 'alamat',
            'jabatan' => 'jabatan',
        ];
    }

    protected function prepareForValidation(): void
    {
        foreach (['sub_komponen', 'nama_unit', 'nip', 'namapejabat', 'alamat', 'jabatan'] as $kolom) {
            if (is_string($this->input($kolom))) {
                $this->merge([$kolom => trim($this->input($kolom))]);
            }
        }
    }
}
