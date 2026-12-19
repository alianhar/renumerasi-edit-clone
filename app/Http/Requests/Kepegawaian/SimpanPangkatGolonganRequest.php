<?php

namespace App\Http\Requests\Kepegawaian;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class SimpanPangkatGolonganRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('admin');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $id = $this->route('pangkatGolongan')?->getKey();

        return [
            'kode' => ['required', 'string', 'max:15', Rule::unique('pangkat_golongan', 'kode')->ignore($id)],
            'nama_pangkat' => ['required', 'string', 'max:100'],
            'updated_at' => ['nullable', 'string'],
        ];
    }
}
