# DATABASE.md — Skema, Konvensi, Masalah & Penanganan

> Dokumen ini hanya diubah oleh pemilik repo. Agent DILARANG mengedit file rules.
> STATUS: skema di bawah adalah DRAFT yang meluruskan `note.txt` terhadap dokumen di `docs/`. Belum final;
> tabel baru dibuat lewat migrasi hanya setelah modulnya dikerjakan dan user menyetujui.

## 1. Konvensi

- MySQL, nama DB dari `.env`. Tabel snake_case Indonesia **singular** (`unit_kerja`, `iku`, `iki`), diberi `#[Table('nama')]` di model.
- Primary key `id` (bigint). Foreign key `<tabel>_id` (`unit_kerja_id`, `iku_id`) lewat `foreignId()->constrained()`.
  Jangan memakai awalan `id_` seperti di `note.txt`.
- Rupiah: `decimal(20,2)` (target sampai ±Rp200 miliar). Persen/rasio: `decimal(10,4)`. Dilarang `float`/`double` untuk uang.
- Nilai tetap (role, status, tipe) = backed enum PHP + kolom `string`, bukan `enum` DB.
- Master punya `aktif` (boolean, indeks) + `softDeletes()`. Data yang sudah direferensikan dilarang hard delete.
- Semua tabel punya `timestamps`. Kolom kode bisnis (`kode`) `unique`.
- FK default `restrictOnDelete()`. `cascadeOnDelete()` hanya untuk child murni (mis. `iki_sub_skala` milik `iki_sub`).
- Migrasi: timestamp UNIK (cek berkas yang ada sebelum membuat), `down()` wajib, satu tujuan per migrasi.
  **Migrasi yang sudah di-push DILARANG diedit**; buat migrasi baru. Jalankan `php artisan migrate --pretend` dulu.
- Dilarang `migrate:fresh`, `db:wipe`, `TRUNCATE`, `db:seed` terhadap database aplikasi. Test memakai SQLite `:memory:`.
- Seeder hanya untuk akun awal/fixture test. Tidak ada seeder data master (diinput admin lewat UI). `SuperAdminSeeder`
  tidak boleh memakai password tetap di produksi (lihat `SECURITY.md`).
- Index: setiap kolom filter/join diberi index; indeks gabungan mengikuti urutan filter nyata dan diberi komentar alasan.

## 2. Sumber Data Domain (`docs/`)

Baca file `.md`, JANGAN buka `.xlsx` dan JANGAN baca `.md` penuh (katalog 1,2 MB / ±20.000 baris).
Tiap sheet diawali heading `# nama\_sheet`. Cari lokasi lalu baca rentang kecil:

```
grep -nE "^# " docs/MinerU_markdown_*.md      # daftar sheet + nomor baris
sed -n '607,700p' docs/MinerU_markdown_SK_Rektor_*.md
```

| Berkas | Isi penting |
|---|---|
| `SK_Rektor_IKU_*` (Lampiran I–IV) | Daftar 40 IKU, target 2026–2029, DO + formula capaian, katalog kegiatan strategis, sumber data & bukti |
| `Redesain_Kontrak_Kinerja_18_Unit_*` | Katalog 661 butir per unit, matriks 40 IKU × 18 unit, master IKU & IKI |
| `Redesain_IKU_Pekerjaan_Fakultas_*` | 104 pekerjaan fakultas, matriks PIC 1/2/3, **Referensi IKI Dosen & Tendik** (sheet 4) |

Excel tidak berisi rumus bisnis; hanya `COUNTIF`/`SUM` rekap dashboard (jadi agregat SQL). Aturan hitung ada sebagai TEKS di `.md`.

## 3. Skema Usulan (DRAFT)

Perubahan terhadap `note.txt` ditandai **tebal**.

**Master umum**
- `unit_kerja`: `kode`(unique), `nama`, **`parent_id` (self FK; akar = "Universitas")**, **`kategori`**, `aktif`.
- `jabatan`: `kode`(unique), `nama`, `aktif`. `satuan`: `nama`. `sumber_sistem`: `nama`, `link`(null).
- (`pegawai` DITUNDA: "SKIP DULU".)

