# CLAUDE.md: Aturan Wajib Proyek SIMORRIS

Sistem Informasi Remunerasi UIN Sumatera Utara. Aturan di file ini wajib dipatuhi
setiap agent dan kontributor. Stub lama (Laravel Boost) diganti seluruhnya karena
`laravel/boost` tidak terpasang di proyek ini.

## 1. Konteks & Perintah

- Stack: Laravel `^13.17` (PHP `^8.3`, runtime 8.4), Blade, MySQL `siremun_uinsu`,
  Vite 8 + Tailwind 4 (`@tailwindcss/vite`), PHPUnit 12 (bukan Pest), Pint.
- Driver: session, cache, queue semuanya `database`. Cache tags tidak didukung.
- Laravel 13 memakai atribut model: `#[Fillable([...])]`, `#[Hidden([...])]`,
  `#[Table(...)]` bukan properti `protected`. Ikuti pola `app/Models/User.php`.
- Route: `routes/web.php` (46 route, 40 method publik di `SiremunController`).
- Test memakai SQLite `:memory:` dari `phpunit.xml`. Jangan ubah `DB_CONNECTION`
  atau `DB_DATABASE` di sana.
- Perintah verifikasi:
  - `php artisan test` (atau `php artisan test --filter=NamaTest`)
  - `vendor/bin/pint --test` (perbaiki dengan `vendor/bin/pint`)
  - `npm run build`
  - `php artisan migrate --pretend` sebelum migrasi dijalankan
- Dilarang menjalankan `migrate:fresh`, `db:wipe`, `TRUNCATE`, atau `db:seed`
  terhadap database `siremun_uinsu`.

## 2. Keamanan (WAJIB)

Autentikasi & otorisasi:
- Route `GET /switch-role/{userId}` berada di luar middleware `auth` dan
  `AuthController::switchRole()` memanggil `Auth::login($user)` tanpa cek: siapa pun
  yang menebak ID user bisa masuk sebagai user itu. Hapus route ini atau pindahkan
  ke grup `auth` + khusus ADMIN.
- Perubahan state wajib POST/PUT/DELETE dengan CSRF, bukan GET. `switch-role` dan
  `switch-year` saat ini GET dan di luar `auth`.
- Setiap route tulis wajib `auth` + otorisasi per aksi lewat Policy/Gate
  (`php artisan make:policy XPolicy --model=X`, `Gate::authorize('update', $model)`,
  middleware `can:update,model`, atau atribut `#[Authorize]`/`#[Middleware]`).
  Cek string role di body controller (`denyUnlessRoles()`, `$ctx['roleKey'] !== 'ADMIN'`)
  tidak cukup dan wajib diganti Policy.
- `currentContext()` wajib `abort(403)` bila `$pegawai` null sebelum dipakai.
- Otorisasi juga harus memverifikasi kepemilikan/scope record (misal atasan dari SKP
  yang di-approve), bukan hanya nama role.

Validasi input:
- Payload tulis baru wajib FormRequest dengan `authorize()` berisi Gate. `$request->validate()`
  inline boleh untuk validasi ringan yang tidak butuh otorisasi.
- Parameter route wajib dibatasi (`->whereNumber('year')`, `->whereNumber('userId')`).
- `bukti_dukung_url` wajib rule `url:http,https` agar `javascript:` tidak lolos ke `href`.

Query & injeksi:
- Dilarang menyusun SQL dengan interpolasi string. Gunakan binding.
  `orderByRaw`/`whereRaw` hanya boleh berisi literal konstan, tidak boleh variabel request.
- `selectRaw` dinamis dilarang; whitelist nama kolom.

Output & XSS:
- Data pengguna dirender dengan `{{ }}`. `{!! !!}` hanya untuk markup statis (ikon).
  Pesan flash yang menyertakan input tetap pakai `{{ }}`.
- Link target baru dengan `target="_blank"` wajib `rel="noopener noreferrer"`.

Rahasia & konfigurasi:
- `Hash::make('password')` di `storePegawai()` dan pesan "password default: password"
  wajib diganti password acak (`Str::password(16)`) yang dikirim ke email plus flag
  wajib ganti password saat login pertama.
