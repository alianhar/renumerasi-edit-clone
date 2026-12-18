# Aplikasi Remunerasi Kinerja UIN Sumatera Utara

Sistem informasi untuk menghitung kinerja dan remunerasi perangkat kampus UINSU (dosen, tenaga kependidikan/tendik, pimpinan,
bagian keuangan, dan jabatan lain) berdasarkan **IKU** (Indikator Kinerja Utama, level universitas/unit) dan **IKI**
(Indikator Kinerja Individu, level pegawai). Dikerjakan oleh vendor (tim 3 orang) untuk UINSU. Fokus saat ini: **modul admin**.

## WAJIB DIBACA SEBELUM BEKERJA

Berkas aturan dimuat lewat import `@` di bagian bawah file ini. Cek dengan `/memory show`; bila tidak muncul, BACA manual semua `.gemini/rules/*.md` sebelum mengubah apa pun. Patuhi seluruhnya; bila bertentangan dengan permintaan, tanyakan ke user.

| Berkas | Isi |
|---|---|
| `.gemini/rules/ENGINEERING.md` | Standar kode, lapisan, N+1, race condition, circular dependency, kontrak AJAX, testing, Definition of Done |
| `.gemini/rules/DESIGN.md` | UI/UX: palette, penyesuaian pengguna senior, **modal-first**, DataTables, SweetAlert, jQuery |
| `.gemini/rules/DATABASE.md` | Skema usulan (draft), konvensi, masalah & penanganan, pertanyaan terbuka |
| `.gemini/rules/SECURITY.md` | Keamanan aplikasi + larangan untuk agent AI |
| `.gemini/rules/WORKFLOW.md` | Alur 3 orang di satu branch `main`: pull dulu, file bersama, migrasi, konflik |

Aturan paling sering dilanggar (ringkasan; rinciannya di file di atas):
1. Awal sesi: `git pull --rebase origin main`, lalu **tanya user modul apa yang dipegang**. Hanya kerja di folder modul itu.
2. Tambah/ubah/lihat data = **modal**, bukan halaman form baru (kecuali form sangat besar & kompleks, dan user setuju).
3. Jangan hardcode nama aplikasi (belum final). Pakai `config('app.name')`.
4. Tulis >1 tabel = `DB::transaction()`. Duplikat dicegah unique constraint. Tanpa N+1. Tanpa query di Blade.
5. Dilarang `migrate:fresh`, `db:wipe`, `TRUNCATE`, `db:seed` ke DB aplikasi. Jangan baca/cetak `.env`.
6. Agent DILARANG mengedit file rules, `CLAUDE.md`, `AGENTS.md`, `GEMINI.md`. Aturan keliru = laporkan ke user.
7. Laporan akhir: sebut perintah verifikasi persis + hasilnya; jangan klaim lolos untuk yang tidak dijalankan.

## Stack & Perintah

- Laravel `^13.17`, PHP `^8.3` (runtime 8.4), MySQL, Blade, Tailwind 4 (Vite, hanya CSS), jQuery (AJAX), DataTables (client-side),
  SweetAlert2. Library dari CDN berversi + SRI; JS/CSS custom di `public/js|css/<folder>/` via `@yield('script'|'style')`.
  Tanpa SPA/realtime. Session/cache/queue = `database`. PHPUnit 12 (bukan Pest), Laravel Pint.
- Model memakai atribut Laravel 13 (`#[Fillable]`, `#[Hidden]`, `#[Table]`) dan **UUID (`HasUuids`, UUIDv7) untuk semua primary key**;
  contoh: `app/Models/Iku.php`.
- `php artisan test` · `vendor/bin/pint --test` · `npm run build` · `php artisan migrate --pretend`

## Keadaan Repo Saat Ini

- Sudah ada: login (`Auth/AuthController` + `LoginRequest`, username/email), audit log, skema database v1 (UUID) + seeder referensi dari
  `database/seeders/data/*.json`, fondasi UI (layout, menu dari `config/menu.php`, tahun anggaran di header, komponen Blade, `window.App` di `public/js/core/`).
- Master (modal): Tahun Anggaran, Unit Kerja, Jabatan, Satuan, Sumber Sistem, Kelompok Indikator, Sasaran Indikator.
- **Modul IKU**: Daftar IKU per tahun (halaman form + detail + salin dari tahun lain), realisasi + kalkulator simulasi capaian, target/realisasi per unit kerja,
  katalog kegiatan. Kunci periode (tahun terkunci) menolak semua tulis. Rujukan pola: `Master/Satuan*` (modal) dan `Iku/Iku*` (halaman form).
- Dashboard masih mock dari template (dikerjakan belakangan). Prototype lama di `docs/prototype/` (referensi saja).
- Belum ada: IKI, pengguna/role UI, tampilan audit log.
- Modul admin awal: `master` (unit kerja, jabatan, satuan, sumber sistem), `iku`, `iki`, `pengguna` (user, role, audit log).
  Pegawai ditunda. Data awal dari seeder; selanjutnya admin mengelola lewat UI.

## Istilah Domain

- **IKU**: 40 indikator kinerja utama universitas (`IKU.UINSU.01`…`40`) dari 3 kelompok kontrak: Perkin (Kemenag),
  Kontrak Kinerja/KK (Kemenkeu, BLU), KI (Institusional UINSU). Punya target tahunan 2026–2029, satuan, definisi operasional, formula capaian.
- **PIC 1/2/3**: penanggung jawab IKU bertingkat (PIC 1 Wakil Rektor; PIC 2 Dekan/Kabiro/Lembaga; PIC 3 pelaksana teknis).
- **Katalog kegiatan**: pekerjaan unit kerja yang dipetakan ke IKU (cascading ke 18 unit kerja).
- **IKI**: indikator individu, skema berbeda untuk Dosen dan Tendik, maksimal 150% (80% SKP + 70% insentif).
  IKI-1 = capaian SKP; IKI-2…5 = klaster insentif dengan sub-komponen dan skala nilai.
- **SKP** Sasaran Kinerja Pegawai · **BLU** Badan Layanan Umum · **KONKIN** Kontrak Kinerja · **SK Rektor** = dasar penetapan 40 IKU.
- IKU disimpan **per tahun anggaran** (target universitas di `iku`); target/realisasi **per unit kerja** di `iku_unit_kerja`.
  Rumus Rupiah remunerasi belum ada (pertanyaan terbuka).

## Dokumen Sumber (`docs/`)

Baca `.md`, JANGAN `.xlsx` (Excel hanya berisi rekap `COUNTIF/SUM`). Jangan baca `.md` penuh (sampai 1,2 MB): cari heading
`grep -nE "^# " docs/MinerU_markdown_*.md` lalu `sed -n 'a,bp'` rentang kecil. Rincian: `.gemini/rules/DATABASE.md` §2.
`note.txt` = catatan skema kasar awal; yang berlaku adalah `DATABASE.md`.

## Bahasa

Antarmuka dan pesan untuk pengguna: Bahasa Indonesia sederhana. Dokumen aturan: Bahasa Indonesia. Identifier kode: Inggris,
kecuali istilah domain (`UnitKerja`, `Iku`, `Iki`). Commit: Conventional Commits.

## Aturan Terimpor

@./.gemini/rules/ENGINEERING.md
@./.gemini/rules/DESIGN.md
@./.gemini/rules/DATABASE.md
@./.gemini/rules/SECURITY.md
@./.gemini/rules/WORKFLOW.md
