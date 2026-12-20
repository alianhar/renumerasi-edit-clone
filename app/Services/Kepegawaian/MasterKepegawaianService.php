<?php

namespace App\Services\Kepegawaian;

use App\Enums\AksiAudit;
use App\Models\JenisKepegawaian;
use App\Models\KategoriPegawai;
use App\Models\PangkatGolongan;
use App\Models\Unor;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class MasterKepegawaianService
{
    public const BATAS_BARIS = 2000;

    public function __construct(private readonly AuditLogger $audit) {}

    // --- PANGKAT GOLONGAN ---

    /** @return Collection<int, PangkatGolongan> */
    public function daftarPangkat(): Collection
    {
        return PangkatGolongan::query()
            ->select(['id', 'kode', 'nama_pangkat', 'updated_at'])
            ->withCount(['pegawai', 'riwayatPangkat'])
            ->orderBy('kode')
            ->limit(self::BATAS_BARIS)
            ->get();
    }

    /** @param array<string, mixed> $data */
    public function simpanPangkat(array $data): PangkatGolongan
    {
        return DB::transaction(function () use ($data): PangkatGolongan {
            $item = PangkatGolongan::query()->create(collect($data)->except('updated_at')->all());
            $this->audit->catat(AksiAudit::Create, $item, [], $item->only(['kode', 'nama_pangkat']));

            return $item;
        });
    }

    /** @param array<string, mixed> $data */
    public function ubahPangkat(PangkatGolongan $item, array $data): PangkatGolongan
    {
        $this->cekBentrok($item->updated_at?->toJSON(), $data['updated_at'] ?? null);

        return DB::transaction(function () use ($item, $data): PangkatGolongan {
            $sebelum = $item->only(['kode', 'nama_pangkat']);
            $item->update(collect($data)->except('updated_at')->all());
            $this->audit->catat(AksiAudit::Update, $item, $sebelum, $item->only(['kode', 'nama_pangkat']));

            return $item;
        });
    }

    public function hapusPangkat(PangkatGolongan $item): void
    {
        DB::transaction(function () use ($item): void {
            $terkunci = PangkatGolongan::query()->whereKey($item->getKey())->lockForUpdate()->firstOrFail();
            $this->hapusItemPangkat($terkunci);
        });
    }

    /**
     * Hapus banyak (soft delete) dalam satu transaksi. Bila salah satu masih dipakai pegawai/riwayat, semua dibatalkan.
     *
     * @param  array<int, string>  $ids
     */
    public function hapusBanyakPangkat(array $ids): int
    {
        $ids = array_values(array_unique($ids));

        return DB::transaction(function () use ($ids): int {
            $daftar = PangkatGolongan::query()->whereKey($ids)->lockForUpdate()->get();

            if ($daftar->count() !== count($ids)) {
                throw ValidationException::withMessages([
                    'ids' => 'Sebagian data yang dipilih tidak ditemukan atau sudah dihapus. Muat ulang daftar lalu coba lagi.',
                ]);
            }

            foreach ($daftar as $item) {
                $this->hapusItemPangkat($item);
            }

            return $daftar->count();
        });
    }

    private function hapusItemPangkat(PangkatGolongan $item): void
    {
        $terpakai = $item->pegawai()->count() + $item->riwayatPangkat()->count();
        if ($terpakai > 0) {
            throw ValidationException::withMessages(['pangkat' => "Pangkat/golongan ini masih dipakai oleh {$terpakai} data pegawai/riwayat."]);
        }

        $sebelum = $item->only(['kode', 'nama_pangkat']);
        $item->delete();
        $this->audit->catat(AksiAudit::Delete, $item, $sebelum, []);
    }

    // --- UNOR (SELF-REFERENCING TREE) ---

    /** @return Collection<int, Unor> */
    public function daftarUnor(): Collection
    {
        return Unor::query()
            ->select(['id', 'kode', 'nama', 'jenis_unor', 'level', 'parent_id', 'updated_at'])
            ->with(['parent:id,kode,nama'])
            ->withCount(['children', 'pegawai'])
            ->orderBy('level')
            ->orderBy('kode')
            ->limit(self::BATAS_BARIS)
            ->get();
    }

    /**
     * Merakit pohon UNOR rekursif dari parent_id dalam 1 query untuk Org Chart ApexTree.
     *
     * @return array<string, mixed>|null
     */
    public function pohonUnor(): ?array
    {
        $semua = Unor::query()
            ->select(['id', 'kode', 'nama', 'jenis_unor', 'level', 'parent_id'])
            ->withCount('pegawai')
            ->orderBy('level')
            ->orderBy('kode')
            ->limit(self::BATAS_BARIS)
            ->get();

        if ($semua->isEmpty()) {
            return null;
        }

        $byParent = $semua->groupBy(fn (Unor $u) => $u->parent_id ?? '__ROOT__');

        $bangun = function (Unor $node) use (&$bangun, $byParent): array {
            $anak = ($byParent->get($node->id) ?? collect())->map(fn (Unor $c) => $bangun($c))->values()->all();
            $payload = [
                'id' => $node->id,
                'data' => [
                    'kode' => $node->kode,
                    'nama' => $node->nama,
                    'jenis_unor' => $node->jenis_unor,
                    'level' => $node->level,
                    'jumlah_pegawai' => (int) $node->pegawai_count,
                ],
                'options' => [
                    'nodeBGColor' => $node->level <= 2 ? '#EEF2FF' : '#FFFFFF',
                    'nodeBGColorHover' => '#E0E7FF',
                ],
            ];
            if ($anak !== []) {
                $payload['children'] = $anak;
            }

            return $payload;
        };

        $root = ($byParent->get('__ROOT__') ?? collect())->first() ?? $semua->first();

        return $bangun($root);
    }

    /** @param array<string, mixed> $data */
    public function simpanUnor(array $data): Unor
    {
        return DB::transaction(function () use ($data): Unor {
            $item = Unor::query()->create(collect($data)->except('updated_at')->all());
            $this->audit->catat(AksiAudit::Create, $item, [], $item->only(['kode', 'nama', 'jenis_unor', 'level', 'parent_id']));

            return $item;
        });
    }

    /** @param array<string, mixed> $data */
    public function ubahUnor(Unor $item, array $data): Unor
    {
        $this->cekBentrok($item->updated_at?->toJSON(), $data['updated_at'] ?? null);

        return DB::transaction(function () use ($item, $data): Unor {
            $kolom = ['kode', 'nama', 'jenis_unor', 'level', 'parent_id'];
            $sebelum = $item->only($kolom);
            $item->update(collect($data)->except('updated_at')->all());
            $this->audit->catat(AksiAudit::Update, $item, $sebelum, $item->only($kolom));

            return $item;
        });
    }

    public function hapusUnor(Unor $item): void
    {
        $anak = $item->children()->count();
        if ($anak > 0) {
            throw ValidationException::withMessages(['unor' => "UNOR ini masih menjadi induk bagi {$anak} unit bawahan."]);
        }

        $pegawai = $item->pegawai()->count();
        if ($pegawai > 0) {
            throw ValidationException::withMessages(['unor' => "UNOR ini masih dipakai oleh {$pegawai} pegawai."]);
        }

        DB::transaction(function () use ($item): void {
            $sebelum = $item->only(['kode', 'nama', 'jenis_unor', 'level']);
            $item->delete();
            $this->audit->catat(AksiAudit::Delete, $item, $sebelum, []);
        });
    }

    // --- JENIS KEPEGAWAIAN ---

    /** @return Collection<int, JenisKepegawaian> */
    public function daftarJenis(): Collection
    {
        return JenisKepegawaian::query()
            ->select(['id', 'nama', 'updated_at'])
            ->withCount('pegawai')
            ->orderBy('nama')
            ->limit(self::BATAS_BARIS)
            ->get();
    }

    /** @param array<string, mixed> $data */
    public function simpanJenis(array $data): JenisKepegawaian
    {
        return DB::transaction(function () use ($data): JenisKepegawaian {
            $item = JenisKepegawaian::query()->create(['nama' => $data['nama']]);
            $this->audit->catat(AksiAudit::Create, $item, [], $item->only(['nama']));

            return $item;
        });
    }

    /** @param array<string, mixed> $data */
    public function ubahJenis(JenisKepegawaian $item, array $data): JenisKepegawaian
    {
        $this->cekBentrok($item->updated_at?->toJSON(), $data['updated_at'] ?? null);

        return DB::transaction(function () use ($item, $data): JenisKepegawaian {
            $sebelum = $item->only(['nama']);
            $item->update(['nama' => $data['nama']]);
            $this->audit->catat(AksiAudit::Update, $item, $sebelum, $item->only(['nama']));

            return $item;
        });
    }

    public function hapusJenis(JenisKepegawaian $item): void
    {
        $terpakai = $item->pegawai()->count();
        if ($terpakai > 0) {
            throw ValidationException::withMessages(['jenis' => "Jenis kepegawaian ini masih dipakai oleh {$terpakai} pegawai."]);
        }

        DB::transaction(function () use ($item): void {
            $sebelum = $item->only(['nama']);
            $item->delete();
            $this->audit->catat(AksiAudit::Delete, $item, $sebelum, []);
        });
    }

    // --- KATEGORI PEGAWAI ---

    /** @return Collection<int, KategoriPegawai> */
    public function daftarKategori(): Collection
    {
        return KategoriPegawai::query()
            ->select(['id', 'nama', 'updated_at'])
            ->withCount('pegawai')
            ->orderBy('nama')
            ->limit(self::BATAS_BARIS)
            ->get();
    }

    /** @param array<string, mixed> $data */
    public function simpanKategori(array $data): KategoriPegawai
    {
        return DB::transaction(function () use ($data): KategoriPegawai {
            $item = KategoriPegawai::query()->create(['nama' => $data['nama']]);
            $this->audit->catat(AksiAudit::Create, $item, [], $item->only(['nama']));

            return $item;
        });
    }

    /** @param array<string, mixed> $data */
    public function ubahKategori(KategoriPegawai $item, array $data): KategoriPegawai
    {
        $this->cekBentrok($item->updated_at?->toJSON(), $data['updated_at'] ?? null);

        return DB::transaction(function () use ($item, $data): KategoriPegawai {
            $sebelum = $item->only(['nama']);
            $item->update(['nama' => $data['nama']]);
            $this->audit->catat(AksiAudit::Update, $item, $sebelum, $item->only(['nama']));

            return $item;
        });
    }

    public function hapusKategori(KategoriPegawai $item): void
    {
        $terpakai = $item->pegawai()->count();
        if ($terpakai > 0) {
            throw ValidationException::withMessages(['kategori' => "Kategori pegawai ini masih dipakai oleh {$terpakai} pegawai."]);
        }

        DB::transaction(function () use ($item): void {
            $sebelum = $item->only(['nama']);
            $item->delete();
            $this->audit->catat(AksiAudit::Delete, $item, $sebelum, []);
        });
    }

    private function cekBentrok(?string $aktual, ?string $dikirim): void
    {
        if (! empty($dikirim) && $aktual !== $dikirim) {
            throw new ConflictHttpException('Data sudah diubah pengguna lain. Muat ulang halaman lalu coba lagi.');
        }
    }
}
