# Aplikasi Remunerasi Kinerja UIN Sumatera Utara

Sistem informasi untuk menghitung kinerja dan remunerasi perangkat kampus UINSU (dosen, tenaga kependidikan/tendik, pimpinan,
bagian keuangan, dan jabatan lain) berdasarkan **IKU** (Indikator Kinerja Utama, level universitas/unit) dan **IKI**
(Indikator Kinerja Individu, level pegawai). Dikerjakan oleh vendor (tim 3 orang) untuk UINSU. Fokus saat ini: **modul admin**.

## WAJIB DIBACA SEBELUM BEKERJA

Di AWAL sesi, BACA semua file `.opencode/rules/*.md` (ENGINEERING, DESIGN, DATABASE, SECURITY, WORKFLOW) sebelum mengubah apa pun; jangan hanya mengandalkan pemuatan otomatis. Patuhi seluruhnya; bila bertentangan dengan permintaan, tanyakan ke user.

| Berkas | Isi |
|---|---|
| `.opencode/rules/ENGINEERING.md` | Standar kode, lapisan, N+1, race condition, circular dependency, kontrak AJAX, testing, Definition of Done |
| `.opencode/rules/DESIGN.md` | UI/UX: palette, penyesuaian pengguna senior, **modal-first**, DataTables, SweetAlert, jQuery |
| `.opencode/rules/DATABASE.md` | Skema usulan (draft), konvensi, masalah & penanganan, pertanyaan terbuka |
| `.opencode/rules/SECURITY.md` | Keamanan aplikasi + larangan untuk agent AI |
| `.opencode/rules/WORKFLOW.md` | Alur 3 orang di satu branch `main`: pull dulu, file bersama, migrasi, konflik |

Aturan paling sering dilanggar (ringkasan; rinciannya di file di atas):
1. Awal sesi: `git pull --rebase origin main`, lalu **tanya user modul apa yang dipegang**. Hanya kerja di folder modul itu.
2. Tambah/ubah/lihat data = **modal**, bukan halaman form baru (kecuali form sangat besar & kompleks, dan user setuju).
3. Jangan hardcode nama aplikasi (belum final). Pakai `config('app.name')`.
4. Tulis >1 tabel = `DB::transaction()`. Duplikat dicegah unique constraint. Tanpa N+1. Tanpa query di Blade.
5. Dilarang `migrate:fresh`, `db:wipe`, `TRUNCATE`, `db:seed` ke DB aplikasi. Jangan baca/cetak `.env`.
6. Agent DILARANG mengedit file rules, `CLAUDE.md`, `AGENTS.md`, `GEMINI.md`. Aturan keliru = laporkan ke user.
7. Laporan akhir: sebut perintah verifikasi persis + hasilnya; jangan klaim lolos untuk yang tidak dijalankan.

## Stack & Perintah

- Laravel `^13.17`, PHP `^8.3` (runtime 8.4), MySQL, Blade, Tailwind 4 (Vite), jQuery (AJAX), DataTables (client-side), SweetAlert2.
  Tanpa SPA/realtime. Session/cache/queue = `database`. PHPUnit 12 (bukan Pest), Laravel Pint.
- Model memakai atribut Laravel 13 (`#[Fillable]`, `#[Hidden]`, `#[Table]`) dan **UUID (`HasUuids`, UUIDv7) untuk semua primary key**;
  contoh: `app/Models/Iku.php`.
- `php artisan test` · `vendor/bin/pint --test` · `npm run build` · `php artisan migrate --pretend`

## Keadaan Repo Saat Ini

- Sudah ada: login (`Auth/LoginController`, throttle, role `super_admin|pegawai`), dashboard statis, layout Blade hasil slicing
  (`resources/views/layouts/*`), `SuperAdminSeeder`, 1 test auth.
- Template masih memakai Tailwind CDN + CSS di `public/css/` + prototype di root (`index.html`, `app.js`, `styles.css`);
  akan dirapikan pada tugas fondasi (Vite, DataTables, SweetAlert, modul route, helper modal/AJAX). Jangan memperluas pola CDN itu.
- Sudah ada: skema database v1 (dekat `note.txt`, UUID) + model + factory + seeder referensi dari `database/seeders/data/*.json`.
- Belum ada: halaman/modul master, IKU, IKI, pengguna; Policy; pencatatan audit log.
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
`grep -nE "^# " docs/MinerU_markdown_*.md` lalu `sed -n 'a,bp'` rentang kecil. Rincian: `.opencode/rules/DATABASE.md` §2.
`note.txt` = catatan skema kasar awal; yang berlaku adalah `DATABASE.md`.

## Bahasa

Antarmuka dan pesan untuk pengguna: Bahasa Indonesia sederhana. Dokumen aturan: Bahasa Indonesia. Identifier kode: Inggris,
kecuali istilah domain (`UnitKerja`, `Iku`, `Iki`). Commit: Conventional Commits.
# CLAUDE.md: Engineering Guidelines — SIMORRIS

