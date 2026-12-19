@extends('layouts.template')

@section('content')
    <section class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto flex flex-col gap-6"
        data-remun-page
        data-aktor-aktif="dosen"
        data-url-data="{{ route('remunerasi.data') }}"
        data-url-struktur="{{ route('remunerasi.struktur') }}"
        data-url-simulasi="{{ route('remunerasi.simulasi') }}"
        data-url-perbandingan="{{ route('remunerasi.perbandingan.index') }}"
        data-url-simpan-perbandingan="{{ route('remunerasi.perbandingan.store') }}"
        data-url-hapus-perbandingan="{{ route('remunerasi.perbandingan.destroy', ['id' => '__ID__']) }}">

        <x-page-header title="Simulator Remunerasi"
            description="Pilih kategori dan jabatan, atur capaian IKI, lalu simpan beberapa hasil untuk dibandingkan."
            :breadcrumbs="[['label' => 'Remunerasi'], ['label' => 'Simulator']]">
        </x-page-header>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
            <article class="ds-card p-5 flex flex-col gap-2">
                <h2 class="font-title text-title-md text-on-surface">Formula estimasi</h2>
                <p class="font-body text-body-md text-on-surface">Dasar remunerasi = Nilai Jabatan (JV) × Price Index Rupiah (PIR); P1 = 30% dasar. Total = P1 + (P2 dasar × indeks × pengali skor IKI).</p>
                <p class="font-body text-body-sm text-on-surface-variant">
                    P2 memakai dasar remunerasi 100%, bergantung pada skor IKI terverifikasi, dan dapat ditahan oleh status BKD. Batas 200% tetap terkunci.
                </p>
                <p class="font-body text-body-sm text-on-surface-variant">
                    Periode pencairan P2 belum ditetapkan di simulator; hasil ini bukan bukti pembayaran.
                </p>
            </article>
            <article class="ds-card p-5 flex flex-col gap-2">
                <h2 class="font-title text-title-md text-on-surface">Periode terpilih</h2>
                <p class="font-headline text-headline-md text-primary" data-periode-remun>
                    {{ $tahun ?? 'Belum dipilih' }}
                </p>
                <p class="font-body text-body-sm text-on-surface-variant">
                    Indeks penyesuaian P2:
                    <span class="font-mono tabular-nums" data-indeks-remun>{{ $indeks ? number_format((float) $indeks, 2, ',', '.') . '×' : 'Belum tersedia' }}</span>
                </p>
            </article>
            <article class="ds-card p-5 flex flex-col gap-2 bg-warning-container">
                <h2 class="font-title text-title-md text-on-warning-container">Batas perhitungan</h2>
                <p class="font-body text-body-md text-on-warning-container">
                    Skor IKI dibatasi 150%. Opsi 200% tetap terkunci sampai jabatan, ambang skor, dan syarat resminya ditetapkan.
                </p>
            </article>
        </div>

        <div class="flex flex-wrap items-center gap-2" role="tablist" aria-label="Rubrik pegawai">
            @foreach ($aktorList as $aktor)
                <button type="button" role="tab" data-tab-aktor="{{ $aktor->value }}"
                    aria-selected="{{ $aktor->value === 'dosen' ? 'true' : 'false' }}"
                    class="min-h-11 px-4 rounded-lg border font-label text-label-lg transition-colors {{ $aktor->value === 'dosen' ? 'border-primary bg-primary text-on-primary' : 'border-outline-variant bg-surface-container-lowest text-on-surface hover:bg-surface-container-low' }}">
                    {{ $aktor->label() }}
                </button>
            @endforeach
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
            <section class="xl:col-span-7 ds-card p-5 flex flex-col gap-5">
                <div>
                    <h2 class="font-headline text-headline-md text-on-surface">Atur simulasi IKI</h2>
                    <p class="font-body text-body-sm text-on-surface-variant">
                        Geser nilai atau pilih tingkat capaian. IKU ditampilkan sebagai informasi dan tidak mengubah nominal pada simulator ini.
                    </p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="flex flex-col gap-1.5">
                        <label for="remun-status-bkd" class="font-label text-label-lg text-on-surface">Status BKD semester berjalan</label>
                        <select id="remun-status-bkd" class="ds-input" data-status-bkd>
                            @foreach ($statusBkdList as $status)
                                <option value="{{ $status->value }}" @selected($status->value === 'belum_diketahui')>
                                    {{ $status->label() }}
                                </option>
                            @endforeach
                        </select>
                        <p class="font-body text-body-sm text-on-surface-variant">
                            Status belum diketahui menahan hasil P2. Status TM membuat P2 menjadi Rp 0.
                        </p>
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <label for="remun-tarif" class="font-label text-label-lg text-on-surface">Jabatan yang disimulasikan</label>
                        <select id="remun-tarif" class="ds-input" data-tarif-select disabled>
                            <option value="">Pilih kategori terlebih dahulu</option>
                        </select>
                        <p class="font-body text-body-sm text-on-surface-variant" data-rubrik-state aria-live="polite">
                            Memuat pilihan jabatan…
                        </p>
                        <p class="font-body text-body-sm text-on-surface-variant" data-target-iki aria-live="polite">
                            Target publikasi jabatan ditampilkan sebagai panduan, bukan syarat otomatis.
                        </p>
                    </div>
                </div>

                <div class="hidden p-4 rounded-lg border border-warning bg-warning-container" data-syarat-200-wrap>
                    <label class="inline-flex items-start gap-3 min-h-11 cursor-pointer">
                        <input type="checkbox" data-syarat-200 class="w-5 h-5 mt-1 accent-primary">
                        <span class="font-body text-body-md text-on-warning-container">
                            Saya mengonfirmasi syarat khusus 200% berikut terpenuhi:
                            <span class="block font-label text-label-md" data-syarat-200-label></span>
                        </span>
                    </label>
                </div>

                <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Preset capaian simulasi">
                    <button type="button" data-preset-skor="maksimal"
                        class="min-h-11 px-3.5 rounded-lg border border-primary bg-primary-container text-on-primary-container font-label text-label-md">
                        Isi capaian maksimal
                    </button>
                    <button type="button" data-preset-skor="reset"
                        class="min-h-11 px-3.5 rounded-lg border border-outline-variant bg-surface-container-lowest text-on-surface font-label text-label-md">
                        Atur ulang ke 0%
                    </button>
                </div>

                <div class="flex flex-col gap-3" data-simulasi-daftar aria-live="polite">
                    <p class="font-body text-body-md text-on-surface-variant">Memuat komponen IKI…</p>
                </div>

                <p class="font-body text-body-sm text-on-surface-variant">
                    Nilai hasil bersifat simulasi, bukan penetapan hak bayar. Verifikasi BKD, bukti IKI, dan ketentuan resmi tetap diperlukan.
                </p>
            </section>

            <aside class="xl:col-span-5 ds-card p-5 flex flex-col gap-4 xl:sticky xl:top-6"
                data-hasil-remun aria-live="polite">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <h2 class="font-headline text-headline-md text-on-surface">Hasil estimasi</h2>
                        <p class="font-body text-body-sm text-on-surface-variant">Skor IKI maksimal 150%</p>
                    </div>
                    <span class="ds-badge ds-badge-neutral" data-hasil-predikat>Belum dihitung</span>
                </div>

                <p class="hidden px-4 py-3 rounded-md bg-error-container text-on-error-container font-body text-body-md"
                    role="alert" data-simulasi-error></p>
                <p class="font-body text-body-md text-on-surface-variant" data-status-pencairan>
                    Pilih satu tarif dan isi capaian untuk menghitung estimasi.
                </p>

                <dl class="flex flex-col gap-3 border-t border-outline-variant pt-4">
                    <div class="flex justify-between gap-3">
                        <dt class="font-body text-body-md text-on-surface-variant">Skor SKP</dt>
                        <dd class="font-mono text-body-md text-on-surface tabular-nums" data-hasil-skp>–</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="font-body text-body-md text-on-surface-variant">Skor insentif</dt>
                        <dd class="font-mono text-body-md text-on-surface tabular-nums" data-hasil-insentif>–</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="font-body text-body-md text-on-surface-variant">Total skor IKI</dt>
                        <dd class="font-mono text-title-md text-primary tabular-nums" data-hasil-skor>–</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="font-body text-body-md text-on-surface-variant">Pengali P2</dt>
                        <dd class="font-mono text-body-md text-on-surface tabular-nums" data-hasil-pengali>–</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="font-body text-body-md text-on-surface-variant">Dasar remunerasi (Nilai JV × PIR)</dt>
                        <dd class="font-mono text-body-md text-on-surface tabular-nums" data-hasil-dasar>–</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="font-body text-body-md text-on-surface-variant">P1 tetap / bulan</dt>
                        <dd class="font-mono text-body-md text-on-surface tabular-nums" data-hasil-p1>–</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="font-body text-body-md text-on-surface-variant">P2 dibayarkan</dt>
                        <dd class="font-mono text-body-md text-on-surface tabular-nums" data-hasil-p2>–</dd>
                    </div>
                    <div class="flex justify-between gap-3 border-t border-outline-variant pt-3">
                        <dt class="font-title text-title-md text-on-surface">Total estimasi</dt>
                        <dd class="font-mono text-title-md text-primary tabular-nums" data-hasil-total>–</dd>
                    </div>
                </dl>
                <div class="flex flex-col gap-2 border-t border-outline-variant pt-4">
                    <label for="remun-nama-skenario" class="font-label text-label-lg text-on-surface">Nama skenario perbandingan (opsional)</label>
                    <input id="remun-nama-skenario" type="text" maxlength="120" class="ds-input"
                        data-nama-skenario placeholder="Contoh: Target publikasi terpenuhi">
                    <x-button type="button" icon="bookmark-plus" data-simpan-perbandingan disabled>
                        Simpan untuk perbandingan
                    </x-button>
                </div>
            </aside>
        </div>

        <section class="ds-card p-5 flex flex-col gap-4">
            <div>
                <h2 class="font-headline text-headline-md text-on-surface">Daftar perbandingan saya</h2>
                <p class="font-body text-body-sm text-on-surface-variant">
                    Hasil disimpan untuk akun Anda dan hanya dapat dilihat oleh Anda.
                </p>
            </div>
            <x-table-shell id="tabel-perbandingan-remunerasi" caption="Daftar perbandingan simulasi remunerasi">
                <thead>
                    <tr>
                        <th>Nama skenario</th>
                        <th>TA</th>
                        <th>Kategori</th>
                        <th>Jabatan</th>
                        <th>Skor IKI</th>
                        <th>Predikat</th>
                        <th>Status BKD</th>
                        <th>P1 / bulan</th>
                        <th>P2</th>
                        <th>Total estimasi</th>
                        <th>Disimpan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
            </x-table-shell>
        </section>

        <section class="ds-card p-5 flex flex-col gap-4">
            <div>
                <h2 class="font-headline text-headline-md text-on-surface">Predikat dan pengali P2</h2>
                <p class="font-body text-body-sm text-on-surface-variant">
                    Batas skor dibaca tanpa celah: nilai tepat 70, 90, 110, dan 130 masuk ke rentang baru.
                </p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[42rem] text-left">
                    <thead class="font-label text-label-md text-on-surface border-b border-outline-variant">
                        <tr>
                            <th class="p-3">Predikat</th>
                            <th class="p-3">Rentang skor IKI</th>
                            <th class="p-3">Pengali P2</th>
                            <th class="p-3">Dampak BKD</th>
                        </tr>
                    </thead>
                    <tbody class="font-body text-body-md text-on-surface divide-y divide-outline-variant">
                        <tr><td class="p-3">Istimewa</td><td class="p-3">130%–150%</td><td class="p-3">1,50×</td><td class="p-3">P2 tetap bergantung pada status M</td></tr>
                        <tr><td class="p-3">Sangat Baik</td><td class="p-3">110%–kurang dari 130%</td><td class="p-3">1,25×</td><td class="p-3">P2 tetap bergantung pada status M</td></tr>
                        <tr><td class="p-3">Baik</td><td class="p-3">90%–kurang dari 110%</td><td class="p-3">1,00×</td><td class="p-3">P2 tetap bergantung pada status M</td></tr>
                        <tr><td class="p-3">Cukup</td><td class="p-3">70%–kurang dari 90%</td><td class="p-3">0,75×</td><td class="p-3">P2 tetap bergantung pada status M</td></tr>
                        <tr><td class="p-3">Kurang / Tertunda</td><td class="p-3">0%–kurang dari 70%</td><td class="p-3">0,00×</td><td class="p-3">P2 tidak cair</td></tr>
                    </tbody>
                </table>
            </div>
        </section>
    </section>
@endsection

@section('script')
    <script src="{{ asset_v('js/remunerasi/simulator.js') }}"></script>
@endsection
