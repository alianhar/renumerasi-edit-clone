<?php

namespace App\Http\Requests\Master;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Hapus banyak (soft delete) data master. Daftar ID yang dipilih dikirim sebagai larik "ids".
 * Aturan per entitas (relasi yang masih dipakai) diperiksa di Service masing-masing.
 */
class HapusBanyakRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('admin');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'ids' => ['required', 'array', 'min:1', 'max:2000'],
            'ids.*' => ['required', 'string', 'uuid', 'distinct'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'ids.required' => 'Pilih minimal satu data yang akan dihapus.',
            'ids.array' => 'Format pilihan data tidak valid.',
            'ids.min' => 'Pilih minimal satu data yang akan dihapus.',
            'ids.max' => 'Maksimal 2.000 data dapat dihapus sekaligus.',
            'ids.*.uuid' => 'Data yang dipilih tidak valid.',
            'ids.*.distinct' => 'Ada data yang dipilih lebih dari sekali.',
        ];
    }
}