Sistem Informasi Remunerasi UIN Sumatera Utara. Panduan arsitektur dan engineering
untuk membangun aplikasi yang aman, cepat, dan maintainable.

## 1. Stack & Environment

**Core Stack:**
- Laravel `^13.17` (PHP `^8.3+`), Blade templating, MySQL
- Vite 8 + Tailwind 4 (`@tailwindcss/vite`)
- PHPUnit 12 untuk testing, Laravel Pint untuk code style

**Laravel 13 Conventions:**
- Model attributes: gunakan `#[Fillable([...])]`, `#[Hidden([...])]`, `#[Table(...)]`
  (bukan properti `protected`). Ikuti pola `app/Models/User.php`.
- Driver: session, cache, queue gunakan `database` driver (cache tags tidak tersedia).

**Verification Commands:**
- `php artisan test` atau `php artisan test --filter=NamaTest`
- `vendor/bin/pint --test` (auto-fix: `vendor/bin/pint`)
- `npm run build`
- `php artisan migrate --pretend` sebelum jalankan migrasi

**Safety Rules:**
- Testing menggunakan SQLite `:memory:` (konfigurasi `phpunit.xml`).
- Jangan pernah jalankan `migrate:fresh`, `db:wipe`, `TRUNCATE`, atau `db:seed` ke database production.

## 2. Security Principles (WAJIB)

### Authentication & Authorization

**Route Protection:**
- Semua route yang mengubah data atau menampilkan data sensitif WAJIB ada dalam `middleware(['auth'])`.
- State mutation (create, update, delete) WAJIB menggunakan POST/PUT/PATCH/DELETE dengan CSRF protection, BUKAN GET.
- Route parameter WAJIB dibatasi format: `->whereNumber('id')`, `->whereAlpha('slug')`, dll.

**Authorization Strategy:**
- Gunakan Laravel Policy untuk otorisasi berbasis model (`php artisan make:policy XPolicy --model=X`).
- Policy check: `Gate::authorize('update', $model)`, middleware `can:update,model`, atau attribute `#[Authorize]`.
- JANGAN hanya cek nama role string di controller (`if ($user->role === 'admin')`).
- Otorisasi harus verifikasi kepemilikan/scope record (contoh: user hanya bisa edit data miliknya sendiri).

**Example Policy Pattern:**
```php
class PostPolicy
{
    public function update(User $user, Post $post): bool
    {
        return $user->id === $post->user_id || $user->isAdmin();
    }
}
```

### Input Validation

**FormRequest untuk kompleksitas sedang-tinggi:**
- Gunakan FormRequest untuk validasi yang melibatkan banyak aturan atau butuh otorisasi.
- Method `authorize()` wajib berisi logic otorisasi (atau return `true` jika cek di Policy).

**Inline validation untuk kasus sederhana:**
- `$request->validate([...])` boleh untuk validasi cepat tanpa otorisasi kompleks.

**URL & External Input:**
- URL input wajib rule `url:http,https` agar tidak ada `javascript:`, `data:`, atau scheme berbahaya.

### SQL Injection Prevention

- JANGAN PERNAH menyusun SQL dengan string interpolation atau concatenation dari user input.
- Gunakan query builder/Eloquent dengan parameter binding.
- `whereRaw`, `orderByRaw`, `selectRaw` hanya boleh berisi literal hardcoded, BUKAN variabel request.
- Jika perlu kolom dinamis, gunakan whitelist eksplisit.

### XSS Prevention

**Output Encoding:**
- Render user data dengan `{{ $variable }}` (auto-escaped).
- `{!! $html !!}` hanya untuk markup statis yang sudah diverifikasi aman (icon, component markup).
- Flash message yang menyertakan input user tetap gunakan `{{ }}`.

**External Links:**
- Link dengan `target="_blank"` WAJIB tambahkan `rel="noopener noreferrer"`.

### Password & Secrets Management

**Password Generation:**
- Jangan gunakan password default hardcoded seperti `Hash::make('password')`.
- Generate random secure password: `Str::password(16)`.
- Kirim password ke email user (atau notifikasi lain) dengan flag "wajib ganti password saat login pertama".

**Environment Configuration:**
- Production: `APP_DEBUG=false`, `LOG_LEVEL=warning`, `SESSION_ENCRYPT=true`, `SESSION_SECURE_COOKIE=true`.
- JANGAN commit file `.env` atau log credentials ke repository.
- Credentials yang pernah ter-commit WAJIB dirotasi segera.

### Audit Logging

**What to Log:**
- Semua CREATE, UPDATE, DELETE pada data sensitif atau critical business logic.
- Login sukses/gagal, logout, role switching, privilege escalation attempts.

