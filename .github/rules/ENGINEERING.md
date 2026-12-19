# ENGINEERING.md — Standar Kode (WAJIB)

> Dokumen ini hanya diubah oleh pemilik repo. Agent DILARANG mengedit file di `.claude/rules`,
> `.gemini/rules`, `.opencode/rules`, `CLAUDE.md`, `AGENTS.md`, `GEMINI.md`. Bila aturan
> menghalangi tugas atau tampak keliru, berhenti dan laporkan ke user.

## 1. Stack & Perintah

- Laravel `^13.17`, PHP `^8.3` (runtime 8.4), MySQL (`DB_DATABASE` dari `.env`), Blade, Tailwind 4 via Vite,
  jQuery, DataTables, SweetAlert2. Tanpa SPA, tanpa realtime; reload halaman wajar.
- Test: PHPUnit 12 (bukan Pest). Format: Laravel Pint.
- Session, cache, queue memakai driver `database`. `Cache::tags()` tidak didukung; pakai key berawalan domain.
- Model Laravel 13 memakai atribut: `#[Fillable([...])]`, `#[Hidden([...])]`, `#[Table(...)]`.
  Ikuti pola `app/Models/User.php` / `app/Models/Iku.php`. Jangan pakai properti `$fillable`/`$hidden`.
- Semua model memakai `HasUuids` (UUIDv7). Relasi many-to-many wajib `->using(KelasPivot::class)`. Detail: `DATABASE.md` §1.
- Perintah verifikasi:
  - `php artisan test` (atau `--filter=NamaTest`)
  - `vendor/bin/pint --test` (perbaiki: `vendor/bin/pint`)
  - `npm run build`
  - `php artisan migrate --pretend` sebelum migrasi dijalankan
- Nama aplikasi BELUM final. Jangan menulis nama produk di kode, view, atau dokumen baru.
  Pakai `config('app.name')` (Blade: `{{ config('app.name') }}`); nilainya dari `APP_NAME` di `.env`.

## 2. Struktur Modul

```
app/Http/Controllers/<Modul>/<Entitas>Controller.php
app/Http/Requests/<Modul>/<Aksi><Entitas>Request.php
app/Services/<Modul>/<Entitas>Service.php
app/Policies/<Entitas>Policy.php
app/Models/<Entitas>.php
routes/modules/<modul>.php          (di-load satu baris dari routes/web.php)
resources/views/<modul>/<entitas>/  (index.blade.php + partials/)
public/js/<modul>/<entitas>.js         (JS halaman, dipanggil @section('script'))
public/css/<modul>/<entitas>.css       (opsional, dipanggil @section('style'))
tests/Feature/<Modul>/
```

Modul: `master` (tahun anggaran, unit kerja, jabatan, satuan, sumber sistem, kelompok & sasaran indikator), `iku` (daftar IKU, realisasi & simulasi,
target per unit, katalog), `iki`, `pengguna` (user, role, audit log). Folder IKU: `app/{Http/Controllers,Http/Requests,Services}/Iku/`.
Kerjakan hanya di folder modul yang dipegang. Menyentuh file bersama: lihat `WORKFLOW.md`.

## 3. Lapisan & Batas Tanggung Jawab

- Controller hanya: terima FormRequest → panggil Policy (`$this->authorize()` / `Gate::authorize()`) →
  panggil SATU Service → kembalikan JSON/view. Tanpa query bisnis, tanpa perhitungan. Maksimal 50 baris per method.
- Service memegang logika bisnis, transaksi, dan audit log. Satu Service per entitas/aksi bisnis.
- Model: relasi, scope, cast, accessor. Tanpa logika alur.
- Blade: tampilan saja. Dilarang query DB, dilarang logika bisnis.
- Jangan membuat abstraksi sebelum ada 2 pemakai. Tanpa Repository generik, tanpa interface satu implementasi,
  tanpa DTO untuk satu field. Helper sekali pakai = `private` method.
- Ketergantungan satu arah: `Controller → Service → Model`. Dilarang Service memanggil Controller, dan dilarang
  dua Service saling memanggil (circular). Bila dua Service butuh logika sama, ekstrak ke Action kecil atau scope Model.
  Antar modul saling baca lewat Model/relasi, bukan memanggil Service modul lain.

## 4. Kontrak AJAX

Semua endpoint AJAX (jQuery) mengembalikan JSON seragam:

```json
{ "success": true, "message": "Data berhasil disimpan.", "data": {}, "errors": {} }
```

- Validasi gagal: HTTP 422, `errors` = `{ "field": ["pesan"] }` (bawaan Laravel). Tampilkan per field di form.
- 403/404/419/500: pesan umum berbahasa Indonesia; detail teknis hanya di log.
- Mutasi (POST/PUT/PATCH/DELETE) wajib CSRF (header `X-CSRF-TOKEN` dari meta tag). Dilarang mengubah data lewat GET.
- Pesan untuk pengguna berbahasa Indonesia, sederhana, tanpa istilah teknis.

## 5. DataTables Client-Side dengan Pagar

Keputusan tim: semua tabel client-side. Agar tidak berat, endpoint data WAJIB:
- Memfilter data (tahun/periode/unit/status) dan membatasi hasil maksimal **2000 baris**. Dilarang `->get()` tanpa filter/limit.
- `audit_log` wajib rentang tanggal (default 30 hari, maksimal 90 hari per permintaan).
- `select()` eksplisit hanya kolom yang dipakai kolom tabel. Dilarang `select('tabel.*')`.
- Menghitung agregat di SQL (`withCount`, `selectRaw` + `GROUP BY`), bukan menarik semua baris lalu dihitung di PHP/JS.
- Bila hasil menyentuh batas 2000, kembalikan petunjuk "persempit filter" di respons, jangan memotong diam-diam.

## 6. N+1 dan Query

- Query relasional wajib eager loading (`->with([...])`, `withCount`). Query di dalam loop dilarang.
- Aktifkan `Model::preventLazyLoading(! app()->isProduction())` di `AppServiceProvider::boot()`.
  Dilarang menjalankan query di `boot()`.
- Anggaran: maksimal 15 query DB per request halaman/endpoint (di luar session). Buktikan lewat test
  (`DB::enableQueryLog()` / `assertQueryCount`) pada endpoint daftar.
- Single record: `first()`/`firstOrFail()`, bukan `get()->first()`. Operasi massal: `chunkById(500)`.
- Data referensi yang jarang berubah (`unit_kerja`, `satuan`, `jabatan`) boleh `Cache::remember` ≥ 3600 detik;
  invalidasi dengan `Cache::forget()` saat master diubah.

## 7. Race Condition & Integritas

- Penulisan ke >1 tabel wajib `DB::transaction()`, termasuk `audit_log` (satu transaksi dengan perubahannya).
- Duplikat dicegah di DATABASE (unique constraint), bukan hanya di validasi. Simpan target/realisasi dengan `upsert()`/`updateOrCreate`
  pada kunci unik. Tangkap `QueryException` duplikat → 422 pesan ramah.
- Nomor/kode berurutan: hitung di dalam transaksi dengan `lockForUpdate()` atau andalkan unique constraint + retry.
  Dilarang `max(x)+1` di luar transaksi.
- Edit bersamaan: form edit mengirim `updated_at` terakhir yang dilihat; Service menolak (409) bila sudah berubah.
- Klik ganda: tombol submit di-disable saat request berjalan; endpoint tulis idempoten bila memungkinkan.
- Nilai turunan (capaian IKU, skor IKI) dihitung di SATU tempat (Service/Action), tidak diinput manual, tidak disimpan ganda.
- Data yang sudah dipakai relasi dilarang hard delete; pakai nonaktif (`aktif=false`) atau soft delete.

## 8. Gaya Kode

- PSR-12 via Pint. Type hint parameter dan return. Gunakan backed enum PHP untuk nilai tetap (role, status, tipe).
- Nama kelas/method/variabel Inggris untuk istilah teknis; istilah domain Indonesia dipertahankan
  (`UnitKerja`, `Iku`, `Iki`, `KatalogKegiatan`). Tabel/kolom snake_case (lihat `DATABASE.md`).
- Dilarang `dd`, `dump`, `var_dump`, `console.log`, `debugger`, kode mati, atau komentar kode yang dinonaktifkan di commit.
- Dilarang `catch` kosong. Gunakan `report($e)` / `Log::error()` dengan konteks (ID, aksi), kembalikan pesan umum.
- JS: berkas per halaman di `public/js/<modul>/`, IIFE + `window.App` (tanpa `import`), event delegation, tanpa `onclick=` inline,
  tanpa `<script>` inline berisi logika. Dipanggil via `@section('script')` + `asset_v()`. Detail: `DESIGN.md` §5.
