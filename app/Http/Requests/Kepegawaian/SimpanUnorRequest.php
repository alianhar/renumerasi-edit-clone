<?php

namespace App\Http\Requests\Kepegawaian;

use App\Models\Unor;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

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

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $level = (int) $this->input('level');
            $parentId = $this->input('parent_id');

            if ($level === 1) {
                if (! empty($parentId)) {
                    $validator->errors()->add('parent_id', 'UNOR level 1 adalah akar dan tidak boleh memiliki UNOR induk.');
                }

                return;
            }

            if (! empty($parentId)) {
                $parent = Unor::query()->select(['level'])->find($parentId);
                if ($parent && (int) $parent->level !== $level - 1) {
                    $validator->errors()->add('parent_id', 'UNOR induk harus memiliki level '.($level - 1).'.');
                }
            }
        });
    }
}
