@extends('layouts.template')

@section('content')
    @php
        $inisial = collect(explode(' ', trim($pegawai->nama)))
            ->filter()
            ->take(2)
            ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))
            ->implode('');
        $inisialAtasan = $pegawai->atasan
            ? collect(explode(' ', trim($pegawai->atasan->nama)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('')
            : '';
    @endphp

    <section class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto flex flex-col gap-6"
        data-profil-preview-page
        data-url-tree="{{ route('kepegawaian.unor.tree') }}"
        data-url-rj-store="{{ route('kepegawaian.pegawai.riwayat-jabatan.store', ['profilePegawai' => $pegawai->id]) }}"
        data-url-rj-delete="{{ route('kepegawaian.pegawai.riwayat-jabatan.destroy', ['profilePegawai' => $pegawai->id, 'riwayatJabatan' => '__RID__']) }}"
        data-url-rp-store="{{ route('kepegawaian.pegawai.riwayat-pangkat.store', ['profilePegawai' => $pegawai->id]) }}"
        data-url-rp-delete="{{ route('kepegawaian.pegawai.riwayat-pangkat.destroy', ['profilePegawai' => $pegawai->id, 'riwayatPangkat' => '__RID__']) }}">

        {{-- Header persis layout AI Studio: Judul + UNOR ID Pill + Tombol Struktur UNOR --}}
        <x-page-header title="Data Profil Pegawai"
            description="Identitas kepegawaian, riwayat kepangkatan, struktur Unit Organisasi (UNOR), dan relasi unit kerja."
            :breadcrumbs="[['label' => 'Data Master'], ['label' => 'Data Pegawai', 'url' => route('kepegawaian.pegawai.index')], ['label' => $pegawai->namaBergelar()]]">
            <x-slot:actions>
                <div class="flex flex-wrap items-center gap-2">
                    @if ($pegawai->unor)
                        <span class="min-h-[44px] inline-flex items-center px-4 py-2 rounded-full bg-primary-container text-on-primary-container font-mono text-body-sm font-semibold">
                            UNOR ID: {{ $pegawai->unor->kode }}
                        </span>
                        <x-button variant="secondary" icon="git-branch" data-action="open-tree">Struktur UNOR</x-button>
                    @endif
                    <x-button variant="secondary" icon="arrow-left" href="{{ route('kepegawaian.pegawai.index') }}">Daftar Pegawai</x-button>
                </div>
            </x-slot:actions>
        </x-page-header>

        {{-- Hero Card Profil Pegawai --}}
        <div class="p-5 sm:p-6 rounded-xl bg-surface-container-lowest border border-outline-variant flex flex-col xl:flex-row xl:items-center justify-between gap-5 overflow-hidden">
            <div class="flex items-start sm:items-center gap-4 min-w-0 flex-1">
                <div class="w-14 h-14 sm:w-16 sm:h-16 shrink-0 rounded-full bg-primary text-on-primary font-headline text-title-lg sm:text-headline-md font-bold flex items-center justify-center" aria-hidden="true">
                    {{ $inisial ?: 'PG' }}
                </div>
                <div class="flex flex-col gap-1 min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="font-headline text-title-lg sm:text-headline-md text-on-surface break-words">{{ $pegawai->namaBergelar() }}</h2>
                        @if ($pegawai->jenisKepegawaian)
                            <span class="px-2.5 py-0.5 rounded-full text-body-sm font-semibold bg-success-container text-on-success-container whitespace-nowrap">
                                {{ strtoupper($pegawai->jenisKepegawaian->nama) }}
                            </span>
                        @endif
                        @if ($pegawai->kategoriPegawai)
                            <span class="px-2.5 py-0.5 rounded-full text-body-sm font-semibold bg-primary-container text-on-primary-container whitespace-nowrap">
                                {{ $pegawai->kategoriPegawai->nama }}
                            </span>
                        @endif
                    </div>
                    <p class="text-body-md text-on-surface-variant break-words">
                        {{ $pegawai->jabatan?->nama_jabatan ?? '-' }}
                        @if ($pegawai->pangkatGolongan)
                            • {{ $pegawai->pangkatGolongan->label() }}
                        @endif
                    </p>
                    <p class="font-mono text-body-sm text-on-surface-variant">NIP. {{ $pegawai->nip }}</p>
                </div>
            </div>

            <div class="px-4 py-3.5 rounded-xl bg-surface border border-outline-variant grid grid-cols-1 sm:grid-cols-2 gap-4 w-full xl:w-auto xl:max-w-md min-w-0">
                <div class="min-w-0">
                    <p class="text-body-sm font-semibold text-on-surface-variant uppercase">Instansi</p>
                    <p class="text-body-md font-semibold text-on-surface break-words">{{ $pegawai->instansi }}</p>
                </div>
                <div class="min-w-0">
                    <p class="text-body-sm font-semibold text-on-surface-variant uppercase">Unit Kerja</p>
                    <p class="text-body-md font-semibold text-on-surface break-words">{{ $pegawai->unitKerja?->nama_unit ?? $pegawai->unor?->nama ?? '-' }}</p>
                </div>
            </div>
        </div>

        {{-- Underline Tab Bar --}}
        <div class="flex flex-wrap gap-1 border-b border-outline-variant" role="tablist" aria-label="Navigasi Profil Pegawai">
            @foreach ([
                'pribadi' => 'Data Pribadi',
                'atasan' => 'Data Atasan',
                'unit' => 'Satu Unit Kerja (' . $rekanUnit->count() . ')',
                'bawahan' => 'Pegawai Bawahan (' . $pegawai->bawahan->count() . ')',
            ] as $key => $label)
                <button type="button" role="tab" data-tab-btn="{{ $key }}"
                    aria-selected="{{ $loop->first ? 'true' : 'false' }}"
                    class="min-h-[44px] px-4 py-2.5 text-label-lg font-medium border-b-2 -mb-px whitespace-nowrap transition-colors {{ $loop->first ? 'border-primary text-primary font-semibold' : 'border-transparent text-on-surface-variant hover:text-on-surface' }}">
                    {{ $label }}
                </button>
            @endforeach
        </div>

        {{-- TAB 1: DATA PRIBADI --}}
        <div data-tab-panel="pribadi" class="flex flex-col gap-6">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                {{-- Kartu Kiri: Identitas & Biodata --}}
                <div class="p-6 rounded-xl bg-surface-container-lowest border border-outline-variant flex flex-col gap-5">
                    <h3 class="font-headline text-title-lg text-on-surface">Identitas &amp; Biodata</h3>
                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-4 text-body-md">
                        <div>
                            <dt class="text-body-sm font-semibold text-on-surface-variant uppercase">NIP</dt>
                            <dd class="font-mono font-medium text-on-surface mt-0.5">{{ $pegawai->nip }}</dd>
                        </div>
                        <div>
                            <dt class="text-body-sm font-semibold text-on-surface-variant uppercase">Jenis Pegawai</dt>
                            <dd class="font-medium text-on-surface mt-0.5">{{ $pegawai->jenisKepegawaian?->nama ?? '-' }} ({{ $pegawai->kategoriPegawai?->nama ?? '-' }})</dd>
                        </div>
                        <div>
                            <dt class="text-body-sm font-semibold text-on-surface-variant uppercase">Nama Lengkap</dt>
                            <dd class="font-medium text-on-surface mt-0.5">{{ $pegawai->nama }}</dd>
                        </div>
                        <div>
                            <dt class="text-body-sm font-semibold text-on-surface-variant uppercase">Gelar Depan / Belakang</dt>
                            <dd class="font-medium text-on-surface mt-0.5">{{ $pegawai->gelar_depan ?: '-' }} / {{ $pegawai->gelar_belakang ?: '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-body-sm font-semibold text-on-surface-variant uppercase">Tempat Lahir</dt>
                            <dd class="font-medium text-on-surface mt-0.5">{{ $pegawai->tempat_lahir ?: '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-body-sm font-semibold text-on-surface-variant uppercase">Tanggal Lahir</dt>
                            <dd class="font-medium text-on-surface mt-0.5">{{ $pegawai->tanggal_lahir?->translatedFormat('d F Y') ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-body-sm font-semibold text-on-surface-variant uppercase">Jenis Kelamin</dt>
                            <dd class="font-medium text-on-surface mt-0.5">{{ $pegawai->jenis_kelamin === 'L' ? 'Laki-laki' : ($pegawai->jenis_kelamin === 'P' ? 'Perempuan' : '-') }}</dd>
                        </div>
                        <div>
                            <dt class="text-body-sm font-semibold text-on-surface-variant uppercase">Instansi</dt>
                            <dd class="font-medium text-on-surface mt-0.5">{{ $pegawai->instansi }}</dd>
                        </div>
                    </dl>
                </div>

                {{-- Kartu Kanan: Riwayat Kepangkatan, TMT & Unit Organisasi --}}
                <div class="p-6 rounded-xl bg-surface-container-lowest border border-outline-variant flex flex-col gap-5">
                    <h3 class="font-headline text-title-lg text-on-surface">Kepangkatan, TMT &amp; Unit Organisasi</h3>
                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-4 text-body-md">
                        <div>
                            <dt class="text-body-sm font-semibold text-on-surface-variant uppercase">Jabatan</dt>
                            <dd class="font-medium text-on-surface mt-0.5">{{ $pegawai->jabatan?->nama_jabatan ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-body-sm font-semibold text-on-surface-variant uppercase">Pangkat / Golongan Ruang</dt>
                            <dd class="font-medium text-on-surface mt-0.5">{{ $pegawai->pangkatGolongan?->label() ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-body-sm font-semibold text-on-surface-variant uppercase">TMT CPNS / TMT PNS</dt>
                            <dd class="font-mono text-on-surface mt-0.5">{{ $pegawai->tmt_cpns?->format('d-m-Y') ?? '-' }} / {{ $pegawai->tmt_pns?->format('d-m-Y') ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-body-sm font-semibold text-on-surface-variant uppercase">TMT Jabatan / Golongan Aktif</dt>
                            <dd class="font-mono text-on-surface mt-0.5">{{ $riwayatJabatanAktif?->tmt_mulai?->format('d-m-Y') ?? '-' }} / {{ $riwayatPangkatAktif?->tmt_mulai?->format('d-m-Y') ?? '-' }}</dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="text-body-sm font-semibold text-on-surface-variant uppercase">UNOR Pegawai</dt>
                            <dd class="font-medium text-on-surface mt-0.5">{{ $pegawai->unor?->nama ?? '-' }} <span class="font-mono text-body-sm text-on-surface-variant">({{ $pegawai->unor?->kode ?? '-' }})</span></dd>
                        </div>
                        <div>
                            <dt class="text-body-sm font-semibold text-on-surface-variant uppercase">UNOR Induk / Atasan</dt>
                            <dd class="font-medium text-on-surface mt-0.5">{{ $pegawai->unor?->parent?->nama ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-body-sm font-semibold text-on-surface-variant uppercase">Unit Kerja (IKU)</dt>
                            <dd class="font-medium text-on-surface mt-0.5">{{ $pegawai->unitKerja?->nama_unit ?? '-' }}</dd>
                        </div>
                    </dl>
                </div>
            </div>

            {{-- Riwayat Jabatan & Riwayat Pangkat Golongan (100% dari tabel riwayat DB) --}}
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="p-6 rounded-xl bg-surface-container-lowest border border-outline-variant flex flex-col gap-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="font-headline text-title-lg text-on-surface">Riwayat Jabatan</h3>
                        <x-button variant="secondary" icon="plus" data-action="open-rj">Tambah Riwayat</x-button>
                    </div>
                    <div class="flex flex-col gap-2">
                        @forelse ($pegawai->riwayatJabatan as $rj)
                            <div class="p-3.5 rounded-lg border border-outline-variant bg-surface flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <span class="font-medium text-on-surface">{{ $rj->jabatan?->nama_jabatan ?? '-' }}</span>
                                        @if ($rj->is_active)
                                            <span class="px-2 py-0.5 rounded bg-success-container text-on-success-container text-body-sm font-semibold">Aktif</span>
                                        @endif
                                    </div>
                                    <span class="font-mono text-body-sm text-on-surface-variant">{{ $rj->tmt_mulai?->format('d-m-Y') }} s/d {{ $rj->tmt_selesai?->format('d-m-Y') ?? 'Sekarang' }}</span>
                                </div>
                                <x-button variant="danger" icon="trash-2" data-del-rj="{{ $rj->id }}">Hapus</x-button>
                            </div>
                        @empty
                            <p class="text-body-md text-on-surface-variant">Belum ada data riwayat jabatan.</p>
                        @endforelse
                    </div>
                </div>

                <div class="p-6 rounded-xl bg-surface-container-lowest border border-outline-variant flex flex-col gap-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="font-headline text-title-lg text-on-surface">Riwayat Pangkat &amp; Golongan</h3>
                        <x-button variant="secondary" icon="plus" data-action="open-rp">Tambah Riwayat</x-button>
                    </div>
                    <div class="flex flex-col gap-2">
                        @forelse ($pegawai->riwayatPangkatGolongan as $rp)
                            <div class="p-3.5 rounded-lg border border-outline-variant bg-surface flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <span class="font-medium text-on-surface">{{ $rp->pangkatGolongan?->label() ?? '-' }}</span>
                                        @if ($rp->is_active)
                                            <span class="px-2 py-0.5 rounded bg-success-container text-on-success-container text-body-sm font-semibold">Aktif</span>
                                        @endif
                                    </div>
                                    <span class="font-mono text-body-sm text-on-surface-variant">{{ $rp->tmt_mulai?->format('d-m-Y') }} s/d {{ $rp->tmt_selesai?->format('d-m-Y') ?? 'Sekarang' }}</span>
                                </div>
                                <x-button variant="danger" icon="trash-2" data-del-rp="{{ $rp->id }}">Hapus</x-button>
                            </div>
                        @empty
                            <p class="text-body-md text-on-surface-variant">Belum ada data riwayat pangkat/golongan.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        {{-- TAB 2: DATA ATASAN (Persis layout AI Studio /tmp/ai-atasan.png) --}}
        <div data-tab-panel="atasan" class="hidden grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 p-6 rounded-xl bg-surface-container-lowest border border-outline-variant flex flex-col gap-5">
                @if ($pegawai->atasan)
                    <div class="flex flex-wrap items-center justify-between gap-4 border-b border-outline-variant pb-5">
                        <div class="flex items-center gap-4">
                            <div class="w-14 h-14 shrink-0 rounded-full bg-primary text-on-primary font-headline text-title-lg font-bold flex items-center justify-center" aria-hidden="true">
                                {{ $inisialAtasan ?: 'AT' }}
                            </div>
                            <div>
                                <h3 class="font-headline text-headline-md text-on-surface">{{ $pegawai->atasan->namaBergelar() }}</h3>
                                <p class="text-body-sm text-on-surface-variant">Atasan Langsung</p>
                            </div>
                        </div>
                        <x-button variant="secondary" icon="user-round" href="{{ route('kepegawaian.pegawai.profil', ['profilePegawai' => $pegawai->atasan->id]) }}">Lihat Profil Atasan</x-button>
                    </div>
                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-4 text-body-md">
                        <div>
                            <dt class="text-body-sm font-semibold text-on-surface-variant uppercase">NIP</dt>
                            <dd class="font-mono font-medium text-on-surface mt-0.5">{{ $pegawai->atasan->nip }}</dd>
                        </div>
                        <div>
                            <dt class="text-body-sm font-semibold text-on-surface-variant uppercase">Pangkat / Golongan Ruang</dt>
                            <dd class="font-medium text-on-surface mt-0.5">{{ $pegawai->atasan->pangkatGolongan?->label() ?? '-' }}</dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="text-body-sm font-semibold text-on-surface-variant uppercase">Jabatan</dt>
                            <dd class="font-medium text-on-surface mt-0.5">{{ $pegawai->atasan->jabatan?->nama_jabatan ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-body-sm font-semibold text-on-surface-variant uppercase">UNOR</dt>
                            <dd class="font-medium text-on-surface mt-0.5">{{ $pegawai->atasan->unor?->nama ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-body-sm font-semibold text-on-surface-variant uppercase">UNOR ID</dt>
                            <dd class="font-mono text-on-surface mt-0.5">{{ $pegawai->atasan->unor?->kode ?? '-' }}</dd>
                        </div>
                    </dl>
                @else
                    <p class="text-body-md text-on-surface-variant">Atasan langsung belum ditetapkan pada profil pegawai ini.</p>
                @endif
            </div>

            <div class="p-6 rounded-xl bg-surface-container-lowest border border-outline-variant flex flex-col gap-4">
                <div>
                    <h3 class="font-headline text-title-lg text-on-surface">Hierarki Pelaporan UNOR</h3>
                    <p class="text-body-sm text-on-surface-variant">Jalur otomatis dari <code class="font-mono">parent_id</code> sampai unit kerja aktif pegawai.</p>
                </div>
                <ol class="relative flex flex-col gap-3">
                    @foreach ($rantaiUnor as $idx => $u)
                        @php
                            $isAktif = $u->id === $pegawai->unor_id;
                            $isAtasan = $pegawai->atasan && $u->id === $pegawai->atasan->unor_id && ! $isAktif;
                            $isTerakhir = $loop->last;
                        @endphp
                        <li class="relative flex items-start gap-3">
                            @if (! $isTerakhir)
                                <span class="absolute left-4 top-9 bottom-[-14px] w-0.5 {{ $isAktif || $isAtasan ? 'bg-primary' : 'bg-outline-variant' }}" aria-hidden="true"></span>
                            @endif
                            <span class="relative z-10 w-8 h-8 shrink-0 rounded-full font-mono text-body-sm font-bold flex items-center justify-center {{ $isAktif ? 'bg-primary text-on-primary ring-4 ring-primary-container' : ($isAtasan ? 'bg-primary-container text-on-primary-container border border-primary' : 'bg-surface-container-low text-on-surface-variant border border-outline-variant') }}">
                                {{ $idx + 1 }}
                            </span>
                            <div class="min-w-0 flex-1 p-3 rounded-lg border {{ $isAktif ? 'border-primary bg-primary-container/30' : ($isAtasan ? 'border-primary/40 bg-surface' : 'border-outline-variant bg-surface') }}">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-body-sm font-semibold uppercase {{ $isAktif ? 'text-primary' : 'text-on-surface-variant' }}">{{ $u->jenis_unor }} (Lv.{{ $u->level }})</span>
                                    @if ($isAktif)
                                        <span class="px-2 py-0.5 rounded-full bg-primary text-on-primary text-body-sm font-semibold">Unit Aktif</span>
                                    @elseif ($isAtasan)
                                        <span class="px-2 py-0.5 rounded-full bg-success-container text-on-success-container text-body-sm font-semibold">Unit Atasan</span>
                                    @endif
                                </div>
                                <p class="text-body-md font-semibold text-on-surface break-words mt-0.5">{{ $u->nama }}</p>
                                @if ($isAktif)
                                    <p class="text-body-sm text-primary font-medium">{{ $pegawai->namaBergelar() }}</p>
                                @elseif ($isAtasan)
                                    <p class="text-body-sm text-on-surface-variant">{{ $pegawai->atasan->namaBergelar() }}</p>
                                @endif
                                <p class="font-mono text-body-sm text-on-surface-variant mt-0.5">UNOR: {{ $u->kode }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>

        {{-- TAB 3: PEGAWAI SATU UNIT KERJA (UNOR SAMA) --}}
        <div data-tab-panel="unit" class="hidden p-6 rounded-xl bg-surface-container-lowest border border-outline-variant flex flex-col gap-4">
            <div>
                <h3 class="font-headline text-title-lg text-on-surface">Pegawai Satu Unit Kerja ({{ $pegawai->unor?->nama ?? '-' }})</h3>
                <p class="text-body-sm text-on-surface-variant">Menampilkan pegawai pada UNOR ID: <span class="font-mono">{{ $pegawai->unor?->kode ?? '-' }}</span></p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-body-md">
                    <thead>
                        <tr class="border-b border-outline-variant text-body-sm text-on-surface-variant">
                            <th class="py-3 pr-4">NIP</th>
                            <th class="py-3 pr-4">Nama</th>
                            <th class="py-3 pr-4">Jabatan</th>
                            <th class="py-3 pr-4">Golru</th>
                            <th class="py-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rekanUnit as $r)
                            <tr class="border-b border-outline-variant/60">
                                <td class="py-3 pr-4 font-mono text-body-sm text-center">{{ $r->nip }}</td>
                                <td class="py-3 pr-4 font-medium">{{ $r->namaBergelar() }}</td>
                                <td class="py-3 pr-4">{{ $r->jabatan?->nama_jabatan ?? '-' }}</td>
                                <td class="py-3 pr-4 font-mono text-center">{{ $r->pangkatGolongan?->kode ?? '-' }}</td>
                                <td class="py-3 text-center">
                                    <x-button variant="secondary" icon="eye" href="{{ route('kepegawaian.pegawai.profil', ['profilePegawai' => $r->id]) }}">Profil</x-button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- TAB 4: PEGAWAI BAWAHAN LANGSUNG --}}
        <div data-tab-panel="bawahan" class="hidden p-6 rounded-xl bg-surface-container-lowest border border-outline-variant flex flex-col gap-4">
            <h3 class="font-headline text-title-lg text-on-surface">List Pegawai Bawahan Langsung</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @forelse ($pegawai->bawahan as $b)
                    <div class="p-4 rounded-xl border border-outline-variant bg-surface flex flex-col gap-2">
                        <div class="flex items-center justify-between gap-2">
                            <a href="{{ route('kepegawaian.pegawai.profil', ['profilePegawai' => $b->id]) }}" class="font-semibold text-on-surface hover:text-primary">
                                {{ $b->namaBergelar() }}
                            </a>
                            <span class="px-2.5 py-0.5 rounded bg-primary-container text-on-primary-container font-mono text-body-sm font-semibold">
                                {{ $b->pangkatGolongan?->kode ?? '-' }}
                            </span>
                        </div>
                        <span class="font-mono text-body-sm text-on-surface-variant">NIP. {{ $b->nip }}</span>
                        <span class="text-body-sm text-on-surface-variant">{{ $b->jabatan?->nama_jabatan ?? '-' }}</span>
                    </div>
                @empty
                    <p class="text-body-md text-on-surface-variant">Belum ada pegawai bawahan langsung.</p>
                @endforelse
            </div>
        </div>
    </section>
@endsection

@push('modals')
    {{-- Modal Bagan Org Chart UNOR (ApexTree dari parent_id) --}}
    <x-modal id="modal-unor-tree" title="Struktur Unit Organisasi (UNOR)" size="xl">
        <div class="ds-modal__body flex flex-col gap-3">
            <p class="text-body-sm text-on-surface-variant">Hierarki kelembagaan dirakit otomatis dari relasi <code class="font-mono">unor.parent_id</code>.</p>
            <div id="profil-unor-chart" class="w-full h-[520px] rounded-xl border border-outline-variant bg-surface overflow-hidden flex items-center justify-center">
                <span class="text-body-md text-on-surface-variant">Memuat bagan UNOR…</span>
            </div>
        </div>
        <div class="ds-modal__footer">
            <x-button variant="secondary" data-modal-close>Tutup</x-button>
        </div>
    </x-modal>

    {{-- Modal Tambah Riwayat Jabatan --}}
    <x-modal id="modal-rj" title="Tambah Riwayat Jabatan" size="md">
        <form novalidate data-form-rj>
            <div class="ds-modal__body flex flex-col gap-4">
                <p class="hidden px-4 py-3 rounded-md bg-error-container text-on-error-container text-body-md" role="alert" data-form-error></p>
                <x-form.field name="jabatan_id" label="Jabatan" required>
                    <select id="jabatan_id" name="jabatan_id" class="ds-input" required>
                        @foreach ($opsiJabatan as $jb)
                            <option value="{{ $jb->id }}">{{ $jb->nama_jabatan }}</option>
                        @endforeach
                    </select>
                </x-form.field>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-form.field name="tmt_mulai" label="TMT Mulai" required>
                        <input id="rj_tmt_mulai" name="tmt_mulai" type="date" required class="ds-input">
                    </x-form.field>
                    <x-form.field name="tmt_selesai" label="TMT Selesai">
                        <input id="rj_tmt_selesai" name="tmt_selesai" type="date" class="ds-input">
                    </x-form.field>
                </div>
                <label class="inline-flex items-center gap-2 text-body-md">
                    <input type="checkbox" name="is_active" value="1" checked> Jadikan jabatan aktif saat ini
                </label>
            </div>
            <div class="ds-modal__footer">
                <x-button variant="secondary" data-modal-close>Batal</x-button>
                <x-button type="submit" icon="check" data-loading-text="Menyimpan…">Simpan Riwayat</x-button>
            </div>
        </form>
    </x-modal>

    {{-- Modal Tambah Riwayat Pangkat Golongan --}}
    <x-modal id="modal-rp" title="Tambah Riwayat Pangkat & Golongan" size="md">
        <form novalidate data-form-rp>
            <div class="ds-modal__body flex flex-col gap-4">
                <p class="hidden px-4 py-3 rounded-md bg-error-container text-on-error-container text-body-md" role="alert" data-form-error></p>
                <x-form.field name="pangkat_golongan_id" label="Pangkat & Golongan" required>
                    <select id="pangkat_golongan_id" name="pangkat_golongan_id" class="ds-input" required>
                        @foreach ($opsiPangkat as $pg)
                            <option value="{{ $pg->id }}">{{ $pg->kode }} — {{ $pg->nama_pangkat }}</option>
                        @endforeach
                    </select>
                </x-form.field>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-form.field name="tmt_mulai" label="TMT Mulai" required>
                        <input id="rp_tmt_mulai" name="tmt_mulai" type="date" required class="ds-input">
                    </x-form.field>
                    <x-form.field name="tmt_selesai" label="TMT Selesai">
                        <input id="rp_tmt_selesai" name="tmt_selesai" type="date" class="ds-input">
                    </x-form.field>
                </div>
                <label class="inline-flex items-center gap-2 text-body-md">
                    <input type="checkbox" name="is_active" value="1" checked> Jadikan pangkat/golongan aktif saat ini
                </label>
            </div>
            <div class="ds-modal__footer">
                <x-button variant="secondary" data-modal-close>Batal</x-button>
                <x-button type="submit" icon="check" data-loading-text="Menyimpan…">Simpan Riwayat</x-button>
            </div>
        </form>
    </x-modal>
@endpush

@section('script')
    <script src="https://cdn.jsdelivr.net/npm/apextree@1.6.1/apextree.min.js"
        integrity="sha384-fR+uu9zqX9QBY3OOkhftI2p1hajVtIbA3kkOfa8nbDp4wf3krQ5HFJcrwMwDC9o4" crossorigin="anonymous"></script>
    <script src="{{ asset_v('js/kepegawaian/profil.js') }}"></script>
@endsection
