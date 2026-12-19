<?php

namespace App\Http\Requests\Iku;

use App\Models\Iku;
use App\Services\TahunAnggaranAktif;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Salin seluruh IKU dari tahun lain ke tahun yang sedang dipilih di header (tujuan tidak diterima dari klien).
 */
class SalinIkuRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Iku::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $tujuanId = app(TahunAnggaranAktif::class)->terpilih()?->getKey();

        return [
            'sumber_tahun_anggaran_id' => [
                'required', 'uuid',
                Rule::exists('tahun_anggaran', 'id')->whereNull('deleted_at'),
                Rule::notIn([$tujuanId]),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'sumber_tahun_anggaran_id.required' => 'Pilih tahun anggaran sumber yang akan disalin.',
            'sumber_tahun_anggaran_id.not_in' => 'Tahun sumber harus berbeda dari tahun yang sedang ditampilkan.',
            'sumber_tahun_anggaran_id.exists' => 'Tahun anggaran sumber tidak ditemukan.',
        ];
    }
}
