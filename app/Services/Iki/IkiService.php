<?php

namespace App\Services\Iki;

use App\Enums\AksiAudit;
use App\Enums\AktorIki;
use App\Models\Iki;
use App\Models\IkiSistemBukti;
use App\Models\Iku;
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
 * Logika bisnis Daftar IKI (klaster Dosen & Tendik), struktur simulasi, dan kalkulasi skor.
 */
class IkiService
{
    public const BATAS_BARIS = 2000;

    private const AUDIT_KOLOM = [
        'aktor', 'kode', 'klaster', 'bobot', 'sifat_komponen_id', 'kriteria',
        'label_pengukuran_1', 'skor_pengukuran_1',
        'label_pengukuran_2', 'skor_pengukuran_2',
        'label_pengukuran_3', 'skor_pengukuran_3',
    ];

    public function __construct(
        private readonly AuditLogger $audit,
        private readonly SkorIki $skor,
        private readonly SubIkiService $subService,
    ) {}

    /**
     * Ringkas daftar kode IKU yang berurutan menjadi rentang per prefix.
     * Contoh: ['IKU.UINSU.01','IKU.UINSU.02','IKU.UINSU.03','IKU.UINSU.05'] => 'IKU.UINSU.01-03 & 05'.
     *
     * @param  array<int, string>  $kodes
     */
    public static function ringkasKodeIku(array $kodes): string
    {
        $berprefix = [];
        $lainnya = [];

        foreach ($kodes as $kode) {
            $teks = trim((string) $kode);
            if ($teks === '') {
                continue;
            }

            if (preg_match('/^(.*?)(\d+)$/', $teks, $m)) {
                $prefix = $m[1];
                $angkaTeks = $m[2];
                $angka = (int) $angkaTeks;

                // Simpan representasi dengan padding paling panjang (mis. 01 alih-alih 1)
                if (! isset($berprefix[$prefix][$angka]) || strlen($angkaTeks) > strlen($berprefix[$prefix][$angka])) {
                    $berprefix[$prefix][$angka] = $angkaTeks;
                }
            } else {
                $lainnya[$teks] = true;
            }
        }

        ksort($berprefix, SORT_STRING);
        $bagian = [];

        foreach ($berprefix as $prefix => $petaAngka) {
            ksort($petaAngka, SORT_NUMERIC);
            $rentang = [];
            $awalAngka = null;
            $akhirAngka = null;
            $awalTeks = '';
            $akhirTeks = '';

            foreach ($petaAngka as $angka => $angkaTeks) {
                if ($awalAngka === null) {
                    $awalAngka = $akhirAngka = $angka;
                    $awalTeks = $akhirTeks = $angkaTeks;

                    continue;
                }

                if ($angka === $akhirAngka + 1) {
                    $akhirAngka = $angka;
                    $akhirTeks = $angkaTeks;
                } else {
                    $rentang[] = $awalAngka === $akhirAngka ? $awalTeks : "{$awalTeks}-{$akhirTeks}";
                    $awalAngka = $akhirAngka = $angka;
                    $awalTeks = $akhirTeks = $angkaTeks;
                }
            }

            if ($awalAngka !== null) {
                $rentang[] = $awalAngka === $akhirAngka ? $awalTeks : "{$awalTeks}-{$akhirTeks}";
            }

            $bagian[] = $prefix.implode(' & ', $rentang);
        }

        if ($lainnya !== []) {
            $daftarLain = array_keys($lainnya);
            sort($daftarLain, SORT_STRING);
            foreach ($daftarLain as $item) {
                $bagian[] = $item;
            }
        }

        return implode(' & ', $bagian);
    }

