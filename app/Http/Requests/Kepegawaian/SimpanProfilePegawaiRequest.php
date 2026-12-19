<?php

namespace App\Http\Requests\Kepegawaian;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class SimpanProfilePegawaiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('admin');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $id = $this->route('profilePegawai')?->getKey();

        return [
            'nip' => ['required', 'string', 'max:30', Rule::unique('profile_pegawai', 'nip')->ignore($id)],
            'nama' => ['required', 'string', 'max:150'],
            'instansi' => ['required', 'string', 'max:150'],
            'gelar_depan' => ['nullable', 'string', 'max:50'],
            'gelar_belakang' => ['nullable', 'string', 'max:100'],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date'],
            'jenis_kelamin' => ['nullable', Rule::in(['L', 'P'])],
            'tmt_cpns' => ['nullable', 'date'],
            'tmt_pns' => ['nullable', 'date'],
            'user_id' => ['nullable', 'uuid', 'exists:users,id', Rule::unique('profile_pegawai', 'user_id')->ignore($id)],
            'unor_id' => ['required', 'uuid', 'exists:unor,id'],
            'jabatan_id' => ['nullable', 'uuid', 'exists:jabatan,id'],
            'pangkat_golongan_id' => ['nullable', 'uuid', 'exists:pangkat_golongan,id'],
            'jenis_kepegawaian_id' => ['required', 'uuid', 'exists:jenis_kepegawaian,id'],
            'kategori_pegawai_id' => ['required', 'uuid', 'exists:kategori_pegawai,id'],
            'unit_kerja_id' => ['nullable', 'uuid', 'exists:unit_kerja,id'],
            'atasan_id' => ['nullable', 'uuid', 'exists:profile_pegawai,id', Rule::notIn([$id])],
            'updated_at' => ['nullable', 'string'],
        ];
    }
}
