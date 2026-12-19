<?php

namespace App\Http\Requests\Pengaturan;

use Illuminate\Foundation\Http\FormRequest;

class SimpanPengaturanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('admin') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nama_aplikasi' => ['required', 'string', 'max:100'],
            'nama_instansi' => ['nullable', 'string', 'max:150'],
            'deskripsi_singkat' => ['nullable', 'string', 'max:500'],
            'logo' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'hapus_logo' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama_aplikasi.required' => 'Nama aplikasi wajib diisi.',
            'logo.image' => 'Logo harus berupa gambar JPG, PNG, atau WebP.',
            'logo.mimes' => 'Format logo harus JPG, PNG, atau WebP.',
            'logo.max' => 'Ukuran logo maksimal 2 MB.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'nama_aplikasi' => 'nama aplikasi',
            'nama_instansi' => 'nama instansi',
            'deskripsi_singkat' => 'deskripsi singkat',
            'logo' => 'logo aplikasi',
        ];
    }

    protected function prepareForValidation(): void
    {
        foreach (['nama_aplikasi', 'nama_instansi', 'deskripsi_singkat'] as $kolom) {
            if (is_string($this->input($kolom))) {
                $this->merge([$kolom => trim($this->input($kolom))]);
            }
        }
    }
}