- Staging/produksi: `APP_DEBUG=false`, `LOG_LEVEL` minimal `warning`, `SESSION_ENCRYPT=true`,
  `SESSION_SECURE_COOKIE=true`. Jangan membaca/menyalin `.env` ke repo atau log.
- Kredensial yang pernah ter-commit wajib dirotasi.

Audit & log:
- Setiap CREATE, UPDATE, DELETE, APPROVE, REVISI, LOCK wajib menulis `audit_log`
  (`entitas_tabel`, `entitas_id`, `aksi`, `payload_diff`, `ip_address`) di transaksi
  DB yang sama dengan perubahan datanya (`logAudit()`).
- Login sukses/gagal, logout, `switchRole`, `switchYear` wajib tercatat di audit log.
- `payload_diff` wajib whitelist kolom; jangan `json_encode($data)` mentah karena bisa
  memuat PII dan rahasia.
- Jangan `catch` kosong: `report($e)`/`Log::error()` dengan konteks ID, kembalikan pesan umum.

Rate limit & header:
- `/login` wajib `throttle:login` dengan `RateLimiter::for('login', ...)` per identifier + IP.
- Tambah middleware header keamanan (CSP, X-Frame-Options, Referrer-Policy,
  X-Content-Type-Options) dan `TrustProxies` di `bootstrap/app.php` agar `$request->ip()` benar.

## 3. Akses Data & Query (WAJIB)

Pagination & batas:
- Setiap listing ke view wajib `paginate(50)` + `withQueryString()`, keras maks 100 baris.
  Dilarang `->get()` tanpa limit. Saat ini banyak yang melanggar di `SiremunController`
  (katalog, skpBawahan, klaimList, remunRekap, ikuList, auditLogs, dan lainnya).
- Tabel besar (`audit_log`, `perhitungan_remunerasi`, `skp_indikator_realisasi`) wajib
  `cursorPaginate(100)` bila > 10.000 baris. `simplePaginate` untuk halaman berikut/sebelumnya.
- Widget dashboard boleh tanpa paginate tetapi wajib `limit` eksplisit maks 10 baris.
- Single record pakai `first()`/`firstOrFail()`, bukan `get()->first()`.
- Operasi massal pakai `chunkById(500)`, dilarang `whereIn` atas seluruh ID.

Kolom & agregasi:
- Dilarang `select('tabel.*', ...)`. Sebut kolom yang dipakai view saja.
- Agregat dashboard wajib satu query `selectRaw` + `CASE WHEN`/`GROUP BY`, bukan 6 `count()`
  + 1 `avg()` terpisah. N+1 agregat di dalam `map()` (klaster IKU) wajib digabung.
- Hitung agregat di SQL, jangan tarik semua baris lalu hitung di PHP. Relasi pakai `withCount()`.

Index & migrasi:
- Kolom filter/join wajib ber-index sebelum dipakai produksi. Kandidat: `klaim_pimpinan_unit.status_verifikasi`,
  `audit_log.actor_pegawai_id`; unique `['pegawai_id','periode_bulan']` tidak melayani filter `periode_bulan` saja.
- Index gabungan mengikuti urutan filter nyata (kolom paling selektif dulu) dan diberi komentar alasan.
- Timestamp migrasi wajib unik. Dua file bertabrakan di `2026_01_01_000010_`
  (`master_predikat_remunerasi` dan `master_skema_iki`); rename salah satu dan renumber
  urutan berikutnya, jangan menumpuk migrasi perbaikan di atas urutan tak deterministik.
- Migrasi wajib punya `down()`. Dilarang menghapus kolom/data produksi tanpa rencana rollback.

Transaksi & integritas:
- Penulisan > 1 tabel wajib `DB::transaction()`, termasuk pasangan `users` + `pegawai`
  di `storePegawai()` dan insert IKU + target realisasi di `storeIku()`.
- `logAudit()` masuk transaksi yang sama, bukan commit terpisah.
- Hitung `max('no_urut') + 1` di luar transaksi rawan duplikat saat konkuren: gunakan
  unique constraint / `lockForUpdate()` / `upsert()`.
- Insert yang boleh duplikat pakai `insertOrIgnore()`. Nilai turunan (capaian, skor)
  dihitung satu tempat dan disimpan dalam transaksi yang sama dengan sumbernya.

