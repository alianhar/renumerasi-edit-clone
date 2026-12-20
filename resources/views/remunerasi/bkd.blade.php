@php
    // Ikon Lucide (inline SVG) agar tidak bergantung pada komponen ikon tertentu.
    $ikon = [
        'pendidikan' => '<path d="M21.42 10.922a1 1 0 0 0-.019-1.838L12.83 5.18a2 2 0 0 0-1.66 0L2.6 9.08a1 1 0 0 0 0 1.832l8.57 3.908a2 2 0 0 0 1.66 0z"/><path d="M22 10v6"/><path d="M6 12.5V16a6 3 0 0 0 12 0v-3.5"/>',
        'penelitian' => '<path d="M14 2v6a2 2 0 0 0 .245.96l5.51 10.08A2 2 0 0 1 18 22H6a2 2 0 0 1-1.755-2.96l5.51-10.08A2 2 0 0 0 10 8V2"/><path d="M6.453 15h11.094"/><path d="M8.5 2h7"/>',
        'pkm' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'penunjang' => '<path d="M16 20V4a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/><rect width="20" height="14" x="2" y="6" rx="2"/>',
        'total' => '<rect width="16" height="20" x="4" y="2" rx="2"/><line x1="8" x2="16" y1="6" y2="6"/><line x1="16" x2="16" y1="14" y2="18"/><path d="M16 10h.01"/><path d="M12 10h.01"/><path d="M8 10h.01"/><path d="M12 14h.01"/><path d="M8 14h.01"/><path d="M12 18h.01"/><path d="M8 18h.01"/>',
        'dosen' => '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'tugas' => '<path d="m15.477 12.89 1.515 8.526a.5.5 0 0 1-.81.47l-3.58-2.687a1 1 0 0 0-1.197 0l-3.586 2.686a.5.5 0 0 1-.81-.469l1.514-8.526"/><circle cx="12" cy="8" r="6"/>',
        'peringatan' => '<path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4"/><path d="M12 17h.01"/>',
        'info' => '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/>',
        'kalender' => '<path d="M8 2v4"/><path d="M16 2v4"/><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M3 10h18"/>',
        'pengaturan' => '<line x1="21" x2="14" y1="4" y2="4"/><line x1="10" x2="3" y1="4" y2="4"/><line x1="21" x2="12" y1="12" y2="12"/><line x1="8" x2="3" y1="12" y2="12"/><line x1="21" x2="16" y1="20" y2="20"/><line x1="12" x2="3" y1="20" y2="20"/><line x1="14" x2="14" y1="2" y2="6"/><line x1="8" x2="8" y1="10" y2="14"/><line x1="16" x2="16" y1="18" y2="22"/>',
        'larangan' => '<circle cx="12" cy="12" r="10"/><path d="m4.9 4.9 14.2 14.2"/>',
        'memenuhi' => '<path d="M21.801 10A10 10 0 1 1 17 3.335"/><path d="m9 11 3 3L22 4"/>',
        'tidak' => '<circle cx="12" cy="12" r="10"/><path d="m15 9-6 6"/><path d="m9 9 6 6"/>',
        'panah' => '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>',
    ];
    $svg = fn (string $nama, string $kelas = 'w-5 h-5') => '<svg class="' . $kelas . ' shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $ikon[$nama] . '</svg>';

    // 12.00 -> "12", 2.50 -> "2,5"
    $sks = fn ($nilai) => rtrim(rtrim(number_format((float) $nilai, 2, ',', '.'), '0'), ',');

    $bidang = [
        ['kunci' => 'bkd_min_pendidikan_sks', 'label' => 'Pendidikan', 'ikon' => 'pendidikan', 'contoh' => 'Mengajar, membimbing, menguji'],
        ['kunci' => 'bkd_min_penelitian_sks', 'label' => 'Penelitian', 'ikon' => 'penelitian', 'contoh' => 'Riset, publikasi, karya ilmiah'],
        ['kunci' => 'bkd_min_pkm_sks', 'label' => 'Pengabdian kepada Masyarakat', 'ikon' => 'pkm', 'contoh' => 'Penyuluhan, pendampingan, layanan'],
        ['kunci' => 'bkd_min_penunjang_sks', 'label' => 'Penunjang', 'ikon' => 'penunjang', 'contoh' => 'Kepanitiaan, organisasi, tugas tambahan'],
    ];
@endphp

@extends('layouts.template')

