<?php

namespace App\Http\Requests\Iku;

use App\Models\Iku;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Isi realisasi IKU level universitas. Kosongkan realisasi untuk menghapus nilai yang sudah ada.
 */
class SimpanRealisasiRequest extends FormRequest
{
    public function authorize(): bool
    {
        $iku = $this->route('iku');

        return $iku instanceof Iku && $this->user()->can('realisasi', $iku);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'realisasi' => ['nullable', 'numeric', 'min:0', 'max:999999999999999'],
            'catatan' => ['nullable', 'string', 'max:2000'],
            // Optimistic lock: nilai updated_at yang dilihat pengguna saat membuka isian realisasi.
            'updated_at' => ['required', 'date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'realisasi.numeric' => 'Realisasi harus berupa angka, misalnya 85 atau 3,5.',
            'realisasi.min' => 'Realisasi tidak boleh negatif.',
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('catatan'))) {
            $this->merge(['catatan' => trim($this->input('catatan'))]);
        }
    }
}
