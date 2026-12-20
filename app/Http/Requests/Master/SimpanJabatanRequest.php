<?php

namespace App\Http\Requests\Master;

use App\Enums\KlasifikasiJabatan;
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
            'kode_jabatan' => [
                'required', 'string', 'max:30',
                // Termasuk data yang sudah dihapus (soft delete), sesuai unique index di database.
                Rule::unique('jabatan', 'kode_jabatan')->ignore($jabatan?->getKey()),
            ],
            'nama_jabatan' => ['required', 'string', 'max:150'],
            'klasifikasi' => ['nullable', Rule::enum(KlasifikasiJabatan::class)],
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
            'kode_jabatan.required' => 'Kode jabatan wajib diisi.',
            'kode_jabatan.max' => 'Kode jabatan maksimal 30 karakter.',
            'kode_jabatan.unique' => 'Kode jabatan ini sudah ada (mungkin pada data yang pernah dihapus).',
            'nama_jabatan.required' => 'Nama jabatan wajib diisi.',
            'nama_jabatan.max' => 'Nama jabatan maksimal 150 karakter.',
            'klasifikasi.enum' => 'Klasifikasi harus STRUKTURAL atau FUNGSIONAL.',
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
        return ['kode_jabatan' => 'kode jabatan', 'nama_jabatan' => 'nama jabatan', 'klasifikasi' => 'klasifikasi'];
    }

    protected function prepareForValidation(): void
    {
        foreach (['kode_jabatan', 'nama_jabatan', 'klasifikasi', 'jv'] as $kolom) {
            if (is_string($this->input($kolom))) {
                $this->merge([$kolom => trim($this->input($kolom))]);
            }
        }
    }
}
