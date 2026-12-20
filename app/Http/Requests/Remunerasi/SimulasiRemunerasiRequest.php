<?php

namespace App\Http\Requests\Remunerasi;

use App\Enums\AktorIki;
use App\Enums\KlasifikasiDosen;
use App\Models\RubrikRemunerasi;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Simulator bekerja per JABATAN (dosen maupun tendik).
 * Untuk dosen, status BKD (M/TM) dihitung otomatis dari isian SKS panel "Simulasi BKD",
 * memakai aturan yang sama dengan halaman Ketentuan BKD (App\Actions\Bkd\HitungStatusBkd).
 */
class SimulasiRemunerasiRequest extends FormRequest
{
    private const KOLOM_SKS = ['sks_pendidikan', 'sks_penelitian', 'sks_pkm', 'sks_penunjang'];

    public function authorize(): bool
    {
        return Gate::allows('simulate', RubrikRemunerasi::class);
    }

    protected function prepareForValidation(): void
    {
        $normal = [];
        foreach (self::KOLOM_SKS as $kolom) {
            if ($this->has($kolom) && is_string($this->input($kolom))) {
                $normal[$kolom] = str_replace(',', '.', trim($this->input($kolom)));
            }
        }

        if ($normal) {
            $this->merge($normal);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $dosen = $this->input('aktor') === AktorIki::Dosen->value;
        $sks = $dosen
            ? ['required', 'numeric', 'min:0', 'max:30', 'multiple_of:0.25']
            : ['prohibited'];

        return [
            'aktor' => ['required', Rule::enum(AktorIki::class)],
            'jabatan_id' => ['required', 'uuid', Rule::exists('jabatan', 'id')->whereNull('deleted_at')],
            'klasifikasi_dosen' => $dosen ? ['required', Rule::enum(KlasifikasiDosen::class)] : ['prohibited'],
            'sks_pendidikan' => $sks,
            'sks_penelitian' => $sks,
            'sks_pkm' => $sks,
            'sks_penunjang' => $sks,
            'nama_skenario' => ['nullable', 'string', 'max:120'],
            'klaster' => ['nullable', 'array', 'max:50'],
            'klaster.*' => ['nullable'],
            'sub' => ['nullable', 'array', 'max:100'],
            'sub.*' => ['nullable'],
        ];
    }

    /** @return array{klasifikasi: KlasifikasiDosen, sks: array<string, string>}|null */
    public function isianBkd(): ?array
    {
        $data = $this->validated();

        if (($data['aktor'] ?? null) !== AktorIki::Dosen->value) {
            return null;
        }

        return [
            'klasifikasi' => KlasifikasiDosen::from($data['klasifikasi_dosen']),
            'sks' => collect(self::KOLOM_SKS)
                ->mapWithKeys(fn (string $kolom): array => [$kolom => (string) $data[$kolom]])
                ->all(),
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'aktor.required' => 'Pilih kategori pegawai terlebih dahulu.',
            'jabatan_id.required' => 'Pilih jabatan untuk simulasi.',
            'jabatan_id.exists' => 'Jabatan yang dipilih tidak tersedia.',
            'klasifikasi_dosen.required' => 'Pilih klasifikasi dosen (DM atau DTT) untuk simulasi BKD.',
            ...collect(self::KOLOM_SKS)->flatMap(fn (string $kolom): array => [
                $kolom.'.required' => ':attribute wajib diisi untuk simulasi BKD.',
                $kolom.'.multiple_of' => ':attribute diisi kelipatan 0,25.',
                $kolom.'.max' => ':attribute paling banyak 30.',
            ])->all(),
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'sks_pendidikan' => 'SKS Pendidikan',
            'sks_penelitian' => 'SKS Penelitian',
            'sks_pkm' => 'SKS Pengabdian',
            'sks_penunjang' => 'SKS Penunjang',
        ];
    }
}
