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
resources/js/modules/<modul>/<entitas>.js
tests/Feature/<Modul>/
```

Modul awal: `master` (unit kerja, jabatan, satuan, sumber sistem), `iku`, `iki`, `pengguna` (user, role, audit log).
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
- JS: modul per halaman di `resources/js/modules/`, event delegation, tanpa `onclick=` inline, tanpa `<script>` inline di Blade
  (gunakan `@push('scripts')` hanya untuk memuat entry Vite). Detail: `DESIGN.md`.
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