**IKU**
- `kelompok_indikator`: `nama` (Perkin Kemenag / Kontrak Kinerja Kemenkeu / KI UINSU).
- `sasaran_indikator`: `kelompok_indikator_id`, **`nama`** (note.txt tidak punya nama) — "Sasaran / Indikator Induk KONKIN".
- `iku`: `kode`(unique, mis. `IKU.UINSU.01`), `sasaran_indikator_id`, `nama` (indikator sasaran program), `deskripsi`,
  `satuan_id`, **`tipe_pengukuran`** (RASIO | ABSOLUT), **`polaritas`** (semakin besar/kecil lebih baik), `periode_waktu`
  (tahunan/semester/triwulan), **`definisi_operasional`**, **`formula_text`** (teks rumus dari SK; tampilan saja),
  `pembilang_label`, `penyebut_label` (deskripsi, bukan nilai), `aktif` (IKU tidak dipakai lagi).
  **Hapus `tahun`, `target`, `realisasi` dari tabel ini.**
- **`iku_target`**: `iku_id`, `unit_kerja_id`, `tahun`, `nilai_target`; unique(`iku_id`,`unit_kerja_id`,`tahun`).
  SK menetapkan target tahunan 2026–2029 (satu nilai per tahun).
- **`iku_realisasi`**: `iku_id`, `unit_kerja_id`, `tahun`, `periode_ke`, `pembilang`(null), `penyebut`(null), `nilai_realisasi`,
  `status_verifikasi`, `catatan`, `catatan_verifikasi`(null), `diverifikasi_oleh`/`pada`(null);
  unique(`iku_id`,`unit_kerja_id`,`tahun`,`periode_ke`). Capaian = turunan, dihitung satu tempat.
- `katalog_kegiatan`: `iku_id`, **`unit_kerja_id`** (unit pelaksana), `kode`(unique), `nama`, `output`. IKU boleh tanpa katalog (mis. IKU.03 = 0 butir).
- `iku_verifikator` (`iku_id`,`unit_kerja_id`), `iku_sumber_sistem` (`iku_id`,`sumber_sistem_id`), `iku_dokumen_bukti` (`iku_id`,`nama_dokumen`).
- **`iku_pic`** (ganti `pivot_iku_jabatan`): `iku_id`, `jabatan_id`, **`level` (1|2|3)**; unique(`iku_id`,`jabatan_id`,`level`).

**IKI** (skema Dosen dan Tendik berbeda; keduanya maksimal 150% = 80% SKP + 70% insentif)
- `sifat_komponen`: `nama` (Wajib Dasar, Wajib, Opsional, Pilihan Strategis, Penugasan Unit, …).
- `iki` (klaster): `kode` (IKI-1…IKI-5), **`kategori_sdm`** (DOSEN | TENDIK), `klaster`, `bobot_maks`; unique(`kategori_sdm`,`kode`).
- `iki_sub` (menggabung "IKI" dan "SUB IKI" note.txt yang kolomnya duplikat): `iki_id`, `kode`, `sifat_komponen_id`, `kriteria`,
  `bobot`, **`tipe_penilaian`** (FLAT | TIER | PROPORSIONAL | LOOKUP_JABATAN), `aktor`(null).
- **`iki_sub_skala`** (ganti `label/nilai_pengukuran_1..3`): `iki_sub_id`, `urutan`, `label`, `nilai_min`, `nilai_maks`, `bobot_nilai`.
- `iki_sistem_bukti` (`iki_sub_id`,`sumber_sistem_id`), `iki_iku` (pemetaan: `iki_id`,`iku_id`).

**Lintas modul**
- `users`: `username`(unique), `email`, `role` (backed enum; saat ini `super_admin|pegawai`, daftar final ±7 belum ada).
- `audit_log`: `user_id`, `aksi`, `entitas_tabel`, `entitas_id`, `payload_diff`(JSON, whitelist kolom), `ip_address`, `created_at`;
  indeks (`entitas_tabel`,`entitas_id`) dan `created_at`. Ditulis dalam transaksi yang sama dengan perubahan datanya.

