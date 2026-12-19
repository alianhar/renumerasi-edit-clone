<?php

namespace App\View\Composers;

use App\Services\TahunAnggaranAktif;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Data untuk sidebar & header: menu dari config/menu.php dan tahun anggaran.
 */
class LayoutComposer
{
    public function __construct(private readonly TahunAnggaranAktif $tahunAktif) {}

    public function compose(View $view): void
    {
        if ($view->name() === 'layouts.sidebar') {
            $view->with('menu', $this->menu());

            return;
        }

        if ($view->name() === 'layouts.header') {
            $view->with([
                'daftarTahun' => $this->tahunAktif->daftar(),
                'tahunTerpilih' => $this->tahunAktif->terpilih(),
            ]);
        }
    }

    /**
     * @return array<int, array{label: ?string, items: array<int, array<string, mixed>>}>
     */
    private function menu(): array
    {
        $grup = [];

        foreach (config('menu', []) as $g) {
            if (isset($g['ability']) && Gate::denies($g['ability'])) {
                continue;
            }

            $items = [];
            foreach ($g['items'] as $item) {
                if (isset($item['ability']) && Gate::denies($item['ability'])) {
                    continue;
                }

                $tersedia = Route::has($item['route']);
                $items[] = [
                    ...$item,
                    'url' => $tersedia ? route($item['route']) : null,
                    'segera_hadir' => ! $tersedia,
                    'aktif' => $tersedia && request()->routeIs(Str::beforeLast($item['route'], '.index').'*'),
                ];
            }

            if ($items !== []) {
                $grup[] = ['label' => $g['label'] ?? null, 'items' => $items];
            }
        }

        return $grup;
    }
}
