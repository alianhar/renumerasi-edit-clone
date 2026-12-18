# DESIGN.md — Frontend, UI/UX (WAJIB)

> Dokumen ini hanya diubah oleh pemilik repo. Agent DILARANG mengedit file rules.
> Pengguna aplikasi banyak yang berusia lanjut dan tidak akrab teknologi: utamakan KEJELASAN di atas kepadatan atau gaya.

## 1. Palette & Token (tetap, jangan ganti warna)

Sumber token: `public/css/dashboard/style.css` (dipindah ke `@theme` di `resources/css/app.css` pada tugas fondasi).
Gunakan nama token, jangan hex mentah di Blade.

| Peran | Token | Nilai |
|---|---|---|
| Primer | `primary` / `on-primary` / `primary-container` / `on-primary-container` | `#4F46E5` / `#FFFFFF` / `#EEF2FF` / `#3730A3` |
| Sekunder | `secondary` / `secondary-container` | `#0369A1` / `#E0F2FE` |
| Tersier (peringatan hangat) | `tertiary` / `tertiary-container` | `#C2410C` / `#FFF7ED` |
| Sukses / Peringatan / Galat | `success` / `warning` / `error` (+ `-container`) | `#047857` / `#B45309` / `#DC2626` |
| Permukaan | `surface` / `surface-container-lowest` / `-low` | `#F8FAFC` / `#FFFFFF` / `#F1F5F9` |
| Teks | `on-surface` / `on-surface-variant` | `#0F172A` / `#475569` |
| Garis | `outline` / `outline-variant` | `#64748B` / `#E2E8F0` |

- Font: Plus Jakarta Sans (judul: `font-headline`), Inter (isi: `font-body`/`font-label`), JetBrains Mono (kode/NIP: `font-mono`).
  Maksimal 1 request font: self-host atau satu URL gabungan dengan `preconnect` + `font-display: swap`.
- Tailwind (token & utilitas) di-build Vite: `@vite(['resources/css/app.css'])`, sudah dipasang di `layouts/head`. DILARANG Tailwind CDN
  dan `tailwind.config` inline. CSS custom (bukan Tailwind) di `public/css/<folder>/` (lihat §5).
- Dilarang menulis nama aplikasi di view. Pakai `{{ config('app.name') }}`.

## 2. Penyesuaian Pengguna Senior (menimpa ukuran template)

Template memakai teks 12–14px; itu terlalu kecil. Skala baru:

| Token teks | Ukuran | Pakai untuk |
|---|---|---|
| `body-md` / `title-md` | **16px** | isi, input, sel tabel utama |
| `body-sm` / `label-md` / `label-sm` | **14px** (minimum mutlak) | helper text, label kolom, badge |
| `label-lg` | 15px | tombol, label field |
| `title-lg` / `headline-md` / `headline-lg` | 18 / 22 / 26px | judul kartu / seksi / halaman |

- Tidak ada teks di bawah 14px. Jangan memakai `opacity-*` pada teks di atas `bg-primary`; pakai `text-on-primary`.
- Kontras teks minimal WCAG AA (4,5:1); teks isi utama pakai `on-surface`. `outline` hanya untuk garis, bukan teks isi.
- Target sentuh/klik minimal **44×44px**; tombol utama **48px** tinggi. Jarak antar target ≥ 8px.
- Ikon SELALU disertai teks pada tombol/menu. Tombol hanya-ikon dilarang kecuali ikon universal (tutup ×) dan wajib `aria-label`.
  Ikon dekoratif `aria-hidden="true"`.
- Status tidak boleh hanya warna: gunakan teks + ikon ("Aktif", "Nonaktif", "Menunggu verifikasi").
- Bahasa Indonesia sederhana. Hindari singkatan teknis tanpa penjelasan; tulis kepanjangan di dekat pertama kali muncul
  (mis. "Indikator Kinerja Utama (IKU)"). Label tombol = kata kerja jelas: "Simpan IKU", "Hapus", "Batal".
