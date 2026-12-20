@extends('layouts.template')

@section('content')
    <section class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto flex flex-col gap-6"
        data-pegawai-page
        data-url-data="{{ route('kepegawaian.pegawai.data') }}"
        data-url-store="{{ route('kepegawaian.pegawai.store') }}"
        data-url-item="{{ route('kepegawaian.pegawai.update', ['profilePegawai' => '__ID__']) }}"
        data-url-show="{{ route('kepegawaian.pegawai.show', ['profilePegawai' => '__ID__']) }}"
        data-url-profil="{{ route('kepegawaian.pegawai.profil', ['profilePegawai' => '__ID__']) }}"
        data-url-rj-store="{{ route('kepegawaian.pegawai.riwayat-jabatan.store', ['profilePegawai' => '__ID__']) }}"
        data-url-rj-delete="{{ route('kepegawaian.pegawai.riwayat-jabatan.destroy', ['profilePegawai' => '__PID__', 'riwayatJabatan' => '__RID__']) }}"
        data-url-rp-store="{{ route('kepegawaian.pegawai.riwayat-pangkat.store', ['profilePegawai' => '__ID__']) }}"
        data-url-rp-delete="{{ route('kepegawaian.pegawai.riwayat-pangkat.destroy', ['profilePegawai' => '__PID__', 'riwayatPangkat' => '__RID__']) }}">

        <x-page-header title="Data Pegawai"
            description="Kelola profil pegawai, penempatan UNOR, atasan langsung, riwayat jabatan, serta riwayat pangkat dan golongan."
            :breadcrumbs="[['label' => 'Data Master'], ['label' => 'Data Pegawai']]">
            <x-slot:actions>
                <x-button icon="plus" data-action="create">Tambah Pegawai</x-button>
            </x-slot:actions>
        </x-page-header>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:flex gap-3">
            <select data-filter-unor class="ds-input w-full lg:w-72" aria-label="Filter UNOR">
                <option value="">Semua UNOR</option>
                @foreach ($opsiUnor as $u)
                    <option value="{{ $u->id }}">{{ $u->kode }} — {{ $u->nama }}</option>
                @endforeach
            </select>
            <select data-filter-kategori class="ds-input w-full lg:w-56" aria-label="Filter Kategori">
                <option value="">Semua Kategori</option>
                @foreach ($opsiKategori as $k)
                    <option value="{{ $k->id }}">{{ $k->nama }}</option>
                @endforeach
            </select>
        </div>

        <x-table-shell id="tabel-pegawai" caption="Daftar profil pegawai">
            <thead>
                <tr>
                    <th>Pegawai &amp; NIP</th>
                    <th>Kategori / Jenis</th>
                    <th>Pangkat / Golru</th>
                    <th>Unit Organisasi (UNOR)</th>
                    <th>Aksi</th>
                </tr>
            </thead>
        </x-table-shell>
    </section>
@endsection