    /**
     * Baris tabel Daftar IKI siap tampil (klaster mandiri + sub IKI dalam 1 tabel informatif).
     * Seluruh relasi (sifatKomponen, sistemBukti, subIki, iki_iku) dimuat lewat eager loading / 1 batch query.
     *
     * @return array{rows: list<array<string, mixed>>, stats: array<string, mixed>}
     */
    public function daftarTampilan(AktorIki $aktor): array
    {
        $daftar = Iki::query()
            ->where('aktor', $aktor->value)
            ->select([
                'id', 'aktor', 'kode', 'klaster', 'kriteria', 'bobot', 'sifat_komponen_id', 'updated_at',
            ])
            ->with([
                'sifatKomponen:id,nama_komponen',
                'sistemBukti.sumberSistem:id,nama',
                'subIki' => fn ($q) => $q
                    ->select(['id', 'iki_id', 'aktor', 'kode', 'klaster', 'kriteria', 'bobot', 'sifat_komponen_id', 'updated_at'])
                    ->with(['sifatKomponen:id,nama_komponen', 'sistemBukti.sumberSistem:id,nama'])
                    ->orderBy('kode'),
            ])
            ->orderBy('kode')
            ->limit(self::BATAS_BARIS)
            ->get();

        $ikiIds = $daftar->pluck('id')->all();
        $ikuPerIki = $ikiIds === [] ? collect() : DB::table('iki_iku')
            ->join('iku', 'iku.id', '=', 'iki_iku.iku_id')
            ->whereIn('iki_iku.iki_id', $ikiIds)
            ->whereNull('iku.deleted_at')
            ->select(['iki_iku.iki_id', 'iku.kode_iku'])
            ->distinct()
            ->orderBy('iku.kode_iku')
            ->get()
            ->groupBy('iki_id')
            ->map(fn ($g) => $g->pluck('kode_iku')->values()->all());

        $rows = [];
        $semuaKodeIku = [];
        $semuaSistem = [];
        $klasterPills = [];
        $plafonBobot = 0.0;

        foreach ($daftar as $iki) {
            $plafonBobot += (float) ($iki->bobot ?? 0);
            $kodeIku = $ikuPerIki->get($iki->id, []);
            $kodeIkuRingkas = self::ringkasKodeIku($kodeIku);
            foreach ($kodeIku as $k) {
                $semuaKodeIku[$k] = true;
            }

            $subs = $iki->subIki;
            $pillLabel = $subs->isNotEmpty()
                ? $iki->kode.' ('.$subs->pluck('kode')->map(fn (string $c) => preg_replace('/^IKI-/i', '', $c))->implode('/').')'
                : $iki->kode;
            $klasterPills[] = ['kode' => $iki->kode, 'label' => $pillLabel];

            if ($subs->isNotEmpty()) {
                foreach ($subs as $sub) {
                    $bukti = $sub->sistemBukti
                        ->map(fn (IkiSistemBukti $sb) => $sb->sumberSistem?->nama)
                        ->filter()
                        ->unique()
                        ->sort()
                        ->values()
                        ->all();
                    foreach ($bukti as $b) {
                        $semuaSistem[$b] = true;
                    }

                    $rows[] = [
                        'id' => $sub->id,
                        'iki_id' => $iki->id,
                        'is_sub' => true,
                        'mendukung_sub' => $aktor->mendukungSub(),
                        'aktor' => $aktor->value,
                        'klaster_kode' => $iki->kode,
                        'klaster_nama' => $iki->klaster,
                        'klaster_bobot' => round((float) $iki->bobot, 2),
                        'kode' => $sub->kode,
                        'nama' => $sub->klaster,
                        'sifat_komponen' => $sub->sifatKomponen?->nama_komponen ?? $iki->sifatKomponen?->nama_komponen,
                        'kriteria' => $sub->kriteria,
                        'kode_iku' => $kodeIku,
                        'kode_iku_ringkas' => $kodeIkuRingkas,
                        'sistem_bukti' => $bukti,
                        'bobot' => round((float) $sub->bobot, 2),
                        'updated_at' => $sub->updated_at?->toJSON(),
                    ];
                }
            } else {
                $bukti = $iki->sistemBukti
                    ->map(fn (IkiSistemBukti $sb) => $sb->sumberSistem?->nama)
                    ->filter()
                    ->unique()
                    ->sort()
                    ->values()
                    ->all();
                foreach ($bukti as $b) {
                    $semuaSistem[$b] = true;
                }

                $rows[] = [
                    'id' => $iki->id,
                    'iki_id' => $iki->id,
                    'is_sub' => false,
                    'mendukung_sub' => $aktor->mendukungSub(),
                    'aktor' => $aktor->value,
                    'klaster_kode' => $iki->kode,
                    'klaster_nama' => $iki->klaster,
                    'klaster_bobot' => round((float) $iki->bobot, 2),
                    'kode' => $iki->kode,
                    'nama' => $iki->klaster,
                    'sifat_komponen' => $iki->sifatKomponen?->nama_komponen,
                    'kriteria' => $iki->kriteria,
                    'kode_iku' => $kodeIku,
                    'kode_iku_ringkas' => $kodeIkuRingkas,
                    'sistem_bukti' => $bukti,
                    'bobot' => round((float) $iki->bobot, 2),
                    'updated_at' => $iki->updated_at?->toJSON(),
                ];
            }
        }

        $daftarSistem = array_keys($semuaSistem);
        sort($daftarSistem);

        return [
            'rows' => $rows,
            'stats' => [
                'aktor' => $aktor->value,
                'aktor_label' => $aktor->label(),
                'plafon_bobot' => round($plafonBobot, 2),
                'jumlah_klaster' => $daftar->count(),
                'jumlah_komponen' => count($rows),
                'jumlah_iku' => count($semuaKodeIku),
                'jumlah_sistem' => count($daftarSistem),
                'sistem_ringkas' => array_slice($daftarSistem, 0, 4),
                'klaster_pills' => $klasterPills,
            ],
        ];
    }

