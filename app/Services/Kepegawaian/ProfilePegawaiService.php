<?php

namespace App\Services\Kepegawaian;

use App\Enums\AksiAudit;
use App\Models\ProfilePegawai;
use App\Models\RiwayatJabatan;
use App\Models\RiwayatPangkatGolongan;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class ProfilePegawaiService
{
    public const BATAS_BARIS = 2000;

    private const AUDIT_KOLOM = [
        'nip', 'nama', 'unor_id', 'jabatan_id', 'pangkat_golongan_id',
        'jenis_kepegawaian_id', 'kategori_pegawai_id', 'unit_kerja_id', 'atasan_id',
    ];

    public function __construct(private readonly AuditLogger $audit) {}

    /** @return Collection<int, ProfilePegawai> */
    public function daftar(?string $unorId = null, ?string $kategoriId = null): Collection
    {
        return ProfilePegawai::query()
            ->select([
                'id', 'user_id', 'unor_id', 'jabatan_id', 'pangkat_golongan_id',
                'jenis_kepegawaian_id', 'kategori_pegawai_id', 'unit_kerja_id', 'atasan_id',
                'nip', 'nama', 'instansi', 'gelar_depan', 'gelar_belakang', 'tempat_lahir',
                'tanggal_lahir', 'jenis_kelamin', 'tmt_cpns', 'tmt_pns', 'updated_at',
            ])
            ->with([
                'unor:id,kode,nama',
                'jabatan:id,nama_jabatan',
                'pangkatGolongan:id,kode,nama_pangkat',
                'jenisKepegawaian:id,nama',
                'kategoriPegawai:id,nama',
                'unitKerja:id,sub_komponen,nama_unit',
                'atasan:id,nip,nama,gelar_depan,gelar_belakang',
            ])
            ->when($unorId, fn ($q) => $q->where('unor_id', $unorId))
            ->when($kategoriId, fn ($q) => $q->where('kategori_pegawai_id', $kategoriId))
            ->orderBy('nama')
            ->limit(self::BATAS_BARIS)
            ->get();
    }

    /** @param array<string, mixed> $data */
    public function simpan(array $data): ProfilePegawai
    {
        return DB::transaction(function () use ($data): ProfilePegawai {
            $pegawai = ProfilePegawai::query()->create(collect($data)->except('updated_at')->all());
            $this->audit->catat(AksiAudit::Create, $pegawai, [], $pegawai->only(self::AUDIT_KOLOM));

            return $pegawai;
        });
    }

    /** @param array<string, mixed> $data */
    public function ubah(ProfilePegawai $pegawai, array $data): ProfilePegawai
    {
        if (! empty($data['updated_at']) && $pegawai->updated_at?->toJSON() !== $data['updated_at']) {
            throw new ConflictHttpException('Data pegawai sudah diubah pengguna lain. Muat ulang halaman lalu coba lagi.');
        }

        return DB::transaction(function () use ($pegawai, $data): ProfilePegawai {
            $sebelum = $pegawai->only(self::AUDIT_KOLOM);
            $pegawai->update(collect($data)->except('updated_at')->all());
            $this->audit->catat(AksiAudit::Update, $pegawai, $sebelum, $pegawai->only(self::AUDIT_KOLOM));

            return $pegawai;
        });
    }

    public function hapus(ProfilePegawai $pegawai): void
    {
        $bawahan = $pegawai->bawahan()->count();
        if ($bawahan > 0) {
            throw ValidationException::withMessages([
                'pegawai' => "Pegawai ini masih menjadi atasan langsung bagi {$bawahan} bawahan.",
            ]);
        }

        DB::transaction(function () use ($pegawai): void {
            $sebelum = $pegawai->only(self::AUDIT_KOLOM);
            $pegawai->delete();
            $this->audit->catat(AksiAudit::Delete, $pegawai, $sebelum, []);
        });
    }

    /** @param array<string, mixed> $data */
    public function tambahRiwayatJabatan(ProfilePegawai $pegawai, array $data): RiwayatJabatan
    {
        return DB::transaction(function () use ($pegawai, $data): RiwayatJabatan {
            $isActive = (bool) ($data['is_active'] ?? false);

            if ($isActive) {
                RiwayatJabatan::query()
                    ->where('profile_pegawai_id', $pegawai->id)
                    ->where('is_active', true)
                    ->update(['is_active' => false]);

                $pegawai->update(['jabatan_id' => $data['jabatan_id']]);
            }

            $riwayat = RiwayatJabatan::query()->create([
                'profile_pegawai_id' => $pegawai->id,
                'jabatan_id' => $data['jabatan_id'],
                'tmt_mulai' => $data['tmt_mulai'],
                'tmt_selesai' => $data['tmt_selesai'] ?? null,
                'is_active' => $isActive,
            ]);

            $this->audit->catat(AksiAudit::Create, $riwayat, [], $riwayat->only(['profile_pegawai_id', 'jabatan_id', 'tmt_mulai', 'is_active']));

            return $riwayat;
        });
    }

    public function hapusRiwayatJabatan(RiwayatJabatan $riwayat): void
    {
        DB::transaction(function () use ($riwayat): void {
            $sebelum = $riwayat->only(['profile_pegawai_id', 'jabatan_id', 'tmt_mulai', 'is_active']);
            $riwayat->delete();
            $this->audit->catat(AksiAudit::Delete, $riwayat, $sebelum, []);
        });
    }

    /** @param array<string, mixed> $data */
    public function tambahRiwayatPangkat(ProfilePegawai $pegawai, array $data): RiwayatPangkatGolongan
    {
        return DB::transaction(function () use ($pegawai, $data): RiwayatPangkatGolongan {
            $isActive = (bool) ($data['is_active'] ?? false);

            if ($isActive) {
                RiwayatPangkatGolongan::query()
                    ->where('profile_pegawai_id', $pegawai->id)
                    ->where('is_active', true)
                    ->update(['is_active' => false]);

                $pegawai->update(['pangkat_golongan_id' => $data['pangkat_golongan_id']]);
            }

            $riwayat = RiwayatPangkatGolongan::query()->create([
                'profile_pegawai_id' => $pegawai->id,
                'pangkat_golongan_id' => $data['pangkat_golongan_id'],
                'tmt_mulai' => $data['tmt_mulai'],
                'tmt_selesai' => $data['tmt_selesai'] ?? null,
                'is_active' => $isActive,
            ]);

            $this->audit->catat(AksiAudit::Create, $riwayat, [], $riwayat->only(['profile_pegawai_id', 'pangkat_golongan_id', 'tmt_mulai', 'is_active']));

            return $riwayat;
        });
    }

    public function hapusRiwayatPangkat(RiwayatPangkatGolongan $riwayat): void
    {
        DB::transaction(function () use ($riwayat): void {
            $sebelum = $riwayat->only(['profile_pegawai_id', 'pangkat_golongan_id', 'tmt_mulai', 'is_active']);
            $riwayat->delete();
            $this->audit->catat(AksiAudit::Delete, $riwayat, $sebelum, []);
        });
    }
}