**Audit Log Structure:**
```php
[
    'entitas_tabel' => 'posts',
    'entitas_id' => 123,
    'aksi' => 'UPDATE',
    'actor_user_id' => auth()->id(),
    'payload_diff' => json_encode(['title' => ['old' => '...', 'new' => '...']]), // whitelist kolom sensitif
    'ip_address' => $request->ip(),
    'created_at' => now(),
]
```

**Audit dalam Transaksi:**
- Audit log WAJIB masuk dalam transaksi DB yang sama dengan data change-nya.
- Jika transaksi rollback, audit juga rollback (kecuali untuk audit log eksternal seperti Syslog).

**Error Handling:**
- JANGAN `catch` exception kosong tanpa logging: selalu `report($e)` atau `Log::error()` dengan konteks.
- Return pesan error umum ke user, detail teknis hanya ke log.

### Rate Limiting & Security Headers

**Rate Limiting:**
- Route login wajib rate limit: `RateLimiter::for('login', fn() => Limit::perMinute(5)->by(request()->ip() . request()->input('email')))`.
- API endpoints public wajib rate limit per IP atau per user.

**Security Headers:**
- Tambahkan middleware untuk inject security headers:
  - `Content-Security-Policy`
  - `X-Frame-Options: DENY` atau `SAMEORIGIN`
  - `X-Content-Type-Options: nosniff`
  - `Referrer-Policy: strict-origin-when-cross-origin`
- Configure `TrustProxies` jika aplikasi di belakang load balancer agar `$request->ip()` akurat.

## 3. Database & Query Performance

### Query Best Practices

**Pagination & Limits (MANDATORY):**
- Semua listing yang ditampilkan ke user WAJIB menggunakan pagination: `paginate(50)` atau `simplePaginate(25)`.
- Tambahkan `withQueryString()` agar filter persists: `->paginate(50)->withQueryString()`.
- JANGAN PERNAH `->get()` tanpa limit pada listing UI kecuali data dijamin < 50 baris (master data kecil).
- Untuk tabel sangat besar (>10,000 rows) gunakan `cursorPaginate(100)` untuk performa optimal.
- Dashboard widget: boleh tanpa paginate tapi WAJIB `limit(10)` eksplisit.
- Single record: gunakan `first()` atau `firstOrFail()`, BUKAN `get()->first()`.
- Bulk operation: gunakan `chunkById(500, function($items) {...})`, JANGAN `whereIn()` dengan ribuan ID.

**Select Specific Columns:**
- JANGAN `select('table.*')` atau biarkan tanpa `select()` jika hanya butuh beberapa kolom.
- Sebut kolom yang benar-benar digunakan view: `select(['id', 'name', 'email', 'created_at'])`.
- Hemat memory dan bandwidth, terutama jika ada kolom TEXT/BLOB besar.

**Eager Loading (N+1 Prevention):**
- Aktifkan detection di development: `Model::preventLazyLoading(! app()->isProduction())` di `AppServiceProvider`.
- Gunakan `->with(['relation1', 'relation2'])` untuk eager load relasi yang akan diakses.
- Gunakan `->withCount('relation')` untuk hitung jumlah tanpa load seluruh data.
- JANGAN query di dalam loop `@foreach` di Blade.

**Aggregations:**
- Hitung agregat di SQL, bukan load semua data lalu hitung di PHP/Blade.
- Contoh efisien:
  ```php
  $stats = Model::selectRaw('
      COUNT(*) as total,
      SUM(CASE WHEN status = "active" THEN 1 ELSE 0 END) as active_count,
      AVG(score) as avg_score
  ')->first();
  ```
- Jangan: `Model::all()` lalu `->count()`, `->filter()`, `->avg()` di collection.

### Indexing Strategy

**Index Planning:**
- Kolom yang sering dipakai di `WHERE`, `JOIN`, `ORDER BY` WAJIB punya index sebelum production.
- Index komposit: urutkan kolom dari yang paling selektif/spesifik.
- Contoh: `$table->index(['status', 'created_at'], 'idx_status_created')`.
- Tambahkan comment di migrasi untuk dokumentasi: `// Index for filtering active posts by date`.

**Unique Constraints:**
- Unique constraint bukan hanya untuk data integrity, tapi juga performance.
- Contoh: `$table->unique(['user_id', 'month'], 'uniq_user_month')`.
- Hindari duplicate dengan `insertOrIgnore()` atau `upsert()`.

### Transactions & Data Integrity

**When to Use Transactions:**
- Penulisan ke lebih dari 1 tabel WAJIB dalam `DB::transaction(function() { ... })`.
- Contoh: membuat user + profile, membuat order + order items, dst.

**Consistency:**
- Hitung nilai turunan (totals, scores, aggregates) di satu tempat dan simpan dalam transaksi yang sama.
- Hindari race condition: gunakan `lockForUpdate()` untuk read-then-increment pattern.

