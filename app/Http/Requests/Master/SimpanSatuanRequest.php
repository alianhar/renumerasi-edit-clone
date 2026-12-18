<?php

namespace App\Http\Requests\Master;

use App\Models\Satuan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Dipakai untuk tambah (POST) dan ubah (PUT {satuan}).
 */
class SimpanSatuanRequest extends FormRequest
{
    public function authorize(): bool
    {
        $satuan = $this->route('satuan');

        return $satuan instanceof Satuan
            ? $this->user()->can('update', $satuan)
            : $this->user()->can('create', Satuan::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $satuan = $this->route('satuan');

        return [
            'nama_satuan' => [
                'required', 'string', 'max:50',
                // Termasuk data yang sudah dihapus (soft delete), sesuai unique index di database.
                Rule::unique('satuan', 'nama_satuan')->ignore($satuan?->getKey()),
            ],
            'keterangan' => ['nullable', 'string', 'max:500'],
            // Optimistic lock: nilai updated_at yang dilihat pengguna saat membuka form ubah.
            // Saat tambah, field hidden ini terkirim kosong (null) dan diabaikan.
            'updated_at' => $satuan ? ['required', 'date'] : ['nullable', 'prohibited'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama_satuan.unique' => 'Nama satuan ini sudah ada (mungkin pada data yang pernah dihapus).',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['nama_satuan' => 'nama satuan', 'keterangan' => 'keterangan'];
    }

    protected function prepareForValidation(): void
    {
        foreach (['nama_satuan', 'keterangan'] as $kolom) {
            if (is_string($this->input($kolom))) {
                $this->merge([$kolom => trim($this->input($kolom))]);
            }
        }
    }
}
