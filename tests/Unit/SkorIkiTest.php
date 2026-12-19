<?php

namespace Tests\Unit;

use App\Enums\AktorIki;
use App\Models\Iki;
use App\Models\SubIki;
use App\Services\Iki\IkiService;
use App\Services\Iki\SkorIki;
use Illuminate\Support\Collection;
use PHPUnit\Framework\TestCase;

class SkorIkiTest extends TestCase
{
    private SkorIki $skor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->skor = new SkorIki;
    }

    public function test_tendik_kehadiran_proporsional_alpa(): void
    {
        $sub = new SubIki([
            'aktor' => AktorIki::Tendik->value,
            'kode' => 'IKI-2A',
            'bobot' => '15.00',
        ]);

        $this->assertSame('proporsional_alpa', $this->skor->strategiItem($sub));
        $this->assertSame(15.0, $this->skor->hitungItem($sub, 0));
        $this->assertSame(10.0, $this->skor->hitungItem($sub, 7));
        $this->assertSame(0.0, $this->skor->hitungItem($sub, 21));
        $this->assertSame(0.0, $this->skor->hitungItem($sub, 25));
    }

    public function test_tendik_klaster_iki_2_batas_tier_30_20_10(): void
    {
        $iki2 = new Iki([
            'aktor' => AktorIki::Tendik->value,
            'kode' => 'IKI-2',
            'klaster' => 'Kedisiplinan Kehadiran & Mutu Layanan Prima',
            'bobot' => '30.00',
            'label_pengukuran_1' => 'Skor kepuasan & kehadiran >= 80%',
            'nilai_pengukuran_1_min' => '80',
            'nilai_pengukuran_1_max' => '100',
            'skor_pengukuran_1' => '30.00',
            'label_pengukuran_2' => 'Skor kepuasan & kehadiran 70% - 79,9%',
            'nilai_pengukuran_2_min' => '70',
            'nilai_pengukuran_2_max' => '79.99',
            'skor_pengukuran_2' => '20.00',
            'label_pengukuran_3' => 'Skor kepuasan & kehadiran < 70%',
            'nilai_pengukuran_3_min' => '0',
            'nilai_pengukuran_3_max' => '69.99',
            'skor_pengukuran_3' => '10.00',
        ]);

        $this->assertSame('tier', $this->skor->strategiItem($iki2));
        $this->assertSame(30.0, $this->skor->hitungItem($iki2, 80));
        $this->assertSame(20.0, $this->skor->hitungItem($iki2, 79.99));
        $this->assertSame(20.0, $this->skor->hitungItem($iki2, 70));
        $this->assertSame(10.0, $this->skor->hitungItem($iki2, 69.99));
        $this->assertSame(10.0, $this->skor->hitungItem($iki2, 0));
        $this->assertSame(0.0, $this->skor->hitungItem($iki2, null));
    }

    public function test_skema_tendik_murni_5_klaster_tanpa_sub(): void
    {
        $iki1 = new Iki(['aktor' => AktorIki::Tendik->value, 'kode' => 'IKI-1', 'klaster' => 'SKP', 'bobot' => '80.00']);
        $iki1->id = 't-1';
        $iki1->setRelation('subIki', new Collection);

        $iki2 = new Iki([
            'aktor' => AktorIki::Tendik->value,
            'kode' => 'IKI-2',
            'klaster' => 'Kedisiplinan & Layanan',
            'bobot' => '30.00',
            'label_pengukuran_1' => 'Skor kepuasan & kehadiran >= 80%',
            'nilai_pengukuran_1_min' => '80',
            'nilai_pengukuran_1_max' => '100',
            'skor_pengukuran_1' => '30.00',
            'label_pengukuran_2' => 'Skor kepuasan & kehadiran 70% - 79,9%',
            'nilai_pengukuran_2_min' => '70',
            'nilai_pengukuran_2_max' => '79.99',
            'skor_pengukuran_2' => '20.00',
            'label_pengukuran_3' => 'Skor kepuasan & kehadiran < 70%',
            'nilai_pengukuran_3_min' => '0',
            'nilai_pengukuran_3_max' => '69.99',
            'skor_pengukuran_3' => '10.00',
        ]);
        $iki2->id = 't-2';
        $iki2->setRelation('subIki', new Collection);

        $iki3 = new Iki(['aktor' => AktorIki::Tendik->value, 'kode' => 'IKI-3', 'klaster' => 'Kompetensi', 'bobot' => '10.00']);
        $iki3->id = 't-3';
        $iki3->setRelation('subIki', new Collection);

        $iki4 = new Iki(['aktor' => AktorIki::Tendik->value, 'kode' => 'IKI-4', 'klaster' => 'Program Prioritas', 'bobot' => '10.00']);
        $iki4->id = 't-4';
        $iki4->setRelation('subIki', new Collection);

        $iki5 = new Iki(['aktor' => AktorIki::Tendik->value, 'kode' => 'IKI-5', 'klaster' => 'Kepakaran', 'bobot' => '20.00']);
        $iki5->id = 't-5';
        $iki5->setRelation('subIki', new Collection);

        $hasil = $this->skor->hitungSkema(new Collection([$iki1, $iki2, $iki3, $iki4, $iki5]), [
            'klaster' => [
                't-1' => 100,
                't-2' => 85,
                't-3' => true,
                't-4' => true,
                't-5' => true,
            ],
        ]);

        $this->assertSame(80.0, $hasil['skor_skp']);
        $this->assertSame(70.0, $hasil['skor_insentif']);
        $this->assertSame(150.0, $hasil['total_skor']);
    }

    public function test_ringkas_kode_iku(): void
    {
        $this->assertSame('', IkiService::ringkasKodeIku([]));
        $this->assertSame('IKU.UINSU.07', IkiService::ringkasKodeIku(['IKU.UINSU.07']));
        $this->assertSame(
            'IKU.UINSU.01-03',
            IkiService::ringkasKodeIku(['IKU.UINSU.01', 'IKU.UINSU.02', 'IKU.UINSU.03']),
        );
        $this->assertSame(
            'IKU.UINSU.01-03 & 05-07',
            IkiService::ringkasKodeIku(['IKU.UINSU.01', 'IKU.UINSU.02', 'IKU.UINSU.03', 'IKU.UINSU.05', 'IKU.UINSU.06', 'IKU.UINSU.07']),
        );
        $this->assertSame(
            'IKU.UINSU.09-10 & 16 & 18 & 36 & 39',
            IkiService::ringkasKodeIku(['IKU.UINSU.09', 'IKU.UINSU.10', 'IKU.UINSU.16', 'IKU.UINSU.18', 'IKU.UINSU.36', 'IKU.UINSU.39']),
        );
        // Acak dan duplikat tetap terurut serta terdeduplikasi.
        $this->assertSame(
            'IKU.UINSU.09-10 & 16',
            IkiService::ringkasKodeIku(['IKU.UINSU.16', 'IKU.UINSU.10', 'IKU.UINSU.09', 'IKU.UINSU.09', '']),
        );
        // Lintas prefix dan kode tanpa angka belakang.
        $this->assertSame(
            'IKU.UINSU.01-02 & KK.01-02 & KHUSUS',
            IkiService::ringkasKodeIku(['KK.02', 'IKU.UINSU.02', 'KHUSUS', 'IKU.UINSU.01', 'KK.01']),
        );
    }

    public function test_dosen_publikasi_tier_t0_t1_t2(): void
    {
        $sub = new SubIki([
            'aktor' => AktorIki::Dosen->value,
            'kode' => 'IKI-3A',
            'bobot' => '15.00',
            'label_pengukuran_1' => 'T-0',
            'nilai_pengukuran_1_min' => '0',
            'nilai_pengukuran_1_max' => '0',
            'skor_pengukuran_1' => '15.00',
            'label_pengukuran_2' => 'T-1',
            'nilai_pengukuran_2_min' => '1',
            'nilai_pengukuran_2_max' => '1',
            'skor_pengukuran_2' => '10.00',
            'label_pengukuran_3' => 'T-2',
            'nilai_pengukuran_3_min' => '2',
            'nilai_pengukuran_3_max' => '2',
            'skor_pengukuran_3' => '5.00',
        ]);

        $this->assertSame(15.0, $this->skor->hitungItem($sub, 0));
        $this->assertSame(10.0, $this->skor->hitungItem($sub, 1));
        $this->assertSame(5.0, $this->skor->hitungItem($sub, 2));
        $this->assertSame(0.0, $this->skor->hitungItem($sub, 3));
    }

    public function test_skema_hirarki_klaster_sub_dan_plafon_150_persen(): void
    {
        $iki1 = new Iki(['aktor' => AktorIki::Dosen->value, 'kode' => 'IKI-1', 'klaster' => 'SKP', 'bobot' => '80.00']);
        $iki1->id = 'iki-1';
        $iki1->setRelation('subIki', new Collection);

        $iki2 = new Iki(['aktor' => AktorIki::Dosen->value, 'kode' => 'IKI-2', 'klaster' => 'OBE', 'bobot' => '20.00']);
        $iki2->id = 'iki-2';
        $sub2a = new SubIki(['aktor' => AktorIki::Dosen->value, 'kode' => 'IKI-2A', 'klaster' => 'RPS', 'bobot' => '10.00']);
        $sub2a->id = 'sub-2a';
        $sub2b = new SubIki(['aktor' => AktorIki::Dosen->value, 'kode' => 'IKI-2B', 'klaster' => 'Prestasi', 'bobot' => '10.00']);
        $sub2b->id = 'sub-2b';
        $iki2->setRelation('subIki', new Collection([$sub2a, $sub2b]));

        $daftar = new Collection([$iki1, $iki2]);

        // Saat klaster IKI-2 aktif dan sub 2A terpenuhi: SKP 75% (60%) + 2A (10%) = 70%.
        $aktif = $this->skor->hitungSkema($daftar, [
            'klaster' => ['iki-1' => 75, 'iki-2' => true],
            'sub' => ['sub-2a' => true, 'sub-2b' => false],
        ]);
        $this->assertSame(60.0, $aktif['skor_skp']);
        $this->assertSame(10.0, $aktif['skor_insentif']);
        $this->assertSame(70.0, $aktif['total_skor']);

        // Saat klaster IKI-2 dimatikan, sub di dalamnya bernilai 0 walau dicentang.
        $nonaktif = $this->skor->hitungSkema($daftar, [
            'klaster' => ['iki-1' => 100, 'iki-2' => false],
            'sub' => ['sub-2a' => true, 'sub-2b' => true],
        ]);
        $this->assertSame(80.0, $nonaktif['skor_skp']);
        $this->assertSame(0.0, $nonaktif['skor_insentif']);
        $this->assertSame(80.0, $nonaktif['total_skor']);
    }
}