## 4. Masalah yang Ditemukan & Penanganannya

| Masalah | Penanganan |
|---|---|
| `iku` menyimpan `target`, `tahun`, `realisasi` dalam satu baris | Pisah ke `iku_target` dan `iku_realisasi` (per unit, tahun, periode) |
| Target per unit kerja sejak awal; nilai level universitas | "Universitas" = baris akar `unit_kerja`; tak ada `unit_kerja_id` NULL |
| IKU bernilai Rupiah/absolut tidak punya pembilang/penyebut | `tipe_pengukuran`; pembilang/penyebut nullable dan hanya untuk RASIO |
| Skala IKI bukan sekadar min/max: tier (kepuasan ≥80%=15, 70–79,9=10, <70=5), proporsional (`15% × (1 − alpa/21)`), peluruhan T-0/T-1/T-2 menurut jabatan fungsional | `tipe_penilaian` + `iki_sub_skala` untuk tier; PROPORSIONAL dan LOOKUP_JABATAN = strategi PHP terkode. DILARANG `eval` / rumus string dari DB |
| PIC 1/2/3 tidak ada level di pivot | `iku_pic.level` |
| Katalog per unit tetapi tabel tanpa `unit_kerja_id` | Tambah `unit_kerja_id` |
| Struktur IKI dan SUB IKI duplikat kolom | Satu `iki` (klaster) + `iki_sub` (komponen) |
| Race: dua admin simpan target sama / klik ganda | Unique + `upsert`, tombol disable, `updated_at` optimistic check |
| Siklus hirarki `unit_kerja` | Guard anti-siklus di Service + test |
| Orphan saat hapus master | FK `restrict`, `aktif`/soft delete, pesan "masih dipakai oleh N data" |
| Nilai turunan (capaian, skor) tersimpan ganda | Hitung di satu Service; simpan hanya bila perlu snapshot dan dalam transaksi yang sama |
| `COUNTIF`/`SUM` Excel | Agregat SQL (`withCount`, `GROUP BY`) |
| Dua migrasi satu timestamp / migrasi pushed diedit | Aturan §1 + `WORKFLOW.md` |
| Jumlah butir katalog berbeda antar dokumen (448 SK, 661 kontrak 18 unit, 104 fakultas) | Tidak dipaksa cocok; dicatat sebagai temuan, input via UI mengikuti keputusan user |
| Audit log tak terbatas | Rentang tanggal wajib; indeks `created_at`; payload whitelist |

## 5. Invariant Domain

- `iku_target` unik per (`iku_id`,`unit_kerja_id`,`tahun`); `iku_realisasi` unik per (…,`periode_ke`).
- Capaian IKU = (`realisasi` / `target`) × 100% untuk kebanyakan IKU; beberapa IKU memakai "penyesuaian" (baca Lampiran II per IKU
  sebelum mengimplementasikan; jangan menyamaratakan). `polaritas` menentukan arah.
- Skor IKI per SDM dibatasi `bobot_maks` klaster dan total ≤ 150%. Komponen "Pilihan Strategis" = pilih salah satu.
- `kategori_sdm` menentukan skema (Dosen ≠ Tendik). `kode` IKI unik per kategori.
- Semua aksi tulis meninggalkan satu baris `audit_log` dalam transaksi yang sama.

## 6. Pertanyaan Terbuka (jangan ditebak; tanyakan ke user)

1. **Rumus Rupiah/tunjangan remunerasi**: ada, dokumennya belum diberikan. Perhitungan nominal = non-goal sampai dokumen datang.
   Rancang agar bisa diperluas (tabel hasil per pegawai per periode) tanpa mengubah skor IKI.
2. **Daftar final ±7 role** dan hak tiap role (saat ini hanya `super_admin`, `pegawai`).
3. **Nama aplikasi final** (jangan hardcode; pakai `config('app.name')`).
4. Referensi IKI: IKI-1 berlabel "Wajib Dasar (50%)" tetapi bobot 0,8 (80%). Tampak tidak konsisten; tanyakan manajer sebelum menyimpan bobot.
5. Apakah target unit selalu turunan penuh dari target universitas, atau diinput bebas per unit.
