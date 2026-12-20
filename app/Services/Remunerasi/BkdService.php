<?php

namespace App\Services\Remunerasi;

use App\Actions\Bkd\HitungStatusBkd;
use App\Enums\AksiAudit;
use App\Enums\KlasifikasiDosen;
use App\Models\AppSetting;
use App\Models\BkdSemester;
use App\Models\ProfilePegawai;
use App\Models\TahunAnggaran;
use App\Services\AuditLogger;
use App\Services\TahunAnggaranAktif;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class BkdService
{
    public const BATAS_BARIS = 2000;

    private const AUDIT_KOLOM = [
        'profile_pegawai_id', 'tahun_anggaran_id', 'semester', 'klasifikasi_dosen',
        'sks_pendidikan', 'sks_penelitian', 'sks_pkm', 'sks_penunjang', 'total_sks',
        'status', 'ketentuan_snapshot',
    ];

    public function __construct(
        private readonly TahunAnggaranAktif $tahunAktif,
        private readonly AuditLogger $audit,
        private readonly HitungStatusBkd $hitungBkd,
    ) {}

    /** @return array{tahun: ?int, konfigurasi: array<string, string>|null} */
    public function informasi(): array
    {
        $tahun = $this->tahunAktif->terpilih();
        $setting = AppSetting::query()->where('setting_key', AppSetting::GLOBAL_KEY)->first();

        return [
            'tahun' => $tahun?->tahun,
            'konfigurasi' => $setting ? HitungStatusBkd::ambang($setting) : null,
        ];
    }

    /** @return array{rows: Collection<int, array<string, mixed>>, terpotong: bool} */
    public function daftar(): array
    {
        $tahun = $this->tahunAktif->terpilih();
        $rows = new Collection;

        if ($tahun) {
            $rows = BkdSemester::query()
                ->where('tahun_anggaran_id', $tahun->id)
                ->with(['profilePegawai' => fn ($query) => $query->withTrashed()->select(['id', 'nama', 'nip'])])
                ->select([
                    'id', 'profile_pegawai_id', 'tahun_anggaran_id', 'semester', 'klasifikasi_dosen',
                    'sks_pendidikan', 'sks_penelitian', 'sks_pkm', 'sks_penunjang',
                    'total_sks', 'status', 'updated_at',
                ])
                ->orderByDesc('semester')
                ->orderBy('profile_pegawai_id')
                ->limit(self::BATAS_BARIS)
                ->get()
                ->map(fn (BkdSemester $record): array => [
                    'id' => $record->id,
                    'profile_pegawai_id' => $record->profile_pegawai_id,
                    'nama_pegawai' => $record->profilePegawai?->nama ?? 'Profil pegawai tidak aktif',
                    'nip' => $record->profilePegawai?->nip ?? '',
                    'tahun_anggaran_id' => $record->tahun_anggaran_id,
                    'semester' => $record->semester,
                    'klasifikasi_dosen' => $record->klasifikasi_dosen->value,
                    'klasifikasi_label' => $record->klasifikasi_dosen->label(),
                    'sks_pendidikan' => $record->sks_pendidikan,
                    'sks_penelitian' => $record->sks_penelitian,
                    'sks_pkm' => $record->sks_pkm,
                    'sks_penunjang' => $record->sks_penunjang,
                    'total_sks' => $record->total_sks,
                    'status' => $record->status->value,
                    'status_label' => $record->status->label(),
                    'updated_at' => $record->updated_at?->toJSON(),
                ]);
        }

        return ['rows' => $rows, 'terpotong' => $rows->count() >= self::BATAS_BARIS];
    }

    /** @return Collection<int, array<string, mixed>> */
    public function daftarDosen(): Collection
    {
        return ProfilePegawai::query()
            ->whereHas('kategoriPegawai', fn ($query) => $query->where('nama', 'Dosen'))
            ->with([
                'jabatan:id,nama_jabatan,grade_remunerasi_id,jv',
                'jabatan.gradeRemunerasi:id,nama',
            ])
            ->select(['id', 'nama', 'nip', 'jabatan_id'])
            ->orderBy('nama')
            ->limit(self::BATAS_BARIS)
            ->get()
            ->map(fn (ProfilePegawai $pegawai): array => [
                'id' => $pegawai->id,
                'nama' => $pegawai->namaBergelar(),
                'nip' => $pegawai->nip,
                'jabatan_id' => $pegawai->jabatan?->id,
                'nama_jabatan' => $pegawai->jabatan?->nama_jabatan,
                'grade' => $pegawai->jabatan?->gradeRemunerasi?->nama,
                'nilai_jv' => $pegawai->jabatan?->jv,
            ]);
    }

    public function simpan(?BkdSemester $record, array $data): BkdSemester
    {
        $tahun = $this->tahunAktif->terpilih();

        if (! $tahun) {
            throw ValidationException::withMessages([
                'tahun_anggaran' => 'Pilih tahun anggaran sebelum mencatat BKD.',
            ]);
        }

        try {
            return DB::transaction(function () use ($record, $data, $tahun): BkdSemester {
                $setting = AppSetting::query()
                    ->where('setting_key', AppSetting::GLOBAL_KEY)
                    ->lockForUpdate()
                    ->firstOrFail();
                $pegawai = ProfilePegawai::query()
                    ->whereKey($data['profile_pegawai_id'])
                    ->whereHas('kategoriPegawai', fn ($query) => $query->where('nama', 'Dosen'))
                    ->first();

                if (! $pegawai) {
                    throw ValidationException::withMessages([
                        'profile_pegawai_id' => 'Catatan BKD hanya dapat dibuat untuk pegawai berkategori Dosen.',
                    ]);
                }

                $item = $record
                    ? BkdSemester::query()->whereKey($record->getKey())->lockForUpdate()->firstOrFail()
                    : new BkdSemester;

                if ($record && ! $item->updated_at->equalTo(Carbon::parse($data['updated_at']))) {
                    throw new ConflictHttpException('Catatan BKD sudah diubah pengguna lain. Muat ulang sebelum mencoba lagi.');
                }

                if ($record && $item->tahun_anggaran_id !== $tahun->id) {
                    throw ValidationException::withMessages([
                        'tahun_anggaran' => 'Catatan BKD hanya dapat diubah pada tahun anggaran yang sedang dipilih.',
                    ]);
                }

                $input = [
                    'sks_pendidikan' => $data['sks_pendidikan'],
                    'sks_penelitian' => $data['sks_penelitian'],
                    'sks_pkm' => $data['sks_pkm'],
                    'sks_penunjang' => $data['sks_penunjang'],
                ];
                $snapshot = HitungStatusBkd::ambang($setting);
                $hasil = $this->hitungBkd->hitung(
                    KlasifikasiDosen::from($data['klasifikasi_dosen']),
                    $input,
                    $snapshot,
                );
                $total = $hasil['total_sks'];
                $status = $hasil['status'];
                $sebelum = $record ? $item->only(self::AUDIT_KOLOM) : [];
                $item->fill([
                    'profile_pegawai_id' => $pegawai->id,
                    'tahun_anggaran_id' => $tahun->id,
                    'semester' => (int) $data['semester'],
                    'klasifikasi_dosen' => $data['klasifikasi_dosen'],
                    ...$input,
                    'total_sks' => $total,
                    'status' => $status->value,
                    'ketentuan_snapshot' => $snapshot,
                ]);
                $item->save();
                $this->audit->catat(
                    $record ? AksiAudit::Update : AksiAudit::Create,
                    $item,
                    $sebelum,
                    $item->only(self::AUDIT_KOLOM),
                );

                return $item;
            });
        } catch (QueryException $exception) {
            $message = strtolower($exception->getMessage());
            if (str_contains($message, 'unique constraint')
                || str_contains($message, 'duplicate entry')
                || str_contains($message, 'duplicate key')) {
                throw ValidationException::withMessages([
                    'profile_pegawai_id' => 'Catatan untuk dosen, tahun, dan semester ini sudah ada.',
                ]);
            }

            throw $exception;
        }
    }
}