@push('modals')
    {{-- Modal Form Tambah/Ubah Profile Pegawai --}}
    <x-modal id="modal-pegawai" title="Tambah Pegawai" size="lg">
        <form novalidate data-form-pegawai>
            <div class="ds-modal__body flex flex-col gap-4">
                <p class="hidden px-4 py-3 rounded-md bg-error-container text-on-error-container text-body-md" role="alert" data-form-error></p>
                <input type="hidden" name="updated_at">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-form.field name="nip" label="NIP" required>
                        <input id="nip" name="nip" type="text" maxlength="30" required placeholder="Contoh: 198403122009121004" class="ds-input font-mono">
                    </x-form.field>
                    <x-form.field name="nama" label="Nama Lengkap (tanpa gelar)" required>
                        <input id="nama" name="nama" type="text" maxlength="150" required placeholder="Contoh: Ahmad Fauzi Nasution" class="ds-input">
                    </x-form.field>
                    <x-form.field name="gelar_depan" label="Gelar Depan">
                        <input id="gelar_depan" name="gelar_depan" type="text" maxlength="50" placeholder="Contoh: Dr. H." class="ds-input">
                    </x-form.field>
                    <x-form.field name="gelar_belakang" label="Gelar Belakang">
                        <input id="gelar_belakang" name="gelar_belakang" type="text" maxlength="100" placeholder="Contoh: S.E., M.Si." class="ds-input">
                    </x-form.field>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <x-form.field name="jenis_kepegawaian_id" label="Jenis Kepegawaian" required>
                        <select id="jenis_kepegawaian_id" name="jenis_kepegawaian_id" class="ds-input" required>
                            <option value="">Pilih jenis kepegawaian</option>
                            @foreach ($opsiJenis as $j)
                                <option value="{{ $j->id }}">{{ $j->nama }}</option>
                            @endforeach
                        </select>
                    </x-form.field>
                    <x-form.field name="kategori_pegawai_id" label="Kategori Pegawai" required>
                        <select id="kategori_pegawai_id" name="kategori_pegawai_id" class="ds-input" required>
                            <option value="">Pilih kategori pegawai</option>
                            @foreach ($opsiKategori as $k)
                                <option value="{{ $k->id }}">{{ $k->nama }}</option>
                            @endforeach
                        </select>
                    </x-form.field>
                    <x-form.field name="instansi" label="Instansi" required>
                        <input id="instansi" name="instansi" type="text" maxlength="150" required value="Kementerian Agama" placeholder="Contoh: Kementerian Agama" class="ds-input">
                    </x-form.field>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-form.field name="unor_id" label="UNOR" required>
                        <select id="unor_id" name="unor_id" class="ds-input" required>
                            <option value="">Pilih UNOR</option>
                            @foreach ($opsiUnor as $u)
                                <option value="{{ $u->id }}">{{ $u->kode }} — {{ $u->nama }}</option>
                            @endforeach
                        </select>
                    </x-form.field>
                    <x-form.field name="unit_kerja_id" label="Unit Kerja (IKU)">
                        <select id="unit_kerja_id" name="unit_kerja_id" class="ds-input">
                            <option value="">Pilih unit kerja (opsional)</option>
                            @foreach ($opsiUnitKerja as $uk)
                                <option value="{{ $uk->id }}">{{ $uk->kode_unit }} — {{ $uk->nama_unit }}</option>
                            @endforeach
                        </select>
                    </x-form.field>
                    <x-form.field name="jabatan_id" label="Jabatan Aktif">
                        <select id="jabatan_id" name="jabatan_id" class="ds-input">
                            <option value="">Pilih jabatan (opsional)</option>
                            @foreach ($opsiJabatan as $jb)
                                <option value="{{ $jb->id }}">{{ $jb->nama_jabatan }}</option>
                            @endforeach
                        </select>
                    </x-form.field>
                    <x-form.field name="pangkat_golongan_id" label="Pangkat / Golongan Aktif">
                        <select id="pangkat_golongan_id" name="pangkat_golongan_id" class="ds-input">
                            <option value="">Pilih pangkat / golongan (opsional)</option>
                            @foreach ($opsiPangkat as $pg)
                                <option value="{{ $pg->id }}">{{ $pg->kode }} — {{ $pg->nama_pangkat }}</option>
                            @endforeach
                        </select>
                    </x-form.field>
                    <x-form.field name="atasan_id" label="Atasan Langsung">
                        <select id="atasan_id" name="atasan_id" class="ds-input">
                            <option value="">Pilih atasan langsung (opsional)</option>
                            @foreach ($opsiAtasan as $at)
                                <option value="{{ $at->id }}">{{ $at->nip }} — {{ $at->namaBergelar() }}</option>
                            @endforeach
                        </select>
                    </x-form.field>
                    <x-form.field name="user_id" label="Akun Login (Opsional)">
                        <select id="user_id" name="user_id" class="ds-input">
                            <option value="">Pilih akun login (opsional)</option>
                            @foreach ($opsiUser as $us)
                                <option value="{{ $us->id }}">{{ $us->name }} ({{ $us->username ?? '-' }})</option>
                            @endforeach
                        </select>
                    </x-form.field>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <x-form.field name="jenis_kelamin" label="Jenis Kelamin">
                        <select id="jenis_kelamin" name="jenis_kelamin" class="ds-input">
                            <option value="">Pilih jenis kelamin</option>
                            <option value="L">Laki-laki</option>
                            <option value="P">Perempuan</option>
                        </select>
                    </x-form.field>
                    <x-form.field name="tempat_lahir" label="Tempat Lahir">
                        <input id="tempat_lahir" name="tempat_lahir" type="text" maxlength="100" placeholder="Contoh: Medan" class="ds-input">
                    </x-form.field>
                    <x-form.field name="tanggal_lahir" label="Tanggal Lahir">
                        <input id="tanggal_lahir" name="tanggal_lahir" type="date" placeholder="Contoh: 1984-03-12" class="ds-input">
                    </x-form.field>
                    <x-form.field name="tmt_cpns" label="TMT CPNS">
                        <input id="tmt_cpns" name="tmt_cpns" type="date" placeholder="Contoh: 2009-12-01" class="ds-input">
                    </x-form.field>
                    <x-form.field name="tmt_pns" label="TMT PNS">
                        <input id="tmt_pns" name="tmt_pns" type="date" placeholder="Contoh: 2011-02-01" class="ds-input">
                    </x-form.field>
                </div>
            </div>
            <div class="ds-modal__footer">
                <x-button variant="secondary" data-modal-close>Batal</x-button>
                <x-button type="submit" icon="check" data-loading-text="Menyimpan…">Simpan Pegawai</x-button>
            </div>
        </form>
    </x-modal>

    {{-- Modal Detail Pegawai + Riwayat Jabatan & Riwayat Pangkat Golongan --}}
    <x-modal id="modal-detail-pegawai" title="Detail & Riwayat Pegawai" size="xl">
        <div class="ds-modal__body flex flex-col gap-6">
            <div data-detail-biodata class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 p-4 rounded-xl bg-surface border border-outline-variant text-body-md"></div>

            {{-- Riwayat Jabatan --}}
            <div class="flex flex-col gap-3">
                <h3 class="font-headline text-title-lg text-on-surface">Riwayat Jabatan</h3>
                <div data-list-rj class="flex flex-col gap-2"></div>
                <form novalidate data-form-rj class="grid grid-cols-1 sm:grid-cols-5 gap-3 p-4 rounded-xl bg-surface border border-outline-variant items-end">
                    <div class="sm:col-span-2">
                        <label for="rj_jabatan_id" class="block text-body-sm font-medium mb-1">Jabatan</label>
                        <select id="rj_jabatan_id" name="jabatan_id" class="ds-input" required>
                            @foreach ($opsiJabatan as $jb)
                                <option value="{{ $jb->id }}">{{ $jb->nama_jabatan }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="rj_tmt_mulai" class="block text-body-sm font-medium mb-1">TMT Mulai</label>
                        <input id="rj_tmt_mulai" name="tmt_mulai" type="date" required class="ds-input">
                    </div>
                    <div>
                        <label for="rj_tmt_selesai" class="block text-body-sm font-medium mb-1">TMT Selesai</label>
                        <input id="rj_tmt_selesai" name="tmt_selesai" type="date" class="ds-input">
                    </div>
                    <div class="flex flex-col gap-2">
                        <label class="inline-flex items-center gap-2 text-body-sm">
                            <input type="checkbox" name="is_active" value="1" checked> Aktif
                        </label>
                        <x-button type="submit" icon="plus" data-loading-text="Menyimpan…">Tambah</x-button>
                    </div>
                </form>
            </div>

            {{-- Riwayat Pangkat Golongan --}}
            <div class="flex flex-col gap-3">
                <h3 class="font-headline text-title-lg text-on-surface">Riwayat Pangkat &amp; Golongan</h3>
                <div data-list-rp class="flex flex-col gap-2"></div>
                <form novalidate data-form-rp class="grid grid-cols-1 sm:grid-cols-5 gap-3 p-4 rounded-xl bg-surface border border-outline-variant items-end">
                    <div class="sm:col-span-2">
                        <label for="rp_pangkat_id" class="block text-body-sm font-medium mb-1">Pangkat / Golongan</label>
                        <select id="rp_pangkat_id" name="pangkat_golongan_id" class="ds-input" required>
                            @foreach ($opsiPangkat as $pg)
                                <option value="{{ $pg->id }}">{{ $pg->kode }} — {{ $pg->nama_pangkat }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="rp_tmt_mulai" class="block text-body-sm font-medium mb-1">TMT Mulai</label>
                        <input id="rp_tmt_mulai" name="tmt_mulai" type="date" required class="ds-input">
                    </div>
                    <div>
                        <label for="rp_tmt_selesai" class="block text-body-sm font-medium mb-1">TMT Selesai</label>
                        <input id="rp_tmt_selesai" name="tmt_selesai" type="date" class="ds-input">
                    </div>
                    <div class="flex flex-col gap-2">
                        <label class="inline-flex items-center gap-2 text-body-sm">
                            <input type="checkbox" name="is_active" value="1" checked> Aktif
                        </label>
                        <x-button type="submit" icon="plus" data-loading-text="Menyimpan…">Tambah</x-button>
                    </div>
                </form>
            </div>
        </div>
        <div class="ds-modal__footer">
            <x-button variant="secondary" data-modal-close>Tutup</x-button>
        </div>
    </x-modal>
@endpush

@section('script')
    <script src="{{ asset_v('js/kepegawaian/pegawai.js') }}"></script>
@endsection
