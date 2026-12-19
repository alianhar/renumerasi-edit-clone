<?php

namespace App\Http\Requests\Kepegawaian;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class SimpanJenisKepegawaianRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('admin');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $id = $this->route('jenisKepegawaian')?->getKey();

        return [
            'nama' => ['required', 'string', 'max:50', Rule::unique('jenis_kepegawaian', 'nama')->ignore($id)],
            'updated_at' => ['nullable', 'string'],
        ];
    }
}
