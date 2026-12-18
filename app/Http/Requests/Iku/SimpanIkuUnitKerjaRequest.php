<?php

namespace App\Http\Requests\Iku;

use App\Models\Iku;
use App\Models\IkuUnitKerja;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Tambah (POST /iku/{iku}/unit) dan ubah (PUT /iku/{iku}/unit/{ikuUnitKerja}) target & realisasi satu unit.
 * Unit kerja hanya ditentukan saat tambah; saat ubah dikunci.
 */
class SimpanIkuUnitKerjaRequest extends FormRequest
{
    public function authorize(): bool
    {
        $baris = $this->route('ikuUnitKerja');

        return $baris instanceof IkuUnitKerja
            ? $this->user()->can('update', $baris)
            : $this->user()->can('create', IkuUnitKerja::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $baris = $this->route('ikuUnitKerja');
        $iku = $this->route('iku');

        return [
            'unit_kerja_id' => $baris
                ? ['prohibited']
                : [
                    'required', 'uuid',
                    Rule::exists('unit_kerja', 'id')->whereNull('deleted_at'),
                    Rule::unique('iku_unit_kerja', 'unit_kerja_id')->where('iku_id', $iku instanceof Iku ? $iku->getKey() : null),
                ],
            'target' => ['nullable', 'numeric', 'min:0', 'max:999999999999999'],
            'realisasi' => ['nullable', 'numeric', 'min:0', 'max:999999999999999'],
            'catatan' => ['nullable', 'string', 'max:2000'],
            // Optimistic lock: nilai updated_at yang dilihat pengguna saat membuka form ubah.
            'updated_at' => $baris ? ['required', 'date'] : ['nullable', 'prohibited'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'unit_kerja_id.required' => 'Pilih unit kerja.',
            'unit_kerja_id.unique' => 'Unit kerja ini sudah punya target untuk IKU ini. Ubah barisnya di daftar.',
            'unit_kerja_id.prohibited' => 'Unit kerja tidak dapat diganti. Hapus baris ini lalu tambahkan unit yang benar.',
            'target.numeric' => 'Target harus berupa angka, misalnya 85 atau 3,5.',
            'target.min' => 'Target tidak boleh negatif.',
            'realisasi.numeric' => 'Realisasi harus berupa angka, misalnya 85 atau 3,5.',
            'realisasi.min' => 'Realisasi tidak boleh negatif.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['unit_kerja_id' => 'unit kerja'];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('catatan'))) {
            $this->merge(['catatan' => trim($this->input('catatan'))]);
        }
    }
}