    /**
     * Ringkasan total bobot klaster per aktor (terhadap plafon 150%) lewat agregat SQL.
     *
     * @return array{dosen: float, tendik: float}
     */
    public function ringkasanBobot(): array
    {
        $hasil = Iki::query()
            ->select('aktor')
            ->selectRaw('COALESCE(SUM(bobot), 0) as total_bobot')
            ->groupBy('aktor')
            ->pluck('total_bobot', 'aktor');

        return [
            'dosen' => round((float) ($hasil[AktorIki::Dosen->value] ?? 0), 2),
            'tendik' => round((float) ($hasil[AktorIki::Tendik->value] ?? 0), 2),
        ];
    }

    /**
     * Isi modal Detail IKI (lengkap dengan sub IKI, skala pengukuran, sistem bukti, dan kode IKU terkait).
     *
     * @return array<string, mixed>
     */
    public function detail(Iki $iki): array
    {
        $iki->load([
            'sifatKomponen:id,nama_komponen',
            'sistemBukti.sumberSistem:id,nama',
            'subIki' => fn ($q) => $q
                ->select([
                    'id', 'iki_id', 'kode', 'klaster', 'kriteria', 'bobot', 'aktor', 'sifat_komponen_id',
                    'label_pengukuran_1', 'nilai_pengukuran_1_min', 'nilai_pengukuran_1_max', 'skor_pengukuran_1',
                    'label_pengukuran_2', 'nilai_pengukuran_2_min', 'nilai_pengukuran_2_max', 'skor_pengukuran_2',
                    'label_pengukuran_3', 'nilai_pengukuran_3_min', 'nilai_pengukuran_3_max', 'skor_pengukuran_3',
                ])
                ->with(['sifatKomponen:id,nama_komponen', 'sistemBukti.sumberSistem:id,nama'])
                ->orderBy('kode'),
        ]);

        $kodeIku = DB::table('iki_iku')
            ->join('iku', 'iku.id', '=', 'iki_iku.iku_id')
            ->where('iki_iku.iki_id', $iki->getKey())
            ->whereNull('iku.deleted_at')
            ->select(['iku.kode_iku', 'iku.indikator_sasaran_program'])
            ->orderBy('iku.kode_iku')
            ->get()
            ->unique('kode_iku')
            ->values()
            ->map(fn ($row) => [
                'kode' => $row->kode_iku,
                'indikator' => $row->indikator_sasaran_program,
            ])
            ->all();

        $subList = $iki->subIki->map(fn (SubIki $sub) => [
            'id' => $sub->id,
            'kode' => $sub->kode,
            'klaster' => $sub->klaster,
            'kriteria' => $sub->kriteria,
            'bobot' => $sub->bobot,
            'sifat_komponen' => $sub->sifatKomponen?->nama_komponen,
            'pengukuran' => $this->skor->tierItem($sub),
            'sistem_bukti' => $sub->sistemBukti
                ->map(fn (IkiSistemBukti $sb) => $sb->sumberSistem?->nama)
                ->filter()
                ->sort()
                ->values()
                ->all(),
        ])->all();

        return [
            'id' => $iki->id,
            'aktor' => $iki->aktor?->value,
            'aktor_label' => $iki->aktor?->label(),
            'mendukung_sub' => (bool) $iki->aktor?->mendukungSub(),
            'kode' => $iki->kode,
            'klaster' => $iki->klaster,
            'bobot' => $iki->bobot,
            'sifat_komponen' => $iki->sifatKomponen?->nama_komponen,
            'kriteria' => $iki->kriteria,
            'pengukuran' => $this->skor->tierItem($iki),
            'sistem_bukti' => $iki->sistemBukti
                ->map(fn (IkiSistemBukti $sb) => $sb->sumberSistem?->nama)
                ->filter()
                ->sort()
                ->values()
                ->all(),
            'iku' => $kodeIku,
            'sub_iki' => $subList,
            'updated_at' => $iki->updated_at?->toJSON(),
        ];
    }

