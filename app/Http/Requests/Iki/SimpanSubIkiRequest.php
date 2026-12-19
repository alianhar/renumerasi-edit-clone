<?php

namespace App\Http\Requests\Iki;

use App\Models\SubIki;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SimpanSubIkiRequest extends FormRequest
{
    public function authorize(): bool
    {
        $sub = $this->route('subIki');

        return $sub instanceof SubIki
            ? Gate::allows('update', $sub)
            : Gate::allows('create', SubIki::class);
    }

    protected function prepareForValidation(): void
    {
        $bersih = [];
        foreach (['kode', 'klaster', 'kriteria'] as $kolom) {
            if (is_string($this->input($kolom))) {
                $nilai = trim($this->input($kolom));
                $bersih[$kolom] = $nilai === '' ? null : $nilai;
            }
        }

        foreach ([1, 2, 3] as $n) {
            $label = $this->input("label_pengukuran_{$n}");
            if (is_string($label)) {
                $trimmed = trim($label);
                $label = $trimmed === '' ? null : $trimmed;
                $bersih["label_pengukuran_{$n}"] = $label;
            }
            $deskripsi = $this->input("deskripsi_pengukuran_{$n}");
            if (is_string($deskripsi)) {
                $trimmed = trim($deskripsi);
                $bersih["deskripsi_pengukuran_{$n}"] = $trimmed === '' ? null : $trimmed;
            }
            foreach (["nilai_pengukuran_{$n}_min", "nilai_pengukuran_{$n}_max", "skor_pengukuran_{$n}"] as $angka) {
                if ($this->input($angka) === '') {
                    $bersih[$angka] = null;
                }
            }

            $skor = array_key_exists("skor_pengukuran_{$n}", $bersih)
                ? $bersih["skor_pengukuran_{$n}"]
                : $this->input("skor_pengukuran_{$n}");
            $max = array_key_exists("nilai_pengukuran_{$n}_max", $bersih)
                ? $bersih["nilai_pengukuran_{$n}_max"]
                : $this->input("nilai_pengukuran_{$n}_max");

            if ($label !== null && $skor === null && $max !== null && is_numeric($max)) {
                $bersih["skor_pengukuran_{$n}"] = $max;
            }
        }

        if ($this->input('sifat_komponen_id') === '') {
            $bersih['sifat_komponen_id'] = null;
        }

        if ($bersih !== []) {
            $this->merge($bersih);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $sub = $this->route('subIki');
        $sedangUbah = $sub instanceof SubIki;

        $rules = [
            'klaster' => ['required', 'string', 'max:255'],
            'kriteria' => ['required', 'string', 'max:5000'],
            'bobot' => ['required', 'numeric', 'min:0.01', 'max:200'],
            'sifat_komponen_id' => ['nullable', 'uuid', Rule::exists('sifat_komponen', 'id')->whereNull('deleted_at')],
            'sumber_sistem_ids' => ['nullable', 'array'],
            'sumber_sistem_ids.*' => ['uuid', 'distinct', Rule::exists('sumber_sistem', 'id')->whereNull('deleted_at')],
            'updated_at' => $sedangUbah ? ['required', 'date'] : ['prohibited'],
        ];

        foreach ([1, 2, 3] as $n) {
            $rules["label_pengukuran_{$n}"] = ['nullable', 'string', 'max:255'];
            $rules["deskripsi_pengukuran_{$n}"] = ['nullable', 'string', 'max:2000'];
            $rules["nilai_pengukuran_{$n}_min"] = ['nullable', 'numeric'];
            $rules["nilai_pengukuran_{$n}_max"] = ['nullable', 'numeric'];
            $rules["skor_pengukuran_{$n}"] = ['nullable', 'numeric', 'min:0', 'max:200'];
        }

        return $rules;
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                foreach ([1, 2, 3] as $n) {
                    $min = $this->input("nilai_pengukuran_{$n}_min");
                    $max = $this->input("nilai_pengukuran_{$n}_max");
                    $label = $this->input("label_pengukuran_{$n}");
                    $skor = $this->input("skor_pengukuran_{$n}");

                    if ($label !== null && $skor === null) {
                        $validator->errors()->add("skor_pengukuran_{$n}", "Skor tingkat {$n} wajib diisi bila label diisi.");
                    }
                    if ($skor !== null && $label === null) {
                        $validator->errors()->add("label_pengukuran_{$n}", "Label tingkat {$n} wajib diisi bila skor diisi.");
                    }
                    if ($min !== null && $max !== null && is_numeric($min) && is_numeric($max) && (float) $max < (float) $min) {
                        $validator->errors()->add("nilai_pengukuran_{$n}_max", "Nilai maksimum tingkat {$n} tidak boleh lebih kecil dari nilai minimum.");
                    }
                }
            },
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'kode.required' => 'Kode Sub IKI wajib diisi.',
            'kode.unique' => 'Kode Sub IKI ini sudah dipakai pada klaster IKI ini.',
            'klaster.required' => 'Nama komponen Sub IKI wajib diisi.',
            'kriteria.required' => 'Kriteria penilaian Sub IKI wajib diisi.',
            'bobot.required' => 'Bobot Sub IKI wajib diisi.',
            'bobot.numeric' => 'Bobot harus berupa angka (persen).',
            'bobot.min' => 'Bobot Sub IKI harus lebih dari 0%.',
            'updated_at.required' => 'Data versi terakhir tidak lengkap. Muat ulang halaman lalu coba lagi.',
        ];
    }
}
