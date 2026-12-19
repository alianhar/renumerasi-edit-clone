<?php

namespace App\Http\Requests\Iku;

use App\Models\KatalogKegiatan;
use App\Services\TahunAnggaranAktif;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Tambah (POST /iku/katalog) dan ubah (PUT /iku/katalog/{katalogKegiatan}) kegiatan. IKU hanya dipilih
 * saat tambah dan harus IKU pada tahun anggaran yang sedang dipilih; saat ubah IKU dikunci.
 */
class SimpanKatalogKegiatanRequest extends FormRequest
{
    public function authorize(): bool
    {
        $kegiatan = $this->route('katalogKegiatan');

        return $kegiatan instanceof KatalogKegiatan
            ? $this->user()->can('update', $kegiatan)
            : $this->user()->can('create', KatalogKegiatan::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $kegiatan = $this->route('katalogKegiatan');
        $tahunId = app(TahunAnggaranAktif::class)->terpilih()?->getKey();
        $ikuId = $kegiatan instanceof KatalogKegiatan ? $kegiatan->iku_id : $this->input('iku_id');

        $aturan = [
            'iku_id' => $kegiatan
                ? ['prohibited']
                : ['required', 'uuid', Rule::exists('iku', 'id')->where('tahun_anggaran_id', $tahunId)->whereNull('deleted_at')],
            'nama_kegiatan' => ['required', 'string', 'max:2000'],
            'output' => ['nullable', 'string', 'max:2000'],
            // Optimistic lock: nilai updated_at yang dilihat pengguna saat membuka form ubah.
            'updated_at' => $kegiatan ? ['required', 'date'] : ['nullable', 'prohibited'],
        ];

        // Saat tambah, kode kegiatan dibuat otomatis oleh Service dari kode IKU; hanya ubah yang memvalidasi isian.
        if ($kegiatan) {
            $aturan['kode_kegiatan'] = [
                'required', 'string', 'max:50',
                // Termasuk kegiatan yang sudah dihapus (soft delete), sesuai unique index di database.
                Rule::unique('katalog_kegiatan', 'kode_kegiatan')->where('iku_id', $ikuId)->ignore($kegiatan->getKey()),
            ];
        }

        return $aturan;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'iku_id.required' => 'Pilih IKU yang menaungi kegiatan ini.',
            'iku_id.exists' => 'IKU yang dipilih tidak ada pada tahun anggaran ini.',
            'iku_id.prohibited' => 'IKU tidak dapat diganti. Hapus kegiatan ini lalu tambahkan pada IKU yang benar.',
            'kode_kegiatan.unique' => 'Kode kegiatan ini sudah dipakai pada IKU tersebut (mungkin pada kegiatan yang pernah dihapus).',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['iku_id' => 'IKU', 'kode_kegiatan' => 'kode kegiatan', 'nama_kegiatan' => 'nama kegiatan'];
    }

    protected function prepareForValidation(): void
    {
        $bersih = [];
        foreach (['kode_kegiatan', 'nama_kegiatan', 'output'] as $kolom) {
            if (is_string($this->input($kolom))) {
                $bersih[$kolom] = trim($this->input($kolom));
            }
        }
        $this->merge($bersih);
    }
}
