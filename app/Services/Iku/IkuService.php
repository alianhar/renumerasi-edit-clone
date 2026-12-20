<?php

namespace App\Services\Iku;

use App\Enums\AksiAudit;
use App\Models\DokumenBukti;
use App\Models\Iku;
use App\Models\IkuJabatan;
use App\Models\Jabatan;
use App\Models\KelompokIndikator;
use App\Models\SasaranIndikator;
use App\Models\Satuan;
use App\Models\SumberSistem;
use App\Models\TahunAnggaran;
use App\Models\UnitKerja;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Logika bisnis Daftar IKU (per tahun anggaran): daftar, detail, tambah/ubah/hapus dengan relasi
 * (PIC 1/2/3, sumber sistem, verifikator, dokumen bukti), dan salin IKU antar tahun.
 * Semua tulis: transaksi + kunci tahun (IkuTahunGuard) + audit.
 */
class IkuService
{
    /** Batas keras baris untuk DataTables client-side (ENGINEERING.md §5). */
    public const BATAS_BARIS = 2000;

    /** Tahun baseline Renstra; trajektori tahunan ditampilkan untuk tahun setelahnya (2026–2029). */
    private const TAHUN_BASELINE = 2025;

    private const TAHUN_AWAL_TRAJEKTORI = 2026;

    /** Kolom IKU yang boleh diisi dari form (kelompok_indikator_id diturunkan otomatis dari sasaran). */
    private const ATRIBUT = [
        'kode_iku', 'sasaran_indikator_id', 'satuan_id',
        'indikator_sasaran_program', 'deskripsi_indikator_sasaran_program', 'formula_perhitungan',
        'polaritas', 'periode_waktu', 'status', 'target', 'deskripsi_pembilang', 'deskripsi_penyebut', 'catatan',
    ];

    /** Kolom yang boleh masuk audit_log (relasi ditambahkan sebagai daftar id). */
    private const AUDIT_KOLOM = [
        'kode_iku', 'kelompok_indikator_id', 'sasaran_indikator_id', 'satuan_id',
        'indikator_sasaran_program', 'polaritas', 'periode_waktu', 'status', 'target',
    ];

    public function __construct(
        private readonly AuditLogger $audit,
        private readonly IkuTahunGuard $guard,
        private readonly CapaianIku $capaian,
    ) {}

    /**
     * Baris tabel Daftar IKU untuk satu tahun anggaran.
     *
     * @return array<int, array<string, mixed>>
     */
    public function daftarBaris(TahunAnggaran $tahun): array
    {
        return Iku::query()
            ->where('tahun_anggaran_id', $tahun->getKey())
            ->select([
                'id', 'kelompok_indikator_id', 'sasaran_indikator_id', 'satuan_id', 'kode_iku',
                'indikator_sasaran_program', 'deskripsi_indikator_sasaran_program',
                'polaritas', 'status', 'target', 'realisasi', 'updated_at',
            ])
            ->with([
                'sasaranIndikator:id,nama,kelompok_indikator_id',
                'sasaranIndikator.kelompokIndikator:id,nama',
                'satuan:id,nama_satuan',
            ])
            ->orderBy('kode_iku')
            ->limit(self::BATAS_BARIS)
            ->get()
            ->map(fn (Iku $iku) => [
                'id' => $iku->id,
                'kode_iku' => $iku->kode_iku,
                'indikator' => $iku->indikator_sasaran_program,
                // Kelompok indikator selalu mengikuti sasaran indikator yang dipilih.
                'kelompok' => $iku->sasaranIndikator?->kelompokIndikator?->nama,
                'kelompok_id' => $iku->kelompok_indikator_id,
                'sasaran' => $iku->sasaranIndikator?->nama,
                'deskripsi' => $iku->deskripsi_indikator_sasaran_program,
                'satuan' => $iku->satuan?->nama_satuan,
                'polaritas' => $iku->polaritas->value,
                'status' => $iku->status->value,
                'target' => $iku->target,
                'realisasi' => $iku->realisasi,
                'capaian' => $this->capaian->hitung($iku->polaritas, $iku->target, $iku->realisasi),
                'updated_at' => $iku->updated_at?->toJSON(),
            ])
            ->all();
    }