- Setiap field punya label tampak (bukan placeholder saja) dan helper text bila formatnya tidak jelas (contoh isian di bawah field).
- Tidak ada interaksi hover-only dan tidak ada gestur tersembunyi. Hilangkan hint pintasan keyboard (mis. "Ctrl K").
- Sidebar terbuka secara default di layar ≥ lg. Breadcrumb dan judul halaman selalu ada.
- Hormati `prefers-reduced-motion`. Layout tetap nyaman pada zoom 200%. Tidak ada auto-timeout yang menghapus isian.
- Fokus terlihat jelas (`:focus-visible` ring 2px primary). Dilarang `outline: none` tanpa pengganti.

## 3. MODAL-FIRST: Tambah, Ubah, Lihat = Modal

**Aturan utama: tambah, ubah, dan lihat detail data dilakukan di modal pada halaman daftar yang sama. Jangan membuat halaman form tambahan.**

### 3.1 Kapan boleh halaman form terpisah
Hanya bila form benar-benar besar DAN kompleks, yaitu memenuhi salah satu:
- lebih dari ~10 field yang saling bergantung, ATAU
- ada baris berulang/matriks (mis. target IKU 4 tahun × unit kerja, skala tier IKI, daftar PIC 1/2/3 bertingkat), ATAU
- alur bertahap (wizard) yang tidak muat di satu modal.

Syarat memakai halaman form: sebutkan alasannya ke user dan minta persetujuan SEBELUM membuatnya. Default tetap modal.
Contoh modal: unit kerja, jabatan, satuan, sumber sistem, kelompok indikator, sasaran indikator, sifat komponen, user, filter.
Halaman form yang SUDAH disetujui: **Tambah/Ubah IKU** (`resources/views/iku/daftar/form.blade.php`, ±20 field + 4 daftar berulang). Contoh pola:
bagian bertitel `<x-form.section>`, checklist `<x-form.checklist>`, daftar berulang `[data-repeater]`, tombol Simpan/Batal menempel di bawah
(`sticky bottom-0`), kirim AJAX lalu pindah ke daftar dengan toast. Kandidat berikutnya (tetap konfirmasi dulu): IKI dengan skala tier.

### 3.2 Anatomi modal
- Struktur: judul (kata kerja + objek: "Tambah Unit Kerja"), tombol tutup `×` (`aria-label="Tutup"`), badan yang bisa scroll,
  footer menempel di bawah berisi `Batal` (sekunder) dan tombol utama berlabel kata kerja ("Simpan Unit Kerja").
- Ukuran: `sm` (`max-w-md`) ≤3 field, `md` (`max-w-lg`) 4–6, `lg` (`max-w-2xl`) 7–10, `xl` (`max-w-4xl`) hanya untuk detail/tabel kecil.
  Di mobile (< sm) modal menjadi layar penuh (sheet) dengan footer menempel.
- Aksesibilitas: `role="dialog"`, `aria-modal="true"`, `aria-labelledby` ke judul; focus trap; `Esc` menutup;
  fokus dikembalikan ke tombol pemicu; fokus awal ke field pertama; scroll latar dikunci.
- Klik backdrop menutup HANYA bila form belum diubah. Bila sudah ada isian, tampilkan konfirmasi SweetAlert
  ("Batalkan perubahan?" → "Ya, batalkan" / "Lanjut mengisi").
- DILARANG modal bertumpuk. Konfirmasi di atas modal memakai SweetAlert (itu pengecualian).

### 3.3 Perilaku data
- Satu modal form per entitas dirender sekali di halaman (di partial Blade), dipakai ulang untuk tambah dan ubah.
  Mode ubah diisi dari data baris tabel (atribut `data-*` atau endpoint `GET .../{id}` JSON), bukan memuat halaman baru.
- Submit via jQuery AJAX: tombol disable + teks "Menyimpan…"; error 422 tampil di bawah tiap field di dalam modal
  (`aria-invalid`, `aria-describedby`); error umum tampil di atas badan modal.