Eloquent vs query builder:
- Model di `app/Models` sudah punya relasi lengkap; gunakan Eloquent dengan `->with([...])`
  eager loading untuk query relasional. `DB::table()` hanya untuk laporan agregat lintas tabel.
- Aktifkan `Model::preventLazyLoading(! app()->isProduction())` di `AppServiceProvider::boot()`.
- Dilarang query DB di Blade; controller menyiapkan data dengan `select()` terbatas.
- Query builder yang dipakai wajib `select()` eksplisit dan tidak mengembalikan koleksi tak terbatas.

## 4. Backend & Performa Request (WAJIB)

- `SiremunController.php` (1151 baris) tidak boleh ditambah method baru. Logika baru wajib
  di Service class (`app/Services/<Domain>Service.php`); controller hanya orkestrasi.
- Controller hanya boleh: validasi request, panggil Policy, panggil satu Service/Action,
  kembalikan view/redirect. Tanpa query bisnis dan tanpa perhitungan di controller.
- `currentContext()` dipanggil hampir tiap method dan menjalankan 2 query + `allAccounts`
  `->get()` seluruh pegawai. Pindahkan ke middleware atau cache per user.
- Cache (`Cache::remember`, minimal 3600 detik) untuk data referensi: `unit_kerja`,
  `jabatan_remunerasi_tier`, `master_predikat_remunerasi`, `master_skema_iki`, `periode_renstra`.
  Agregat dashboard boleh 300 detik. Invalidate dengan `Cache::forget()` saat master diubah.
- Driver `database` tidak mendukung `Cache::tags()`; pakai key berprefix domain.
- Kerja > 200ms per request wajib Queue job (`QUEUE_CONNECTION=database`, pastikan
  `php artisan queue:work` berjalan dan kegagalan tercatat di `failed_jobs` dengan retry/backoff).
- Jangan simpan payload besar di session (session di MySQL, tulis tiap request); simpan ID/filter saja.
- Tidak boleh menjalankan query di `AppServiceProvider::boot()`.
- Anggaran: maksimal 15 query DB per request halaman di luar session. Halaman render
  < 300ms dengan 10k baris data (uji dengan seed 10k dan catat query count + durasi).
- Method controller maksimal 50 baris. File tidak boleh membesar dari 1151 baris; pecah per domain.
- Dilarang `dd`, `dump`, `var_dump`, `console.log`, atau kode mati di kode yang di-commit.

## 5. Frontend & Aset (WAJIB)

Build & aset:
- Semua CSS lewat Vite. Ganti tiga `<link>` font dan `<script src="https://cdn.tailwindcss.com">`
  di `resources/views/layouts/app.blade.php` dengan `@vite(['resources/css/app.css', 'resources/js/app.js'])`.
- Dilarang Tailwind CDN dan blok `tailwind.config` inline di layout. Pindahkan token warna,
  `fontFamily`, `fontSize` ke `@theme` di `resources/css/app.css`.
- Pindahkan `public/css/styles.css` ke `resources/css/` dan impor dari `app.css`; hapus
  `<link rel="stylesheet" href="{{ asset('css/styles.css') }}">` tanpa hash versi.
- Tambah `@stack('scripts')` sebelum `</body>`; jangan tambah `<script>` inline di view.
- Budget: JS awal < 100 KB gzip, CSS awal < 60 KB gzip.

Font & pihak ketiga:
- Maks 1 request font. Saat ini 3 stylesheet Google Fonts terpisah tanpa `preconnect`.
  Self-host atau gabung satu URL dengan `preconnect` + `preload`, `font-display: swap`.
- Selaraskan `--font-*` dengan font yang benar-benar di-host; `app.css` masih menyebut
  `Instrument Sans` yang tidak dipakai view.
- Script pihak ketiga non-kritis wajib `defer`/`async`; dilarang menambah CDN tanpa alasan tertulis.

Render tabel besar:
- Tabel > 50 baris wajib pagination server-side (`paginate(25)` + `withQueryString()`).
- Loop bertingkat `skpList` x `rhkItems` wajib eager load relasi; dilarang query per baris.
- Filter pill yang toggle `tr` di DOM pindahkan ke query string server (`?klaster=`, `?status=`)
  agar total dan pagination konsisten.