    /**
     * Isi modal "Lihat detail".
     *
     * @return array<string, mixed>
     */
    public function detail(Iku $iku): array
    {
        $iku->load([
            'tahunAnggaran:id,tahun,terkunci',
            'sasaranIndikator:id,nama,kelompok_indikator_id',
            'sasaranIndikator.kelompokIndikator:id,nama',
            'satuan:id,nama_satuan',
            'jabatanPic:id,nama_jabatan',
            'sumberSistem:id,nama',
            'verifikator:id,nama_unit',
            'dokumenBukti:id,iku_id,nama_dokumen',
        ])->loadCount(['katalogKegiatan', 'ikuUnitKerja']);

        $pic = [1 => [], 2 => [], 3 => []];
        foreach ($iku->jabatanPic->sortBy('nama_jabatan') as $jabatan) {
            $pic[$jabatan->pivot->level_pic->value][] = $jabatan->nama_jabatan;
        }

        // Satu query untuk trajektori semua tahun dengan kode IKU yang sama (hindari N+1).
        $barisTahun = Iku::query()
            ->join('tahun_anggaran', 'tahun_anggaran.id', '=', 'iku.tahun_anggaran_id')
            ->where('iku.kode_iku', $iku->kode_iku)
            ->whereNull('tahun_anggaran.deleted_at')
            ->orderBy('tahun_anggaran.tahun')
            ->get(['tahun_anggaran.tahun', 'iku.target', 'iku.realisasi']);

        $baseline = $barisTahun->firstWhere('tahun', self::TAHUN_BASELINE);
        $trajectory = $barisTahun
            ->filter(fn ($baris) => (int) $baris->tahun >= self::TAHUN_AWAL_TRAJEKTORI)
            ->map(fn ($baris) => [
                'tahun' => (int) $baris->tahun,
                'target' => $baris->target,
                'realisasi' => $baris->realisasi,
                'aktif' => (int) $baris->tahun === (int) $iku->tahunAnggaran?->tahun,
            ])
            ->values()
            ->all();

        return [
            'id' => $iku->id,
            'kode_iku' => $iku->kode_iku,
            'tahun' => $iku->tahunAnggaran?->tahun,
            'tahun_terkunci' => (bool) $iku->tahunAnggaran?->terkunci,
            // Kelompok indikator selalu mengikuti sasaran indikator yang dipilih.
            'kelompok' => $iku->sasaranIndikator?->kelompokIndikator?->nama,
            'sasaran' => $iku->sasaranIndikator?->nama,
            'satuan' => $iku->satuan?->nama_satuan,
            'indikator' => $iku->indikator_sasaran_program,
            'deskripsi' => $iku->deskripsi_indikator_sasaran_program,
            'formula_perhitungan' => $this->bersihkanFormula($iku->formula_perhitungan),
            'polaritas_label' => $iku->polaritas->label(),
            'periode_label' => $iku->periode_waktu->label(),
            'status' => $iku->status->value,
            'status_label' => $iku->status->label(),
            'target' => $iku->target,
            'realisasi' => $iku->realisasi,
            'capaian' => $this->capaian->hitung($iku->polaritas, $iku->target, $iku->realisasi),
            'rumus_capaian' => $this->capaian->rumus($iku->polaritas),
            'catatan_rumus' => $this->capaian->catatanRumus($iku->formula_perhitungan),
            'deskripsi_pembilang' => $iku->deskripsi_pembilang,
            'deskripsi_penyebut' => $iku->deskripsi_penyebut,
            'catatan_verifikasi' => $iku->catatan_verifikasi,
            'catatan' => $iku->catatan,
            'trajectory' => $trajectory,
            'tahun_baseline' => self::TAHUN_BASELINE,
            'baseline' => $baseline ? ($baseline->realisasi ?? $baseline->target) : null,
            'pic' => $pic,
            'sumber_sistem' => $iku->sumberSistem->pluck('nama')->sort()->values()->all(),
            'verifikator' => $iku->verifikator->pluck('nama_unit')->sort()->values()->all(),
            'dokumen_bukti' => $iku->dokumenBukti->pluck('nama_dokumen')->sort()->values()->all(),
            'jumlah_katalog' => $iku->katalog_kegiatan_count,
            'jumlah_unit' => $iku->iku_unit_kerja_count,
            'updated_at' => $iku->updated_at?->toJSON(),
        ];
    }