- Rujukan pola modul lengkap (salin untuk entitas lain): `app/Http/Controllers/Master/SatuanController.php`,
  `app/Http/Requests/Master/SimpanSatuanRequest.php`, `app/Policies/SatuanPolicy.php`, `app/Services/Master/SatuanService.php`,
  `resources/views/master/satuan/`, `public/js/master/satuan.js`, `tests/Feature/Master/SatuanTest.php`.
- Respons JSON lewat `$this->success($pesan, $data, $status, $meta)` (base Controller). Audit lewat `App\Services\AuditLogger::catat()`
  di dalam transaksi Service. Akses admin: Gate `admin` (sementara `super_admin`); per aksi tetap Policy.
- Cache hanya berisi array/skalar: Laravel 13 tidak meng-unserialize objek dari cache (`serializable_classes = false`).
  Model dibentuk ulang dengan `Model::hydrate($rows)`. Contoh: `app/Services/TahunAnggaranAktif.php`.
- **Kunci periode**: setiap Service yang menulis data IKU (definisi, realisasi, target unit, katalog, salin) memanggil `IkuTahunGuard::pastikanTerbuka($tahunId)`
  DI DALAM transaksi; tahun terkunci = 422 pada kunci `tahun_anggaran`. Membaca & simulasi tetap boleh.
- **Capaian IKU** dihitung HANYA oleh `App\Services\Iku\CapaianIku` (naik: realisasi/target, turun: target/realisasi; null bila tak bisa dihitung). Jangan
  menulis ulang rumus di controller/JS; JS memanggil endpoint simulasi. Capaian tidak disimpan, selalu turunan.
- Tahun anggaran terpilih (header) = `TahunAnggaranAktif::terpilih()`; tahun tujuan tulis tidak pernah diterima dari klien (ambil dari server / dari baris induk).
- Baris anak yang diakses lewat URL induk (`/iku/{iku}/unit/{ikuUnitKerja}`) wajib diperiksa kepemilikannya (`abort_unless(... === ..., 404)`).
- Tulis massal ke banyak tabel (mis. `IkuService::salin`): kumpulkan baris lalu `insert()` per potongan, satu audit ringkasan; bukan satu query per baris.
- jQuery 4: dilarang API yang dihapus (`$.trim`, `$.isArray`, `$.type`, `$.isFunction`, `$.now`, `$.parseJSON`, dsb.); pakai JS standar.
- Komentar hanya bila alasan tidak jelas dari kode. Jelaskan KENAPA, bukan APA.

## 9. Testing

- `tests/Feature/<Modul>/` dan `tests/Unit/`, `extends Tests\TestCase`, DB `use RefreshDatabase;` (SQLite `:memory:` dari `phpunit.xml`;
  jangan ubah konfigurasi DB test).
- Setiap route baru: test role berwenang sukses + role lain ditolak (403) + validasi gagal (422) + guest ditolak.
- Setiap invariant unik diuji (duplikat melempar `QueryException`): `iku (tahun_anggaran_id, kode_iku)`,
  `iku_unit_kerja (iku_id, unit_kerja_id)`, dsb. Contoh: `tests/Feature/Database/SchemaTest.php`.
- Perhitungan (capaian IKU, skor IKI) wajib ≥1 test angka konkret (input → hasil eksak, termasuk batas tier).
- Bug fix wajib test regresi yang gagal sebelum perbaikan dan hijau sesudahnya.
- Factory wajib untuk tiap model yang dipakai test (`HasFactory`).

## 10. Definition of Done

- `php artisan test` hijau; `vendor/bin/pint --test` lolos; `npm run build` sukses (bila menyentuh aset/Blade/JS).
- `php artisan migrate --pretend` diperiksa: tidak ada DROP/ALTER destruktif di luar rencana.
- Tidak ada N+1, tidak ada query tanpa batas, tidak ada `dd`/`dump`/`console.log`, tidak ada file di luar scope.
- Verifikasi manual halaman yang berubah (satu alur sukses, satu alur gagal) bila memungkinkan.
- Laporan akhir menyebut perintah persis yang dijalankan beserta hasilnya (jumlah test, lulus/gagal) dan bagian
  yang TIDAK diuji beserta alasannya. Jangan klaim terverifikasi untuk yang tidak dijalankan.
