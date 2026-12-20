<?php

namespace App\Http\Requests\Remunerasi;

use App\Models\BkdSemester;
use App\Models\ProfilePegawai;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SimpanBkdRequest extends FormRequest
{
    public function authorize(): bool
    {
        $record = $this->route('bkdSemester');

        return $record instanceof BkdSemester
            ? $this->user()->can('update', $record)
            : $this->user()->can('create', BkdSemester::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $record = $this->route('bkdSemester');

        return [
            'profile_pegawai_id' => [
                'required', 'uuid',
                Rule::exists(ProfilePegawai::class, 'id'),
            ],
            'semester' => ['required', 'integer', Rule::in([1, 2])],
            'klasifikasi_dosen' => ['required', Rule::in(['dosen_murni', 'dosen_tugas_tambahan'])],
            'sks_pendidikan' => ['required', 'numeric', 'min:0', 'max:30'],
            'sks_penelitian' => ['required', 'numeric', 'min:0', 'max:30'],
            'sks_pkm' => ['required', 'numeric', 'min:0', 'max:30'],
            'sks_penunjang' => ['required', 'numeric', 'min:0', 'max:30'],
            'updated_at' => [$record instanceof BkdSemester ? 'required' : 'nullable', 'date'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'profile_pegawai_id.required' => 'Pilih dosen yang dicatat.',
            'profile_pegawai_id.exists' => 'Data dosen tidak ditemukan.',
            'semester.required' => 'Pilih semester.',
            'klasifikasi_dosen.required' => 'Pilih klasifikasi dosen.',
            'sks_pendidikan.required' => 'SKS pendidikan wajib diisi.',
            'sks_penelitian.required' => 'SKS penelitian wajib diisi.',
            'sks_pkm.required' => 'SKS pengabdian kepada masyarakat wajib diisi.',
            'sks_penunjang.required' => 'SKS penunjang wajib diisi.',
            'updated_at.required' => 'Data BKD sudah berubah. Muat ulang sebelum menyimpan.',
        ];
    }
}
