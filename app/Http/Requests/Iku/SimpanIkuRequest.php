<?php

namespace App\Http\Requests\Iku;

use App\Enums\PeriodeWaktu;
use App\Enums\Polaritas;
use App\Enums\StatusIku;
use App\Models\Iku;
use App\Services\TahunAnggaranAktif;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Dipakai untuk tambah (POST /iku) dan ubah (PUT /iku/{iku}). Tahun anggaran TIDAK diterima dari klien:
 * tambah memakai tahun yang dipilih di header, ubah memakai tahun milik IKU itu.
 */
class SimpanIkuRequest extends FormRequest
{
    public function authorize(): bool
    {
        $iku = $this->route('iku');

        return $iku instanceof Iku
            ? $this->user()->can('update', $iku)
            : $this->user()->can('create', Iku::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $iku = $this->route('iku');
        $tahunId = $iku instanceof Iku ? $iku->tahun_anggaran_id : app(TahunAnggaranAktif::class)->terpilih()?->getKey();

        $ada = fn (string $tabel) => Rule::exists($tabel, 'id')->whereNull('deleted_at');
        $daftarId = ['nullable', 'array'];

        return [
            'kode_iku' => [
                'required', 'string', 'max:30',
                // Termasuk IKU yang sudah dihapus (soft delete), sesuai unique index di database.
                Rule::unique('iku', 'kode_iku')->where('tahun_anggaran_id', $tahunId)->ignore($iku?->getKey()),
            ],
            'sasaran_indikator_id' => ['required', 'uuid', $ada('sasaran_indikator')],
            'satuan_id' => ['required', 'uuid', $ada('satuan')],
            'indikator_sasaran_program' => ['required', 'string', 'max:1000'],
            'deskripsi_indikator_sasaran_program' => ['nullable', 'string', 'max:5000'],
            'formula_perhitungan' => ['nullable', 'string', 'max:5000'],
            'polaritas' => ['required', Rule::enum(Polaritas::class)],
            'periode_waktu' => ['required', Rule::enum(PeriodeWaktu::class)],
            'status' => ['required', Rule::enum(StatusIku::class)],
            'target' => ['nullable', 'numeric', 'min:0', 'max:999999999999999'],
            'deskripsi_pembilang' => ['nullable', 'string', 'max:1000'],
            'deskripsi_penyebut' => ['nullable', 'string', 'max:1000'],
            'catatan' => ['nullable', 'string', 'max:2000'],

            'pic_1' => $daftarId,
            'pic_1.*' => ['uuid', 'distinct', $ada('jabatan')],
            'pic_2' => $daftarId,
            'pic_2.*' => ['uuid', 'distinct', $ada('jabatan')],
            'pic_3' => $daftarId,
            'pic_3.*' => ['uuid', 'distinct', $ada('jabatan')],
            'sumber_sistem_ids' => $daftarId,
            'sumber_sistem_ids.*' => ['uuid', 'distinct', $ada('sumber_sistem')],
            'verifikator_ids' => $daftarId,
            'verifikator_ids.*' => ['uuid', 'distinct', $ada('unit_kerja')],
            'dokumen_bukti' => ['nullable', 'array', 'max:50'],
            'dokumen_bukti.*' => ['string', 'max:255', 'distinct'],

            // Optimistic lock: nilai updated_at yang dilihat pengguna saat membuka form ubah.
            'updated_at' => $iku ? ['required', 'date'] : ['nullable', 'prohibited'],
        ];
    }

    /**
     * PIC tiap tingkat maksimal satu jabatan dan satu jabatan tidak boleh dipakai di dua tingkat.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $tingkat = ['pic_1' => 'PIC 1', 'pic_2' => 'PIC 2', 'pic_3' => 'PIC 3'];
                $dipakai = [];

                foreach ($tingkat as $kolom => $label) {
                    $nilai = $this->input($kolom);
                    if (! is_array($nilai)) {
                        continue;
                    }
                    if (count($nilai) > 1) {
                        $validator->errors()->add($kolom, "{$label} hanya boleh memilih satu jabatan.");
                    }
                    foreach (array_unique(array_filter($nilai, 'is_string')) as $id) {
                        if (isset($dipakai[$id])) {
                            $validator->errors()->add($kolom, "Jabatan ini sudah dipilih di {$dipakai[$id]}, jadi tidak bisa dipilih lagi di {$label}.");
                        } else {
                            $dipakai[$id] = $label;
                        }
                    }
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kode_iku.unique' => 'Kode IKU ini sudah dipakai pada tahun anggaran ini (mungkin pada IKU yang pernah dihapus).',
            'target.numeric' => 'Target harus berupa angka, misalnya 85 atau 3,5.',
            'target.min' => 'Target tidak boleh negatif.',
            '*.distinct' => 'Ada pilihan atau isian yang sama lebih dari sekali.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'kode_iku' => 'kode IKU',
            'sasaran_indikator_id' => 'sasaran indikator',
            'satuan_id' => 'satuan',
            'indikator_sasaran_program' => 'Indikator Kinerja Utama (IKU)',
            'deskripsi_indikator_sasaran_program' => 'Deskripsi IKU',
            'formula_perhitungan' => 'formula perhitungan',
            'periode_waktu' => 'periode waktu',
            'deskripsi_pembilang' => 'deskripsi pembilang',
            'deskripsi_penyebut' => 'deskripsi penyebut',
            'dokumen_bukti' => 'dokumen bukti',
            'dokumen_bukti.*' => 'nama dokumen bukti',
        ];
    }

    protected function prepareForValidation(): void
    {
        $bersih = [];

        foreach (['kode_iku', 'indikator_sasaran_program', 'deskripsi_indikator_sasaran_program', 'formula_perhitungan', 'deskripsi_pembilang', 'deskripsi_penyebut', 'catatan'] as $kolom) {
            if (is_string($this->input($kolom))) {
                $bersih[$kolom] = trim($this->input($kolom));
            }
        }

        // Baris dokumen bukti yang dikosongkan pengguna dibuang.
        if (is_array($this->input('dokumen_bukti'))) {
            $bersih['dokumen_bukti'] = collect($this->input('dokumen_bukti'))
                ->map(fn ($nama) => is_string($nama) ? trim($nama) : $nama)
                ->filter(fn ($nama) => $nama !== '' && $nama !== null)
                ->values()
                ->all();
        }

        $this->merge($bersih);
    }
}