    /**
     * Struktur klaster + sub IKI untuk modal Kalkulator Simulasi Skor IKI.
     *
     * @return list<array<string, mixed>>
     */
    public function strukturSimulasi(AktorIki $aktor): array
    {
        $daftar = $this->muatSkemaAktor($aktor);

        return $daftar->map(function (Iki $iki): array {
            $subs = $iki->subIki->sortBy('kode')->values();
            $punyaSub = $subs->isNotEmpty();

            return [
                'id' => $iki->id,
                'kode' => $iki->kode,
                'klaster' => $iki->klaster,
                'bobot' => round((float) $iki->bobot, 2),
                'punya_sub' => $punyaSub,
                'strategi' => $punyaSub ? 'klaster_sub' : $this->skor->strategiItem($iki),
                'tiers' => $punyaSub ? [] : $this->skor->tierItem($iki),
                'sub_iki' => $subs->map(fn (SubIki $sub) => [
                    'id' => $sub->id,
                    'kode' => $sub->kode,
                    'klaster' => $sub->klaster,
                    'bobot' => round((float) $sub->bobot, 2),
                    'strategi' => $this->skor->strategiItem($sub),
                    'tiers' => $this->skor->tierItem($sub),
                ])->all(),
            ];
        })->all();
    }

    /**
     * Hitung simulasi skor IKI untuk satu aktor (tidak menyimpan apa pun).
     *
     * @param  array{klaster?: array<string, mixed>, sub?: array<string, mixed>}  $isian
     * @return array<string, mixed>
     */
    public function simulasi(AktorIki $aktor, array $isian): array
    {
        return $this->skor->hitungSkema($this->muatSkemaAktor($aktor), $isian);
    }

