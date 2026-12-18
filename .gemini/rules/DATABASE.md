# DATABASE.md — Skema, Konvensi, Seeder, Masalah & Penanganan

> Dokumen ini hanya diubah oleh pemilik repo. Agent DILARANG mengedit file rules.
> Skema v1 sudah ada di `database/migrations/` dan sengaja dibuat DEKAT dengan `note.txt`.
> Perubahan skema = migrasi BARU + persetujuan user. Jangan mendesain ulang tabel yang sudah ada.

## 1. Konvensi

- MySQL, nama DB dari `.env`. Tabel snake_case Indonesia **singular** (`unit_kerja`, `iku`, `iki`); model memakai `#[Table('nama')]`.
- **Semua primary key UUID** (`$table->uuid('id')->primary()`), model memakai `HasUuids` (Laravel 13 = UUIDv7, berurutan waktu
  sehingga ramah indeks). FK: `foreignUuid('<tabel>_id')->constrained('<tabel>')`. Kolom MySQL = `char(36)`.
  Tabel internal framework (`cache`, `jobs`, `failed_jobs`, `job_batches`) tidak diubah.
- Tabel pivot juga punya `id` UUID dan kelas `Pivot` sendiri (`app/Models/IkuJabatan.php` dsb.) yang dipasang lewat
  `->using(...)` agar `attach()`/`sync()` mengisi UUID. Pivot tanpa `->using()` = insert tanpa `id` = error.
- Nama kolom mengikuti `note.txt` (`kode_unit`, `nama_unit`, `kode_iku`, `indikator_sasaran_program`, …), FK `<tabel>_id`
  (bukan `id_<tabel>`).
- Angka target/realisasi: `decimal(20,4)` (cukup untuk Rp200 miliar). Bobot/skor IKI: `decimal(5,2)` dalam **persen** (80 = 80%).
  Dilarang `float`/`double`.
- Nilai tetap = backed enum PHP (`app/Enums`) + kolom `string`: `Polaritas`, `PeriodeWaktu`, `StatusIku`, `AktorIki`, `LevelPic`.
- Master memakai `softDeletes()`; data yang sudah direferensikan dilarang hard delete (FK `restrictOnDelete`).
  Child murni milik IKU/IKI memakai `cascadeOnDelete`.
- Migrasi: satu tabel per file, timestamp unik, `down()` wajib. **Migrasi yang sudah di-push DILARANG diedit**; buat migrasi baru.
  Jalankan `php artisan migrate --pretend` dulu. Dilarang `migrate:fresh`/`db:wipe`/`TRUNCATE`/`db:seed` ke DB bersama
  (pengecualian sekali: `WORKFLOW.md` §4).

## 2. Skema v1

Tanda ➕ = tambahan terhadap `note.txt` (dengan alasan).

**Master umum**: `tahun_anggaran` ➕ (`tahun` unik, `aktif`, `terkunci`: kunci periode tutup buku) · `unit_kerja` (`kode_unit`, `nama_unit`)
· `jabatan` (`kode_jabatan`, `nama_jabatan`) · `satuan` (`nama_satuan`, `keterangan` ➕ opsional) · `sumber_sistem` (`nama`, `link`). `pegawai` DITUNDA.

**IKU**
| Tabel | Kolom penting |
|---|---|
| `kelompok_indikator` | `nama` (3: Perkin Kemenag, KK Kemenkeu, KI UINSU) |
| `sasaran_indikator` | `nama` ➕. **Tanpa** `kelompok_indikator_id`: di SK, 8 dari 13 sasaran lintas kelompok |
| `iku` | satu baris per `kode_iku` per tahun (seperti note.txt). `tahun_anggaran_id`, `kelompok_indikator_id` ➕, `sasaran_indikator_id`, `satuan_id`, `indikator_sasaran_program`, `deskripsi_indikator_sasaran_program` (DO), `formula_perhitungan` ➕, `polaritas` ➕ (naik/turun), `periode_waktu`, `status`, `target`, `pembilang`, `deskripsi_pembilang`, `penyebut`, `deskripsi_penyebut`, `realisasi`, `catatan`, `catatan_verifikasi`. Unik (`tahun_anggaran_id`,`kode_iku`) |
| `iku_unit_kerja` ➕ | target/realisasi per unit kerja (cascading). Unik (`iku_id`,`unit_kerja_id`) |
| `katalog_kegiatan` | `iku_id`, `kode_kegiatan`, `nama_kegiatan`, `output`. Unik (`iku_id`,`kode_kegiatan`) |
| `verifikator` | pivot `iku_id`,`unit_kerja_id` (model `Verifikator`) |
| `iku_sumber_sistem` | pivot `iku_id`,`sumber_sistem_id` |
| `dokumen_bukti` | `iku_id`, `nama_dokumen` |
| `iku_jabatan` | PIC IKU: `iku_id`,`jabatan_id`,`level_pic` ➕ (1/2/3). Unik ketiganya |