- Kolom numerik pakai `tabular-nums`; wadah tabel wajib `overflow-x-auto`.

State UI:
- Setiap daftar wajib punya state kosong, loading, error (`@forelse`/`@empty`, bukan `@foreach`
  tanpa fallback). Form wajib status submit (tombol disabled + teks memproses) dan error per field.
- Setiap aksi mutasi wajib umpan balik sukses/gagal setelah redirect.
- Tombol cetak jangan bare `onclick="window.print()"`; pakai rute cetak khusus atau konfirmasi.

Aksesibilitas & mobile:
- Kontras teks minimal WCAG AA 4.5:1 (3:1 untuk teks >= 18px). Hapus `opacity-80`/`opacity-90`
  di atas `bg-primary`; pakai token `text-on-primary`.
- Target sentuh minimal 44px x 44px; tombol/pill kecil wajib `min-h-11` di mobile.
- Dilarang `outline: none` tanpa pengganti; pertahankan `:focus-visible`.
- Ikon dekoratif wajib `aria-hidden="true"`, tombol ikon wajib `aria-label`.
- Setiap `<img>` wajib `width`, `height`, `alt`, `loading="lazy"` kecuali gambar LCP.
- Reservasi ruang dengan `aspect-ratio`/`min-h` untuk kartu, banner, tabel (hindari CLS).
- Tidak boleh horizontal overflow di mobile; teks tidak keluar container.

JavaScript:
- Dilarang handler inline `onclick=` di Blade; ikat lewat `addEventListener` dengan event
  delegation di `resources/js/app.js`.
- Jangan menulis ulang `className` untuk state aktif; toggle `aria-pressed` plus kelas state.
- Script kritis halaman maksimal 5 KB dan tinggal di `resources/js/`.

## 6. Arsitektur & Batas Modul (WAJIB)

- Pecah `SiremunController` per domain: `IkuController`, `RemunerasiController`,
  `SkpController`, `KepegawaianController`, `KlaimPimpinanController`, `MasterDataController`.
  `routes/web.php` tetap jadi peta URL dan nama route tidak berubah.
- Service/Action hanya untuk tiga hal: perhitungan capaian IKU/SKP, perhitungan remunerasi
  (skor IKI, P1/P2, predikat), dan transisi status SKP.
- Jangan buat abstraksi sebelum ada 2 pemakai. Tanpa Repository generik, tanpa interface
  satu implementasi, tanpa DTO untuk satu field. Helper sekali pakai jadi private method.
- Kepemilikan tabel: IKU memiliki `iku_universitas`, `iku_target_realisasi`; SKP memiliki
  `skp_header`, `skp_rhk_item`, `skp_indikator_realisasi`; remunerasi memiliki
  `bkd_validasi_dosen`, `perhitungan_remunerasi`, `master_skema_iki`. Modul lain hanya
  membaca lewat model.

## 7. Invariant Domain (WAJIB)

- IKU: target realisasi unik per `(iku_id, tahun, triwulan)`; simpan target/realisasi pakai
  upsert. `capaian_persen` selalu turunan `realisasi_nilai` dan `target_nilai`, tidak diinput manual.
- SKP: status hanya bergerak `DRAFT -> PENGAJUAN -> PERSETUJUAN -> PENGISIAN_REALISASI ->
  MENUNGGU_PENILAIAN -> DINILAI -> FINAL_TERVERIFIKASI`; revisi mengembalikan ke `DRAFT`.
  Transisi hanya lewat satu Action. `is_locked = true` menolak semua perubahan realisasi.
- Remunerasi: `perhitungan_remunerasi` hanya dibuat bila `bkd_validasi_dosen.status_bkd = 'M'`,
  total SKS memenuhi `jabatan_remunerasi_tier.min_bkd_sks`, dan SKP berstatus
  `FINAL_TERVERIFIKASI` dengan indikator `DISETUJUI`. Unik per `(pegawai_id, periode_bulan)`;
  hitung ulang menimpa baris lama, tidak menambah baris.
- BKD unik per `(pegawai_id, semester)`.
- Periode: semua perhitungan difilter oleh periode renstra `status = 'AKTIF'`. Ganti array
  hardcode `[2026, 2027, 2028, 2029]` dan `yearBudgetIndex` dengan baca `periode_renstra`.
  `switchYear` hanya menerima tahun yang ada dan `AKTIF`.
