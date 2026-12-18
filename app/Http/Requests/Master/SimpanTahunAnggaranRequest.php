<?php

namespace App\Http\Requests\Master;

use App\Models\TahunAnggaran;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Dipakai untuk tambah (POST) dan ubah (PUT {tahunAnggaran}).
 */
class SimpanTahunAnggaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        $tahun = $this->route('tahunAnggaran');

        return $tahun instanceof TahunAnggaran
            ? $this->user()->can('update', $tahun)
            : $this->user()->can('create', TahunAnggaran::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $tahun = $this->route('tahunAnggaran');

        return [
            'tahun' => [
                'required', 'integer', 'between:2000,2100',
                Rule::unique('tahun_anggaran', 'tahun')->ignore($tahun?->getKey()),
            ],
            'aktif' => ['required', 'boolean'],
            'terkunci' => ['required', 'boolean'],
            // Optimistic lock: nilai updated_at yang dilihat pengguna saat membuka form ubah.
            'updated_at' => $tahun ? ['required', 'date'] : ['nullable', 'prohibited'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tahun.required' => 'Tahun anggaran wajib diisi.',
            'tahun.integer' => 'Tahun anggaran harus berupa angka.',
            'tahun.between' => 'Tahun anggaran harus di antara tahun 2000 dan 2100.',
            'tahun.unique' => 'Tahun anggaran ini sudah terdaftar.',
            'aktif.required' => 'Status aktif wajib dipilih.',
            'aktif.boolean' => 'Status aktif tidak valid.',
            'terkunci.required' => 'Status kunci periode wajib dipilih.',
            'terkunci.boolean' => 'Status kunci periode tidak valid.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['tahun' => 'tahun anggaran', 'aktif' => 'status aktif', 'terkunci' => 'kunci periode'];
    }
}
