<?php

namespace App\Http\Requests\Iki;

use App\Models\SifatKomponen;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class SimpanSifatKomponenRequest extends FormRequest
{
    public function authorize(): bool
    {
        $item = $this->route('sifatKomponen');

        return $item instanceof SifatKomponen
            ? Gate::allows('update', $item)
            : Gate::allows('create', SifatKomponen::class);
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('nama_komponen'))) {
            $this->merge(['nama_komponen' => trim($this->input('nama_komponen'))]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $item = $this->route('sifatKomponen');
        $sedangUbah = $item instanceof SifatKomponen;

        return [
            'nama_komponen' => [
                'required',
                'string',
                'max:100',
                Rule::unique('sifat_komponen', 'nama_komponen')->ignore($sedangUbah ? $item->getKey() : null),
            ],
            'updated_at' => $sedangUbah ? ['required', 'date'] : ['prohibited'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'nama_komponen.required' => 'Nama sifat komponen wajib diisi.',
            'nama_komponen.max' => 'Nama sifat komponen maksimal 100 karakter.',
            'nama_komponen.unique' => 'Nama sifat komponen ini sudah ada (mungkin pada data yang pernah dihapus).',
            'updated_at.required' => 'Data versi terakhir tidak lengkap. Muat ulang halaman lalu coba lagi.',
        ];
    }
}