- Audit: setiap aksi tulis meninggalkan satu baris `audit_log` dalam transaksi yang sama.

## 8. Testing & Verifikasi (WAJIB)

- Framework PHPUnit 12, bukan Pest. Test di `tests/Feature` atau `tests/Unit`, `extends Tests\TestCase`.
- Route kritis wajib punya Feature test: login (sukses, gagal, validasi), switch-role,
  `iku.store`, `iku.realisasi`, `skp.store`, `skp.approve`, `remunerasi.tendik`.
- Uji invariant dengan `assertDatabaseHas` dan `expectException(QueryException::class)` saat
  duplikat: `iku_target_realisasi (iku_id, tahun, triwulan)`, `bkd_validasi_dosen (pegawai_id, semester)`,
  `perhitungan_remunerasi (pegawai_id, periode_bulan)`.
- Uji otorisasi dua arah untuk setiap route baru: role berwenang sukses, role lain ditolak.
- Setiap bug fix wajib disertai test regresi yang GAGAL sebelum fix dan HIJAU setelah fix.
- Test yang menyentuh DB wajib `use RefreshDatabase;` dan tetap memakai SQLite `:memory:`
  dari `phpunit.xml`. Jangan mengubah konfigurasi DB test.
- Factory wajib ada untuk setiap model yang dipakai test. Saat ini baru `UserFactory` dan
  baru `User` yang memakai `HasFactory`; tambahkan `HasFactory` + factory sebelum memanggil
  `Model::factory()`.
- Seeder boleh dipakai sebagai fixture lewat `$this->seed()` di dalam test ber-`RefreshDatabase`.
- Perhitungan uang dan capaian wajib punya minimal satu test angka konkret (input dan hasil eksak).

## 9. Definition of Done (WAJIB)

- `php artisan test` hijau; perubahan route/Service wajib menambah test di `tests/Feature`.
- `vendor/bin/pint --test` lolos tanpa diff format.
- `npm run build` sukses dengan Vite + Tailwind 4.
- `php artisan migrate --pretend` diperiksa: tidak ada DROP/ALTER destruktif di luar rencana.
- Review diff penuh: tidak ada file di luar scope, tidak ada `dd`/`dump`/`var_dump`/`console.log`.
- Tidak ada N+1: query di dalam loop dilarang; buktikan dengan `DB::listen` atau assertion
  jumlah query pada test.
- Tidak ada query tanpa batas: listing wajib filter periode + `paginate`/`limit`.
- Verifikasi manual halaman yang berubah: buka route dengan role terkait, jalankan satu alur
  sukses dan satu alur gagal, catat hasilnya.
- Laporan akhir wajib menyebut perintah persis yang dijalankan beserta hasilnya (jumlah test,
  assertion, lulus/gagal) dan bagian yang tidak diuji beserta alasannya. Jangan klaim terverifikasi
  untuk yang tidak dijalankan.

## 10. Temuan Prioritas (Perbaiki Dulu)

P0 keamanan:
- `GET /switch-role/{userId}` tanpa auth dan tanpa cek role (auth bypass penuh).
- `Hash::make('password')` + password default yang diumumkan di pesan sukses.
- `switch-year` dan `switch-role` mengubah state lewat GET di luar middleware `auth`.

P1 performa:
- Tailwind CDN + 3 stylesheet font render-blocking di layout; `@vite` tidak dipakai.
- Semua listing `->get()` tanpa pagination/limit (dashboard, katalog, SKP, klaim, remunerasi, audit).
- Dashboard menjalankan banyak query agregat terpisah + query per klaster di dalam `map()`.
- `select('tabel.*')` di belasan query; `currentContext()` 2 query + `allAccounts` tiap request.

P1 integritas:
- `storeIku()`, `storePegawai()`, `storeSkp()`, `deleteSkp()`, `storeKlaim()` menulis multi tabel
  tanpa `DB::transaction()`; `logAudit()` di luar transaksi.
- Dua migrasi bertabrakan timestamp `2026_01_01_000010_`.
- `max('no_urut') + 1` di luar transaksi rawan duplikat saat konkuren.
