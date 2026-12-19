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
                <p class="font-body text-body-md text-on-surface">Dasar remunerasi = Nilai Jabatan (JV) × Price Index Rupiah (PIR). P1 = 30% dasar; P2 = 70% dasar × skor IKI ÷ 100, dibatasi plafon.</p>
                <p class="font-body text-body-sm text-on-surface-variant">
                    Skor IKI dihitung proporsional sampai plafon yang diatur. P2 dibayarkan hanya jika status Beban Kerja Dosen (BKD) Memenuhi (M).
                </p>
                <p class="font-body text-body-sm text-on-surface-variant">
                    Hasil merupakan simulasi, bukan bukti pembayaran.
                </p>
            </article>
            <article class="ds-card p-5 flex flex-col gap-2">
                <h2 class="font-title text-title-md text-on-surface">Tahun simulasi</h2>
                <p class="font-headline text-headline-md text-primary" data-periode-remun>
                    {{ $tahun ?? 'Belum dipilih' }}
                </p>
                <p class="font-body text-body-sm text-on-surface-variant">
                    PIR global:
                    <span class="font-mono tabular-nums">{{ $pir !== null ? number_format((float) $pir, 4, ',', '.') : 'Belum diatur' }}</span>
                </p>
            </article>
            <article class="ds-card p-5 flex flex-col gap-2 bg-warning-container">
                <h2 class="font-title text-title-md text-on-warning-container">Plafon skor IKI</h2>
                <p class="font-body text-body-md text-on-warning-container">
                    Batas yang digunakan: {{ number_format((float) ($plafon ?? 200), 2, ',', '.') }}%.
                </p>
            </article>
        </div>

        @unless ($konfigurasi_lengkap)
            <div class="p-4 rounded-lg border border-warning bg-warning-container flex flex-wrap items-center justify-between gap-3" role="status">
                <p class="font-body text-body-md text-on-warning-container">
                    Pengaturan PIR belum lengkap. Isi PIR sebelum menjalankan simulasi remunerasi.
                </p>
                <x-button href="{{ route('remunerasi.pengaturan.index') }}" variant="secondary">Buka Pengaturan Remunerasi</x-button>
            </div>
        @endunless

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
                            Pilihan jabatan memerlukan Grade dan nilai JV.
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Preset capaian simulasi">
                    <button type="button" data-preset-skor="maksimal" disabled
                        class="min-h-11 px-3.5 rounded-lg border border-primary bg-primary-container text-on-primary-container font-label text-label-md">
                        Isi capaian maksimal
                    </button>
                    <button type="button" data-preset-skor="reset" disabled
                        class="min-h-11 px-3.5 rounded-lg border border-outline-variant bg-surface-container-lowest text-on-surface font-label text-label-md">
                        Atur ulang ke 0%
                    </button>
                </div>

                <p class="px-4 py-3 rounded-md bg-primary-container text-on-primary-container font-body text-body-md"
                    role="status" data-pilih-jabatan-hint>
                    Pilih jabatan terlebih dahulu untuk mengaktifkan pengaturan capaian IKI.
                </p>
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
                        <p class="font-body text-body-sm text-on-surface-variant">Plafon: {{ number_format((float) ($plafon ?? 200), 2, ',', '.') }}%</p>
                    </div>
                    <span class="ds-badge ds-badge-neutral" data-hasil-status>Belum dihitung</span>
                </div>

                <p class="hidden px-4 py-3 rounded-md bg-error-container text-on-error-container font-body text-body-md"
                    role="alert" data-simulasi-error></p>
                <p class="font-body text-body-md text-on-surface-variant" data-status-pencairan>
                    Pilih jabatan dan isi capaian untuk menghitung estimasi.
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
                        <dt class="font-body text-body-md text-on-surface-variant">Capaian P2 dari plafon</dt>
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
                        <dt class="font-body text-body-md text-on-surface-variant">P2 pada plafon penuh</dt>
                        <dd class="font-mono text-body-md text-on-surface tabular-nums" data-hasil-p2-plafon>–</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="font-body text-body-md text-on-surface-variant">P2 dibayarkan</dt>
                        <dd class="font-mono text-body-md text-on-surface tabular-nums" data-hasil-p2>–</dd>
                    </div>
                    <div class="flex justify-between gap-3 border-t border-outline-variant pt-3">
                        <dt class="font-title text-title-md text-on-surface" data-label-total-estimasi>Total estimasi</dt>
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

    </section>
@endsection

@section('script')
    <script src="{{ asset_v('js/remunerasi/simulator.js') }}"></script>
@endsection
