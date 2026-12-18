<?php

namespace Tests\Unit;

use App\Enums\Polaritas;
use App\Services\Iku\CapaianIku;
use Tests\TestCase;

class CapaianIkuTest extends TestCase
{
    private CapaianIku $capaian;

    protected function setUp(): void
    {
        parent::setUp();

        $this->capaian = new CapaianIku;
    }

    public function test_higher_is_better_uses_realisasi_over_target(): void
    {
        // IKU.UINSU.01: target 10%, realisasi 8%.
        $this->assertSame(80.0, $this->capaian->hitung(Polaritas::Naik, '10.0000', '8.0000'));
        $this->assertSame(120.0, $this->capaian->hitung(Polaritas::Naik, 10, 12), 'capaian boleh di atas 100%');
        $this->assertSame(33.33, $this->capaian->hitung(Polaritas::Naik, 3, 1), 'dibulatkan 2 desimal');
        $this->assertSame(0.0, $this->capaian->hitung(Polaritas::Naik, 10, 0));
    }

    public function test_lower_is_better_uses_target_over_realisasi(): void
    {
        // IKU.UINSU.27 (masa tunggu): target 6 bulan, realisasi 8 bulan.
        $this->assertSame(75.0, $this->capaian->hitung(Polaritas::Turun, 6, 8));
        // IKU.UINSU.39 (peringkat): target peringkat 65, realisasi peringkat 80.
        $this->assertSame(81.25, $this->capaian->hitung(Polaritas::Turun, '65.0000', '80.0000'));
        $this->assertSame(200.0, $this->capaian->hitung(Polaritas::Turun, 6, 3), 'lebih cepat dari target');
    }

    public function test_returns_null_when_it_cannot_be_calculated(): void
    {
        $this->assertNull($this->capaian->hitung(Polaritas::Naik, null, 8));
        $this->assertNull($this->capaian->hitung(Polaritas::Naik, 10, null));
        $this->assertNull($this->capaian->hitung(Polaritas::Naik, '', ''));
        $this->assertNull($this->capaian->hitung(Polaritas::Naik, 0, 8), 'pembagi nol');
        $this->assertNull($this->capaian->hitung(Polaritas::Turun, 6, 0), 'pembagi nol');
        $this->assertNull($this->capaian->hitung(Polaritas::Turun, null, null));
    }

    public function test_handles_rupiah_amounts_exactly(): void
    {
        // IKU.UINSU.02: target 2026 Rp173.000.000.000; realisasi Rp153.080.000.000.
        $this->assertSame(88.49, $this->capaian->hitung(Polaritas::Naik, '173000000000.0000', '153080000000.0000'));
    }

    public function test_formula_note_is_only_given_when_sk_mentions_adjustment(): void
    {
        $this->assertNull($this->capaian->catatanRumus('(Realisasi / Target) x 100%'));
        $this->assertNull($this->capaian->catatanRumus(null));
        $this->assertStringContainsString(
            'penyesuaian',
            $this->capaian->catatanRumus('(Realisasi / Target) x 100% (dengan penyesuaian insentif/disinsentif SOP & SI Aset)'),
        );
    }

    public function test_rule_text_is_in_plain_indonesian_for_each_direction(): void
    {
        $this->assertSame('Capaian = Realisasi ÷ Target × 100%', $this->capaian->rumus(Polaritas::Naik));
        $this->assertStringStartsWith('Capaian = Target ÷ Realisasi × 100%', $this->capaian->rumus(Polaritas::Turun));
    }
}
