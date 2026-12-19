<?php

namespace Database\Seeders;

use App\Models\Jabatan;
use App\Models\JenisKepegawaian;
use App\Models\KategoriPegawai;
use App\Models\PangkatGolongan;
use App\Models\ProfilePegawai;
use App\Models\RiwayatJabatan;
use App\Models\RiwayatPangkatGolongan;
use App\Models\UnitKerja;
use App\Models\Unor;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Seeder simulasi modul Kepegawaian (lokal/testing saja).
 */
class KepegawaianSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('KepegawaianSeeder hanya boleh dijalankan di environment local atau testing.');
        }

        DB::transaction(function (): void {
            // 1. Pangkat & Golongan (PNS I/a - IV/e)
            $pangkatList = [
                ['I/a', 'Juru Muda'], ['I/b', 'Juru Muda Tk. I'], ['I/c', 'Juru'], ['I/d', 'Juru Tk. I'],
                ['II/a', 'Pengatur Muda'], ['II/b', 'Pengatur Muda Tk. I'], ['II/c', 'Pengatur'], ['II/d', 'Pengatur Tk. I'],
                ['III/a', 'Penata Muda'], ['III/b', 'Penata Muda Tk. I'], ['III/c', 'Penata'], ['III/d', 'Penata Tk. I'],
                ['IV/a', 'Pembina'], ['IV/b', 'Pembina Tk. I'], ['IV/c', 'Pembina Utama Muda'], ['IV/d', 'Pembina Utama Madya'], ['IV/e', 'Pembina Utama'],
            ];
            $pangkatMap = [];
            foreach ($pangkatList as [$kode, $nama]) {
                $pangkatMap[$kode] = PangkatGolongan::query()->updateOrCreate(['kode' => $kode], ['nama_pangkat' => $nama]);
            }

            // 2. Jenis Kepegawaian
            $pns = JenisKepegawaian::query()->updateOrCreate(['nama' => 'PNS']);
            JenisKepegawaian::query()->updateOrCreate(['nama' => 'P3K']);
            JenisKepegawaian::query()->updateOrCreate(['nama' => 'Non-PNS']);

            // 3. Kategori Pegawai
            KategoriPegawai::query()->updateOrCreate(['nama' => 'Dosen']);
            $tendik = KategoriPegawai::query()->updateOrCreate(['nama' => 'Tendik']);

            // 4. UNOR (pohon 4 level bercabang via parent_id)
            $kemenag = Unor::query()->updateOrCreate(
                ['kode' => '0250000000'],
                ['nama' => 'Kementerian Agama Republik Indonesia', 'jenis_unor' => 'Instansi Induk', 'level' => 1, 'parent_id' => null],
            );
            $uinsu = Unor::query()->updateOrCreate(
                ['kode' => '0250400000'],
                ['nama' => 'Universitas Islam Negeri Sumatera Utara Medan', 'jenis_unor' => 'Satuan Kerja Induk', 'level' => 2, 'parent_id' => $kemenag->id],
            );
            $biroAupk = Unor::query()->updateOrCreate(
                ['kode' => '0250401000'],
                ['nama' => 'Biro Administrasi Umum, Perencanaan, dan Keuangan (AUPK)', 'jenis_unor' => 'Eselon II', 'level' => 3, 'parent_id' => $uinsu->id],
            );
            $subbagKeu = Unor::query()->updateOrCreate(
                ['kode' => '0250401001'],
                ['nama' => 'Subbagian Perencanaan dan Keuangan', 'jenis_unor' => 'Unit Kerja', 'level' => 4, 'parent_id' => $biroAupk->id],
            );
            Unor::query()->updateOrCreate(
                ['kode' => '0250401002'],
                ['nama' => 'Subbagian Organisasi, Kepegawaian, dan Hukum (OKH)', 'jenis_unor' => 'Unit Kerja', 'level' => 4, 'parent_id' => $biroAupk->id],
            );
            Unor::query()->updateOrCreate(
                ['kode' => '0250401003'],
                ['nama' => 'Subbagian Umum dan BMN', 'jenis_unor' => 'Unit Kerja', 'level' => 4, 'parent_id' => $biroAupk->id],
            );
            Unor::query()->updateOrCreate(
                ['kode' => '0250402000'],
                ['nama' => 'Biro Administrasi Akademik, Kemahasiswaan, dan Kerja Sama (AAKK)', 'jenis_unor' => 'Eselon II', 'level' => 3, 'parent_id' => $uinsu->id],
            );
            Unor::query()->updateOrCreate(
                ['kode' => '0250403000'],
                ['nama' => 'Lembaga Penelitian dan Pengabdian kepada Masyarakat (LP2M)', 'jenis_unor' => 'Eselon II', 'level' => 3, 'parent_id' => $uinsu->id],
            );
            Unor::query()->updateOrCreate(
                ['kode' => '0250404000'],
                ['nama' => 'Fakultas Sains dan Teknologi (FST)', 'jenis_unor' => 'Eselon II', 'level' => 3, 'parent_id' => $uinsu->id],
            );

            $unitAupk = UnitKerja::query()->where('kode_unit', 'BIRO-AUPK')->first();
            $jabatanKabiro = Jabatan::query()->where('nama_jabatan', 'like', '%Kepala Biro%')->first() ?? Jabatan::query()->first();
            $jabatanPelaksana = Jabatan::query()->where('id', '!=', $jabatanKabiro?->id)->first() ?? $jabatanKabiro;

            // 5. Profile Pegawai
            $khairuddin = ProfilePegawai::query()->updateOrCreate(
                ['nip' => '197208151999031002'],
                [
                    'unor_id' => $biroAupk->id,
                    'jabatan_id' => $jabatanKabiro?->id,
                    'pangkat_golongan_id' => $pangkatMap['IV/c']->id,
                    'jenis_kepegawaian_id' => $pns->id,
                    'kategori_pegawai_id' => $tendik->id,
                    'unit_kerja_id' => $unitAupk?->id,
                    'atasan_id' => null,
                    'nama' => 'Khairuddin Lubis',
                    'instansi' => 'Kementerian Agama',
                    'gelar_depan' => 'Dr. H.',
                    'gelar_belakang' => 'M.A.',
                    'jenis_kelamin' => 'L',
                ],
            );

            $ahmad = ProfilePegawai::query()->updateOrCreate(
                ['nip' => '198403122009121004'],
                [
                    'unor_id' => $subbagKeu->id,
                    'jabatan_id' => $jabatanPelaksana?->id,
                    'pangkat_golongan_id' => $pangkatMap['III/d']->id,
                    'jenis_kepegawaian_id' => $pns->id,
                    'kategori_pegawai_id' => $tendik->id,
                    'unit_kerja_id' => $unitAupk?->id,
                    'atasan_id' => $khairuddin->id,
                    'nama' => 'Ahmad Fauzi Nasution',
                    'instansi' => 'Kementerian Agama',
                    'gelar_belakang' => 'S.E., M.Si.',
                    'tempat_lahir' => 'Medan',
                    'tanggal_lahir' => '1984-03-12',
                    'jenis_kelamin' => 'L',
                    'tmt_cpns' => '2009-12-01',
                    'tmt_pns' => '2011-02-01',
                ],
            );

            foreach ([
                ['198907212015032003', 'Siti Rahmawati Harahap', 'S.Ak.', 'P', 'III/b'],
                ['199104102019031008', 'Muhammad Iqbal Siregar', 'S.Kom.', 'L', 'III/b'],
                ['199311052020122011', 'Nurul Hidayah Pane', 'S.E.', 'P', 'III/a'],
                ['198702182014031001', 'Rizky Pratama Tanjung', 'S.H.', 'L', 'III/c'],
            ] as [$nip, $nama, $gelar, $jk, $gol]) {
                ProfilePegawai::query()->updateOrCreate(
                    ['nip' => $nip],
                    [
                        'unor_id' => $subbagKeu->id,
                        'jabatan_id' => $jabatanPelaksana?->id,
                        'pangkat_golongan_id' => $pangkatMap[$gol]->id,
                        'jenis_kepegawaian_id' => $pns->id,
                        'kategori_pegawai_id' => $tendik->id,
                        'unit_kerja_id' => $unitAupk?->id,
                        'atasan_id' => $ahmad->id,
                        'nama' => $nama,
                        'instansi' => 'Kementerian Agama',
                        'gelar_belakang' => $gelar,
                        'jenis_kelamin' => $jk,
                    ],
                );
            }

            // 6. Contoh Riwayat Jabatan & Riwayat Pangkat Golongan untuk Ahmad Fauzi
            if ($jabatanPelaksana) {
                RiwayatJabatan::query()->updateOrCreate(
                    ['profile_pegawai_id' => $ahmad->id, 'tmt_mulai' => '2022-06-15'],
                    ['jabatan_id' => $jabatanPelaksana->id, 'tmt_selesai' => null, 'is_active' => true],
                );
            }

            RiwayatPangkatGolongan::query()->updateOrCreate(
                ['profile_pegawai_id' => $ahmad->id, 'tmt_mulai' => '2019-10-01'],
                ['pangkat_golongan_id' => $pangkatMap['III/c']->id, 'tmt_selesai' => '2023-09-30', 'is_active' => false],
            );
            RiwayatPangkatGolongan::query()->updateOrCreate(
                ['profile_pegawai_id' => $ahmad->id, 'tmt_mulai' => '2023-10-01'],
                ['pangkat_golongan_id' => $pangkatMap['III/d']->id, 'tmt_selesai' => null, 'is_active' => true],
            );
        });
    }
}
