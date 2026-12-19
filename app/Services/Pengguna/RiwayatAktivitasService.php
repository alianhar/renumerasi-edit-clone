<?php

namespace App\Services\Pengguna;

use App\Enums\AksiAudit;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * Layanan Riwayat Aktivitas (read-only audit_log).
 * Daftar sengaja TIDAK men-SELECT kolom JSON payload_diff agar query & payload tetap ringan;
 * isi perubahan hanya dimuat on-demand saat admin membuka modal detail.
 */
class RiwayatAktivitasService
{
    /** Batas keras baris untuk DataTables client-side (ENGINEERING.md §5). */
    public const BATAS_BARIS = 2000;

    /** Rentang bawaan (hari, inklusif) saat halaman pertama dibuka. */
    public const RENTANG_DEFAULT_HARI = 30;

    /** Rentang maksimal (hari, inklusif) per permintaan (ENGINEERING.md §5). */
    public const RENTANG_MAKS_HARI = 90;

    /** Aksi perubahan data yang ditampilkan di Riwayat Aktivitas (tanpa login/logout repetitif). */
    public const AKSI_AKTIVITAS = [
        AksiAudit::Create->value,
        AksiAudit::Update->value,
        AksiAudit::Delete->value,
    ];

    /** Peta statis tabel -> label ramah pengguna (menghindari query DISTINCT pada audit_log). */
    public const LABEL_ENTITAS = [
        'tahun_anggaran' => 'Tahun Anggaran',
        'unit_kerja' => 'Unit Kerja',
        'jabatan' => 'Jabatan',
        'satuan' => 'Satuan',
        'sumber_sistem' => 'Sumber Sistem',
        'kelompok_indikator' => 'Kelompok Indikator',
        'sasaran_indikator' => 'Sasaran Indikator',
        'iku' => 'Daftar IKU',
        'iku_unit_kerja' => 'Target IKU per Unit Kerja',
        'katalog_kegiatan' => 'Katalog Kegiatan',
        'sifat_komponen' => 'Sifat Komponen IKI',
        'iki' => 'Daftar IKI',
        'sub_iki' => 'Sub IKI',
    ];

    /**
     * Daftar ringkas aktivitas dalam rentang tanggal tertentu (tanpa kolom payload_diff).
     *
     * @param  array{dari: string, sampai: string, aksi?: ?string, entitas_tabel?: ?string, user_id?: ?string}  $filter
     * @return array<int, array<string, mixed>>
     */
    public function daftarBaris(array $filter): array
    {
        $mulai = Carbon::createFromFormat('Y-m-d', $filter['dari'])->startOfDay();
        $akhir = Carbon::createFromFormat('Y-m-d', $filter['sampai'])->endOfDay();

        $query = AuditLog::query()
            ->select(['id', 'user_id', 'aksi', 'entitas_tabel', 'entitas_id', 'created_at'])
            ->selectRaw('payload_diff IS NOT NULL as ada_detail')
            ->with('user:id,name,username,role')
            ->whereBetween('created_at', [$mulai, $akhir]);

        if (! empty($filter['aksi'])) {
            $query->where('aksi', $filter['aksi']);
        } else {
            $query->whereIn('aksi', self::AKSI_AKTIVITAS);
        }

        if (! empty($filter['entitas_tabel'])) {
            $query->where('entitas_tabel', $filter['entitas_tabel']);
        }

        if (! empty($filter['user_id'])) {
            $query->where('user_id', $filter['user_id']);
        }

        return $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(self::BATAS_BARIS)
            ->get()
            ->map(fn (AuditLog $log) => [
                'id' => $log->id,
                'waktu' => $log->created_at?->timezone(config('app.timezone'))->format('d/m/Y H:i:s'),
                'waktu_iso' => $log->created_at?->toJSON(),
                'pengguna' => $log->user ? $log->user->name : 'Sistem',
                'username' => $log->user?->username,
                'peran' => $this->labelPeran($log->user?->role),
                'aksi' => $log->aksi,
                'aksi_label' => $this->labelAksi($log->aksi),
                'entitas_tabel' => $log->entitas_tabel,
                'entitas_label' => $this->labelEntitas($log->entitas_tabel),
                'entitas_id' => $log->entitas_id,
                'ada_detail' => (bool) $log->getAttribute('ada_detail'),
            ])
            ->all();
    }

