<?php

namespace App\Http\Requests\Master;

use App\Models\SumberSistem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Dipakai untuk tambah (POST) dan ubah (PUT {sumberSistem}).
 */
class SimpanSumberSistemRequest extends FormRequest
{
    public function authorize(): bool
    {
        $sumber = $this->route('sumberSistem');

        return $sumber instanceof SumberSistem
            ? $this->user()->can('update', $sumber)
            : $this->user()->can('create', SumberSistem::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $sumber = $this->route('sumberSistem');

        return [
            'nama' => [
                'required', 'string', 'max:150',
                // Termasuk data yang sudah dihapus (soft delete), sesuai unique index di database.
                Rule::unique('sumber_sistem', 'nama')->ignore($sumber?->getKey()),
            ],
            // Hanya alamat web http/https; mencegah link javascript: dsb.
            'link' => ['nullable', 'string', 'max:255', 'url:http,https'],
            // Optimistic lock: nilai updated_at yang dilihat pengguna saat membuka form ubah.
            'updated_at' => $sumber ? ['required', 'date'] : ['nullable', 'prohibited'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama.required' => 'Nama sumber sistem wajib diisi.',
            'nama.max' => 'Nama sumber sistem maksimal 150 karakter.',
            'nama.unique' => 'Nama sumber sistem ini sudah ada (mungkin pada data yang pernah dihapus).',
            'link.url' => 'Tautan harus berupa alamat web yang diawali http:// atau https://.',
            'link.max' => 'Tautan maksimal 255 karakter.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['nama' => 'nama sumber sistem', 'link' => 'tautan'];
    }

    protected function prepareForValidation(): void
    {
        foreach (['nama', 'link'] as $kolom) {
            if (is_string($this->input($kolom))) {
                $nilai = trim($this->input($kolom));
                $this->merge([$kolom => $nilai === '' ? null : $nilai]);
            }
        }
    }
}