    /**
     * Pilihan master untuk form Tambah/Ubah IKI, termasuk daftar klaster induk & preview kode otomatis.
     *
     * @return array{sifat: Collection<int, SifatKomponen>, sumber: Collection<int, SumberSistem>, iku: list<array{id: string, label: string}>, kode_berikutnya: array<string, string>, klaster_induk: list<array<string, mixed>>}
     */
    public function opsiForm(): array
    {
        $kodeIku = Iku::query()
            ->select(['kode_iku', 'indikator_sasaran_program'])
            ->orderBy('kode_iku')
            ->get()
            ->unique('kode_iku')
            ->values()
            ->map(fn (Iku $iku) => [
                'id' => $iku->kode_iku,
                'label' => $iku->kode_iku.' — '.$iku->indikator_sasaran_program,
            ])
            ->all();

        $kodeBerikutnya = [];
        foreach (AktorIki::cases() as $aktor) {
            $kodeBerikutnya[$aktor->value] = $this->kodeBerikutnya($aktor);
        }

        $aktorBerSub = array_values(array_map(
            fn (AktorIki $a) => $a->value,
            array_filter(AktorIki::cases(), fn (AktorIki $a) => $a->mendukungSub()),
        ));

        $klasterInduk = $aktorBerSub === [] ? [] : Iki::query()
            ->whereIn('aktor', $aktorBerSub)
            ->select(['id', 'aktor', 'kode', 'klaster', 'bobot'])
            ->withSum('subIki', 'bobot')
            ->orderBy('aktor')
            ->orderBy('kode')
            ->get()
            ->map(function (Iki $iki): array {
                $terpakai = round((float) ($iki->sub_iki_sum_bobot ?? 0), 2);
                $plafon = round((float) ($iki->bobot ?? 0), 2);

                return [
                    'id' => $iki->id,
                    'aktor' => $iki->aktor?->value,
                    'kode' => $iki->kode,
                    'klaster' => $iki->klaster,
                    'bobot' => $plafon,
                    'sisa_bobot' => max(0.0, round($plafon - $terpakai, 2)),
                    'kode_sub_berikutnya' => $this->subService->kodeBerikutnya($iki),
                ];
            })
            ->all();

        return [
            'sifat' => SifatKomponen::query()->orderBy('nama_komponen')->get(['id', 'nama_komponen']),
            'sumber' => SumberSistem::query()->orderBy('nama')->get(['id', 'nama']),
            'iku' => $kodeIku,
            'kode_berikutnya' => $kodeBerikutnya,
            'klaster_induk' => $klasterInduk,
        ];
    }

    /**
     * Hitung kode klaster berikutnya secara dinamis memakai prefix kategori (Dosen: IKI-N, Tendik: IKI-TN),
     * termasuk data yang pernah dihapus agar tidak bentrok unique(aktor, kode).
     */
    public function kodeBerikutnya(AktorIki $aktor, bool $kunci = false): string
    {
        $query = Iki::withTrashed()->where('aktor', $aktor->value);
        if ($kunci) {
            $query->lockForUpdate();
        }

        $prefix = $aktor->prefixKode();
        $polaPrefix = '/^'.preg_quote($prefix, '/').'(\d+)$/i';

        $maks = 0;
        foreach ($query->pluck('kode') as $kode) {
            $teks = (string) $kode;
            if (preg_match($polaPrefix, $teks, $m) || preg_match('/^IKI-(\d+)$/i', $teks, $m)) {
                $maks = max($maks, (int) $m[1]);
            }
        }

        return $prefix.($maks + 1);
    }

