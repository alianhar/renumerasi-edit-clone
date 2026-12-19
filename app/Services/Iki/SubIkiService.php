<?php

namespace App\Services\Iki;

use App\Actions\Iki\SkorIki;
use App\Enums\AksiAudit;
use App\Models\Iki;
use App\Models\IkiSistemBukti;
use App\Models\SifatKomponen;
use App\Models\SubIki;
use App\Models\SumberSistem;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Logika bisnis Sub IKI (komponen A/B di bawah satu klaster IKI induk).
 * Menjamin sub IKI selalu mewarisi aktor induk dan jumlah bobot sub <= bobot plafon klaster induk.
 */
class SubIkiService
{
    public const BATAS_BARIS = 2000;

    private const AUDIT_KOLOM = [
        'iki_id', 'kode', 'klaster', 'kriteria', 'bobot', 'sifat_komponen_id',
        'label_pengukuran_1', 'deskripsi_pengukuran_1', 'skor_pengukuran_1',
        'label_pengukuran_2', 'deskripsi_pengukuran_2', 'skor_pengukuran_2',
        'label_pengukuran_3', 'deskripsi_pengukuran_3', 'skor_pengukuran_3',
    ];

    public function __construct(
        private readonly AuditLogger $audit,
        private readonly SkorIki $skor,
    ) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function daftarBaris(Iki $iki): array
    {
        return SubIki::query()
            ->where('iki_id', $iki->getKey())
            ->select([
                'id', 'iki_id', 'kode', 'klaster', 'kriteria', 'bobot', 'aktor', 'sifat_komponen_id',
                'label_pengukuran_1', 'deskripsi_pengukuran_1', 'nilai_pengukuran_1_min', 'nilai_pengukuran_1_max', 'skor_pengukuran_1',
                'label_pengukuran_2', 'deskripsi_pengukuran_2', 'nilai_pengukuran_2_min', 'nilai_pengukuran_2_max', 'skor_pengukuran_2',
                'label_pengukuran_3', 'deskripsi_pengukuran_3', 'nilai_pengukuran_3_min', 'nilai_pengukuran_3_max', 'skor_pengukuran_3',
                'updated_at',
            ])
            ->with([
                'sifatKomponen:id,nama_komponen',
                'sistemBukti.sumberSistem:id,nama',
            ])
            ->orderBy('kode')
            ->limit(self::BATAS_BARIS)
            ->get()
            ->map(fn (SubIki $sub) => [
                'id' => $sub->id,
                'kode' => $sub->kode,
                'klaster' => $sub->klaster,
                'kriteria' => $sub->kriteria,
                'bobot' => $sub->bobot,
                'sifat_komponen_id' => $sub->sifat_komponen_id,
                'sifat_komponen' => $sub->sifatKomponen?->nama_komponen,
                'label_pengukuran_1' => $sub->label_pengukuran_1,
                'deskripsi_pengukuran_1' => $sub->deskripsi_pengukuran_1,
                'nilai_pengukuran_1_min' => $sub->nilai_pengukuran_1_min,
                'nilai_pengukuran_1_max' => $sub->nilai_pengukuran_1_max,
                'skor_pengukuran_1' => $sub->skor_pengukuran_1,
                'label_pengukuran_2' => $sub->label_pengukuran_2,
                'deskripsi_pengukuran_2' => $sub->deskripsi_pengukuran_2,
                'nilai_pengukuran_2_min' => $sub->nilai_pengukuran_2_min,
                'nilai_pengukuran_2_max' => $sub->nilai_pengukuran_2_max,
                'skor_pengukuran_2' => $sub->skor_pengukuran_2,
                'label_pengukuran_3' => $sub->label_pengukuran_3,
                'deskripsi_pengukuran_3' => $sub->deskripsi_pengukuran_3,
                'nilai_pengukuran_3_min' => $sub->nilai_pengukuran_3_min,
                'nilai_pengukuran_3_max' => $sub->nilai_pengukuran_3_max,
                'skor_pengukuran_3' => $sub->skor_pengukuran_3,
                'jumlah_tier' => count($this->skor->tierItem($sub)),
                'sumber_sistem_ids' => $sub->sistemBukti->pluck('sumber_sistem_id')->all(),
                'sistem_bukti' => $sub->sistemBukti
                    ->map(fn (IkiSistemBukti $sb) => $sb->sumberSistem?->nama)
                    ->filter()
                    ->sort()
                    ->values()
                    ->all(),
                'updated_at' => $sub->updated_at?->toJSON(),
            ])
            ->all();
    }