**IKI**
| Tabel | Kolom penting |
|---|---|
| `sifat_komponen` | `nama_komponen` |
| `iki` | klaster: `kode`, `klaster`, `kriteria`, `bobot` (maks klaster), `aktor` (dosen/tendik), `sifat_komponen_id` ➕, `label_pengukuran_1..3`, `nilai_pengukuran_N_max/min`, `skor_pengukuran_N` ➕. Unik (`aktor`,`kode`) |
| `sub_iki` | komponen A/B: kolom sama + `iki_id`. Unik (`iki_id`,`kode`) |
| `iki_sistem_bukti` | `iki_id` (nullable), `sub_iki_id` ➕ (nullable), `sumber_sistem_id` |
| `iki_iku` | pemetaan kode IKU ↔ IKI (ke baris IKU setiap tahun) |

**Lintas modul**: `users` (UUID, `username`, `role` string: `super_admin`/`pegawai`) · `audit_log` ➕ (`user_id`, `aksi`, `entitas_tabel`,
`entitas_id`, `payload_diff` JSON whitelist, `created_at`; tanpa IP/user agent; hanya ditambah).

IKI tanpa komponen A/B (mis. IKI-1, IKI-5) menyimpan kriteria/pengukuran di baris `iki`; yang punya A/B di `sub_iki`.
Skala tier memakai 3 slot pengukuran: Tendik IKI-2B kepuasan (≥80%=15, 70–79,9%=10, <70%=5), Dosen IKI-3A publikasi (T-0=15, T-1=10, T-2=5).
Tendik IKI-2A kehadiran = rumus proporsional `15% × (1 − alpa/21)`: TIDAK masuk slot; hitung di Service (strategi terkode, tanpa `eval`).

**Aturan modul IKU** (ditegakkan di `app/Services/Iku/`):
- IKU per tahun: kode unik per `tahun_anggaran_id` (termasuk yang pernah dihapus). Tahun yang dipakai = pilihan di header, tidak dikirim klien.
- `iku.catatan` = catatan IKU tahun itu (juga isian "Catatan realisasi"); dikosongkan saat IKU disalin ke tahun lain. `catatan_verifikasi`, `pembilang`, `penyebut`
  belum dipakai UI. `iku.realisasi` + `iku_unit_kerja.realisasi` = satu nilai per tahun, ditimpa; riwayat di `audit_log`.
- Hapus IKU = soft delete, DITOLAK bila punya `iku_unit_kerja`, pemetaan `iki_iku`, atau realisasi (sarankan status Nonaktif). Hapus Satuan/Kelompok/Sasaran ditolak bila dipakai IKU.
- Salin IKU antar tahun menyalin: definisi, PIC, sumber sistem, verifikator, dokumen bukti, katalog. TIDAK menyalin: target, realisasi, catatan, target unit.
- `katalog_kegiatan`: unik (`iku_id`, `kode_kegiatan`) termasuk yang dihapus; IKU pada kegiatan tidak dapat diganti. `iku_unit_kerja`: unik (`iku_id`, `unit_kerja_id`); unit tidak dapat diganti.
- Tahun anggaran `terkunci` menolak SEMUA tulis di atas (lihat `IkuTahunGuard`).

## 3. Seeder

- Data referensi diekstrak SEKALI dari `docs/*.md` ke `database/seeders/data/*.json`. **JSON adalah sumber kebenaran** yang dikoreksi;
  jangan membaca ulang `docs/` untuk seeding. Kolom `catatan`/`target_teks` di JSON adalah catatan peninjau.
- Urutan (`DatabaseSeeder`): `SuperAdminSeeder` → `TahunAnggaranSeeder` (2026–2029, aktif 2026) → `MasterSeeder` (7 file master)
  → `IkuSeeder` (40 IKU × 4 tahun + PIC + sumber sistem) → `IkiSeeder` (IKI, sub, skala, sistem bukti, pemetaan IKU)
  → `DemoSeeder` (HANYA `local`/`testing`: 3 user pegawai, target/realisasi unit, katalog, verifikator, dokumen contoh; fiktif).
