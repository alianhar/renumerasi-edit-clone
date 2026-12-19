<?php

namespace Tests\Feature\Iku;

use App\Models\AuditLog;
use App\Models\DokumenBukti;
use App\Models\Iki;
use App\Models\Iku;
use App\Models\IkuJabatan;
use App\Models\IkuUnitKerja;
use App\Models\Jabatan;
use App\Models\KatalogKegiatan;
use App\Models\KelompokIndikator;
use App\Models\SasaranIndikator;
use App\Models\Satuan;
use App\Models\SumberSistem;
use App\Models\TahunAnggaran;
use App\Models\UnitKerja;
use App\Models\User;
use App\Services\TahunAnggaranAktif;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class IkuDaftarTest extends TestCase
{
    use RefreshDatabase;

    private TahunAnggaran $tahun;

    private Satuan $satuan;

    private KelompokIndikator $kelompok;

    private SasaranIndikator $sasaran;

    /** @var array<int, Jabatan> */
    private array $jabatan;

    /** @var array<int, SumberSistem> */
    private array $sumber;

    /** @var array<int, UnitKerja> */
    private array $unit;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tahun = TahunAnggaran::factory()->create(['tahun' => 2026, 'aktif' => true]);
        $this->satuan = Satuan::factory()->create(['nama_satuan' => 'Persen (%)']);
        $this->kelompok = KelompokIndikator::factory()->create();
        $this->sasaran = SasaranIndikator::factory()->create(['kelompok_indikator_id' => $this->kelompok->id]);
        $this->jabatan = Jabatan::factory()->count(3)->create()->all();
        $this->sumber = SumberSistem::factory()->count(2)->create()->all();
        $this->unit = UnitKerja::factory()->count(2)->create()->all();
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
    }

    private function pegawai(): User
    {
        return User::factory()->create(['role' => User::ROLE_PEGAWAI]);
    }

    private function iku(array $atribut = []): Iku
    {
        return Iku::factory()->create([
            'tahun_anggaran_id' => $this->tahun->id,
            'kelompok_indikator_id' => $this->kelompok->id,
            'sasaran_indikator_id' => $this->sasaran->id,
            'satuan_id' => $this->satuan->id,
            ...$atribut,
        ]);
    }

    /** @return array<string, mixed> */
    private function payload(array $timpa = []): array
    {
        return [
            'kode_iku' => 'IKU.UJI.01',
            'sasaran_indikator_id' => $this->sasaran->id,
            'satuan_id' => $this->satuan->id,
            'indikator_sasaran_program' => 'Persentase uji coba',
            'deskripsi_indikator_sasaran_program' => 'Deskripsi uji',
            'formula_perhitungan' => 'Realisasi: ... Capaian: (Realisasi / Target) x 100%',
            'polaritas' => 'naik',
            'periode_waktu' => 'triwulan',
            'status' => 'aktif',
            'target' => '85',
            'pic_1' => [$this->jabatan[0]->id],
            'pic_2' => [$this->jabatan[1]->id],
            'pic_3' => [$this->jabatan[2]->id],
            'sumber_sistem_ids' => [$this->sumber[0]->id],
            'verifikator_ids' => [$this->unit[0]->id],
            'dokumen_bukti' => ['Laporan A', 'Laporan B'],
            ...$timpa,
        ];
    }

    private function pilihTahun(TahunAnggaran $tahun): static
    {
        TahunAnggaranAktif::lupakanCache();

        return $this->withSession([TahunAnggaranAktif::SESSION_KEY => $tahun->id]);
    }

    // ------------------------------------------------------------------ otorisasi

    public function test_guest_is_redirected_or_rejected(): void
    {
        $iku = $this->iku();

        $this->get(route('iku.daftar.index'))->assertRedirect(route('login'));
        $this->get(route('iku.daftar.create'))->assertRedirect(route('login'));
        $this->getJson(route('iku.daftar.data'))->assertUnauthorized();
        $this->getJson(route('iku.daftar.show', $iku))->assertUnauthorized();
    }

    public function test_pegawai_is_forbidden_on_every_route(): void
    {
        $iku = $this->iku();
        $user = $this->pegawai();

        $this->actingAs($user)->get(route('iku.daftar.index'))->assertForbidden();
        $this->actingAs($user)->getJson(route('iku.daftar.data'))->assertForbidden();
        $this->actingAs($user)->getJson(route('iku.daftar.show', $iku))->assertForbidden();
        $this->actingAs($user)->get(route('iku.daftar.create'))->assertForbidden();
        $this->actingAs($user)->get(route('iku.daftar.edit', $iku))->assertForbidden();
        $this->actingAs($user)->postJson(route('iku.daftar.store'), $this->payload())->assertForbidden();
        $this->actingAs($user)->putJson(route('iku.daftar.update', $iku), $this->payload(['updated_at' => $iku->updated_at->toJSON()]))->assertForbidden();
        $this->actingAs($user)->deleteJson(route('iku.daftar.destroy', $iku))->assertForbidden();
        $this->actingAs($user)->postJson(route('iku.daftar.salin'), ['sumber_tahun_anggaran_id' => $this->tahun->id])->assertForbidden();

        $this->assertDatabaseHas('iku', ['id' => $iku->id, 'deleted_at' => null]);
        $this->assertSame(1, Iku::count());
    }

    // --------------------------------------------------------------------- daftar

    public function test_index_page_renders_for_admin_with_active_menu(): void
    {
        $this->actingAs($this->admin())->get(route('iku.daftar.index'))
            ->assertOk()
            ->assertViewIs('iku.daftar.index')
            ->assertSee('Tambah IKU')
            ->assertSeeInOrder([route('iku.daftar.index').'"', 'aria-current="page"'], false);

        // Hanya satu entri sidebar yang bertanda aktif (breadcrumb punya aria-current sendiri).
        $html = $this->actingAs($this->admin())->get(route('iku.daftar.index'))->getContent();
        $this->assertSame(1, preg_match_all('#<a href="[^"]+"\s+aria-current="page"\s+class="flex items-center gap-3 px-3 min-h-11#', $html));
    }

    public function test_data_lists_only_the_selected_year_with_computed_capaian(): void
    {
        $this->iku(['kode_iku' => 'IKU.UJI.01', 'target' => 10, 'realisasi' => 8]);
        $this->iku(['kode_iku' => 'IKU.UJI.02', 'target' => 6, 'realisasi' => 8, 'polaritas' => 'turun']);
        $tahunLain = TahunAnggaran::factory()->create(['tahun' => 2027]);
        $this->iku(['kode_iku' => 'IKU.UJI.99', 'tahun_anggaran_id' => $tahunLain->id]);

        $respons = $this->actingAs($this->admin())->getJson(route('iku.daftar.data'))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('meta.tahun', 2026)
            ->assertJsonPath('meta.tahun_terkunci', false)
            ->assertJsonCount(2, 'data')
            ->assertJsonStructure(['data' => [['id', 'kode_iku', 'indikator', 'kelompok', 'satuan', 'polaritas', 'status', 'target', 'realisasi', 'capaian', 'updated_at']]]);

        $baris = collect($respons->json('data'))->keyBy('kode_iku');
        $this->assertEquals(80, $baris['IKU.UJI.01']['capaian']);
        $this->assertEquals(75, $baris['IKU.UJI.02']['capaian']);
        $this->assertArrayNotHasKey('IKU.UJI.99', $baris->all());

        $this->pilihTahun($tahunLain)->actingAs($this->admin())->getJson(route('iku.daftar.data'))
            ->assertJsonPath('meta.tahun', 2027)->assertJsonCount(1, 'data');
    }

    public function test_data_endpoint_query_count_does_not_grow_with_rows(): void
    {
        $this->iku();
        $admin = $this->admin();
        $this->actingAs($admin)->getJson(route('iku.daftar.data'))->assertOk(); // memanaskan cache daftar tahun
        DB::enableQueryLog();
        $this->actingAs($admin)->getJson(route('iku.daftar.data'))->assertOk();
        $sedikit = count(DB::getQueryLog());

        Iku::factory()->count(25)->create([
            'tahun_anggaran_id' => $this->tahun->id, 'kelompok_indikator_id' => $this->kelompok->id,
            'sasaran_indikator_id' => $this->sasaran->id, 'satuan_id' => $this->satuan->id,
        ]);
        DB::flushQueryLog();
        $this->actingAs($admin)->getJson(route('iku.daftar.data'))->assertOk();

        $this->assertSame($sedikit, count(DB::getQueryLog()), 'jumlah query tidak boleh bertambah per baris');
    }

    public function test_show_returns_detail_with_pic_grouped_by_level(): void
    {
        $iku = $this->iku(['target' => 10, 'realisasi' => 5]);
        $iku->sumberSistem()->attach($this->sumber[0]);
        $iku->verifikator()->attach($this->unit[0]);
        DokumenBukti::factory()->create(['iku_id' => $iku->id, 'nama_dokumen' => 'Dokumen Uji']);
        IkuJabatan::create(['iku_id' => $iku->id, 'jabatan_id' => $this->jabatan[0]->id, 'level_pic' => 1]);
        IkuJabatan::create(['iku_id' => $iku->id, 'jabatan_id' => $this->jabatan[1]->id, 'level_pic' => 3]);
        KatalogKegiatan::factory()->count(2)->create(['iku_id' => $iku->id]);

        $this->actingAs($this->admin())->getJson(route('iku.daftar.show', $iku))
            ->assertOk()
            ->assertJsonPath('data.kode_iku', $iku->kode_iku)
            ->assertJsonPath('data.tahun', 2026)
            ->assertJsonPath('data.capaian', 50)
            ->assertJsonPath('data.pic.1', [$this->jabatan[0]->nama_jabatan])
            ->assertJsonPath('data.pic.2', [])
            ->assertJsonPath('data.pic.3', [$this->jabatan[1]->nama_jabatan])
            ->assertJsonPath('data.sumber_sistem', [$this->sumber[0]->nama])
            ->assertJsonPath('data.dokumen_bukti', ['Dokumen Uji'])
            ->assertJsonPath('data.jumlah_katalog', 2)
            ->assertJsonPath('data.rumus_capaian', 'Capaian = Realisasi ÷ Target × 100%');
    }

    public function test_show_warns_when_formula_mentions_adjustment(): void
    {
        $iku = $this->iku(['formula_perhitungan' => '(Realisasi / Target) x 100% (dengan penyesuaian insentif/disinsentif)']);

        $this->actingAs($this->admin())->getJson(route('iku.daftar.show', $iku))
            ->assertJsonPath('data.catatan_rumus', fn ($catatan) => str_contains($catatan, 'penyesuaian'));
    }

    public function test_show_ringkas_returns_realisasi_fields_with_minimal_queries(): void
    {
        $iku = $this->iku(['target' => 10, 'realisasi' => 5, 'catatan' => 'Catatan ringkas']);
        $iku->sumberSistem()->attach($this->sumber[0]);
        $iku->verifikator()->attach($this->unit[0]);
        DokumenBukti::factory()->create(['iku_id' => $iku->id, 'nama_dokumen' => 'Dokumen Uji']);
        IkuJabatan::create(['iku_id' => $iku->id, 'jabatan_id' => $this->jabatan[0]->id, 'level_pic' => 1]);
        KatalogKegiatan::factory()->count(2)->create(['iku_id' => $iku->id]);
        $admin = $this->admin();

        DB::enableQueryLog();
        DB::flushQueryLog();

        $this->actingAs($admin)->getJson(route('iku.daftar.show', ['iku' => $iku, 'ringkas' => 1]))
            ->assertOk()
            ->assertJsonPath('data.kode_iku', $iku->kode_iku)
            ->assertJsonPath('data.tahun', 2026)
            ->assertJsonPath('data.satuan', 'Persen (%)')
            ->assertJsonPath('data.capaian', 50)
            ->assertJsonPath('data.catatan', 'Catatan ringkas')
            ->assertJsonPath('data.rumus_capaian', 'Capaian = Realisasi ÷ Target × 100%')
            ->assertJsonMissingPath('data.pic')
            ->assertJsonMissingPath('data.sumber_sistem')
            ->assertJsonMissingPath('data.dokumen_bukti');

        $this->assertLessThanOrEqual(4, count(DB::getQueryLog()), 'mode ringkas tidak boleh memuat relasi berat');
    }

    // ------------------------------------------------------------------ tambah

    public function test_create_page_lists_master_choices(): void
    {
        $this->actingAs($this->admin())->get(route('iku.daftar.create'))
            ->assertOk()
            ->assertViewIs('iku.daftar.form')
            ->assertSee($this->kelompok->nama)
            ->assertSee($this->jabatan[0]->nama_jabatan)
            ->assertSee('Indikator Kinerja Utama (IKU)')
            ->assertSee('Deskripsi IKU')
            ->assertSee('PIC 1')
            ->assertSee('PIC 2')
            ->assertSee('PIC 3')
            ->assertDontSee('Wakil Rektor')
            ->assertSee('placeholder="Contoh: Persentase lulusan yang terserap di dunia kerja"', false)
            ->assertSee('Tambah dokumen bukti')
            ->assertSee('Simpan IKU');
    }

    public function test_pic_must_be_single_per_level_and_unique_across_levels(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->postJson(route('iku.daftar.store'), $this->payload([
            'pic_1' => [$this->jabatan[0]->id, $this->jabatan[1]->id],
        ]))->assertJsonValidationErrors('pic_1');

        $this->actingAs($admin)->postJson(route('iku.daftar.store'), $this->payload([
            'pic_1' => [$this->jabatan[0]->id],
            'pic_2' => [$this->jabatan[0]->id],
        ]))->assertJsonValidationErrors('pic_2');

        $this->actingAs($admin)->postJson(route('iku.daftar.store'), $this->payload([
            'pic_1' => [$this->jabatan[2]->id],
            'pic_2' => [$this->jabatan[1]->id],
            'pic_3' => [$this->jabatan[2]->id],
        ]))->assertJsonValidationErrors('pic_3');

        $this->assertSame(0, Iku::count());
    }

    public function test_formula_html_is_sanitized_and_math_span_preserved(): void
    {
        $formula = '<p>Capaian <span class="math-tex">\\(x^2\\)</span></p><script>alert(1)</script><ul><li onclick="x">Butir</li></ul>';

        $this->actingAs($this->admin())->postJson(route('iku.daftar.store'), $this->payload([
            'kode_iku' => 'IKU.UJI.03',
            'formula_perhitungan' => $formula,
        ]))->assertCreated();

        $iku = Iku::where('kode_iku', 'IKU.UJI.03')->firstOrFail();
        $this->assertStringNotContainsString('<script', $iku->formula_perhitungan);
        $this->assertStringNotContainsString('onclick', $iku->formula_perhitungan);
        $this->assertStringContainsString('<span class="math-tex">\\(x^2\\)</span>', $iku->formula_perhitungan);

        $this->actingAs($this->admin())->getJson(route('iku.daftar.show', $iku))
            ->assertOk()
            ->assertJsonPath('data.formula_perhitungan', fn ($html) => str_contains($html, 'math-tex') && ! str_contains($html, '<script'));
    }

    public function test_store_creates_iku_with_all_relations_and_audit(): void
    {
        $admin = $this->admin();

        $respons = $this->actingAs($admin)->postJson(route('iku.daftar.store'), $this->payload())
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.redirect', route('iku.daftar.index'));

        $iku = Iku::where('kode_iku', 'IKU.UJI.01')->firstOrFail();
        $this->assertSame($this->tahun->id, $iku->tahun_anggaran_id, 'tahun dari header, bukan dari klien');
        $this->assertSame($this->kelompok->id, $iku->kelompok_indikator_id, 'kelompok indikator diisi otomatis dari sasaran');
        $this->assertSame('85.0000', $iku->target);
        $this->assertNull($iku->realisasi);

        // PIC: satu jabatan per level dan tidak sama antar level.
        $this->assertDatabaseHas('iku_jabatan', ['iku_id' => $iku->id, 'jabatan_id' => $this->jabatan[0]->id, 'level_pic' => 1]);
        $this->assertDatabaseHas('iku_jabatan', ['iku_id' => $iku->id, 'jabatan_id' => $this->jabatan[1]->id, 'level_pic' => 2]);
        $this->assertDatabaseHas('iku_jabatan', ['iku_id' => $iku->id, 'jabatan_id' => $this->jabatan[2]->id, 'level_pic' => 3]);
        $this->assertSame(3, IkuJabatan::where('iku_id', $iku->id)->count());
        $this->assertDatabaseHas('iku_sumber_sistem', ['iku_id' => $iku->id, 'sumber_sistem_id' => $this->sumber[0]->id]);
        $this->assertDatabaseHas('verifikator', ['iku_id' => $iku->id, 'unit_kerja_id' => $this->unit[0]->id]);
        $this->assertEqualsCanonicalizing(['Laporan A', 'Laporan B'], $iku->dokumenBukti()->pluck('nama_dokumen')->all());

        $log = AuditLog::where('entitas_id', $iku->id)->firstOrFail();
        $this->assertSame('CREATE', $log->aksi);
        $this->assertSame($admin->id, $log->user_id);
        $this->assertSame('IKU.UJI.01', $log->payload_diff['sesudah']['kode_iku']);
        $this->assertSame([$this->jabatan[1]->id], $log->payload_diff['sesudah']['pic_2']);

        $respons->assertSessionHas('status', 'IKU "IKU.UJI.01" berhasil ditambahkan.');
    }

    public function test_store_accepts_minimal_data_and_blank_document_rows_are_dropped(): void
    {
        $this->actingAs($this->admin())->postJson(route('iku.daftar.store'), [
            'kode_iku' => 'IKU.UJI.02',
            'sasaran_indikator_id' => $this->sasaran->id, 'satuan_id' => $this->satuan->id,
            'indikator_sasaran_program' => 'Minimal', 'polaritas' => 'naik', 'periode_waktu' => 'tahunan', 'status' => 'aktif',
            'target' => '', 'dokumen_bukti' => ['', '   ', 'Bukti'],
        ])->assertCreated();

        $iku = Iku::where('kode_iku', 'IKU.UJI.02')->firstOrFail();
        $this->assertSame($this->kelompok->id, $iku->kelompok_indikator_id);
        $this->assertNull($iku->target);
        $this->assertSame(['Bukti'], $iku->dokumenBukti()->pluck('nama_dokumen')->all());
        $this->assertSame(0, IkuJabatan::where('iku_id', $iku->id)->count());
    }

    public function test_store_validation_errors_are_per_field_in_indonesian(): void
    {
        $this->actingAs($this->admin())->postJson(route('iku.daftar.store'), [])
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath('errors.kode_iku.0', 'Kode IKU wajib diisi.')
            ->assertJsonValidationErrors(['sasaran_indikator_id', 'satuan_id', 'indikator_sasaran_program', 'polaritas', 'periode_waktu', 'status']);

        $this->actingAs($this->admin())->postJson(route('iku.daftar.store'), $this->payload(['target' => 'abc']))
            ->assertJsonPath('errors.target.0', 'Target harus berupa angka, misalnya 85 atau 3,5.');
        $this->actingAs($this->admin())->postJson(route('iku.daftar.store'), $this->payload(['target' => '-5']))
            ->assertJsonPath('errors.target.0', 'Target tidak boleh negatif.');
        $this->actingAs($this->admin())->postJson(route('iku.daftar.store'), $this->payload(['polaritas' => 'miring']))
            ->assertJsonValidationErrors('polaritas');
        $this->actingAs($this->admin())->postJson(route('iku.daftar.store'), $this->payload(['updated_at' => now()->toJSON()]))
            ->assertJsonValidationErrors('updated_at');
        $this->assertSame(0, Iku::count());
    }

    public function test_store_rejects_unknown_or_deleted_master_ids_and_duplicates(): void
    {
        $dihapus = Jabatan::factory()->create();
        $dihapus->delete();
        $admin = $this->admin();

        $this->actingAs($admin)->postJson(route('iku.daftar.store'), $this->payload(['pic_1' => [$dihapus->id]]))
            ->assertJsonValidationErrors('pic_1.0');
        $this->actingAs($admin)->postJson(route('iku.daftar.store'), $this->payload(['satuan_id' => '0198f1d2-0000-7000-8000-000000000000']))
            ->assertJsonValidationErrors('satuan_id');
        $this->actingAs($admin)->postJson(route('iku.daftar.store'), $this->payload(['pic_2' => [$this->jabatan[0]->id, $this->jabatan[0]->id]]))
            ->assertJsonValidationErrors('pic_2.0');
        $this->actingAs($admin)->postJson(route('iku.daftar.store'), $this->payload(['dokumen_bukti' => ['Sama', 'Sama']]))
            ->assertJsonValidationErrors('dokumen_bukti.0');
        $this->assertSame(0, Iku::count());
    }

    public function test_iku_code_is_unique_per_year_including_deleted_ones(): void
    {
        $admin = $this->admin();
        $ada = $this->iku(['kode_iku' => 'IKU.UJI.01']);

        $this->actingAs($admin)->postJson(route('iku.daftar.store'), $this->payload())
            ->assertUnprocessable()
            ->assertJsonPath('errors.kode_iku.0', 'Kode IKU ini sudah dipakai pada tahun anggaran ini (mungkin pada IKU yang pernah dihapus).');

        $ada->delete();
        $this->actingAs($admin)->postJson(route('iku.daftar.store'), $this->payload())->assertUnprocessable();

        // Tahun lain boleh memakai kode yang sama.
        $tahun2027 = TahunAnggaran::factory()->create(['tahun' => 2027]);
        $this->pilihTahun($tahun2027)->actingAs($admin)->postJson(route('iku.daftar.store'), $this->payload())->assertCreated();
        $this->assertSame(2, Iku::withTrashed()->where('kode_iku', 'IKU.UJI.01')->count());
    }

    // ------------------------------------------------------------- tahun terkunci

    public function test_locked_year_rejects_every_write(): void
    {
        $iku = $this->iku();
        $dilihat = $iku->updated_at->toJSON();
        $this->tahun->update(['terkunci' => true]);
        $admin = $this->admin();
        $pesan = 'Tahun anggaran 2026 terkunci';

        $this->actingAs($admin)->postJson(route('iku.daftar.store'), $this->payload(['kode_iku' => 'IKU.BARU']))
            ->assertUnprocessable()->assertJsonPath('errors.tahun_anggaran.0', fn ($m) => str_starts_with($m, $pesan));
        $this->actingAs($admin)->putJson(route('iku.daftar.update', $iku), $this->payload(['kode_iku' => 'IKU.UBAH', 'updated_at' => $dilihat]))
            ->assertUnprocessable()->assertJsonValidationErrors('tahun_anggaran');
        $this->actingAs($admin)->deleteJson(route('iku.daftar.destroy', $iku))
            ->assertUnprocessable()->assertJsonValidationErrors('tahun_anggaran');

        $this->assertSame(1, Iku::count());
        $this->assertNotSame('IKU.UBAH', $iku->fresh()->kode_iku);
        $this->assertNotSoftDeleted($iku);
        $this->assertSame(0, AuditLog::whereIn('aksi', ['CREATE', 'UPDATE', 'DELETE'])->count());
    }

    public function test_locked_year_can_still_be_read_and_pages_show_the_lock(): void
    {
        $iku = $this->iku();
        $this->tahun->update(['terkunci' => true]);
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('iku.daftar.index'))->assertOk()->assertSee('terkunci')->assertDontSee('Tambah IKU');
        $this->actingAs($admin)->getJson(route('iku.daftar.data'))->assertOk()->assertJsonPath('meta.tahun_terkunci', true);
        $this->actingAs($admin)->getJson(route('iku.daftar.show', $iku))->assertOk()->assertJsonPath('data.tahun_terkunci', true);
        $this->actingAs($admin)->get(route('iku.daftar.edit', $iku))->assertOk()->assertSee('terkunci');
    }

    // --------------------------------------------------------------------- ubah

    public function test_edit_page_prefills_values_and_relations(): void
    {
        $iku = $this->iku(['kode_iku' => 'IKU.UJI.07', 'target' => 3.5]);
        IkuJabatan::create(['iku_id' => $iku->id, 'jabatan_id' => $this->jabatan[1]->id, 'level_pic' => 2]);
        DokumenBukti::factory()->create(['iku_id' => $iku->id, 'nama_dokumen' => 'Bukti Tersimpan']);

        $this->actingAs($this->admin())->get(route('iku.daftar.edit', $iku))
            ->assertOk()
            ->assertSee('value="IKU.UJI.07"', false)
            ->assertDontSee('name="target"', false)
            ->assertDontSee('data-raw="3.5000"', false)
            ->assertSee('value="Bukti Tersimpan"', false)
            ->assertSee('name="updated_at"', false);
    }

    public function test_index_table_shows_new_columns_without_capaian(): void
    {
        $this->actingAs($this->admin())->get(route('iku.daftar.index'))
            ->assertOk()
            ->assertSeeInOrder([
                'No', 'Kode', 'Kelompok Indikator', 'Sasaran Indikator',
                'Deskripsi Indikator Sasaran Program', 'Satuan',
            ])
            ->assertDontSee('<th>Target</th>', false)
            ->assertDontSee('<th>Realisasi</th>', false)
            ->assertDontSee('<th>Capaian</th>', false)
            ->assertDontSee('<th>Aksi</th>', false)
            ->assertSee('data-detail-realisasi', false)
            ->assertSee('data-detail-delete', false);
    }

    public function test_data_uses_kelompok_from_sasaran_and_returns_sasaran_and_deskripsi(): void
    {
        $kelompokLain = KelompokIndikator::factory()->create(['nama' => 'Kelompok dari Sasaran']);
        $sasaranLain = SasaranIndikator::factory()->create([
            'nama' => 'Sasaran Uji Khusus',
            'kelompok_indikator_id' => $kelompokLain->id,
        ]);
        // kelompok_indikator_id IKU sengaja berbeda: daftar wajib mengikuti sasaran indikator.
        $this->iku([
            'kode_iku' => 'IKU.UJI.10',
            'kelompok_indikator_id' => $this->kelompok->id,
            'sasaran_indikator_id' => $sasaranLain->id,
            'deskripsi_indikator_sasaran_program' => 'Deskripsi dari sasaran',
        ]);

        $this->actingAs($this->admin())->getJson(route('iku.daftar.data'))
            ->assertOk()
            ->assertJsonPath('data.0.kelompok', 'Kelompok dari Sasaran')
            ->assertJsonPath('data.0.sasaran', 'Sasaran Uji Khusus')
            ->assertJsonPath('data.0.deskripsi', 'Deskripsi dari sasaran');
    }

    public function test_show_uses_kelompok_from_sasaran(): void
    {
        $kelompokLain = KelompokIndikator::factory()->create(['nama' => 'Kelompok Detail Sasaran']);
        $sasaranLain = SasaranIndikator::factory()->create([
            'nama' => 'Sasaran Detail',
            'kelompok_indikator_id' => $kelompokLain->id,
        ]);
        $iku = $this->iku([
            'kelompok_indikator_id' => $this->kelompok->id,
            'sasaran_indikator_id' => $sasaranLain->id,
        ]);

        $this->actingAs($this->admin())->getJson(route('iku.daftar.show', $iku))
            ->assertOk()
            ->assertJsonPath('data.kelompok', 'Kelompok Detail Sasaran')
            ->assertJsonPath('data.sasaran', 'Sasaran Detail');
    }

    public function test_update_without_target_keeps_existing_target(): void
    {
        $iku = $this->iku(['kode_iku' => 'IKU.UJI.11', 'target' => 12.5]);
        $payload = $this->payload([
            'kode_iku' => 'IKU.UJI.12',
            'updated_at' => $iku->updated_at->toJSON(),
        ]);
        unset($payload['target']);

        $this->actingAs($this->admin())->putJson(route('iku.daftar.update', $iku), $payload)
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertSame('IKU.UJI.12', $iku->fresh()->kode_iku);
        $this->assertSame('12.5000', $iku->fresh()->target);
    }

    public function test_update_changes_fields_and_replaces_relations_with_audit_diff(): void
    {
        $iku = $this->iku(['kode_iku' => 'IKU.UJI.01', 'target' => 10]);
        $this->actingAs($this->admin())->postJson(route('iku.daftar.store'), $this->payload(['kode_iku' => 'IKU.UJI.50']))->assertCreated();
        $baru = Iku::where('kode_iku', 'IKU.UJI.50')->firstOrFail();
        $kelompokLain = KelompokIndikator::factory()->create();
        $sasaranLain = SasaranIndikator::factory()->create(['kelompok_indikator_id' => $kelompokLain->id]);

        $this->actingAs($this->admin())->putJson(route('iku.daftar.update', $baru), $this->payload([
            'kode_iku' => 'IKU.UJI.51',
            'sasaran_indikator_id' => $sasaranLain->id,
            'target' => '90',
            'polaritas' => 'turun',
            'pic_1' => [], 'pic_2' => [$this->jabatan[1]->id], 'pic_3' => [$this->jabatan[2]->id],
            'sumber_sistem_ids' => [$this->sumber[1]->id],
            'verifikator_ids' => [],
            'dokumen_bukti' => ['Laporan B', 'Laporan C'],
            'updated_at' => $baru->updated_at->toJSON(),
        ]))->assertOk()->assertJsonPath('success', true);

        $baru->refresh();
        $this->assertSame('IKU.UJI.51', $baru->kode_iku);
        $this->assertSame($kelompokLain->id, $baru->kelompok_indikator_id);
        $this->assertSame($sasaranLain->id, $baru->sasaran_indikator_id);
        $this->assertSame('90.0000', $baru->target);
        $this->assertSame('turun', $baru->polaritas->value);
        $this->assertEqualsCanonicalizing(
            [$this->jabatan[1]->id.'|2', $this->jabatan[2]->id.'|3'],
            IkuJabatan::where('iku_id', $baru->id)->get()->map(fn ($p) => $p->jabatan_id.'|'.$p->level_pic->value)->all(),
        );
        $this->assertSame([$this->sumber[1]->id], $baru->sumberSistem()->pluck('sumber_sistem.id')->all());
        $this->assertSame([], $baru->verifikator()->pluck('unit_kerja.id')->all());
        $this->assertEqualsCanonicalizing(['Laporan B', 'Laporan C'], $baru->dokumenBukti()->pluck('nama_dokumen')->all());

        $log = AuditLog::where('entitas_id', $baru->id)->where('aksi', 'UPDATE')->firstOrFail();
        $this->assertSame('IKU.UJI.50', $log->payload_diff['sebelum']['kode_iku']);
        $this->assertSame('IKU.UJI.51', $log->payload_diff['sesudah']['kode_iku']);
        $this->assertArrayNotHasKey('satuan_id', $log->payload_diff['sesudah'], 'hanya kolom yang berubah');
        $this->assertSame('10.0000', $iku->fresh()->target, 'IKU lain tidak tersentuh');
    }

    public function test_update_may_keep_its_own_code_but_not_take_another(): void
    {
        $a = $this->iku(['kode_iku' => 'IKU.A']);
        $b = $this->iku(['kode_iku' => 'IKU.B']);
        $admin = $this->admin();

        $this->actingAs($admin)->putJson(route('iku.daftar.update', $a), $this->payload(['kode_iku' => 'IKU.A', 'updated_at' => $a->updated_at->toJSON()]))->assertOk();
        $this->actingAs($admin)->putJson(route('iku.daftar.update', $b), $this->payload(['kode_iku' => 'IKU.A', 'updated_at' => $b->updated_at->toJSON()]))
            ->assertUnprocessable()->assertJsonValidationErrors('kode_iku');
    }

    public function test_update_with_stale_updated_at_is_rejected_with_409(): void
    {
        $iku = $this->iku(['kode_iku' => 'IKU.UJI.01']);
        $dilihat = $iku->updated_at->toJSON();

        $this->travel(5)->seconds();
        $iku->update(['indikator_sasaran_program' => 'Diubah orang lain']);

        $this->actingAs($this->admin())->putJson(route('iku.daftar.update', $iku), $this->payload(['updated_at' => $dilihat]))
            ->assertConflict()->assertJsonPath('success', false);

        $this->assertSame('Diubah orang lain', $iku->fresh()->indikator_sasaran_program);
    }

    // -------------------------------------------------------------------- hapus

    public function test_unused_iku_is_soft_deleted_and_audited(): void
    {
        $iku = $this->iku();

        $this->actingAs($this->admin())->deleteJson(route('iku.daftar.destroy', $iku))
            ->assertOk()->assertJsonPath('success', true);

        $this->assertSoftDeleted($iku);
        $this->assertDatabaseHas('audit_log', ['entitas_id' => $iku->id, 'aksi' => 'DELETE']);
    }

    public function test_iku_with_unit_targets_iki_mapping_or_realisasi_cannot_be_deleted(): void
    {
        $admin = $this->admin();

        $denganUnit = $this->iku(['kode_iku' => 'IKU.U']);
        IkuUnitKerja::factory()->create(['iku_id' => $denganUnit->id]);
        $denganIki = $this->iku(['kode_iku' => 'IKU.I']);
        $denganIki->iki()->attach(Iki::factory()->create());
        $denganRealisasi = $this->iku(['kode_iku' => 'IKU.R', 'realisasi' => 5]);

        foreach ([$denganUnit, $denganIki, $denganRealisasi] as $iku) {
            $this->actingAs($admin)->deleteJson(route('iku.daftar.destroy', $iku))
                ->assertUnprocessable()
                ->assertJsonPath('message', fn ($m) => str_contains($m, 'tidak dapat dihapus') && str_contains($m, 'Nonaktif'));
            $this->assertNotSoftDeleted($iku);
        }
        $this->assertSame(0, AuditLog::where('aksi', 'DELETE')->count());
    }

    public function test_invalid_uuid_in_url_is_not_found(): void
    {
        $this->actingAs($this->admin())->deleteJson('/iku/bukan-uuid')->assertNotFound();
    }

    // -------------------------------------------------------------------- salin

    public function test_copy_duplicates_iku_with_relations_but_clears_targets_and_results(): void
    {
        $tujuan = TahunAnggaran::factory()->create(['tahun' => 2027]);
        $sumber = $this->iku(['kode_iku' => 'IKU.S.01', 'target' => 10, 'realisasi' => 7, 'catatan' => 'catatan lama']);
        $this->iku(['kode_iku' => 'IKU.S.02', 'target' => 20, 'status' => 'nonaktif', 'polaritas' => 'turun']);
        IkuJabatan::create(['iku_id' => $sumber->id, 'jabatan_id' => $this->jabatan[0]->id, 'level_pic' => 1]);
        IkuJabatan::create(['iku_id' => $sumber->id, 'jabatan_id' => $this->jabatan[0]->id, 'level_pic' => 3]);
        $sumber->sumberSistem()->attach($this->sumber[0]);
        $sumber->verifikator()->attach($this->unit[1]);
        DokumenBukti::factory()->create(['iku_id' => $sumber->id, 'nama_dokumen' => 'Dok Salin']);
        KatalogKegiatan::factory()->create(['iku_id' => $sumber->id, 'kode_kegiatan' => 'KEG-1', 'nama_kegiatan' => 'Kegiatan Salin']);
        IkuUnitKerja::factory()->create(['iku_id' => $sumber->id]);

        $this->pilihTahun($tujuan)->actingAs($this->admin())
            ->postJson(route('iku.daftar.salin'), ['sumber_tahun_anggaran_id' => $this->tahun->id])
            ->assertCreated()
            ->assertJsonPath('data.disalin', 2)
            ->assertJsonPath('data.dilewati', 0)
            ->assertJsonPath('message', '2 IKU disalin dari tahun 2026 ke tahun 2027.');

        $salinan = Iku::where('tahun_anggaran_id', $tujuan->id)->orderBy('kode_iku')->get();
        $this->assertCount(2, $salinan);

        $s1 = $salinan[0];
        $this->assertSame('IKU.S.01', $s1->kode_iku);
        $this->assertNotSame($sumber->id, $s1->id);
        $this->assertNull($s1->target);
        $this->assertNull($s1->realisasi);
        $this->assertNull($s1->catatan);
        $this->assertSame($this->satuan->id, $s1->satuan_id);
        $this->assertEqualsCanonicalizing(
            [$this->jabatan[0]->id.'|1', $this->jabatan[0]->id.'|3'],
            IkuJabatan::where('iku_id', $s1->id)->get()->map(fn ($p) => $p->jabatan_id.'|'.$p->level_pic->value)->all(),
        );
        $this->assertSame([$this->sumber[0]->id], $s1->sumberSistem()->pluck('sumber_sistem.id')->all());
        $this->assertSame([$this->unit[1]->id], $s1->verifikator()->pluck('unit_kerja.id')->all());
        $this->assertSame(['Dok Salin'], $s1->dokumenBukti()->pluck('nama_dokumen')->all());
        $this->assertSame(['Kegiatan Salin'], $s1->katalogKegiatan()->pluck('nama_kegiatan')->all());
        $this->assertSame(0, IkuUnitKerja::where('iku_id', $s1->id)->count(), 'target unit tidak ikut disalin');

        $this->assertSame('nonaktif', $salinan[1]->status->value);
        $this->assertSame('turun', $salinan[1]->polaritas->value);

        // Sumber tidak berubah.
        $this->assertSame('10.0000', $sumber->fresh()->target);
        $this->assertSame(1, AuditLog::where('aksi', 'CREATE')->where('entitas_id', $tujuan->id)->count());
    }

    public function test_copy_skips_codes_that_already_exist_in_the_target_year(): void
    {
        $tujuan = TahunAnggaran::factory()->create(['tahun' => 2027]);
        $this->iku(['kode_iku' => 'IKU.S.01']);
        $this->iku(['kode_iku' => 'IKU.S.02']);
        $this->iku(['kode_iku' => 'IKU.S.01', 'tahun_anggaran_id' => $tujuan->id, 'target' => 99]);
        $dihapus = $this->iku(['kode_iku' => 'IKU.S.02', 'tahun_anggaran_id' => $tujuan->id]);
        $dihapus->delete();

        $this->pilihTahun($tujuan)->actingAs($this->admin())
            ->postJson(route('iku.daftar.salin'), ['sumber_tahun_anggaran_id' => $this->tahun->id])
            ->assertCreated()
            ->assertJsonPath('data.disalin', 0)
            ->assertJsonPath('data.dilewati', 2);

        $this->assertSame(2, Iku::withTrashed()->where('tahun_anggaran_id', $tujuan->id)->count());
        $this->assertSame('99.0000', Iku::where('tahun_anggaran_id', $tujuan->id)->where('kode_iku', 'IKU.S.01')->value('target'));
    }

    public function test_copy_validation_and_locked_target(): void
    {
        $tujuan = TahunAnggaran::factory()->create(['tahun' => 2027]);
        $this->iku(['kode_iku' => 'IKU.S.01']);
        $admin = $this->admin();

        // Sumber sama dengan tahun yang ditampilkan.
        $this->actingAs($admin)->postJson(route('iku.daftar.salin'), ['sumber_tahun_anggaran_id' => $this->tahun->id])
            ->assertUnprocessable()->assertJsonValidationErrors('sumber_tahun_anggaran_id');
        $this->actingAs($admin)->postJson(route('iku.daftar.salin'), [])->assertJsonValidationErrors('sumber_tahun_anggaran_id');
        $this->actingAs($admin)->postJson(route('iku.daftar.salin'), ['sumber_tahun_anggaran_id' => '0198f1d2-0000-7000-8000-000000000000'])
            ->assertJsonValidationErrors('sumber_tahun_anggaran_id');

        // Tahun tujuan terkunci.
        $tujuan->update(['terkunci' => true]);
        $this->pilihTahun($tujuan)->actingAs($admin)
            ->postJson(route('iku.daftar.salin'), ['sumber_tahun_anggaran_id' => $this->tahun->id])
            ->assertUnprocessable()->assertJsonValidationErrors('tahun_anggaran');
        $this->assertSame(0, Iku::where('tahun_anggaran_id', $tujuan->id)->count());
    }
}