@section('content')
    <section class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto flex flex-col gap-6"
        data-bkd-page
        data-url-data="{{ route('remunerasi.bkd.data') }}"
        data-url-pegawai="{{ route('remunerasi.bkd.pegawai') }}"
        data-url-store="{{ route('remunerasi.bkd.store') }}"
        data-url-item="{{ route('remunerasi.bkd.update', ['bkdSemester' => '__ID__']) }}"
        data-tahun="{{ $tahun ?? '' }}"
        data-ambang="{{ json_encode($konfigurasi) }}">

        <x-page-header title="Ketentuan Beban Kerja Dosen (BKD)"
            description="Catat SKS dosen per semester. Status Memenuhi (M) atau Tidak Memenuhi (TM) dihitung otomatis dan dipakai simulator untuk menentukan pencairan P2."
            :breadcrumbs="[['label' => 'Remunerasi'], ['label' => 'Ketentuan BKD']]">
            <x-slot:actions>
                <x-button icon="plus" data-action="create-bkd" :disabled="! $tahun || ! $konfigurasi">
                    Tambah Catatan BKD
                </x-button>
            </x-slot:actions>
        </x-page-header>

        {{-- Peringatan prasyarat --}}
        @unless ($tahun)
            <div class="flex items-start gap-3 p-4 rounded-lg bg-warning-container text-on-warning-container" role="status">
                {!! $svg('kalender') !!}
                <p class="font-body text-body-md">Pilih tahun anggaran terlebih dahulu sebelum mencatat BKD.</p>
            </div>
        @endunless
        @unless ($konfigurasi)
            <div class="flex flex-wrap items-start justify-between gap-3 p-4 rounded-lg bg-warning-container text-on-warning-container" role="status">
                <div class="flex items-start gap-3">
                    {!! $svg('pengaturan') !!}
                    <p class="font-body text-body-md">Ambang BKD belum diatur. Status M/TM tidak bisa dihitung sebelum ambang diisi.</p>
                </div>
                <x-button href="{{ route('remunerasi.pengaturan.index') }}" variant="secondary">Buka Pengaturan Remunerasi</x-button>
            </div>
        @endunless

        {{-- Ringkasan konteks --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <article class="ds-card p-5 flex items-start gap-4">
                <span class="p-2.5 rounded-lg bg-primary-container text-on-primary-container">{!! $svg('kalender', 'w-6 h-6') !!}</span>
                <div class="flex flex-col gap-1">
                    <p class="font-label text-label-md text-on-surface-variant">Tahun anggaran</p>
                    <p class="font-headline text-headline-sm text-on-surface">{{ $tahun ?? 'Belum dipilih' }}</p>
                    <p class="font-body text-body-sm text-on-surface-variant">Catatan BKD dibagi Semester 1 dan Semester 2.</p>
                </div>
            </article>
            <article class="ds-card p-5 flex items-start gap-4">
                <span class="p-2.5 rounded-lg bg-primary-container text-on-primary-container">{!! $svg('total', 'w-6 h-6') !!}</span>
                <div class="flex flex-col gap-1">
                    <p class="font-label text-label-md text-on-surface-variant">Rentang SKS wajib per semester</p>
                    <p class="font-headline text-headline-sm text-on-surface tabular-nums">
                        @if ($konfigurasi)
                            {{ $sks($konfigurasi['bkd_min_total_sks']) }}–{{ $sks($konfigurasi['bkd_max_total_sks']) }} SKS
                        @else
                            –
                        @endif
                    </p>
                    <p class="font-body text-body-sm text-on-surface-variant">Total di bawah atau di atas rentang membuat status TM.</p>
                </div>
            </article>
            <article class="ds-card p-5 flex items-start gap-4">
                <span class="p-2.5 rounded-lg bg-primary-container text-on-primary-container">{!! $svg('info', 'w-6 h-6') !!}</span>
                <div class="flex flex-col gap-1">
                    <p class="font-label text-label-md text-on-surface-variant">Dampak ke remunerasi</p>
                    <p class="font-title text-title-md text-on-surface">BKD TM menahan P2</p>
                    <p class="font-body text-body-sm text-on-surface-variant">P1 tetap dibayar. P2 hanya cair jika status BKD Memenuhi.</p>
                </div>
            </article>
        </div>

        {{-- Alur status --}}
        <article class="ds-card p-5 flex flex-col gap-4">
            <h2 class="font-title text-title-md text-on-surface">Cara status BKD terbentuk</h2>
            <ol class="grid grid-cols-1 md:grid-cols-4 gap-3">
                @foreach ([
                    ['pengaturan', 'Ambang diatur', 'Admin menetapkan batas SKS di Pengaturan Remunerasi.'],
                    ['dosen', 'SKS dicatat', 'Operator mengisi klasifikasi dan SKS empat bidang per dosen per semester.'],
                    ['memenuhi', 'Status dihitung', 'Sistem menjumlahkan SKS lalu memeriksa setiap ambang. Ambang saat itu ikut disimpan.'],
                    ['panah', 'Dipakai simulator', 'Simulator membaca status otomatis; TM membuat P2 = Rp0.'],
                ] as $i => [$namaIkon, $judul, $teks])
                    <li class="flex flex-col gap-2 p-4 rounded-lg border border-outline-variant bg-surface-container-lowest">
                        <div class="flex items-center gap-2 text-primary">
                            <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-primary text-on-primary font-label text-label-md">{{ $i + 1 }}</span>
                            {!! $svg($namaIkon) !!}
                        </div>
                        <p class="font-label text-label-lg text-on-surface">{{ $judul }}</p>
                        <p class="font-body text-body-sm text-on-surface-variant">{{ $teks }}</p>
                    </li>
                @endforeach
            </ol>
        </article>

        {{-- Ambang per bidang --}}
        <article class="ds-card p-5 flex flex-col gap-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="font-title text-title-md text-on-surface">Ambang minimum per bidang</h2>
                <a class="inline-flex items-center gap-1.5 font-label text-label-md text-primary underline"
                    href="{{ route('remunerasi.pengaturan.index') }}">
                    {!! $svg('pengaturan', 'w-4 h-4') !!} Ubah ambang
                </a>
            </div>

            @if ($konfigurasi)
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    @foreach ($bidang as $b)
                        <div class="flex flex-col gap-2 p-4 rounded-lg border border-outline-variant bg-surface-container-lowest">
                            <div class="flex items-center gap-2 text-primary">
                                {!! $svg($b['ikon']) !!}
                                <span class="font-label text-label-lg text-on-surface">{{ $b['label'] }}</span>
                            </div>
                            <p class="font-mono text-title-lg text-on-surface tabular-nums">Min. {{ $sks($konfigurasi[$b['kunci']]) }} SKS</p>
                            <p class="font-body text-body-sm text-on-surface-variant">{{ $b['contoh'] }}</p>
                        </div>
                    @endforeach
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                    <div class="flex items-start gap-3 p-4 rounded-lg bg-primary-container text-on-primary-container">
                        {!! $svg('dosen', 'w-6 h-6') !!}
                        <div class="flex flex-col gap-1">
                            <p class="font-label text-label-lg">Dosen Murni (DM)</p>
                            <p class="font-body text-body-md">
                                Semua ambang di atas, ditambah <strong>Pendidikan + Penelitian minimal {{ $sks($konfigurasi['bkd_dm_min_dik_lit_sks']) }} SKS</strong>.
                            </p>
                        </div>
                    </div>
                    <div class="flex items-start gap-3 p-4 rounded-lg bg-secondary-container text-on-secondary-container">
                        {!! $svg('tugas', 'w-6 h-6') !!}
                        <div class="flex flex-col gap-1">
                            <p class="font-label text-label-lg">Dosen Tugas Tambahan (DTT)</p>
                            <p class="font-body text-body-md">
                                Semua ambang di atas, termasuk <strong>Pendidikan minimal {{ $sks($konfigurasi['bkd_min_pendidikan_sks']) }} SKS</strong>.
                                Syarat gabungan Pendidikan + Penelitian tidak berlaku.
                            </p>
                        </div>
                    </div>
                </div>
            @else
                <p class="font-body text-body-md text-on-surface-variant">Ambang belum diatur.</p>
            @endif

            <p class="flex items-start gap-2 font-body text-body-sm text-on-surface-variant">
                {!! $svg('info', 'w-4 h-4 mt-0.5') !!}
                <span>Hasil BKD di sini adalah pencatatan administratif untuk remunerasi, bukan sinkronisasi langsung dengan SISTER.
                Jika ambang diubah, catatan yang sudah tersimpan tetap memakai ambang saat dicatat.</span>
            </p>
        </article>

        {{-- Larangan klaim ganda --}}
        <div class="flex items-start gap-3 p-4 rounded-lg border border-warning bg-warning-container text-on-warning-container" role="note">
            {!! $svg('larangan', 'w-6 h-6') !!}
            <div class="flex flex-col gap-1">
                <p class="font-label text-label-lg">Larangan klaim ganda (non-double counting)</p>
                <p class="font-body text-body-md">
                    Artikel yang sudah diklaim sebagai SKS BKD tidak boleh diklaim ulang pada IKI-3A.
                    Pemeriksaan dilakukan saat verifikasi bukti; aplikasi belum memblokir klaim yang sama secara otomatis.
                </p>
            </div>
        </div>

        {{-- Tabel --}}
        <x-table-shell id="tabel-bkd" caption="Catatan BKD dosen per semester">
            <thead>
                <tr>
                    <th>Nama dosen</th>
                    <th>NIP</th>
                    <th>Semester</th>
                    <th>Klasifikasi</th>
                    <th>Pendidikan</th>
                    <th>Penelitian</th>
                    <th>Pengabdian</th>
                    <th>Penunjang</th>
                    <th>Total SKS</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
        </x-table-shell>
    </section>
@endsection

@push('modals')
    <x-modal id="modal-bkd" title="Tambah Catatan BKD" size="lg">
        <form novalidate data-form-bkd>
            <div class="ds-modal__body flex flex-col gap-5">
                <p class="hidden px-4 py-3 rounded-md bg-error-container text-on-error-container font-body text-body-md"
                    role="alert" data-form-error></p>
                <input type="hidden" name="updated_at">

                <x-form.field name="profile_pegawai_id" label="Dosen" required helper="Hanya pegawai berkategori Dosen yang tampil.">
                    <select id="profile_pegawai_id" name="profile_pegawai_id" class="ds-input" required
                        aria-describedby="profile_pegawai_id-helper profile_pegawai_id-error">
                        <option value="">Memuat daftar dosen…</option>
                    </select>
                </x-form.field>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-form.field name="semester" label="Semester" required helper="Semester dalam tahun anggaran {{ $tahun ?? 'terpilih' }}.">
                        <select id="semester" name="semester" class="ds-input" required>
                            <option value="1">Semester 1</option>
                            <option value="2">Semester 2</option>
                        </select>
                    </x-form.field>
                    <x-form.field name="klasifikasi_dosen" label="Klasifikasi dosen" required helper="DTT untuk dosen yang memegang jabatan tugas tambahan pada semester ini.">
                        <select id="klasifikasi_dosen" name="klasifikasi_dosen" class="ds-input" required>
                            <option value="dosen_murni">Dosen Murni (DM)</option>
                            <option value="dosen_tugas_tambahan">Dosen Tugas Tambahan (DTT)</option>
                        </select>
                    </x-form.field>
                </div>

                <fieldset class="flex flex-col gap-4 border-t border-outline-variant pt-4">
                    <legend class="font-title text-title-md text-on-surface">Realisasi beban per bidang (SKS)</legend>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        @foreach ([
                            ['sks_pendidikan', 'Pendidikan', 'pendidikan', 'bkd_min_pendidikan_sks'],
                            ['sks_penelitian', 'Penelitian', 'penelitian', 'bkd_min_penelitian_sks'],
                            ['sks_pkm', 'Pengabdian kepada Masyarakat', 'pkm', 'bkd_min_pkm_sks'],
                            ['sks_penunjang', 'Penunjang', 'penunjang', 'bkd_min_penunjang_sks'],
                        ] as [$field, $label, $namaIkon, $kunci])
                            <x-form.field :name="$field" :label="$label . ' (SKS)'" required
                                :helper="$konfigurasi ? 'Minimal ' . $sks($konfigurasi[$kunci]) . ' SKS. Kelipatan 0,25.' : 'Kelipatan 0,25.'">
                                <div class="relative">
                                    <span class="absolute inset-y-0 left-3 flex items-center text-on-surface-variant pointer-events-none">{!! $svg($namaIkon, 'w-4 h-4') !!}</span>
                                    <input id="{{ $field }}" name="{{ $field }}" type="number" min="0" max="30" step="0.25"
                                        required inputmode="decimal" class="ds-input pl-9 tabular-nums" data-bkd-sks
                                        aria-describedby="{{ $field }}-helper {{ $field }}-error">
                                </div>
                            </x-form.field>
                        @endforeach
                    </div>
                </fieldset>

                {{-- Pratinjau dihitung di browser; nilai final tetap dihitung server saat disimpan. --}}
                <div class="flex flex-col gap-3 rounded-lg border border-outline-variant bg-surface-container-low p-4" data-bkd-preview aria-live="polite">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="font-label text-label-lg text-on-surface">Pratinjau status</p>
                        <span class="ds-badge ds-badge-neutral" data-bkd-preview-status>Isi SKS untuk melihat status</span>
                    </div>
                    <p class="font-mono text-title-md text-on-surface tabular-nums">Total: <span data-bkd-preview-total>0</span> SKS</p>
                    <ul class="flex flex-col gap-1.5 font-body text-body-sm" data-bkd-preview-cek></ul>
                    <p class="font-body text-body-sm text-on-surface-variant">Pratinjau ini mengikuti ambang saat ini. Status final dihitung ulang oleh server saat disimpan.</p>
                </div>
            </div>
            <div class="ds-modal__footer">
                <x-button variant="secondary" data-modal-close>Batal</x-button>
                <x-button type="submit" icon="check" data-loading-text="Menyimpan…">Simpan Catatan BKD</x-button>
            </div>
        </form>
    </x-modal>
@endpush

@section('script')
    <script src="{{ asset_v('js/remunerasi/bkd.js') }}"></script>
@endsection
