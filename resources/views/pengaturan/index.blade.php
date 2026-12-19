@extends('layouts.template')

@section('content')
    <section class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto flex flex-col gap-6"
        data-pengaturan-page
        data-url-update="{{ route('pengaturan.update') }}">

        <x-page-header title="Pengaturan Umum"
            description="Atur logo, nama aplikasi, nama instansi, dan deskripsi singkat yang tampil di seluruh halaman."
            :breadcrumbs="[['label' => 'Pengaturan'], ['label' => 'Pengaturan Umum']]" />

        <div class="grid grid-cols-1 xl:grid-cols-[minmax(0,2fr)_minmax(18rem,1fr)] gap-6 items-start">
            <form novalidate data-pengaturan-form class="ds-card p-5 sm:p-6 flex flex-col gap-5">
                <p class="hidden px-4 py-3 rounded-md bg-error-container text-on-error-container font-body text-body-md"
                    role="alert" data-form-error></p>

                <div class="flex flex-col gap-1">
                    <h2 class="font-title text-title-lg text-on-surface">Identitas Aplikasi</h2>
                    <p class="font-body text-body-sm text-on-surface-variant">
                        Nilai ini tampil pada sidebar, halaman masuk, dan judul tab browser.
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <x-form.field name="nama_aplikasi" label="Nama aplikasi" required
                        helper="Maksimal 100 karakter. Contoh: Sistem Informasi Kinerja.">
                        <input id="nama_aplikasi" name="nama_aplikasi" type="text" maxlength="100" required
                            autocomplete="off" value="{{ old('nama_aplikasi', $pengaturan['nama_aplikasi']) }}"
                            class="ds-input" aria-describedby="nama_aplikasi-helper nama_aplikasi-error"
                            data-preview-nama>
                    </x-form.field>

                    <x-form.field name="nama_instansi" label="Nama instansi"
                        helper="Tampil di bawah nama aplikasi pada sidebar dan halaman masuk.">
                        <input id="nama_instansi" name="nama_instansi" type="text" maxlength="150"
                            autocomplete="off" value="{{ old('nama_instansi', $pengaturan['nama_instansi']) }}"
                            class="ds-input" aria-describedby="nama_instansi-helper nama_instansi-error"
                            data-preview-instansi>
                    </x-form.field>
                </div>

                <x-form.field name="deskripsi_singkat" label="Deskripsi singkat aplikasi"
                    helper="Maksimal 500 karakter. Tampil di halaman masuk dan deskripsi halaman.">
                    <textarea id="deskripsi_singkat" name="deskripsi_singkat" rows="3" maxlength="500"
                        class="ds-input" aria-describedby="deskripsi_singkat-helper deskripsi_singkat-error"
                        data-preview-deskripsi>{{ old('deskripsi_singkat', $pengaturan['deskripsi_singkat']) }}</textarea>
                </x-form.field>

                <div class="pt-5 border-t border-outline-variant flex flex-col gap-4">
                    <div class="flex flex-col gap-1">
                        <h2 class="font-title text-title-lg text-on-surface">Logo Aplikasi</h2>
                        <p class="font-body text-body-sm text-on-surface-variant">
                            Format JPG, PNG, atau WebP, ukuran maksimal 2 MB. Nama file dibuat acak dan aman.
                        </p>
                    </div>

                    <div class="flex flex-wrap items-start gap-4">
                        <div class="pengaturan-logo-box" aria-hidden="true">
                            <img src="{{ $pengaturan['logo_url'] ?? '' }}" alt="" width="64" height="64"
                                data-preview-logo @if (empty($pengaturan['logo_url'])) hidden @endif>
                            <span data-preview-logo-fallback @if (! empty($pengaturan['logo_url'])) hidden @endif>
                                <x-lucide-landmark class="w-7 h-7" aria-hidden="true" />
                            </span>
                        </div>

                        <div class="flex-1 min-w-[14rem] flex flex-col gap-2">
                            <label for="logo" class="font-label text-label-lg text-on-surface">Unggah logo baru</label>
                            <input id="logo" name="logo" type="file" accept="image/jpeg,image/png,image/webp"
                                class="block w-full text-body-md text-on-surface file:mr-3 file:min-h-11 file:px-4 file:rounded-md file:border-0 file:bg-primary-container file:text-on-primary-container file:font-label file:text-label-lg hover:file:bg-secondary"
                                aria-describedby="logo-helper logo-error">
                            <p id="logo-helper" class="font-body text-body-sm text-on-surface-variant">
                                Opsional. Biarkan kosong bila tidak mengganti logo.
                            </p>
                            <p id="logo-error" class="font-body text-body-sm text-error font-medium"
                                data-error-for="logo" hidden></p>

                            @if (! empty($pengaturan['logo_url']))
                                <label class="inline-flex items-center gap-2 min-h-11 font-body text-body-md text-on-surface">
                                    <input type="checkbox" name="hapus_logo" value="1" class="w-5 h-5 accent-[var(--color-primary)]"
                                        data-hapus-logo>
                                    <span>Hapus logo saat ini</span>
                                </label>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap justify-end gap-3 pt-5 border-t border-outline-variant">
                    <x-button variant="secondary" icon="rotate-ccw" type="reset">Atur Ulang</x-button>
                    <x-button type="submit" icon="check" data-loading-text="Menyimpan…">Simpan Pengaturan</x-button>
                </div>
            </form>

            <aside class="ds-card p-5 flex flex-col gap-4 xl:sticky xl:top-24">
                <h2 class="font-title text-title-lg text-on-surface">Pratinjau Tampilan</h2>

                <div class="rounded-xl bg-primary p-4 flex items-center gap-3 text-on-primary">
                    <span class="pengaturan-logo-box pengaturan-logo-box--brand" aria-hidden="true">
                        <img src="{{ $pengaturan['logo_url'] ?? '' }}" alt="" width="40" height="40"
                            data-preview-logo @if (empty($pengaturan['logo_url'])) hidden @endif>
                        <span data-preview-logo-fallback @if (! empty($pengaturan['logo_url'])) hidden @endif>
                            <x-lucide-landmark class="w-5 h-5" aria-hidden="true" />
                        </span>
                    </span>
                    <span class="min-w-0">
                        <span class="block font-headline text-title-md text-on-primary truncate" data-preview-nama-teks>
                            {{ $pengaturan['nama_aplikasi'] }}
                        </span>
                        <span class="block font-label text-label-md text-secondary truncate" data-preview-instansi-teks>
                            {{ $pengaturan['nama_instansi'] }}
                        </span>
                    </span>
                </div>

                <p class="font-body text-body-md text-on-surface-variant" data-preview-deskripsi-teks>
                    {{ $pengaturan['deskripsi_singkat'] ?: 'Deskripsi singkat aplikasi akan tampil di sini.' }}
                </p>
                <p class="font-body text-body-sm text-on-surface-variant">
                    Perubahan berlaku setelah disimpan dan halaman dimuat ulang.
                </p>
            </aside>
        </div>
    </section>
@endsection

@section('style')
    <link rel="stylesheet" href="{{ asset_v('css/pengaturan/index.css') }}">
@endsection

@section('script')
    <script src="{{ asset_v('js/pengaturan/index.js') }}"></script>
@endsection
