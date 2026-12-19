<?php

namespace App\Http\Requests\Kepegawaian;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class SimpanRiwayatPangkatRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('admin');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'pangkat_golongan_id' => ['required', 'uuid', 'exists:pangkat_golongan,id'],
            'tmt_mulai' => ['required', 'date'],
            'tmt_selesai' => ['nullable', 'date', 'after_or_equal:tmt_mulai'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
