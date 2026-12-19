<?php

namespace App\Http\Requests\Kepegawaian;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class SimpanUnorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('admin');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $id = $this->route('unor')?->getKey();

        return [
            'kode' => ['required', 'string', 'max:30', Rule::unique('unor', 'kode')->ignore($id)],
            'nama' => ['required', 'string', 'max:200'],
            'jenis_unor' => ['required', 'string', 'max:80'],
            'level' => ['required', 'integer', 'min:1', 'max:10'],
            'parent_id' => ['nullable', 'uuid', 'exists:unor,id', Rule::notIn([$id])],
            'updated_at' => ['nullable', 'string'],
        ];
    }
}