**Audit Log in Transaction:**
```php
DB::transaction(function() {
    $post = Post::create($data);
    
    AuditLog::create([
        'entitas_tabel' => 'posts',
        'entitas_id' => $post->id,
        'aksi' => 'CREATE',
        // ...
    ]);
});
```

### Eloquent vs Query Builder

**When to Use Eloquent:**
- CRUD operations dengan model relationships.
- Ketika butuh model events, accessors, casts, scopes.
- Ketika codebase sudah punya relasi lengkap di model.

**When to Use Query Builder:**
- Laporan agregat kompleks lintas banyak tabel.
- Bulk operations yang tidak butuh model logic.
- Raw performance-critical queries.

**Best of Both:**
- Gunakan Eloquent dengan eager loading dan `select()` specific columns untuk balance antara clean code dan performance.

## 4. Backend Architecture & Request Performance

### Controller Responsibilities

**Single Responsibility:**
- Controller HANYA boleh: validasi request, cek otorisasi, panggil Service/Action, return view/redirect.
- JANGAN: query kompleks, business logic, perhitungan, looping data di controller.
- Target: method controller maksimal 50 baris.

**Example Good Controller:**
```php
public function store(StorePostRequest $request)
{
    $this->authorize('create', Post::class);
    
    $post = $this->postService->createPost($request->validated());
    
    return redirect()->route('posts.show', $post)
        ->with('success', 'Post created successfully.');
}
```

**When to Extract Service:**
- Jika logic melibatkan > 1 model/tabel.
- Jika ada perhitungan atau transformasi data kompleks.
- Jika logic bisa di-reuse dari tempat lain.

### Caching Strategy

**What to Cache:**
- Master data yang jarang berubah (lookup tables, settings): TTL 3600+ detik.
- Dashboard aggregates: TTL 300-600 detik.
- User-specific computed data: TTL 60-300 detik.

**Cache Pattern:**
```php
$units = Cache::remember('master:units', 3600, function() {
    return Unit::select(['id', 'name', 'code'])->orderBy('name')->get();
});
```

**Cache Invalidation:**
- Saat master data berubah (create/update/delete), `Cache::forget('master:units')`.
- Database driver tidak support `Cache::tags()`, gunakan key prefix: `master:`, `user:{id}:`, `dashboard:`.

**What NOT to Cache:**
- Data transaksional yang sering berubah.
- Data yang berbeda per user (kecuali dengan key unique per user).
- Hasil yang lebih cepat di-query ulang daripada di-serialize dari cache.

### Background Jobs

**When to Use Queue:**
- Proses > 200ms yang tidak butuh response real-time (email, report generation, export, API calls).
- Bulk operations (import 1000 rows, process batch notifications).

**Queue Configuration:**
- Driver: `database` (pastikan `php artisan queue:work` running di production).
- Pastikan failed jobs ter-record di `failed_jobs` table dengan retry logic.

### Session Management

**Session Best Practices:**
- Jangan simpan payload besar (arrays ratusan items, objects) di session.
- Simpan ID atau filter parameters saja, re-query saat dibutuhkan.
- Session driver `database` = write ke MySQL setiap request, hindari overhead.

### Performance Budget

**Request Performance Targets:**
- Page load: < 300ms server-side processing.
- API endpoint: < 100ms untuk simple CRUD, < 500ms untuk complex aggregations.
- Max 15 queries per page request (di luar session/auth queries).

**Monitoring:**
- Development: enable query logging, `DB::listen()` untuk debug N+1.
- Production: gunakan monitoring tools (Laravel Telescope, New Relic, etc).

### Code Cleanliness

**Prohibited in Production Code:**
- `dd()`, `dump()`, `var_dump()`, `print_r()`.
- `console.log()`, `alert()` di JavaScript.
- Commented-out code blocks (gunakan git history).
- Dead code yang tidak terpanggil.

**Service Provider Rules:**
- JANGAN jalankan query di `AppServiceProvider::boot()`.
- Boot hanya untuk register services, event listeners, macros.

## 5. Frontend Performance & UI State Management

### Asset Build & Loading

**Vite Integration (MANDATORY):**
- Sudah ada `vite.config.js` dengan Tailwind 4 dan Laravel Vite plugin.
- WAJIB gunakan `@vite(['resources/css/app.css', 'resources/js/app.js'])` di layout.
- JANGAN gunakan CDN Tailwind (`<script src="https://cdn.tailwindcss.com">`).
- JANGAN load CSS/JS external tanpa Vite (kecuali third-party library yang memang harus CDN).

**Current Issue in `head.blade.php`:**
```html
<!-- ❌ BAD - Harus diganti -->
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link rel="stylesheet" href="{{ asset('css/dashboard/style.css') }}">
<script src="{{ asset('js/dashboard/index.js') }}"></script>

<!-- ✅ GOOD - Gunakan Vite -->
@vite(['resources/css/app.css', 'resources/js/app.js'])
```