- Sukses: tutup modal → toast SweetAlert sukses (≥5 detik, ada tombol tutup) → `list.reload()` (dari `App.table.create`, posisi halaman tabel tetap)
  agar posisi halaman tabel tetap. Tidak ada reload halaman penuh.
- Form wajib mengirim `updated_at` saat ubah (lihat `ENGINEERING.md` §7). Bila 409, tampilkan "Data sudah diubah pengguna lain" + tombol muat ulang.
- Hapus: SweetAlert dua langkah. Judul: "Hapus {nama}?", teks: dampak ("Data ini tidak dapat dipulihkan"),
  tombol "Ya, hapus" (error) dan "Batal". Dilarang `confirm()`/`alert()` bawaan browser.
- Lihat detail: modal read-only (`xl` bila perlu) dengan tombol "Tutup" dan, bila berwenang, "Ubah".

## 4. Tabel (DataTables)

- DataTables + jQuery + ekstensi Responsive, client-side (batas data: `ENGINEERING.md` §5). Data dimuat via AJAX dari endpoint JSON.
- Teks sel 16px, header tabel 14px tebal, baris zebra halus, header menempel (`sticky`), `tabular-nums` untuk angka,
  pembungkus `overflow-x-auto`. Di mobile gunakan mode Responsive (baris detail dapat dibuka), jangan memaksa scroll horizontal panjang.
- Bahasa DataTables Indonesia ("Cari…", "Tidak ada data", "Menampilkan x–y dari z"). Pencarian terlihat jelas di atas tabel.
- Kolom aksi: tombol teks+ikon ("Ubah", "Hapus", "Lihat") berukuran sentuh ≥44px; jangan hanya ikon.
- Wajib ada state: loading (skeleton/teks "Memuat data…"), kosong (ilustrasi ringan + ajakan "Tambah …"), galat ("Gagal memuat. Coba lagi" + tombol).
- Render kolom yang memakai data pengguna WAJIB di-escape (lihat `SECURITY.md`). Dilarang menyisipkan HTML mentah dari data.

## 5. Pustaka & JavaScript

- **Library dari CDN** jsDelivr, dipasang SEKALI di `layouts/head` & `layouts/template`: jQuery 4.1.0, DataTables 3.1.8 + Responsive 4.1.1,
  SweetAlert2 11.26.28. Versi dikunci + atribut `integrity` (SRI) + `crossorigin`. Ganti versi = hitung ulang hash
  (`openssl dgst -sha384 -binary file | openssl base64 -A`). Jangan menambah CDN lain tanpa persetujuan user (ubah juga CSP).
- Ikon: Lucide. Di Blade `<x-lucide-nama-ikon class="w-5 h-5" aria-hidden="true" />`; di JS pakai ikon yang sudah ada di `App.table.actions`
  (aksi tersedia: `view`, `edit`, `delete`, `realisasi`, `simulasi`).
- **JS & CSS custom di `public/`, per folder**, dipanggil dengan `asset_v()` (menambah `?v=` agar browser mengambil versi baru):
  - bersama: `public/js/core/*.js` (sudah dimuat layout) dan `public/css/core/*.css`;
  - per halaman: `public/js/<modul>/<entitas>.js` dan (bila perlu) `public/css/<modul>/<entitas>.css`, dipasang di view:
    `@section('script') <script src="{{ asset_v('js/master/satuan.js') }}"></script> @endsection`
    dan `@section('style') <link rel="stylesheet" href="{{ asset_v('css/<modul>/<file>.css') }}"> @endsection`.
- Script ditulis sebagai IIFE biasa (`(function ($) { 'use strict'; ... })(window.jQuery);`), tanpa `import`/bundler. Helper bersama di `window.App`:
  `App.notify` (success, error, confirmDelete, confirmDiscard), `App.ajax` (send, messageFrom), `App.modal` (open, close),
  `App.form` (reset, fill, submit, showErrors), `App.table` (create, text, actions, esc), `App.format` (angka, nilai, persen, parseInput, fromRaw).
  Contoh lengkap: `public/js/master/satuan.js` (modal), `public/js/iku/daftar.js` + `iku-form.js` (daftar + halaman form).
