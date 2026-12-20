<?php

namespace App\Http\Requests\Master;

use App\Models\Jabatan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Dipakai untuk tambah (POST) dan ubah (PUT {jabatan}).
 */
class SimpanJabatanRequest extends FormRequest
{
    public function authorize(): bool
    {
        $jabatan = $this->route('jabatan');

        return $jabatan instanceof Jabatan
            ? $this->user()->can('update', $jabatan)
            : $this->user()->can('create', Jabatan::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $jabatan = $this->route('jabatan');

        return [
            'kodejab' => ['nullable', 'string', 'max:5'],
            'namajab' => ['required', 'string', 'max:100'],
            'klasifikasi' => ['nullable', 'string', 'max:50'],
            'grade_remunerasi_id' => ['nullable', 'uuid', Rule::exists('grade_remunerasi', 'id')->whereNull('deleted_at')],
            'jv' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            // Optimistic lock: nilai updated_at yang dilihat pengguna saat membuka form ubah.
            'updated_at' => $jabatan ? ['required', 'date'] : ['nullable', 'prohibited'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kodejab.max' => 'Kode jabatan maksimal 5 karakter.',
            'namajab.required' => 'Nama jabatan wajib diisi.',
            'namajab.max' => 'Nama jabatan maksimal 100 karakter.',
            'klasifikasi.max' => 'Klasifikasi maksimal 50 karakter.',
            'grade_remunerasi_id.exists' => 'Grade yang dipilih tidak tersedia.',
            'jv.numeric' => 'Nilai JV harus berupa angka.',
            'jv.min' => 'Nilai JV tidak boleh kurang dari 0.',
            'jv.max' => 'Nilai JV maksimal 100.000.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'kodejab' => 'kode jabatan',
            'namajab' => 'nama jabatan',
            'klasifikasi' => 'klasifikasi',
        ];
    }

    protected function prepareForValidation(): void
    {
        foreach (['kodejab', 'namajab', 'klasifikasi', 'jv'] as $kolom) {
            if (is_string($this->input($kolom))) {
                $this->merge([$kolom => trim($this->input($kolom))]);
            }
        }
    }
}
