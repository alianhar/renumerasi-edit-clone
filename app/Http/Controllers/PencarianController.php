<?php

namespace App\Http\Controllers;

use App\Models\Iku;
use App\Services\TahunAnggaranAktif;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

/**
 * Pencarian umum di header: menu/halaman yang dapat diakses dan IKU pada tahun anggaran terpilih.
 */
class PencarianController extends Controller
{
    public function __construct(private readonly TahunAnggaranAktif $tahunAktif) {}

    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user() !== null, 401);

        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 2) {
            return $this->success('Hasil pencarian dimuat.', []);
        }

        $kata = mb_strtolower($q);
        $hasil = [];

        foreach (config('menu', []) as $grup) {
            if (isset($grup['ability']) && Gate::denies($grup['ability'])) {
                continue;
            }

            foreach ($grup['items'] as $item) {
                if (isset($item['ability']) && Gate::denies($item['ability'])) {
                    continue;
                }

                $anak = $item['children'] ?? [];
                if ($anak !== []) {
                    foreach ($anak as $child) {
                        if (isset($child['ability']) && Gate::denies($child['ability'])) {
                            continue;
                        }
                        $this->tambahMenu($hasil, $child, $grup['label'] ?? 'Menu', $kata);
                    }
                } else {
                    $this->tambahMenu($hasil, $item, $grup['label'] ?? 'Menu', $kata);
                }
            }
        }

        if (Gate::allows('admin') && Route::has('pengaturan.index')
            && (mb_strpos('pengaturan umum', $kata) !== false
                || mb_strpos('atur identitas logo deskripsi aplikasi', $kata) !== false)) {
            $hasil[] = [
                'jenis' => 'Halaman',
                'judul' => 'Pengaturan Umum',
                'keterangan' => 'Atur identitas, logo, dan deskripsi aplikasi',
                'url' => route('pengaturan.index'),
            ];
        }

        if (Gate::allows('admin')) {
            $tahun = $this->tahunAktif->terpilih();
            if ($tahun !== null) {
                $pola = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q).'%';
                $daftarIku = Iku::query()
                    ->where('tahun_anggaran_id', $tahun->getKey())
                    ->where(function ($query) use ($pola): void {
                        $query->where('kode_iku', 'like', $pola)
                            ->orWhere('indikator_sasaran_program', 'like', $pola);
                    })
                    ->orderBy('kode_iku')
                    ->limit(10)
                    ->get(['kode_iku', 'indikator_sasaran_program']);

                foreach ($daftarIku as $iku) {
                    $hasil[] = [
                        'jenis' => 'IKU',
                        'judul' => $iku->kode_iku,
                        'keterangan' => $iku->indikator_sasaran_program,
                        'url' => route('iku.daftar.index', ['cari' => $iku->kode_iku]),
                    ];
                }
            }
        }

        $duplikat = [];
        $unik = [];
        foreach ($hasil as $item) {
            $kunci = $item['jenis'].'|'.$item['judul'].'|'.$item['url'];
            if (! isset($duplikat[$kunci])) {
                $duplikat[$kunci] = true;
                $unik[] = $item;
            }
            if (count($unik) >= 20) {
                break;
            }
        }

        return $this->success('Hasil pencarian dimuat.', $unik);
    }

    /**
     * @param  array<int, array<string, string>>  $hasil
     * @param  array<string, mixed>  $item
     */
    private function tambahMenu(array &$hasil, array $item, string $grup, string $kata): void
    {
        $label = (string) ($item['label'] ?? '');
        if ($label === '' || ! isset($item['route']) || ! Route::has($item['route'])) {
            return;
        }

        if (mb_strpos(mb_strtolower($label), $kata) === false && mb_strpos(mb_strtolower($grup), $kata) === false) {
            return;
        }

        $hasil[] = [
            'jenis' => 'Menu',
            'judul' => $label,
            'keterangan' => $grup === 'Menu' ? 'Buka halaman '.$label : 'Menu '.$grup,
            'url' => route($item['route']),
        ];
    }
}