    /**
     * Isi ringkas untuk modal Realisasi & Simulasi (tanpa memuat relasi PIC/sumber/verifikator/dokumen).
     *
     * @return array<string, mixed>
     */
    public function detailRingkas(Iku $iku): array
    {
        $iku->load([
            'tahunAnggaran:id,tahun,terkunci',
            'satuan:id,nama_satuan',
        ]);

        return [
            'id' => $iku->id,
            'kode_iku' => $iku->kode_iku,
            'tahun' => $iku->tahunAnggaran?->tahun,
            'tahun_terkunci' => (bool) $iku->tahunAnggaran?->terkunci,
            'satuan' => $iku->satuan?->nama_satuan,
            'indikator' => $iku->indikator_sasaran_program,
            'formula_perhitungan' => $this->bersihkanFormula($iku->formula_perhitungan),
            'target' => $iku->target,
            'realisasi' => $iku->realisasi,
            'capaian' => $this->capaian->hitung($iku->polaritas, $iku->target, $iku->realisasi),
            'rumus_capaian' => $this->capaian->rumus($iku->polaritas),
            'catatan_rumus' => $this->capaian->catatanRumus($iku->formula_perhitungan),
            'catatan' => $iku->catatan,
            'updated_at' => $iku->updated_at?->toJSON(),
        ];
    }

    /**
     * Kelompok indikator untuk filter di halaman daftar.
     *
     * @return Collection<int, KelompokIndikator>
     */
    public function kelompokUntukFilter(): Collection
    {
        return KelompokIndikator::query()->orderBy('nama')->get(['id', 'nama']);
    }

    /**
     * Pilihan master untuk form IKU (hanya data yang belum dihapus).
     *
     * @return array<string, Collection<int, Model>>
     */
    public function opsiForm(): array
    {
        return [
            'kelompok' => KelompokIndikator::query()
                ->with(['sasaranIndikator' => fn ($q) => $q->select(['id', 'kelompok_indikator_id', 'nama'])->orderBy('nama')])
                ->orderBy('nama')
                ->get(['id', 'nama']),
            'satuan' => Satuan::query()->orderBy('nama_satuan')->get(['id', 'nama_satuan']),
            'jabatan' => Jabatan::query()->orderBy('nama_jabatan')->get(['id', 'nama_jabatan']),
            'sumber' => SumberSistem::query()->orderBy('nama')->get(['id', 'nama']),
            'unit' => UnitKerja::query()->orderBy('nama_unit')->get(['id', 'nama_unit']),
        ];
    }