    /**
     * Relasi tersimpan untuk mengisi form Ubah IKI.
     *
     * @return array{punya_sub: bool, jumlah_sub: int, sumber_sistem_ids: list<string>, kode_iku: list<string>}
     */
    public function relasiTersimpan(Iki $iki): array
    {
        $jumlahSub = $iki->subIki()->count();
        $sumberIds = $iki->sistemBukti()->pluck('sumber_sistem_id')->all();
        $kodeIku = DB::table('iki_iku')
            ->join('iku', 'iku.id', '=', 'iki_iku.iku_id')
            ->where('iki_iku.iki_id', $iki->getKey())
            ->whereNull('iku.deleted_at')
            ->distinct()
            ->orderBy('iku.kode_iku')
            ->pluck('iku.kode_iku')
            ->all();

        return [
            'punya_sub' => $jumlahSub > 0 || ($iki->kriteria === null && $sumberIds === []),
            'jumlah_sub' => $jumlahSub,
            'sumber_sistem_ids' => $sumberIds,
            'kode_iku' => $kodeIku,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function simpan(array $data): Iki
    {
        return DB::transaction(function () use ($data): Iki {
            $aktor = AktorIki::from((string) $data['aktor']);
            $kodeOtomatis = $this->kodeBerikutnya($aktor, kunci: true);

            $iki = Iki::create([
                'kode' => $kodeOtomatis,
                ...$this->atribut($data, false),
            ]);

            $this->terapkanSistemBukti($iki, $data['sumber_sistem_ids'] ?? []);
            $this->terapkanPemetaanIku($iki, $data['kode_iku'] ?? []);
            $this->audit->catat(AksiAudit::Create, $iki, sesudah: $iki->only(self::AUDIT_KOLOM));

            return $iki;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function ubah(Iki $iki, array $data): Iki
    {
        return DB::transaction(function () use ($iki, $data): Iki {
            $iki = Iki::query()->whereKey($iki->getKey())->lockForUpdate()->firstOrFail();

            if (! $iki->updated_at->equalTo(Carbon::parse($data['updated_at']))) {
                throw new ConflictHttpException('Data IKI ini sudah diubah pengguna lain. Muat ulang halaman, lalu ulangi perubahan Anda.');
            }

            $jumlahSub = $iki->subIki()->count();
            $punyaSub = $jumlahSub > 0;

            if ($jumlahSub > 0) {
                if ($iki->aktor?->value !== $data['aktor']) {
                    throw ValidationException::withMessages([
                        'aktor' => 'Kategori pegawai tidak dapat diubah karena klaster ini sudah memiliki Sub IKI.',
                    ]);
                }

                $totalSub = round((float) $iki->subIki()->sum('bobot'), 2);
                if ((float) $data['bobot'] < $totalSub) {
                    throw ValidationException::withMessages([
                        'bobot' => "Bobot plafon klaster tidak boleh lebih kecil dari jumlah bobot Sub IKI saat ini ({$totalSub}%).",
                    ]);
                }
            }

            $sebelum = $iki->only(self::AUDIT_KOLOM);
            $iki->update($this->atribut($data, $punyaSub));

            $this->terapkanSistemBukti($iki, $punyaSub ? [] : ($data['sumber_sistem_ids'] ?? []));
            $this->terapkanPemetaanIku($iki, $data['kode_iku'] ?? []);
            $this->audit->catat(AksiAudit::Update, $iki, $sebelum, $iki->refresh()->only(self::AUDIT_KOLOM));

            return $iki;
        });
    }

    public function hapus(Iki $iki): void
    {
        DB::transaction(function () use ($iki): void {
            $iki = Iki::query()->whereKey($iki->getKey())->lockForUpdate()->firstOrFail();

            $jumlahSub = $iki->subIki()->count();
            if ($jumlahSub > 0) {
                throw ValidationException::withMessages([
                    'iki' => "Klaster \"{$iki->kode}\" masih memiliki {$jumlahSub} Sub IKI. Hapus semua Sub IKI terlebih dahulu sebelum menghapus klaster ini.",
                ]);
            }

            $sebelum = $iki->only(self::AUDIT_KOLOM);
            $iki->delete();
            $this->audit->catat(AksiAudit::Delete, $iki, sebelum: $sebelum);
        });
    }

    /**
     * @return Collection<int, Iki>
     */
    private function muatSkemaAktor(AktorIki $aktor): Collection
    {
        return Iki::query()
            ->where('aktor', $aktor->value)
            ->select([
                'id', 'aktor', 'kode', 'klaster', 'bobot',
                'label_pengukuran_1', 'nilai_pengukuran_1_min', 'nilai_pengukuran_1_max', 'skor_pengukuran_1',
                'label_pengukuran_2', 'nilai_pengukuran_2_min', 'nilai_pengukuran_2_max', 'skor_pengukuran_2',
                'label_pengukuran_3', 'nilai_pengukuran_3_min', 'nilai_pengukuran_3_max', 'skor_pengukuran_3',
            ])
            ->with(['subIki' => fn ($q) => $q
                ->select([
                    'id', 'iki_id', 'aktor', 'kode', 'klaster', 'bobot',
                    'label_pengukuran_1', 'nilai_pengukuran_1_min', 'nilai_pengukuran_1_max', 'skor_pengukuran_1',
                    'label_pengukuran_2', 'nilai_pengukuran_2_min', 'nilai_pengukuran_2_max', 'skor_pengukuran_2',
                    'label_pengukuran_3', 'nilai_pengukuran_3_min', 'nilai_pengukuran_3_max', 'skor_pengukuran_3',
                ])
                ->orderBy('kode')])
            ->orderBy('kode')
            ->get();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function atribut(array $data, bool $punyaSub): array
    {
        $dasar = [
            'aktor' => $data['aktor'],
            'klaster' => $data['klaster'],
            'bobot' => $data['bobot'],
            'sifat_komponen_id' => $punyaSub ? null : ($data['sifat_komponen_id'] ?? null),
            'kriteria' => $punyaSub ? null : ($data['kriteria'] ?? null),
        ];

        foreach ([1, 2, 3] as $n) {
            $dasar["label_pengukuran_{$n}"] = $punyaSub ? null : ($data["label_pengukuran_{$n}"] ?? null);
            $dasar["nilai_pengukuran_{$n}_min"] = $punyaSub ? null : ($data["nilai_pengukuran_{$n}_min"] ?? null);
            $dasar["nilai_pengukuran_{$n}_max"] = $punyaSub ? null : ($data["nilai_pengukuran_{$n}_max"] ?? null);
            $dasar["skor_pengukuran_{$n}"] = $punyaSub ? null : ($data["skor_pengukuran_{$n}"] ?? null);
        }

        return $dasar;
    }

    /**
     * Sinkronisasi sistem bukti tingkat klaster IKI (sub_iki_id = null) dengan batch insert.
     *
     * @param  list<string>  $sumberIds
     */
    private function terapkanSistemBukti(Iki $iki, array $sumberIds): void
    {
        $diinginkan = collect($sumberIds)->unique()->values();
        $ada = IkiSistemBukti::query()
            ->where('iki_id', $iki->getKey())
            ->whereNull('sub_iki_id')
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
                'iki_id' => $iki->getKey(),
                'sub_iki_id' => null,
                'sumber_sistem_id' => $sumberId,
                'created_at' => $waktu,
                'updated_at' => $waktu,
            ];
        }
        if ($baru !== []) {
            IkiSistemBukti::query()->insert($baru);
        }
    }

    /**
     * Petakan kode IKU yang dipilih ke seluruh baris IKU berkode sama di semua tahun anggaran (konsisten dengan IkiSeeder).
     *
     * @param  list<string>  $kodeList
     */
    private function terapkanPemetaanIku(Iki $iki, array $kodeList): void
    {
        $kodeUnik = array_values(array_unique(array_filter($kodeList)));

        if ($kodeUnik === []) {
            $iki->iku()->sync([]);

            return;
        }

        $ikuIds = Iku::query()->whereIn('kode_iku', $kodeUnik)->pluck('id')->all();
        $iki->iku()->sync($ikuIds);
    }
}
