<?php

namespace App\Http\Requests\Iku;

use App\Models\Iku;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Kalkulator simulasi: hanya membaca, jadi cukup izin melihat IKU.
 */
class SimulasiRequest extends FormRequest
{
    public function authorize(): bool
    {
        $iku = $this->route('iku');

        return $iku instanceof Iku && $this->user()->can('view', $iku);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'realisasi' => ['required', 'numeric', 'min:0', 'max:999999999999999'],
            'target' => ['nullable', 'numeric', 'min:0', 'max:999999999999999'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'realisasi.required' => 'Isi angka realisasi yang ingin dihitung.',
            'realisasi.numeric' => 'Realisasi harus berupa angka, misalnya 85 atau 3,5.',
            'realisasi.min' => 'Realisasi tidak boleh negatif.',
            'target.numeric' => 'Target simulasi harus berupa angka, misalnya 85 atau 3,5.',
            'target.min' => 'Target simulasi tidak boleh negatif.',
        ];
    }
}
