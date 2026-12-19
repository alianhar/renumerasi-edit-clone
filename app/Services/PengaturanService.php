<?php

namespace App\Services;

use App\Enums\AksiAudit;
use App\Models\Pengaturan;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Pengaturan umum aplikasi: identitas, deskripsi singkat, dan logo.
 * Dibaca sekali per request (scoped memo) lalu dapat dipakai ulang oleh sidebar, header, dan halaman masuk.
 */
class PengaturanService
{
    /** Kolom yang boleh masuk audit_log. */
    private const AUDIT_KOLOM = ['nama_aplikasi', 'nama_instansi', 'deskripsi_singkat', 'logo_path'];

    /** @var array<string, mixed>|null */
    private ?array $memo = null;

    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @return array{nama_aplikasi: string, nama_instansi: string, deskripsi_singkat: string, logo_path: ?string, logo_url: ?string}
     */
    public function saatIni(): array
    {
        if ($this->memo !== null) {
            return $this->memo;
        }

        try {
            $baris = DB::table('pengaturan')
                ->select(['nama_aplikasi', 'nama_instansi', 'deskripsi_singkat', 'logo_path'])
                ->first();
        } catch (QueryException $e) {
            // Halaman masuk tetap dapat dibuka sebelum migrasi tabel pengaturan dijalankan.
            report($e);
            $baris = null;
        }

        $logoPath = $baris?->logo_path;

        return $this->memo = [
            'nama_aplikasi' => $baris?->nama_aplikasi ?? config('app.name'),
            'nama_instansi' => $baris?->nama_instansi ?? 'UIN Sumatera Utara Medan',
            'deskripsi_singkat' => $baris?->deskripsi_singkat ?? 'Sistem informasi kinerja dan remunerasi perguruan tinggi.',
            'logo_path' => $logoPath,
            'logo_url' => $logoPath
                ? route('pengaturan.logo', ['v' => substr(md5($logoPath), 0, 8)])
                : null,
        ];
    }

    /**
     * @param  array{nama_aplikasi: string, nama_instansi?: ?string, deskripsi_singkat?: ?string}  $data
     */
    public function perbarui(array $data, ?UploadedFile $logo = null, bool $hapusLogo = false): array
    {
        $pathBaru = $logo ? $logo->store('logo', 'public') : null;

        try {
            [$pengaturan, $logoLama] = DB::transaction(function () use ($data, $pathBaru, $hapusLogo): array {
                $pengaturan = Pengaturan::query()->lockForUpdate()->first();
                $baru = $pengaturan === null;
                $sebelum = $baru ? [] : $pengaturan->only(self::AUDIT_KOLOM);
                $logoLama = $pengaturan?->logo_path;

                if ($baru) {
                    $pengaturan = new Pengaturan;
                }

                $pengaturan->fill([
                    'nama_aplikasi' => $data['nama_aplikasi'],
                    'nama_instansi' => $data['nama_instansi'] ?? null,
                    'deskripsi_singkat' => $data['deskripsi_singkat'] ?? null,
                ]);

                if ($pathBaru !== null) {
                    $pengaturan->logo_path = $pathBaru;
                } elseif ($hapusLogo) {
                    $pengaturan->logo_path = null;
                }

                $pengaturan->save();
                $this->audit->catat(
                    $baru ? AksiAudit::Create : AksiAudit::Update,
                    $pengaturan,
                    $sebelum,
                    $pengaturan->only(self::AUDIT_KOLOM),
                );

                return [$pengaturan, $logoLama];
            });
        } catch (Throwable $e) {
            if ($pathBaru !== null) {
                Storage::disk('public')->delete($pathBaru);
            }
            throw $e;
        }

        if ($logoLama && $logoLama !== $pengaturan->logo_path) {
            Storage::disk('public')->delete($logoLama);
        }

        $this->memo = null;

        return $this->saatIni();
    }
}
