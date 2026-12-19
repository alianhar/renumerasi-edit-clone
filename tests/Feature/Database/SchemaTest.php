<?php

namespace Tests\Feature\Database;

use App\Models\Iki;
use App\Models\Iku;
use App\Models\IkuUnitKerja;
use App\Models\Jabatan;
use App\Models\KelompokIndikator;
use App\Models\SasaranIndikator;
use App\Models\SumberSistem;
use App\Models\TahunAnggaran;
use App\Models\UnitKerja;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class SchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_pivot_rows_created_through_relations_get_uuid_v7_ids(): void
    {
        $iku = Iku::factory()->create();
        $sumber = SumberSistem::factory()->create();
        $jabatan = Jabatan::factory()->create();
        $unit = UnitKerja::factory()->create();
        $iki = Iki::factory()->create();

        $iku->sumberSistem()->attach($sumber);
        $iku->jabatanPic()->attach($jabatan, ['level_pic' => 2]);
        $iku->verifikator()->attach($unit);
        $iku->iki()->attach($iki);

        foreach (['iku_sumber_sistem', 'iku_jabatan', 'verifikator', 'iki_iku'] as $table) {
            $id = DB::table($table)->value('id');
            $this->assertTrue(Str::isUuid($id, 7), "{$table}.id bukan UUIDv7");
        }

        $this->assertSame(2, $iku->jabatanPic()->first()->pivot->level_pic->value);
    }

    public function test_iku_code_is_unique_per_year(): void
    {
        $iku = Iku::factory()->create(['kode_iku' => 'IKU.UINSU.01']);

        // Kode sama di tahun lain boleh.
        Iku::factory()->create(['kode_iku' => 'IKU.UINSU.01', 'tahun_anggaran_id' => TahunAnggaran::factory()]);

        $this->expectException(QueryException::class);
        Iku::factory()->create(['kode_iku' => 'IKU.UINSU.01', 'tahun_anggaran_id' => $iku->tahun_anggaran_id]);
    }

    public function test_sasaran_indikator_is_unique_per_kelompok_and_nama(): void
    {
        $kelompokA = KelompokIndikator::factory()->create();
        $kelompokB = KelompokIndikator::factory()->create();

        SasaranIndikator::factory()->create([
            'kelompok_indikator_id' => $kelompokA->id,
            'nama' => 'Sasaran Sama',
        ]);

        // Nama sama pada kelompok indikator berbeda diperbolehkan.
        SasaranIndikator::factory()->create([
            'kelompok_indikator_id' => $kelompokB->id,
            'nama' => 'Sasaran Sama',
        ]);

        $this->expectException(QueryException::class);
        SasaranIndikator::factory()->create([
            'kelompok_indikator_id' => $kelompokA->id,
            'nama' => 'Sasaran Sama',
        ]);
    }

    public function test_iku_unit_kerja_is_unique_per_iku_and_unit(): void
    {
        $row = IkuUnitKerja::factory()->create();

        $this->expectException(QueryException::class);
        IkuUnitKerja::factory()->create(['iku_id' => $row->iku_id, 'unit_kerja_id' => $row->unit_kerja_id]);
    }

    public function test_pic_level_is_part_of_the_unique_key(): void
    {
        $iku = Iku::factory()->create();
        $jabatan = Jabatan::factory()->create();

        // Jabatan sama boleh di level berbeda.
        $iku->jabatanPic()->attach($jabatan, ['level_pic' => 2]);
        $iku->jabatanPic()->attach($jabatan, ['level_pic' => 3]);
        $this->assertSame(2, $iku->jabatanPic()->count());

        $this->expectException(QueryException::class);
        $iku->jabatanPic()->attach($jabatan, ['level_pic' => 3]);
    }

    public function test_iki_and_sub_iki_have_description_columns_for_each_tier(): void
    {
        $kolom = ['deskripsi_pengukuran_1', 'deskripsi_pengukuran_2', 'deskripsi_pengukuran_3'];

        $this->assertTrue(Schema::hasColumns('iki', $kolom));
        $this->assertTrue(Schema::hasColumns('sub_iki', $kolom));
    }

    public function test_master_in_use_cannot_be_hard_deleted(): void
    {
        $row = IkuUnitKerja::factory()->create();

        $this->expectException(QueryException::class);
        UnitKerja::whereKey($row->unit_kerja_id)->forceDelete();
    }

    public function test_deleting_iku_removes_its_children(): void
    {
        $row = IkuUnitKerja::factory()->create();

        Iku::whereKey($row->iku_id)->forceDelete();

        $this->assertDatabaseMissing('iku_unit_kerja', ['id' => $row->id]);
    }
}