**Font Loading:**
- Sudah ada font loading via Bunny CDN di `vite.config.js` (Instrument Sans).
- Font Google: maksimal 1 request dengan `preconnect` + `preload`, gunakan `font-display: swap`.
- Atau self-host font untuk kontrol penuh dan privacy.

**Performance Budget:**
- JavaScript bundle awal: < 100 KB (gzipped).
- CSS bundle awal: < 60 KB (gzipped).
- Third-party scripts: gunakan `defer` atau `async`, hindari render-blocking.

### Loading States & Skeleton UI

**Mandatory Loading States:**
- Jangan tampilkan data ke user sebelum data ready (hindari flash of empty content).
- Gunakan skeleton loader atau loading spinner saat fetch data.

**Example Pattern:**
```php
{{-- Controller --}}
public function index()
{
    // Eager load dengan select spesifik
    $posts = Post::with(['author:id,name'])
        ->select(['id', 'title', 'slug', 'author_id', 'created_at'])
        ->paginate(25);
    
    return view('posts.index', compact('posts'));
}
```

```html
{{-- View with proper state handling --}}
@if($posts->isEmpty())
    <div class="empty-state">
        <p>Belum ada data.</p>
    </div>
@else
    <div class="posts-grid">
        @foreach($posts as $post)
            <article>{{ $post->title }}</article>
        @endforeach
    </div>
@endif

{{ $posts->links() }}
```

**JavaScript Fetching:**
- Jika ada AJAX/fetch, tampilkan loading state sebelum request, hapus setelah response.
- Disable tombol submit saat form sedang diproses (prevent double-submit).

### Table Rendering Best Practices

**Server-Side Pagination:**
- Tabel > 50 rows WAJIB pagination di server (`paginate(25)`).
- Filter dan sorting juga di server (query string), bukan JavaScript filter di DOM.

**Eager Loading untuk Nested Data:**
```php
// ❌ BAD - N+1 problem
$orders = Order::paginate(25);
// Di view: @foreach($orders as $order) {{ $order->customer->name }} @endforeach

// ✅ GOOD
$orders = Order::with('customer:id,name')->paginate(25);
```

**Responsive Tables:**
- Container tabel wajib `overflow-x-auto` untuk horizontal scroll di mobile.
- Kolom numerik gunakan `tabular-nums` font feature untuk alignment.

### UI State Feedback

**Form States:**
- Submit button: disabled saat proses, tampilkan text "Memproses..." atau spinner.
- Error per field: tampilkan validation error di bawah input yang bermasalah.
- Success/error message: flash message setelah redirect.

**Empty States:**
- Semua listing WAJIB ada empty state: gunakan `@forelse` / `@empty`, BUKAN `@foreach` tanpa fallback.
- Contoh:
  ```html
  @forelse($items as $item)
      <div>{{ $item->name }}</div>
  @empty
      <div class="text-center py-8 text-gray-500">
          <p>Belum ada data.</p>
      </div>
  @endforelse
  ```

**Loading States:**
- Saat fetch data via AJAX, tampilkan skeleton atau spinner.
- Hindari layout shift: reserve space dengan `min-h-` atau `aspect-ratio`.

### Accessibility & Mobile UX

**Contrast & Readability:**
- Text contrast minimal WCAG AA 4.5:1 (3:1 untuk text >= 18px).
- Hindari `opacity-80` atau `opacity-90` di atas background warna.
- Gunakan design tokens untuk warna yang sudah WCAG compliant.

**Touch Targets:**
- Tombol, link, pill minimal 44px x 44px di mobile.
- Jarak antar touch target minimal 8px.

**Keyboard Navigation:**
- JANGAN `outline: none` tanpa replacement visual focus indicator.
- Pertahankan `:focus-visible` atau buat custom focus style yang clear.

**Semantic HTML & ARIA:**
- Icon dekoratif: `aria-hidden="true"`.
- Button dengan icon saja: `aria-label="Close"`.
- Image: wajib `width`, `height`, `alt`. Gunakan `loading="lazy"` kecuali LCP image.

**Mobile Responsiveness:**
- JANGAN ada horizontal overflow di mobile (test dengan device width 375px).
- Text tidak boleh keluar dari container.
- Form input harus mudah di-tap dan di-zoom browser tidak disabled.

### JavaScript Best Practices

**Event Handling:**
- JANGAN inline `onclick="..."` di Blade.
- Ikat event via `addEventListener` di `resources/js/app.js`.
- Gunakan event delegation untuk element dinamis.

**State Management:**
- Untuk toggle UI state, gunakan `aria-pressed`, `aria-expanded`, atau data attributes.
- JANGAN full rewrite `className` untuk state; gunakan `classList.toggle()`.

**Script Organization:**
- Critical script: maksimal 5 KB, inline di `<head>` atau di `app.js`.
- Non-critical: defer atau load via dynamic import.

## 6. Architecture & Module Boundaries

