# WORKFLOW.md — Alur Kerja Tim (WAJIB)

> Dokumen ini hanya diubah oleh pemilik repo. Agent DILARANG mengedit file rules.
> Tim 3 orang, tiap orang memakai agent berbeda (Claude, Gemini, OpenCode), semuanya push ke SATU branch: `main`.
> Pekerjaan paralel tetapi bergiliran; konflik dicegah dengan disiplin pull-dulu, bukan dengan branch.

## 1. Awal Sesi (WAJIB, sebelum mengubah apa pun)

1. `git status` — bila ada perubahan lokal yang bukan milikmu, berhenti dan tanya user.
2. `git pull --rebase origin main` (disarankan `git config pull.rebase true`).
3. `git log --oneline -10` dan `git diff --stat HEAD@{1}` — pahami apa yang baru masuk dari rekan.
4. **Tanya user: "Modul/fitur apa yang kamu pegang hari ini?"** Kerjakan hanya di folder modul itu (lihat `ENGINEERING.md` §2).
5. Bila tugas menyentuh file bersama (§3), tanya user dulu apakah rekan sedang mengubahnya.

## 2. Selama Bekerja

- Commit kecil dan sering, satu perubahan logis per commit. Format Conventional Commits: `feat(iku): tambah modal unit kerja`,
  `fix(iki): …`, `refactor(master): …`, `test(...)`, `docs(...)`, `chore(...)`. Pesan boleh Bahasa Indonesia.
- `main` HARUS selalu hijau: dilarang push yang membuat test/build gagal atau fitur setengah jadi yang merusak halaman lain.
  Bila fitur belum siap, sembunyikan (route/menu belum didaftarkan) atau jangan push dulu.
- Jangan mengubah file di luar modulmu untuk "sekalian merapikan". Catat dan sarankan ke user.
- Jangan format ulang (Pint/rename massal) file yang bukan milikmu; membuat konflik besar.

## 3. File Bersama (tanya user sebelum menyentuh)

| File | Cara aman |
|---|---|
| `routes/web.php` | Jangan tambah route di sini. Pakai `routes/modules/<modul>.php`; `web.php` hanya `require` satu baris per modul |
| Menu sidebar (`config/menu.php` / `layouts/sidebar.blade.php`) | Tambah satu entri milik modulmu; jangan susun ulang |
| `database/seeders/DatabaseSeeder.php` | Jangan diubah tanpa izin |
| `composer.lock`, `package-lock.json`, `composer.json`, `package.json` | Umumkan ke tim sebelum menambah paket. Konflik lockfile: jalankan ulang `composer install`/`npm install` dari versi `main`, JANGAN merge manual |
| `resources/css/app.css` (token Tailwind), `config/menu.php`, `public/js/core/*` (notify, ajax, format, modal, form, checklist, repeater, datatable, layout), `public/css/core/*`, `resources/views/layouts/*`, `resources/views/components/*` | Dipakai semua halaman: ubah hanya dengan izin; kode modul di folder modul (`public/js/<modul>/`) |
| `.env.example`, `config/*` | Tambahkan kunci baru di akhir blok; beri tahu tim |
| `.claude|.gemini|.opencode/rules/*`, `CLAUDE.md`, `AGENTS.md`, `GEMINI.md` | JANGAN diubah agent sama sekali |

## 4. Migrasi di Satu Branch

- Cek `database/migrations/` setelah `git pull`. Timestamp harus unik dan lebih baru dari yang ada.
- JANGAN mengedit migrasi yang sudah di-push; buat migrasi baru. Migrasi yang belum di-push dan bentrok urutan: rename milikmu.
- Dua orang menambah tabel bersamaan: pastikan nama tabel/kolom/indeks tidak bentrok sebelum push (grep `Schema::create`).
- Jangan jalankan perintah destruktif ke DB bersama (lihat `SECURITY.md` §8).
- **Pengecualian sekali (skema v1, UUID)**: migrasi dasar `users` ditulis ulang ke UUID. Setelah pull commit itu, tiap dev
  menjalankan SENDIRI di DB LOKAL-nya: `php artisan migrate:fresh --seed`. Agent tidak menjalankan ini tanpa perintah user.
  Setelah itu aturan "migrasi yang sudah di-push tidak diedit" berlaku penuh.

## 5. Sebelum Push

1. `git pull --rebase origin main` lagi (rekan mungkin push saat kamu bekerja). Bila ada perubahan masuk, jalankan ulang verifikasi.
2. `php artisan test`, `vendor/bin/pint --test`, dan `npm run build` bila menyentuh aset/Blade/JS.
3. Tinjau `git diff --staged`: tidak ada `.env`, rahasia, `dd/dump/console.log`, file di luar scope.
4. `git push origin main` segera setelah hijau agar jendela konflik singkat. Bila push ditolak (non-fast-forward): `pull --rebase` lagi, verifikasi ulang, push.

## 6. Konflik & Insiden

- Konflik saat rebase: BERHENTI, jelaskan file yang konflik ke user. Jangan `--theirs/--ours` buta, jangan `git checkout .`,
  `git reset --hard`, `git push --force`, atau `git rebase --skip` tanpa izin eksplisit user.
- Menemukan commit rekan yang merusak `main`: laporkan ke user (jangan memperbaiki diam-diam di luar modulmu).
- Salah push rahasia: hentikan, beri tahu user agar kredensial dirotasi; menghapus commit tidak cukup.

## 7. Urutan Pekerjaan

1. Fondasi frontend/backend (Vite, DataTables, SweetAlert, layout, modul route, helper modal/AJAX) dikerjakan SATU orang dahulu;
   dua lainnya menunggu `main` berisi fondasi, atau mengerjakan hal yang tidak bergantung padanya (mis. migrasi + model + test modulnya).
2. Setelah fondasi: modul paralel — `master`, `iku`, `iki`, `pengguna`. `iku` dan `iki` bergantung pada `master` (unit kerja, jabatan,
   satuan, sumber sistem); jangan menulis ulang master di modul lain, pakai Model yang sudah ada.
3. Selalu baca `DATABASE.md` (status draft, pertanyaan terbuka) sebelum membuat migrasi.

## 8. Pelaporan Agent ke User

Akhir tugas, laporkan singkat: modul yang disentuh, file bersama yang diubah (jika ada), perintah verifikasi + hasilnya,
bagian yang tidak diuji, dan hal yang perlu diumumkan ke rekan (paket baru, migrasi baru, perubahan layout).
