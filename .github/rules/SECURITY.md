# SECURITY.md — Keamanan (WAJIB)

> Dokumen ini hanya diubah oleh pemilik repo. Agent DILARANG mengedit file rules.
> Aplikasi menyimpan data kinerja dan remunerasi pegawai: perlakukan sebagai data sensitif.

## 1. Autentikasi

- Login: `Auth\AuthController` + `Auth\LoginRequest` (username atau email). Pertahankan: `session()->regenerate()` sesudah login,
  `invalidate()` + `regenerateToken()` saat logout, pesan gagal generik ("Username/email atau kata sandi salah").
- Pembatasan percobaan ada di `LoginRequest::authenticate()`: hanya percobaan GAGAL yang dihitung, 5 kali per username/email
  (tanpa IP, keputusan tim) lalu dikunci 60 detik; hitungan dihapus saat berhasil. Aplikasi tidak memakai pengaturan reverse proxy.
- Password di-hash (cast `hashed`). Minimal 10 karakter untuk password baru; reset password oleh admin menghasilkan password acak
  (`Str::password(16)`) yang wajib diganti saat login pertama. Dilarang password default tetap.
- Akun seeder: password dari `SEED_ADMIN_PASSWORD` (`config/seeder.php`); default `password` hanya `local`/`testing`, di luar itu
  seeder menolak jalan. `DemoSeeder` (data fiktif) tidak pernah jalan di luar `local`/`testing`.
- Perubahan state wajib POST/PUT/PATCH/DELETE + CSRF; dilarang lewat GET.

## 2. Otorisasi

- `users.role` = backed enum. Setiap route tulis dan baca data sensitif: middleware `auth` + Policy/Gate per aksi.
  Cek string role manual di body controller tidak cukup. Satu role per user; Policy tidak boleh terikat cara penyimpanan role
  (supaya bisa diganti nanti).
- Cegah IDOR: gunakan route-model binding + `Gate::authorize('update', $model)`; verifikasi kepemilikan/scope record, bukan hanya role.
- Parameter route dibatasi (`->whereNumber('id')`). Default tolak: route baru tanpa Policy = tidak boleh di-merge.
- Test dua arah untuk tiap route: role berwenang sukses, role lain 403, guest redirect/401.

## 3. Validasi & Mass Assignment

- Payload tulis lewat FormRequest dengan `authorize()` memanggil Gate dan `rules()` ketat (tipe, panjang, `exists`, `unique` yang mengabaikan record sendiri).
- Model memakai `#[Fillable([...])]` eksplisit; dilarang `$guarded = []` dan `Model::unguard()`. Jangan `->update($request->all())`;
  pakai `$request->validated()`.
- URL yang disimpan (`link`, bukti dukung) wajib `url:http,https` agar `javascript:` tidak lolos.
- Upload (dokumen bukti): whitelist mime + ekstensi, ukuran maksimal, nama file di-generate acak, simpan di disk non-publik,
  unduh lewat route ber-Policy. Jangan percaya `getClientOriginalName()`.

## 4. XSS (khusus DataTables & SweetAlert)

- Blade: data pengguna dengan `{{ }}`. `{!! !!}` hanya markup statis (ikon).
- DataTables: kolom yang memakai `render` dan menyisipkan data ke HTML WAJIB di-escape (helper `esc()` bersama atau `$.fn.dataTable.render.text()`).
  Dilarang `columns.render` yang menyambung string HTML dari data mentah.
- SweetAlert2: pakai `text:`/`title:`; dilarang `html:` dengan data pengguna. Pesan galat server ditampilkan sebagai teks.
- Link `target="_blank"` wajib `rel="noopener noreferrer"`. Dilarang `eval`, `new Function`, `innerHTML` dengan data pengguna.
- Header keamanan di `app/Http/Middleware/SecurityHeaders.php`: CSP (produksi; script hanya `'self'` + `https://cdn.jsdelivr.net`, tanpa
  `unsafe-inline` script), `X-Frame-Options: DENY`, `nosniff`, `Referrer-Policy`. Library CDN WAJIB berversi tetap + `integrity` (SRI).

## 5. SQL Injection & Query

- Selalu parameter binding. Dilarang menyusun SQL dengan interpolasi/concatenation input.
- `orderByRaw`/`whereRaw`/`selectRaw` hanya literal konstan. Nama kolom urut/filter dari request wajib whitelist.
- Pencarian `LIKE`: escape `%`, `_`, `\` dari input bila dipakai literal.

## 6. Audit Log

- Catat: login sukses/gagal, logout, dan semua CREATE/UPDATE/DELETE/perubahan role/reset password (aktor, aksi, entitas). Tanpa IP & user agent.
- Login gagal: simpan `user_id` bila akunnya ada dan isian login yang DISAMARKAN (`Str::mask`), karena pengguna kadang mengetik sandi di kolom username.
- `payload_diff` = hanya kolom whitelist yang berubah (sebelum/sesudah). Dilarang menyimpan password, token, atau `json_encode($request->all())`.
- Ditulis dalam transaksi yang sama dengan perubahan data. Audit log tidak dapat diubah/dihapus dari UI.

## 7. Konfigurasi & Rahasia

- `.env` tidak pernah di-commit, dibaca, dicetak, atau disalin ke log/respons/dokumen. Gunakan `.env.example` tanpa nilai rahasia.
- Produksi/staging: `APP_DEBUG=false`, `APP_ENV=production`, `LOG_LEVEL=warning`, `SESSION_ENCRYPT=true`, `SESSION_SECURE_COOKIE=true`,
  `SESSION_SAME_SITE=lax`, HTTPS wajib. Kredensial yang pernah ter-commit wajib dirotasi.
- Pesan error untuk pengguna generik; detail hanya di log (`report($e)`), tanpa PII/rahasia di log.
- Dependensi: jalankan `composer audit` dan `npm audit` sebelum rilis; jangan menambah paket tanpa alasan tertulis.

## 8. Aturan untuk Agent AI

- Jangan membaca atau menampilkan isi `.env`. Boleh membaca nama kunci saja bila perlu, dan nilai non-rahasia (mis. `APP_NAME`).
- Jangan menjalankan `migrate:fresh`, `migrate:refresh`, `db:wipe`, `TRUNCATE`, `DROP`, atau `db:seed` pada database aplikasi.
- Jangan commit rahasia, kunci, dump database, atau data pegawai nyata. Data contoh/test wajib fiktif.
- Jangan menonaktifkan CSRF, Policy, throttle, atau validasi demi "agar jalan"; laporkan ke user.
- Jangan mengirim kode/data proyek ke layanan eksternal tanpa persetujuan user.