### Controller Organization

**When to Split Controllers:**
- Saat satu controller > 500 baris atau > 10 public methods.
- Saat ada clear domain boundaries (User management vs Post management vs Comment management).
- Saat ada resource grouping yang natural (Admin panel vs Public site vs API).

**Avoid:**
- "God controller" dengan puluhan methods campur-aduk domain.
- Premature splitting: jangan buat controller baru kalau masih ada 3-4 methods.

### Service Layer

**When to Create Service:**
- Logic melibatkan > 1 model atau tabel.
- Ada perhitungan atau transformasi data kompleks.
- Logic perlu di-reuse dari beberapa controller atau job.
- Business rules yang butuh testing terpisah dari HTTP layer.

**Service Structure:**
```php
namespace App\Services;

class ReportService
{
    public function generateMonthlyReport(int $userId, string $month): Report
    {
        // Complex logic here
        // Multiple model interactions
        // Calculations, transformations
        
        return $report;
    }
}
```

**Avoid:**
- Service untuk satu method yang hanya wrapper `Model::create()`.
- Service yang hanya pass-through tanpa logic.
- Repository pattern dengan interface tunggal (over-engineering).

### Module Ownership

**Domain Boundaries:**
- Setiap module bertanggung jawab atas tabel miliknya sendiri.
- Module lain hanya MEMBACA lewat model/relationship, TIDAK MENULIS langsung.
- Contoh: `UserModule` owns `users`, `profiles`; `PostModule` owns `posts`, `comments`.

### Dependency Rules

**No Circular Dependencies:**
- Module A bisa depend on Module B, tapi B tidak boleh depend on A.
- Jika butuh two-way communication, gunakan events/listeners.

**Shared Code:**
- Helper functions: `app/Helpers/` atau Trait.
- Shared DTOs/Value Objects: `app/Support/`.
- Jangan copy-paste logic; extract ke shared place atau Service.

## 7. Testing & Quality Assurance

### Testing Framework

**PHPUnit 12 (Not Pest):**
- Tests di `tests/Feature/` (HTTP/integration) atau `tests/Unit/` (isolated logic).
- Base class: `extends Tests\TestCase`.
- Database: SQLite `:memory:` dari `phpunit.xml` (JANGAN ubah config DB test).

### What to Test

**Feature Tests (MANDATORY for critical paths):**
- Authentication: login (success, failure, validation), logout.
- Authorization: user dapat akses resource miliknya, tidak dapat akses resource orang lain.
- CRUD operations: create, update, delete dengan validation success dan failure.
- State transitions: status changes, workflow approval, etc.

**Unit Tests:**
- Complex calculations atau business logic.
- Helper functions.
- Service methods yang tidak depend on HTTP.

**Example Feature Test:**
```php
use Illuminate\Foundation\Testing\RefreshDatabase;

class PostControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_create_post()
    {
        $user = User::factory()->create();
        
        $response = $this->actingAs($user)->post('/posts', [
            'title' => 'Test Post',
            'content' => 'Test content',
        ]);
        
        $response->assertRedirect();
        $this->assertDatabaseHas('posts', [
            'title' => 'Test Post',
            'user_id' => $user->id,
        ]);
    }
    
    public function test_guest_cannot_create_post()
    {
        $response = $this->post('/posts', [
            'title' => 'Test Post',
            'content' => 'Test content',
        ]);
        
        $response->assertRedirect('/login');
    }
}
```

### Testing Database Constraints

**Test Unique Constraints:**
```php
public function test_duplicate_entry_fails()
{
    Model::create(['user_id' => 1, 'month' => '2024-01']);
    
    $this->expectException(QueryException::class);
    
    Model::create(['user_id' => 1, 'month' => '2024-01']);
}
```

### Test Data

**Factories:**
- Setiap model yang dipakai di test WAJIB punya factory.
- Tambahkan `use HasFactory;` di model.
- Factory di `database/factories/`.

**Seeders:**
- Seeders boleh dipakai sebagai fixture: `$this->seed()` di dalam test dengan `RefreshDatabase`.

### Regression Testing

**Bug Fix Protocol:**
- Setiap bug fix WAJIB disertai test yang:
  1. GAGAL sebelum fix (reproduksi bug).
  2. SUKSES setelah fix.
- Test ini mencegah regression di masa depan.

### Test Coverage Goals

**Minimum Coverage:**
- Authentication & Authorization: 100%.
- Critical business logic (payment, calculation, approval): 100%.
- CRUD operations: minimal 80%.
- Helper functions: minimal 70%.

## 8. Definition of Done

Setiap perubahan kode (feature, bug fix, refactor) dianggap SELESAI ketika memenuhi checklist ini:

### Code Quality
- [ ] `vendor/bin/pint --test` lolos (atau `vendor/bin/pint` sudah dijalankan untuk auto-fix).
- [ ] Tidak ada `dd()`, `dump()`, `var_dump()`, `console.log()`, atau debug code.
- [ ] Tidak ada commented-out code blocks (gunakan git history).
- [ ] Tidak ada file di luar scope perubahan yang ter-commit tidak sengaja.

### Testing
- [ ] `php artisan test` hijau (semua test pass).
- [ ] Feature baru: sudah ada Feature test untuk happy path dan edge cases.
- [ ] Bug fix: ada regression test yang gagal sebelum fix dan pass setelah fix.
- [ ] Authorization: sudah ditest user authorized bisa akses, user unauthorized ditolak.

### Database
- [ ] `php artisan migrate --pretend` sudah diperiksa, tidak ada destructive operation yang tidak disengaja.
- [ ] Migrasi punya method `down()` untuk rollback.
- [ ] Index sudah ditambahkan untuk kolom yang sering di-filter/join.
- [ ] Unique constraints sudah ditambahkan sesuai business rules.

### Performance
- [ ] Tidak ada N+1 query: sudah pakai eager loading (`with()`, `withCount()`).
- [ ] Listing menggunakan pagination: `paginate()` atau `simplePaginate()`.
- [ ] Query tidak mengambil semua kolom tanpa alasan: gunakan `select()` spesifik.
- [ ] Dashboard/widget menggunakan cache dengan TTL yang sesuai.

### Security
- [ ] Route yang perlu auth sudah dalam `middleware(['auth'])`.
- [ ] Authorization sudah dicek dengan Policy atau Gate.
- [ ] Input validation: FormRequest atau `$request->validate()`.
- [ ] Output encoding: user data dirender dengan `{{ }}`, bukan `{!! !!}`.
- [ ] Tidak ada hardcoded password atau credentials.

### Frontend
- [ ] Menggunakan `@vite()` di layout, bukan CDN atau asset manual.
- [ ] Loading state: data tidak tampil sebelum ready (skeleton/spinner).
- [ ] Empty state: listing punya fallback `@empty` untuk kondisi kosong.
- [ ] Form submit: tombol disabled saat proses, tampilkan feedback.
- [ ] Mobile responsive: tidak ada horizontal overflow di 375px width.
- [ ] Accessibility: contrast OK, touch target ≥ 44px, focus visible, alt text.

### Documentation
- [ ] Perubahan kompleks sudah didokumentasikan (comment di code atau doc file).
- [ ] README diupdate jika ada perubahan setup/instalasi.
- [ ] API changes: dokumentasi endpoint diupdate.

### Manual Verification
- [ ] Halaman yang berubah sudah dibuka dan ditest manual di browser.
- [ ] Happy path dan error path sudah dijalankan manual minimal sekali.
- [ ] Form validation success dan failure sudah dicoba.
- [ ] Mobile view sudah dicek (atau gunakan browser dev tools responsive mode).

### Reporting
Saat melaporkan pekerjaan selesai, WAJIB menyebut:
- Command apa saja yang dijalankan (dengan output/hasil).
- Test apa saja yang dijalankan (jumlah test, assertion, pass/fail).
- Halaman apa saja yang ditest manual dan hasilnya.
- Hal yang TIDAK ditest beserta alasannya.

**JANGAN klaim "sudah diverifikasi" untuk hal yang belum benar-benar dijalankan.**

## 9. Engineering Principles

### YAGNI (You Aren't Gonna Need It)
- Jangan buat abstraksi sebelum ada 2+ use cases nyata.
- Jangan buat interface dengan 1 implementasi.
- Jangan buat DTO untuk pass 1 field.
- Helper function yang hanya dipakai 1 tempat = private method, bukan helper global.

### KISS (Keep It Simple, Stupid)
- Solusi sederhana yang bekerja > solusi kompleks yang "lebih elegan".
- Jangan over-engineer: Laravel sudah punya banyak tools, gunakan yang sudah ada.
- Jika bingung antara 2 approach, pilih yang lebih mudah dipahami orang lain.

### DRY (Don't Repeat Yourself)
- Extract logic yang sama > 2 tempat ke function/method.
- Tapi: duplicasi kecil yang jelas > abstraksi prematur yang membingungkan.
- Bad duplication: copy-paste business logic. Good duplication: 2 baris setup berbeda.

### Single Responsibility
- Satu class/method punya satu alasan untuk berubah.
- Controller: HTTP concern saja (request, response, redirect).
- Service: business logic saja (calculations, workflows).
- Model: data access saja (relationships, scopes, accessors).

### Fail Fast
- Validate input di awal method.
- Guard clauses > nested conditionals.
  ```php
  // ❌ BAD
  public function process($data) {
      if ($data) {
          if ($data->isValid()) {
              // 20 lines of logic
          }
      }
  }
  
  // ✅ GOOD
  public function process($data) {
      if (!$data) return;
      if (!$data->isValid()) throw new ValidationException();
      
      // 20 lines of logic
  }
  ```