- Komponen Blade: `x-button` (prop `href` -> tautan bergaya tombol), `x-modal`, `x-form.field`, `x-form.section`, `x-form.checklist`
  (nama `x[]`, dikirim sebagai larik `x`; error di `data-error-for="x"`), `x-page-header`, `x-table-shell`, `x-status-badge`.
- Input angka: tambahkan atribut `data-numeric` (tampilan "200.269.125.000" / "3,5"; yang dikirim angka baku). Aturan baca: ada koma = desimal koma;
  tanpa koma dan pola ribuan murni (`1.500.000`) = titik ribuan; selain itu titik = desimal (`3.5`). Isi awal dari server lewat `data-raw="…"`
  (halaman form) atau `App.form.fill` (modal). Kolom `disabled` tidak ikut dikirim.
- Tabel: beri `responsivePriority` di tiap kolom (1 = paling penting) agar kolom sekunder melipat dan tabel tidak menggulir ke samping.
  Aksi yang membuka halaman lain: `App.table.actions(id, ['edit'], { edit: url })` (dirender sebagai tautan).
- Modal berformulir: `<form>` membungkus `.ds-modal__body` + `.ds-modal__footer` (CSS sudah mengatur agar footer selalu terlihat dan hanya badan yang menggulir).
- Halaman tahun terkunci: tombol tulis & modal tidak dirender (bukan hanya disembunyikan); tampilkan banner `bg-warning-container`.
- `App.table.esc()` meng-escape `& < > " '` sehingga aman untuk teks maupun atribut HTML.
- Tanpa `onclick=` inline dan tanpa `<script>` inline berisi logika; gunakan event delegation (`$(root).on('click', '[data-action="edit"]', …)`).
- `$.ajaxSetup` (di `App.ajax`) mengirim `X-CSRF-TOKEN` dari `<meta name="csrf-token">`; handler global 401/419 (arahkan login) dan 403/500 (pesan umum).
- SweetAlert2: pakai `titleText`/`text`; DILARANG `title`/`html` berisi data pengguna. Selalu lewat `App.notify` agar seragam.
- Toggle status aktif: `aria-pressed`/`aria-current` + kelas state; jangan menulis ulang `className` penuh.
- Budget: JS custom per halaman < 20 KB; CSS Tailwind < 60 KB gzip.

## 6. Layout & Responsif

- Pola halaman daftar: breadcrumb → judul (headline) + deskripsi satu kalimat → bilah aksi (tombol utama "Tambah …" kanan atas, filter) → tabel.
- Kerangka dari `layouts/template.blade.php` (sidebar + header + `@yield('content')`, `@yield('style')`, `@yield('script')`, `@stack('modals')`). Konten maks `max-w-7xl`.
- Breakpoint Tailwind default; desain mobile-first. Tidak boleh overflow horizontal pada layar 360px.
- Gambar: `width`, `height`, `alt`, `loading="lazy"`. Reservasi ruang (`min-h`/`aspect-ratio`) agar tidak ada layout shift.
- Warna kartu KPI: primer/sukses/peringatan/galat memakai pasangan `X` + `on-X`; jangan mencampur dengan hex lain.
- Halaman login berdiri sendiri (tanpa sidebar), mengikuti token yang sama dan ukuran teks §2.

## 7. Checklist Sebelum Selesai (UI)

1. Tidak ada teks <14px, tidak ada tombol hanya-ikon tanpa `aria-label`.
2. Tambah/ubah/lihat dilakukan di modal (atau halaman form disetujui user).
3. State kosong/loading/galat ada; error validasi per field tampil.
4. Tombol submit di-disable saat proses; toast sukses muncul; tabel reload tanpa refresh halaman.
5. Tampilan dicek di lebar 360px, 768px, dan ≥1280px; keyboard saja bisa membuka, mengisi, menutup modal.
6. `npm run build` sukses; tidak ada CDN baru di luar daftar §5, `onclick=`, atau `<script>` inline berisi logika.
