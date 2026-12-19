<?php

namespace App\View\Composers;

use App\Services\PengaturanService;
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
    public function __construct(
        private readonly TahunAnggaranAktif $tahunAktif,
        private readonly PengaturanService $pengaturan,
    ) {}

    public function compose(View $view): void
    {
        $view->with('pengaturan', $this->pengaturan->saatIni());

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

                if (isset($item['children']) && is_array($item['children'])) {
                    $children = [];
                    foreach ($item['children'] as $child) {
                        if (isset($child['ability']) && Gate::denies($child['ability'])) {
                            continue;
                        }
                        $children[] = $this->bangunItem($child);
                    }

                    if ($children !== []) {
                        $items[] = [
                            ...$item,
                            'url' => null,
                            'segera_hadir' => false,
                            'aktif' => collect($children)->contains('aktif', true),
                            'children' => $children,
                        ];
                    }

                    continue;
                }

                $items[] = $this->bangunItem($item);
            }

            if ($items !== []) {
                $grup[] = ['label' => $g['label'] ?? null, 'items' => $items];
            }
        }

        return $grup;
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    private function bangunItem(array $item): array
    {
        $tersedia = isset($item['route']) && Route::has($item['route']);

        return [
            ...$item,
            'url' => $tersedia ? route($item['route']) : null,
            'segera_hadir' => ! $tersedia,
            'aktif' => $tersedia && request()->routeIs(Str::beforeLast($item['route'], '.index').'*'),
            'children' => [],
        ];
    }
}