    /**
     * Pilihan relasi yang sudah tersimpan (untuk form ubah dan audit).
     *
     * @return array{pic_1: list<string>, pic_2: list<string>, pic_3: list<string>, sumber_sistem_ids: list<string>, verifikator_ids: list<string>, dokumen_bukti: list<string>}
     */
    public function relasiTersimpan(Iku $iku): array
    {
        $pic = IkuJabatan::query()->where('iku_id', $iku->getKey())->get(['jabatan_id', 'level_pic'])
            ->groupBy(fn (IkuJabatan $baris) => $baris->level_pic->value)
            ->map(fn ($grup) => $grup->pluck('jabatan_id')->all());

        return [
            'pic_1' => $pic[1] ?? [],
            'pic_2' => $pic[2] ?? [],
            'pic_3' => $pic[3] ?? [],
            'sumber_sistem_ids' => $iku->sumberSistem()->pluck('sumber_sistem.id')->all(),
            'verifikator_ids' => $iku->verifikator()->pluck('unit_kerja.id')->all(),
            'dokumen_bukti' => $iku->dokumenBukti()->orderBy('created_at')->orderBy('id')->pluck('nama_dokumen')->all(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data  hasil SimpanIkuRequest::validated()
     */
    public function simpan(TahunAnggaran $tahun, array $data): Iku
    {
        return DB::transaction(function () use ($tahun, $data): Iku {
            $this->guard->pastikanTerbuka($tahun);

            $iku = Iku::create(['tahun_anggaran_id' => $tahun->getKey(), ...$this->atribut($data)]);
            $this->terapkanRelasi($iku, $data);
            $this->audit->catat(AksiAudit::Create, $iku, sesudah: $this->cuplikan($iku));

            return $iku;
        });
    }

    /**
     * @param  array<string, mixed>  $data  hasil SimpanIkuRequest::validated() (memuat updated_at)
     */
    public function ubah(Iku $iku, array $data): Iku
    {
        return DB::transaction(function () use ($iku, $data): Iku {
            $iku = Iku::query()->whereKey($iku->getKey())->lockForUpdate()->firstOrFail();

            $this->guard->pastikanTerbuka($iku->tahun_anggaran_id);

            if (! $iku->updated_at->equalTo(Carbon::parse($data['updated_at']))) {
                throw new ConflictHttpException('Data IKU ini sudah diubah pengguna lain. Muat ulang halaman, lalu ulangi perubahan Anda.');
            }

            $sebelum = $this->cuplikan($iku);
            $iku->update($this->atribut($data));
            $this->terapkanRelasi($iku, $data);
            $this->audit->catat(AksiAudit::Update, $iku, $sebelum, $this->cuplikan($iku->refresh()));

            return $iku;
        });
    }

    public function hapus(Iku $iku): void
    {
        DB::transaction(function () use ($iku): void {
            $iku = Iku::query()->whereKey($iku->getKey())->lockForUpdate()->firstOrFail();

            $this->guard->pastikanTerbuka($iku->tahun_anggaran_id);

            $alasan = [];
            if (($unit = $iku->ikuUnitKerja()->count()) > 0) {
                $alasan[] = "{$unit} target/realisasi unit kerja";
            }
            if (($iki = $iku->iki()->count()) > 0) {
                $alasan[] = "{$iki} pemetaan IKI";
            }
            if ($iku->realisasi !== null) {
                $alasan[] = 'realisasi yang sudah diisi';
            }

            if ($alasan !== []) {
                throw ValidationException::withMessages([
                    'iku' => "IKU \"{$iku->kode_iku}\" sudah memiliki ".implode(', ', $alasan).', jadi tidak dapat dihapus. '
                        .'Bila IKU ini tidak dipakai lagi, ubah statusnya menjadi Nonaktif.',
                ]);
            }

            $sebelum = $this->cuplikan($iku);
            $iku->delete();
            $this->audit->catat(AksiAudit::Delete, $iku, sebelum: $sebelum);
        });
    }

    /**
     * Salin semua IKU dari $sumber ke $tujuan beserta PIC, sumber sistem, verifikator, dokumen bukti,
     * dan katalog kegiatan. Target, realisasi, dan catatan dikosongkan. Kode yang sudah ada di tahun
     * tujuan (termasuk yang pernah dihapus) dilewati.
     *
     * @return array{disalin: int, dilewati: int}
     */
    public function salin(TahunAnggaran $sumber, TahunAnggaran $tujuan): array
    {
        return DB::transaction(function () use ($sumber, $tujuan): array {
            $this->guard->pastikanTerbuka($tujuan);

            $kodeAda = Iku::withTrashed()->where('tahun_anggaran_id', $tujuan->getKey())->pluck('kode_iku')->flip();

            $lama = Iku::query()
                ->where('tahun_anggaran_id', $sumber->getKey())
                ->orderBy('kode_iku')
                ->limit(self::BATAS_BARIS)
                ->with([
                    'dokumenBukti:id,iku_id,nama_dokumen',
                    'katalogKegiatan:id,iku_id,kode_kegiatan,nama_kegiatan,output',
                ])
                ->get();

            $idLama = $lama->pluck('id');
            $picPerIku = IkuJabatan::query()->whereIn('iku_id', $idLama)->get(['iku_id', 'jabatan_id', 'level_pic'])->groupBy('iku_id');
            $sumberPerIku = DB::table('iku_sumber_sistem')->whereIn('iku_id', $idLama)->get(['iku_id', 'sumber_sistem_id'])->groupBy('iku_id');
            $verifPerIku = DB::table('verifikator')->whereIn('iku_id', $idLama)->get(['iku_id', 'unit_kerja_id'])->groupBy('iku_id');

            $waktu = now();
            $baris = ['iku' => [], 'iku_jabatan' => [], 'iku_sumber_sistem' => [], 'verifikator' => [], 'dokumen_bukti' => [], 'katalog_kegiatan' => []];
            $disalin = [];
            $dilewati = 0;

            foreach ($lama as $iku) {
                if ($kodeAda->has($iku->kode_iku)) {
                    $dilewati++;

                    continue;
                }

                $id = (string) Str::uuid7();
                $disalin[] = $iku->kode_iku;
                $stempel = ['created_at' => $waktu, 'updated_at' => $waktu];

                $baris['iku'][] = [
                    'id' => $id,
                    'tahun_anggaran_id' => $tujuan->getKey(),
                    'kelompok_indikator_id' => $iku->kelompok_indikator_id,
                    'sasaran_indikator_id' => $iku->sasaran_indikator_id,
                    'satuan_id' => $iku->satuan_id,
                    'kode_iku' => $iku->kode_iku,
                    'indikator_sasaran_program' => $iku->indikator_sasaran_program,
                    'deskripsi_indikator_sasaran_program' => $iku->deskripsi_indikator_sasaran_program,
                    'formula_perhitungan' => $iku->formula_perhitungan,
                    'polaritas' => $iku->polaritas->value,
                    'periode_waktu' => $iku->periode_waktu->value,
                    'status' => $iku->status->value,
                    'deskripsi_pembilang' => $iku->deskripsi_pembilang,
                    'deskripsi_penyebut' => $iku->deskripsi_penyebut,
                    ...$stempel,
                ];

                foreach ($picPerIku->get($iku->id, []) as $pic) {
                    $baris['iku_jabatan'][] = ['id' => (string) Str::uuid7(), 'iku_id' => $id, 'jabatan_id' => $pic->jabatan_id, 'level_pic' => $pic->level_pic->value, ...$stempel];
                }
                foreach ($sumberPerIku->get($iku->id, []) as $sistem) {
                    $baris['iku_sumber_sistem'][] = ['id' => (string) Str::uuid7(), 'iku_id' => $id, 'sumber_sistem_id' => $sistem->sumber_sistem_id, ...$stempel];
                }
                foreach ($verifPerIku->get($iku->id, []) as $unit) {
                    $baris['verifikator'][] = ['id' => (string) Str::uuid7(), 'iku_id' => $id, 'unit_kerja_id' => $unit->unit_kerja_id, ...$stempel];
                }
                foreach ($iku->dokumenBukti as $dokumen) {
                    $baris['dokumen_bukti'][] = ['id' => (string) Str::uuid7(), 'iku_id' => $id, 'nama_dokumen' => $dokumen->nama_dokumen, ...$stempel];
                }
                foreach ($iku->katalogKegiatan as $kegiatan) {
                    $baris['katalog_kegiatan'][] = [
                        'id' => (string) Str::uuid7(), 'iku_id' => $id, 'kode_kegiatan' => $kegiatan->kode_kegiatan,
                        'nama_kegiatan' => $kegiatan->nama_kegiatan, 'output' => $kegiatan->output, ...$stempel,
                    ];
                }
            }

            foreach ($baris as $tabel => $isi) {
                foreach (array_chunk($isi, 300) as $potongan) {
                    DB::table($tabel)->insert($potongan);
                }
            }

            $this->audit->catat(AksiAudit::Create, $tujuan, sesudah: [
                'salin_iku_dari_tahun' => $sumber->tahun,
                'jumlah_disalin' => count($disalin),
                'jumlah_dilewati' => $dilewati,
            ]);

            return ['disalin' => count($disalin), 'dilewati' => $dilewati];
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function atribut(array $data): array
    {
        $atribut = array_intersect_key($data, array_flip(self::ATRIBUT));
        $sasaran = SasaranIndikator::query()
            ->select(['id', 'kelompok_indikator_id'])
            ->findOrFail($data['sasaran_indikator_id']);
        $atribut['kelompok_indikator_id'] = $sasaran->kelompok_indikator_id;
        // Field target sudah tidak ada di form; jangan hapus nilai lama saat ubah IKU.
        if (array_key_exists('target', $atribut)) {
            $atribut['target'] = $atribut['target'] === null || $atribut['target'] === '' ? null : $atribut['target'];
        }
        if (array_key_exists('formula_perhitungan', $atribut)) {
            $atribut['formula_perhitungan'] = $this->bersihkanFormula($atribut['formula_perhitungan']);
        }

        return $atribut;
    }

    /**
     * Samakan relasi dengan pilihan di form: PIC (satu jabatan per level, tidak boleh sama antar level),
     * sumber sistem, verifikator, dan dokumen bukti.
     *
     * @param  array<string, mixed>  $data
     */
    private function terapkanRelasi(Iku $iku, array $data): void
    {
        $diinginkan = [];
        foreach ([1, 2, 3] as $level) {
            foreach ($data["pic_{$level}"] ?? [] as $jabatanId) {
                $diinginkan["{$jabatanId}|{$level}"] = ['jabatan_id' => $jabatanId, 'level_pic' => $level];
            }
        }

        $waktu = now();
        $hapus = [];
        foreach (IkuJabatan::query()->where('iku_id', $iku->getKey())->get(['id', 'jabatan_id', 'level_pic']) as $baris) {
            $kunci = $baris->jabatan_id.'|'.$baris->level_pic->value;
            if (isset($diinginkan[$kunci])) {
                unset($diinginkan[$kunci]);
            } else {
                $hapus[] = $baris->getKey();
            }
        }
        if ($hapus !== []) {
            IkuJabatan::query()->whereKey($hapus)->delete();
        }
        if ($diinginkan !== []) {
            $baruJabatan = [];
            foreach ($diinginkan as $baru) {
                $baruJabatan[] = [
                    'id' => (string) Str::uuid7(),
                    'iku_id' => $iku->getKey(),
                    'jabatan_id' => $baru['jabatan_id'],
                    'level_pic' => $baru['level_pic'],
                    'created_at' => $waktu,
                    'updated_at' => $waktu,
                ];
            }
            IkuJabatan::query()->insert($baruJabatan);
        }

        $iku->sumberSistem()->sync($data['sumber_sistem_ids'] ?? []);
        $iku->verifikator()->sync($data['verifikator_ids'] ?? []);

        $nama = collect($data['dokumen_bukti'] ?? [])->unique()->values();
        $ada = DokumenBukti::query()->where('iku_id', $iku->getKey())->get(['id', 'nama_dokumen']);
        $buang = $ada->whereNotIn('nama_dokumen', $nama->all())->pluck('id')->all();
        if ($buang !== []) {
            DokumenBukti::query()->whereKey($buang)->delete();
        }
        $baruDokumen = [];
        foreach ($nama->diff($ada->pluck('nama_dokumen')) as $namaDokumen) {
            $baruDokumen[] = [
                'id' => (string) Str::uuid7(),
                'iku_id' => $iku->getKey(),
                'nama_dokumen' => $namaDokumen,
                'created_at' => $waktu,
                'updated_at' => $waktu,
            ];
        }
        if ($baruDokumen !== []) {
            DokumenBukti::query()->insert($baruDokumen);
        }
    }

    /**
     * Bersihkan HTML formula dari CKEditor: hanya format dasar dan span rumus matematika yang dipertahankan.
     * Nilai kosong (mis. editor hanya berisi <p>&nbsp;</p>) dikembalikan sebagai null.
     */
    private function bersihkanFormula(?string $html): ?string
    {
        if ($html === null || trim($html) === '') {
            return null;
        }

        $dokumen = new \DOMDocument('1.0', 'UTF-8');
        $sebelum = libxml_use_internal_errors(true);
        $dimuat = $dokumen->loadHTML(
            '<?xml encoding="UTF-8"><div id="formula-root">'.$html.'</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET
        );
        libxml_clear_errors();
        libxml_use_internal_errors($sebelum);
        $root = $dimuat ? $dokumen->getElementById('formula-root') : null;
        if (! $root) {
            return null;
        }

        foreach (iterator_to_array($root->childNodes) as $anak) {
            $this->bersihkanNodeFormula($anak);
        }

        $hasil = '';
        foreach (iterator_to_array($root->childNodes) as $anak) {
            $hasil .= $dokumen->saveHTML($anak);
        }
        $teks = str_replace("\xC2\xA0", ' ', html_entity_decode(strip_tags($hasil), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if (trim($teks) === '') {
            return null;
        }

        return trim($hasil);
    }

    private function bersihkanNodeFormula(\DOMNode $node): void
    {
        if ($node instanceof \DOMComment) {
            $node->parentNode?->removeChild($node);

            return;
        }
        if (! $node instanceof \DOMElement) {
            return;
        }

        $tag = strtolower($node->tagName);
        if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'template'], true)) {
            $node->parentNode?->removeChild($node);

            return;
        }

        foreach (iterator_to_array($node->childNodes) as $anak) {
            $this->bersihkanNodeFormula($anak);
        }

        $diizinkan = ['p', 'br', 'strong', 'b', 'em', 'i', 'ul', 'ol', 'li', 'span'];
        if (! in_array($tag, $diizinkan, true)) {
            while ($node->firstChild) {
                $node->parentNode?->insertBefore($node->firstChild, $node);
            }
            $node->parentNode?->removeChild($node);

            return;
        }

        $adalahMath = $tag === 'span' && preg_match('/\bmath-tex\b/', (string) $node->getAttribute('class')) === 1;
        foreach (iterator_to_array($node->attributes) as $atribut) {
            $node->removeAttribute($atribut->nodeName);
        }

        if ($tag === 'span' && ! $adalahMath) {
            while ($node->firstChild) {
                $node->parentNode?->insertBefore($node->firstChild, $node);
            }
            $node->parentNode?->removeChild($node);
        } elseif ($adalahMath) {
            $node->setAttribute('class', 'math-tex');
        }
    }

    /**
     * Kolom whitelist + daftar id relasi (diurutkan agar perbandingan sebelum/sesudah stabil) untuk audit.
     *
     * @return array<string, mixed>
     */
    private function cuplikan(Iku $iku): array
    {
        $relasi = array_map(function (array $nilai) {
            sort($nilai);

            return $nilai;
        }, $this->relasiTersimpan($iku));

        return [...$iku->only(self::AUDIT_KOLOM), ...$relasi];
    }
}
