<?php

namespace App\Http\Requests\Pengguna;

use App\Models\AuditLog;
use App\Services\Pengguna\RiwayatAktivitasService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Validasi filter Riwayat Aktivitas (ENGINEERING.md §5):
 * wajib rentang tanggal (default 30 hari, maksimal 90 hari), whitelist aksi & tabel entitas.
 */
class FilterRiwayatAktivitasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('viewAny', AuditLog::class);
    }

    protected function prepareForValidation(): void
    {
        $hariIni = now()->toDateString();
        $defaultDari = now()->subDays(RiwayatAktivitasService::RENTANG_DEFAULT_HARI - 1)->toDateString();

        $this->merge([
            'dari' => $this->filled('dari') ? trim((string) $this->input('dari')) : $defaultDari,
            'sampai' => $this->filled('sampai') ? trim((string) $this->input('sampai')) : $hariIni,
            'aksi' => $this->filled('aksi') ? trim((string) $this->input('aksi')) : null,
            'entitas_tabel' => $this->filled('entitas_tabel') ? trim((string) $this->input('entitas_tabel')) : null,
            'user_id' => $this->filled('user_id') ? trim((string) $this->input('user_id')) : null,
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'dari' => ['required', 'date_format:Y-m-d'],
            'sampai' => ['required', 'date_format:Y-m-d', 'after_or_equal:dari'],
            'aksi' => ['nullable', Rule::in(RiwayatAktivitasService::AKSI_AKTIVITAS)],
            'entitas_tabel' => ['nullable', Rule::in(array_keys(RiwayatAktivitasService::LABEL_ENTITAS))],
            'user_id' => ['nullable', 'uuid'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['dari', 'sampai'])) {
                    return;
                }

                $dari = Carbon::createFromFormat('Y-m-d', (string) $this->input('dari'))->startOfDay();
                $sampai = Carbon::createFromFormat('Y-m-d', (string) $this->input('sampai'))->startOfDay();
                $selisihHari = $dari->diffInDays($sampai) + 1;

                if ($selisihHari > RiwayatAktivitasService::RENTANG_MAKS_HARI) {
                    $validator->errors()->add(
                        'sampai',
                        'Rentang tanggal maksimal '.RiwayatAktivitasService::RENTANG_MAKS_HARI.' hari per permintaan agar tampilan tetap cepat.',
                    );
                }
            },
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'dari.required' => 'Tanggal mulai wajib diisi.',
            'dari.date_format' => 'Format tanggal mulai tidak valid.',
            'sampai.required' => 'Tanggal selesai wajib diisi.',
            'sampai.date_format' => 'Format tanggal selesai tidak valid.',
            'sampai.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
            'aksi.Illuminate\Validation\Rules\Enum' => 'Jenis aktivitas yang dipilih tidak dikenal.',
            'entitas_tabel.in' => 'Jenis data yang dipilih tidak dikenal.',
            'user_id.uuid' => 'Pilihan pengguna tidak valid.',
        ];
    }
}