    /**
     * @return array{sifat: Collection<int, SifatKomponen>, sumber: Collection<int, SumberSistem>}
     */
    public function opsiModal(): array
    {
        return [
            'sifat' => SifatKomponen::query()->orderBy('nama_komponen')->get(['id', 'nama_komponen']),
            'sumber' => SumberSistem::query()->orderBy('nama')->get(['id', 'nama']),
        ];
    }

    /**
     * Hitung kode Sub IKI berikutnya dari prefix klaster induk + suffix huruf (A, B, C, ...),
     * termasuk yang pernah dihapus agar tidak bentrok unique(iki_id, kode).
     */
    public function kodeBerikutnya(Iki $induk): string
    {
        $prefix = (string) $induk->kode;
        $pola = '/^'.preg_quote($prefix, '/').'([A-Z])$/i';
        $dipakai = [];

        foreach (SubIki::withTrashed()->where('iki_id', $induk->getKey())->pluck('kode') as $kode) {
            if (preg_match($pola, (string) $kode, $m)) {
                $dipakai[strtoupper($m[1])] = true;
            }
        }

        foreach (range('A', 'Z') as $huruf) {
            if (! isset($dipakai[$huruf])) {
                return $prefix.$huruf;
            }
        }

        return $prefix.(count($dipakai) + 1);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function simpan(Iki $iki, array $data): SubIki
    {
        return DB::transaction(function () use ($iki, $data): SubIki {
            $induk = Iki::query()->whereKey($iki->getKey())->lockForUpdate()->firstOrFail();

            if (! $induk->aktor?->mendukungSub()) {
                throw ValidationException::withMessages([
                    'parent_iki_id' => "Kategori {$induk->aktor?->label()} tidak menggunakan Sub IKI.",
                ]);
            }

            $this->pastikanKuotaBobot($induk, (float) $data['bobot']);

            $sub = SubIki::create([
                'iki_id' => $induk->getKey(),
                'aktor' => $induk->aktor,
                'kode' => $this->kodeBerikutnya($induk),
                ...$this->atribut($data),
            ]);

            $this->terapkanSistemBukti($induk, $sub, $data['sumber_sistem_ids'] ?? []);
            $this->audit->catat(AksiAudit::Create, $sub, sesudah: $sub->only(self::AUDIT_KOLOM));

            return $sub;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function ubah(Iki $iki, SubIki $subIki, array $data): SubIki
    {
        return DB::transaction(function () use ($iki, $subIki, $data): SubIki {
            $induk = Iki::query()->whereKey($iki->getKey())->lockForUpdate()->firstOrFail();

            if (! $induk->aktor?->mendukungSub()) {
                throw ValidationException::withMessages([
                    'parent_iki_id' => "Kategori {$induk->aktor?->label()} tidak menggunakan Sub IKI.",
                ]);
            }

            $sub = SubIki::query()->whereKey($subIki->getKey())->lockForUpdate()->firstOrFail();

            if (! $sub->updated_at->equalTo(Carbon::parse($data['updated_at']))) {
                throw new ConflictHttpException('Data Sub IKI ini sudah diubah pengguna lain. Daftar akan dimuat ulang; silakan ulangi perubahan Anda.');
            }

            $this->pastikanKuotaBobot($induk, (float) $data['bobot'], $sub->getKey());

            $sebelum = $sub->only(self::AUDIT_KOLOM);
            $sub->update([
                'aktor' => $induk->aktor,
                ...$this->atribut($data),
            ]);

            $this->terapkanSistemBukti($induk, $sub, $data['sumber_sistem_ids'] ?? []);
            $this->audit->catat(AksiAudit::Update, $sub, $sebelum, $sub->refresh()->only(self::AUDIT_KOLOM));

            return $sub;
        });
    }

    public function hapus(SubIki $subIki): void
    {
        DB::transaction(function () use ($subIki): void {
            $sub = SubIki::query()->whereKey($subIki->getKey())->lockForUpdate()->firstOrFail();
            $sebelum = $sub->only(self::AUDIT_KOLOM);
            $sub->delete();
            $this->audit->catat(AksiAudit::Delete, $sub, sebelum: $sebelum);
        });
    }

    private function pastikanKuotaBobot(Iki $induk, float $bobotBaru, ?string $kecualiSubId = null): void
    {
        $plafon = round((float) ($induk->bobot ?? 0), 2);
        $sudahDipakai = round((float) SubIki::query()
            ->where('iki_id', $induk->getKey())
            ->when($kecualiSubId !== null, fn ($q) => $q->whereKeyNot($kecualiSubId))
            ->sum('bobot'), 2);

        $total = round($sudahDipakai + $bobotBaru, 2);
        if ($total > $plafon) {
            $sisa = max(0.0, round($plafon - $sudahDipakai, 2));
            throw ValidationException::withMessages([
                'bobot' => "Total bobot Sub IKI ({$total}%) melebihi plafon klaster {$induk->kode} ({$plafon}%). Sisa bobot tersedia: {$sisa}%.",
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function atribut(array $data): array
    {
        $dasar = [
            'klaster' => $data['klaster'],
            'kriteria' => $data['kriteria'],
            'bobot' => $data['bobot'],
            'sifat_komponen_id' => $data['sifat_komponen_id'] ?? null,
        ];

        foreach ([1, 2, 3] as $n) {
            $dasar["label_pengukuran_{$n}"] = $data["label_pengukuran_{$n}"] ?? null;
            $dasar["deskripsi_pengukuran_{$n}"] = array_key_exists("deskripsi_pengukuran_{$n}", $data)
                ? $data["deskripsi_pengukuran_{$n}"]
                : ($data["label_pengukuran_{$n}"] ?? null);
            $dasar["nilai_pengukuran_{$n}_min"] = $data["nilai_pengukuran_{$n}_min"] ?? null;
            $dasar["nilai_pengukuran_{$n}_max"] = $data["nilai_pengukuran_{$n}_max"] ?? null;
            $dasar["skor_pengukuran_{$n}"] = $data["skor_pengukuran_{$n}"] ?? null;
        }

        return $dasar;
    }

    /**
     * @param  list<string>  $sumberIds
     */
    private function terapkanSistemBukti(Iki $induk, SubIki $sub, array $sumberIds): void
    {
        $diinginkan = collect($sumberIds)->unique()->values();
        $ada = IkiSistemBukti::query()
            ->where('sub_iki_id', $sub->getKey())
            ->get(['id', 'sumber_sistem_id']);

        $buang = $ada->whereNotIn('sumber_sistem_id', $diinginkan->all())->pluck('id')->all();
        if ($buang !== []) {
            IkiSistemBukti::query()->whereKey($buang)->delete();
        }

        $waktu = now();
        $baru = [];
        foreach ($diinginkan->diff($ada->pluck('sumber_sistem_id')) as $sumberId) {
            $baru[] = [
                'id' => (string) Str::uuid7(),
                'iki_id' => $induk->getKey(),
                'sub_iki_id' => $sub->getKey(),
                'sumber_sistem_id' => $sumberId,
                'created_at' => $waktu,
                'updated_at' => $waktu,
            ];
        }
        if ($baru !== []) {
            IkiSistemBukti::query()->insert($baru);
        }
    }
}
