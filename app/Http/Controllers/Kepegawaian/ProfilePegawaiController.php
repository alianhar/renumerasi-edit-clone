<?php

namespace App\Http\Controllers\Kepegawaian;

use App\Http\Controllers\Controller;
use App\Http\Requests\Kepegawaian\SimpanProfilePegawaiRequest;
use App\Http\Requests\Kepegawaian\SimpanRiwayatJabatanRequest;
use App\Http\Requests\Kepegawaian\SimpanRiwayatPangkatRequest;
use App\Models\Jabatan;
use App\Models\JenisKepegawaian;
use App\Models\KategoriPegawai;
use App\Models\PangkatGolongan;
use App\Models\ProfilePegawai;
use App\Models\RiwayatJabatan;
use App\Models\RiwayatPangkatGolongan;
use App\Models\UnitKerja;
use App\Models\Unor;
use App\Models\User;
use App\Services\Kepegawaian\ProfilePegawaiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ProfilePegawaiController extends Controller
{
    public function __construct(private readonly ProfilePegawaiService $service) {}

    public function index(): View
    {
        Gate::authorize('admin');

        return view('kepegawaian.pegawai.index', [
            'pageTitle' => 'Data Pegawai',
            'opsiUnor' => Unor::query()->orderBy('level')->orderBy('kode')->get(['id', 'kode', 'nama']),
            'opsiJabatan' => Jabatan::query()->orderBy('nama_jabatan')->get(['id', 'nama_jabatan']),
            'opsiPangkat' => PangkatGolongan::query()->orderBy('kode')->get(['id', 'kode', 'nama_pangkat']),
            'opsiJenis' => JenisKepegawaian::query()->orderBy('nama')->get(['id', 'nama']),
            'opsiKategori' => KategoriPegawai::query()->orderBy('nama')->get(['id', 'nama']),
            'opsiUnitKerja' => UnitKerja::query()->orderBy('nama_unit')->get(['id', 'sub_komponen', 'nama_unit']),
            'opsiAtasan' => ProfilePegawai::query()->orderBy('nama')->get(['id', 'nip', 'nama', 'gelar_depan', 'gelar_belakang']),
            'opsiUser' => User::query()->orderBy('name')->get(['id', 'name', 'username']),
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        Gate::authorize('admin');

        $rows = $this->service->daftar($request->query('unor_id') ?: null, $request->query('kategori_id') ?: null)
            ->map(fn (ProfilePegawai $p) => [
                'id' => $p->id,
                'nip' => $p->nip,
                'nama' => $p->nama,
                'nama_bergelar' => $p->namaBergelar(),
                'instansi' => $p->instansi,
                'gelar_depan' => $p->gelar_depan ?? '',
                'gelar_belakang' => $p->gelar_belakang ?? '',
                'tempat_lahir' => $p->tempat_lahir ?? '',
                'tanggal_lahir' => $p->tanggal_lahir?->format('Y-m-d') ?? '',
                'jenis_kelamin' => $p->jenis_kelamin ?? '',
                'tmt_cpns' => $p->tmt_cpns?->format('Y-m-d') ?? '',
                'tmt_pns' => $p->tmt_pns?->format('Y-m-d') ?? '',
                'user_id' => $p->user_id ?? '',
                'unor_id' => $p->unor_id,
                'unor_nama' => $p->unor?->nama ?? '-',
                'jabatan_id' => $p->jabatan_id ?? '',
                'jabatan_nama' => $p->jabatan?->nama_jabatan ?? '-',
                'pangkat_golongan_id' => $p->pangkat_golongan_id ?? '',
                'pangkat_label' => $p->pangkatGolongan?->label() ?? '-',
                'jenis_kepegawaian_id' => $p->jenis_kepegawaian_id,
                'jenis_nama' => $p->jenisKepegawaian?->nama ?? '-',
                'kategori_pegawai_id' => $p->kategori_pegawai_id,
                'kategori_nama' => $p->kategoriPegawai?->nama ?? '-',
                'unit_kerja_id' => $p->unit_kerja_id ?? '',
                'unit_kerja_nama' => $p->unitKerja?->nama_unit ?? '-',
                'atasan_id' => $p->atasan_id ?? '',
                'atasan_nama' => $p->atasan?->namaBergelar() ?? '-',
                'updated_at' => $p->updated_at?->toJSON(),
            ]);

        return $this->success('Data pegawai dimuat.', $rows, meta: [
            'terpotong' => $rows->count() >= ProfilePegawaiService::BATAS_BARIS,
        ]);
    }

    public function profil(ProfilePegawai $profilePegawai): View
    {
        Gate::authorize('admin');

        $profilePegawai->load([
            'user:id,name,username,email',
            'unor:id,kode,nama,jenis_unor,level,parent_id',
            'unor.parent:id,kode,nama,jenis_unor,level,parent_id',
            'jabatan:id,nama_jabatan',
            'pangkatGolongan:id,kode,nama_pangkat',
            'jenisKepegawaian:id,nama',
            'kategoriPegawai:id,nama',
            'unitKerja:id,sub_komponen,nama_unit',
            'atasan.jabatan:id,nama_jabatan',
            'atasan.pangkatGolongan:id,kode,nama_pangkat',
            'atasan.unor:id,kode,nama',
            'atasan.unitKerja:id,sub_komponen,nama_unit',
            'bawahan.jabatan:id,nama_jabatan',
            'bawahan.pangkatGolongan:id,kode,nama_pangkat',
            'bawahan.unor:id,kode,nama',
            'riwayatJabatan.jabatan:id,nama_jabatan',
            'riwayatPangkatGolongan.pangkatGolongan:id,kode,nama_pangkat',
        ]);

        // Rantai pohon UNOR dinamis N-level dari parent_id (1 query, anti-siklus, tanpa batas kedalaman)
        $semuaUnor = Unor::query()->get(['id', 'kode', 'nama', 'jenis_unor', 'level', 'parent_id'])->keyBy('id');
        $rantaiUnor = [];
        $visited = [];
        $currId = $profilePegawai->unor_id;
        while ($currId && ! isset($visited[$currId]) && $semuaUnor->has($currId)) {
            $visited[$currId] = true;
            $node = $semuaUnor->get($currId);
            $rantaiUnor[] = $node;
            $currId = $node->parent_id;
        }
        $rantaiUnor = array_reverse($rantaiUnor);

        $rekanUnit = ProfilePegawai::query()
            ->with(['jabatan:id,nama_jabatan', 'pangkatGolongan:id,kode,nama_pangkat', 'kategoriPegawai:id,nama', 'unor:id,kode,nama'])
            ->where('unor_id', $profilePegawai->unor_id)
            ->orderBy('nama')
            ->limit(200)
            ->get();

        return view('kepegawaian.pegawai.profil', [
            'pageTitle' => 'Data Profil Pegawai',
            'pegawai' => $profilePegawai,
            'rantaiUnor' => $rantaiUnor,
            'rekanUnit' => $rekanUnit,
            'riwayatJabatanAktif' => $profilePegawai->riwayatJabatan->firstWhere('is_active', true),
            'riwayatPangkatAktif' => $profilePegawai->riwayatPangkatGolongan->firstWhere('is_active', true),
            'opsiJabatan' => Jabatan::query()->orderBy('nama_jabatan')->get(['id', 'nama_jabatan']),
            'opsiPangkat' => PangkatGolongan::query()->orderBy('kode')->get(['id', 'kode', 'nama_pangkat']),
        ]);
    }

    public function show(ProfilePegawai $profilePegawai): JsonResponse
    {
        Gate::authorize('admin');

        $profilePegawai->load([
            'unor:id,kode,nama,jenis_unor',
            'jabatan:id,nama_jabatan',
            'pangkatGolongan:id,kode,nama_pangkat',
            'jenisKepegawaian:id,nama',
            'kategoriPegawai:id,nama',
            'unitKerja:id,sub_komponen,nama_unit',
            'atasan:id,nip,nama,gelar_depan,gelar_belakang',
            'riwayatJabatan.jabatan:id,nama_jabatan',
            'riwayatPangkatGolongan.pangkatGolongan:id,kode,nama_pangkat',
        ]);

        return $this->success('Detail pegawai dimuat.', [
            'id' => $profilePegawai->id,
            'nip' => $profilePegawai->nip,
            'nama_bergelar' => $profilePegawai->namaBergelar(),
            'instansi' => $profilePegawai->instansi,
            'ttl' => trim(($profilePegawai->tempat_lahir ?: '-').', '.($profilePegawai->tanggal_lahir?->translatedFormat('d F Y') ?? '-')),
            'jenis_kelamin' => $profilePegawai->jenis_kelamin === 'L' ? 'Laki-laki' : ($profilePegawai->jenis_kelamin === 'P' ? 'Perempuan' : '-'),
            'tmt_cpns' => $profilePegawai->tmt_cpns?->format('d-m-Y') ?? '-',
            'tmt_pns' => $profilePegawai->tmt_pns?->format('d-m-Y') ?? '-',
            'unor' => $profilePegawai->unor ? $profilePegawai->unor->kode.' — '.$profilePegawai->unor->nama : '-',
            'jabatan' => $profilePegawai->jabatan?->nama_jabatan ?? '-',
            'pangkat' => $profilePegawai->pangkatGolongan?->label() ?? '-',
            'jenis' => $profilePegawai->jenisKepegawaian?->nama ?? '-',
            'kategori' => $profilePegawai->kategoriPegawai?->nama ?? '-',
            'unit_kerja' => $profilePegawai->unitKerja?->nama_unit ?? '-',
            'atasan' => $profilePegawai->atasan?->namaBergelar() ?? '-',
            'riwayat_jabatan' => $profilePegawai->riwayatJabatan->map(fn (RiwayatJabatan $r) => [
                'id' => $r->id,
                'jabatan' => $r->jabatan?->nama_jabatan ?? '-',
                'tmt_mulai' => $r->tmt_mulai?->format('d-m-Y') ?? '-',
                'tmt_selesai' => $r->tmt_selesai?->format('d-m-Y') ?? 'Sekarang',
                'is_active' => $r->is_active,
            ]),
            'riwayat_pangkat' => $profilePegawai->riwayatPangkatGolongan->map(fn (RiwayatPangkatGolongan $r) => [
                'id' => $r->id,
                'pangkat' => $r->pangkatGolongan?->label() ?? '-',
                'tmt_mulai' => $r->tmt_mulai?->format('d-m-Y') ?? '-',
                'tmt_selesai' => $r->tmt_selesai?->format('d-m-Y') ?? 'Sekarang',
                'is_active' => $r->is_active,
            ]),
        ]);
    }

    public function store(SimpanProfilePegawaiRequest $request): JsonResponse
    {
        $item = $this->service->simpan($request->validated());

        return $this->success("Pegawai \"{$item->namaBergelar()}\" berhasil ditambahkan.", ['id' => $item->id], 201);
    }

    public function update(SimpanProfilePegawaiRequest $request, ProfilePegawai $profilePegawai): JsonResponse
    {
        $item = $this->service->ubah($profilePegawai, $request->validated());

        return $this->success("Perubahan data \"{$item->namaBergelar()}\" berhasil disimpan.", ['id' => $item->id]);
    }

    public function destroy(ProfilePegawai $profilePegawai): JsonResponse
    {
        Gate::authorize('admin');

        $this->service->hapus($profilePegawai);

        return $this->success("Pegawai \"{$profilePegawai->namaBergelar()}\" berhasil dihapus.");
    }

    public function storeRiwayatJabatan(SimpanRiwayatJabatanRequest $request, ProfilePegawai $profilePegawai): JsonResponse
    {
        $riwayat = $this->service->tambahRiwayatJabatan($profilePegawai, $request->validated());

        return $this->success('Riwayat jabatan berhasil ditambahkan.', ['id' => $riwayat->id], 201);
    }

    public function destroyRiwayatJabatan(ProfilePegawai $profilePegawai, RiwayatJabatan $riwayatJabatan): JsonResponse
    {
        Gate::authorize('admin');
        abort_unless($riwayatJabatan->profile_pegawai_id === $profilePegawai->id, 404);

        $this->service->hapusRiwayatJabatan($riwayatJabatan);

        return $this->success('Riwayat jabatan berhasil dihapus.');
    }

    public function storeRiwayatPangkat(SimpanRiwayatPangkatRequest $request, ProfilePegawai $profilePegawai): JsonResponse
    {
        $riwayat = $this->service->tambahRiwayatPangkat($profilePegawai, $request->validated());

        return $this->success('Riwayat pangkat/golongan berhasil ditambahkan.', ['id' => $riwayat->id], 201);
    }

    public function destroyRiwayatPangkat(ProfilePegawai $profilePegawai, RiwayatPangkatGolongan $riwayatPangkat): JsonResponse
    {
        Gate::authorize('admin');
        abort_unless($riwayatPangkat->profile_pegawai_id === $profilePegawai->id, 404);

        $this->service->hapusRiwayatPangkat($riwayatPangkat);

        return $this->success('Riwayat pangkat/golongan berhasil dihapus.');
    }
}