- Idempoten: `updateOrCreate`/`firstOrCreate` pada kunci alami; menjalankan ulang tidak menambah baris. Seeder referensi menimpa
  isi master dengan JSON: **jangan jalankan ulang di server yang datanya sudah diubah admin lewat UI.**
- Referensi salah ketik di JSON (jabatan/satuan/sumber tidak ada) → seeder gagal dengan pesan jelas, bukan diam-diam.
- Password akun seeder dari `SEED_ADMIN_PASSWORD` (`config/seeder.php`); default `password` hanya `local`/`testing`.
  `SuperAdminSeeder` tidak menimpa password yang sudah diganti.
- Test: `tests/Feature/Database/SeederTest.php` (jumlah, angka eksak, idempoten) dan `SchemaTest.php` (UUID pivot, unique, FK).

## 4. Sumber Data Domain (`docs/`)

Baca `.md`, JANGAN `.xlsx` (hanya rekap `COUNTIF/SUM`), JANGAN baca `.md` penuh (sampai 1,2 MB):
`grep -nE "^# " docs/MinerU_markdown_*.md` lalu `sed -n 'a,bp'` rentang kecil.
SK Rektor Lampiran I–IV (40 IKU, target, DO/formula, katalog, sumber data); Kontrak Kinerja 18 Unit (katalog 661 butir, matriks);
IKU Pekerjaan Fakultas (104 pekerjaan, matriks PIC, Referensi IKI sheet 4).

## 5. Masalah & Penanganan

| Masalah | Penanganan |
|---|---|
| Sasaran lintas kelompok | `kelompok_indikator_id` di `iku` |
| Target per tahun berbeda (SK 2026–2029) | IKU per tahun (note.txt) + `tahun_anggaran` |
| Target/realisasi per unit | `iku_unit_kerja`; level universitas tetap di `iku` |
| IKU "semakin kecil semakin baik" (27 masa tunggu, 39 peringkat) | `polaritas` |
| IKU Rupiah/absolut tanpa pembilang/penyebut | kolom nullable; capaian = realisasi/target |
| Satuan dokumen 17 varian | dinormalisasi ke 15 di `satuan.json` |
| PIC tanpa level; jabatan 88 varian | `level_pic`; 73 jabatan hasil normalisasi di `jabatan.json` |
| Klik ganda / dua admin menyimpan bersamaan | unique constraint + `updateOrCreate`, tombol disable, cek `updated_at` |
| Orphan saat hapus master | FK restrict + soft delete; pesan "masih dipakai oleh N data" |
| Nilai turunan (capaian, skor) | dihitung di satu Service, tidak disimpan ganda |
| Excel `COUNTIF/SUM` | agregat SQL (`withCount`, `GROUP BY`) |
| N+1 di daftar IKU (relasi banyak) | eager load `with([...])`, select kolom terbatas |
| Jumlah katalog beda antar dokumen (448/661/104) | tidak di-seed dari docs; diinput admin |

## 6. Pertanyaan Terbuka (jangan ditebak; tanyakan ke user)

1. **Rumus Rupiah/tunjangan remunerasi**: dokumen belum diberikan. Non-goal sampai ada.
2. **Daftar final ±7 role** (saat ini `super_admin`, `pegawai`).
3. **Nama aplikasi final** (pakai `config('app.name')`).
4. IKI-1 berlabel "Wajib Dasar (50%)" tetapi bobot 0,8: seeder memakai 80; konfirmasi manajer.
5. Realisasi per triwulan: saat ini satu nilai per tahun (keputusan user), ditimpa saat diperbarui; riwayat ada di `audit_log`. Tabel per periode bila nanti dibutuhkan.
6. Target unit (`iku_unit_kerja`): turunan dari target universitas atau diinput bebas per unit? Saat ini bebas, tanpa pemeriksaan jumlah.
7. **Batas atas capaian**: apakah capaian IKU dibatasi 100%? Saat ini ditampilkan apa adanya (bisa >100%); dokumen tidak menyebut batas atau predikat.
8. **IKU.UINSU.04** memiliki "penyesuaian insentif/disinsentif SOP & SI Aset" yang aturannya tidak ada di dokumen; capaian dihitung tanpa penyesuaian + peringatan.
9. **Kalkulator komponen terstruktur**: bagian "Realisasi:" tiap IKU di SK berupa resep komposit (mis. IKU 25 = 40% + 40% + 20%). Belum dijadikan rumus mesin;
   tahap lanjut bila diminta (bukan `eval` string; komponen + bobot terstruktur).
10. Sifat komponen untuk Dosen IKI-3A/3B, IKI-4B dan Tendik IKI-2A/2B tidak disebut dokumen (dibiarkan kosong).