### Explicit Over Implicit
- Naming harus jelas: `calculateMonthlyRevenue()` > `calc()`.
- Magic numbers/strings harus jadi const/config: `const MAX_ATTEMPTS = 5`.
- Type hints: gunakan untuk parameter dan return type.

### Code Review Mindset
Sebelum commit, tanya diri sendiri:
- Apakah orang lain bisa paham code ini tanpa tanya saya?
- Apakah ada cara lebih sederhana?
- Apakah test sudah cover happy path dan edge cases?
- Apakah perubahan ini bisa break existing feature?
- Apakah performance impact sudah dipertimbangkan?

## 10. Common Patterns & Anti-Patterns

### ✅ Good Patterns

**1. Resource Controller with Service**
```php
class PostController extends Controller
{
    public function __construct(private PostService $postService) {}
    
    public function store(StorePostRequest $request)
    {
        $post = $this->postService->createPost($request->validated());
        
        return redirect()->route('posts.show', $post)
            ->with('success', 'Post created.');
    }
}
```

**2. Eager Loading with Specific Columns**
```php
$posts = Post::with(['author:id,name', 'category:id,name'])
    ->select(['id', 'title', 'author_id', 'category_id'])
    ->paginate(25);
```

**3. Cache with Invalidation**
```php
// Retrieve
$units = Cache::remember('master:units', 3600, fn() => 
    Unit::select(['id', 'name'])->get()
);

// Invalidate on change
Unit::create($data);
Cache::forget('master:units');
```

**4. Transaction with Audit**
```php
DB::transaction(function() use ($data) {
    $model = Model::create($data);
    
    AuditLog::create([
        'entitas_tabel' => 'models',
        'entitas_id' => $model->id,
        'aksi' => 'CREATE',
        'actor_user_id' => auth()->id(),
    ]);
});
```

### ❌ Anti-Patterns

**1. Query in Loop (N+1)**
```php
// ❌ BAD
foreach ($posts as $post) {
    echo $post->author->name; // N queries
}

// ✅ GOOD
$posts = Post::with('author')->get();
foreach ($posts as $post) {
    echo $post->author->name; // 2 queries total
}
```

**2. Fat Controller**
```php
// ❌ BAD - 100+ lines of business logic in controller
public function calculateReport(Request $request) {
    // 50 lines of queries
    // 30 lines of calculations
    // 20 lines of formatting
}

// ✅ GOOD
public function calculateReport(Request $request) {
    $report = $this->reportService->generate($request->input('month'));
    return view('reports.show', compact('report'));
}
```

**3. No Pagination**
```php
// ❌ BAD
$posts = Post::all(); // Could be 10,000 rows

// ✅ GOOD
$posts = Post::paginate(25);
```

**4. Hardcoded Password**
```php
// ❌ BAD
User::create([
    'password' => Hash::make('password')
]);

// ✅ GOOD
$password = Str::password(16);
User::create([
    'password' => Hash::make($password),
    'must_change_password' => true,
]);
Mail::to($user)->send(new WelcomeEmail($password));
```

## 11. Quick Reference

### Common Commands
```bash
# Testing
php artisan test
php artisan test --filter=PostTest
vendor/bin/pint --test  # check
vendor/bin/pint         # fix

# Build
npm run build
npm run dev

# Database
php artisan migrate --pretend  # dry run
php artisan migrate
php artisan db:seed

# Cache
php artisan cache:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear

# Queue
php artisan queue:work
php artisan queue:failed
```

### Performance Checklist
- [ ] Eager loading untuk relasi (`with()`, `withCount()`)
- [ ] Pagination untuk listing (`paginate()`, `simplePaginate()`)
- [ ] Select specific columns (`select(['id', 'name'])`)
- [ ] Index untuk kolom filter/join
- [ ] Cache untuk master data (TTL 3600s)
- [ ] Background job untuk long-running tasks (> 200ms)

### Security Checklist
- [ ] Route protection (`middleware(['auth'])`)
- [ ] Authorization (Policy/Gate)
- [ ] Input validation (FormRequest/validate())
- [ ] Output encoding (`{{ }}` not `{!! !!}`)
- [ ] CSRF protection (POST/PUT/DELETE)
- [ ] Rate limiting untuk public endpoints
- [ ] Secure headers (CSP, X-Frame-Options, etc)
- [ ] No hardcoded secrets

### Frontend Checklist
- [ ] `@vite()` di layout
- [ ] Loading state (skeleton/spinner)
- [ ] Empty state (`@forelse` / `@empty`)
- [ ] Form feedback (disable button, show errors)
- [ ] Mobile responsive (< 375px)
- [ ] WCAG AA contrast (4.5:1)
- [ ] Touch target ≥ 44px
- [ ] Alt text untuk images

---

**JANGAN klaim "sudah diverifikasi" untuk hal yang belum benar-benar dijalankan.**

---