    /**
     * Isi modal Detail untuk satu entri audit_log (memuat payload_diff on-demand).
     *
     * @return array<string, mixed>
     */
    public function detail(AuditLog $log): array
    {
        $log->load('user:id,name,username,role');

        $diff = is_array($log->payload_diff) ? $log->payload_diff : [];
        $sebelum = is_array($diff['sebelum'] ?? null) ? $diff['sebelum'] : [];
        $sesudah = is_array($diff['sesudah'] ?? null) ? $diff['sesudah'] : [];
        $kolom = array_values(array_unique([...array_keys($sebelum), ...array_keys($sesudah)]));

        $perubahan = array_map(fn (string $k) => [
            'kolom' => $this->labelKolom($k),
            'sebelum' => $this->formatNilai($sebelum[$k] ?? null),
            'sesudah' => $this->formatNilai($sesudah[$k] ?? null),
        ], $kolom);

        return [
            'id' => $log->id,
            'waktu' => $log->created_at?->timezone(config('app.timezone'))->format('d/m/Y H:i:s'),
            'pengguna' => $log->user ? $log->user->name : 'Sistem',
            'username' => $log->user?->username,
            'peran' => $this->labelPeran($log->user?->role),
            'aksi' => $log->aksi,
            'aksi_label' => $this->labelAksi($log->aksi),
            'entitas_label' => $this->labelEntitas($log->entitas_tabel),
            'entitas_id' => $log->entitas_id,
            'perubahan' => $perubahan,
        ];
    }

    /**
     * Pilihan dropdown filter halaman Riwayat Aktivitas.
     *
     * @return array{aksi: list<array{value: string, label: string}>, entitas: array<string, string>, pengguna: list<array{id: string, nama: string, username: ?string}>, default_dari: string, default_sampai: string}
     */
    public function opsiFilter(): array
    {
        return [
            'aksi' => array_map(fn (string $aksi) => [
                'value' => $aksi,
                'label' => $this->labelAksi($aksi),
            ], self::AKSI_AKTIVITAS),
            'entitas' => self::LABEL_ENTITAS,
            'pengguna' => User::query()
                ->orderBy('name')
                ->limit(500)
                ->get(['id', 'name', 'username'])
                ->map(fn (User $u) => ['id' => $u->id, 'nama' => $u->name, 'username' => $u->username])
                ->all(),
            'default_dari' => now()->subDays(self::RENTANG_DEFAULT_HARI - 1)->toDateString(),
            'default_sampai' => now()->toDateString(),
        ];
    }

    public function labelAksi(?string $aksi): string
    {
        return match ($aksi) {
            AksiAudit::Create->value => 'Tambah Data',
            AksiAudit::Update->value => 'Ubah Data',
            AksiAudit::Delete->value => 'Hapus Data',
            AksiAudit::Login->value => 'Masuk Sistem',
            AksiAudit::LoginGagal->value => 'Gagal Masuk',
            AksiAudit::Logout->value => 'Keluar Sistem',
            default => $aksi ?: '–',
        };
    }

    public function labelPeran(?string $role): string
    {
        return match ($role) {
            User::ROLE_SUPER_ADMIN => 'Super Admin',
            User::ROLE_PEGAWAI => 'Pegawai',
            default => $role ? ucwords(str_replace('_', ' ', $role)) : '–',
        };
    }

    public function labelEntitas(?string $tabel): string
    {
        if ($tabel === null || $tabel === '') {
            return '–';
        }

        return self::LABEL_ENTITAS[$tabel] ?? $tabel;
    }

    private function labelKolom(string $kolom): string
    {
        return ucfirst(str_replace('_', ' ', $kolom));
    }

    private function formatNilai(mixed $nilai): string
    {
        if ($nilai === null || $nilai === '') {
            return '–';
        }
        if (is_bool($nilai)) {
            return $nilai ? 'Ya' : 'Tidak';
        }
        if (is_array($nilai)) {
            if ($nilai === []) {
                return '–';
            }

            return implode(', ', array_map(fn ($v) => is_scalar($v) ? (string) $v : json_encode($v), $nilai));
        }

        return (string) $nilai;
    }
}
