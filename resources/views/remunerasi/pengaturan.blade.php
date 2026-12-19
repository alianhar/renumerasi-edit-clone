@extends('layouts.template')

@section('content')
    <section class="flex-1 p-4 sm:p-6 lg:p-8 max-w-4xl w-full mx-auto flex flex-col gap-6"
        data-app-setting-page
        data-url-item="{{ route('remunerasi.pengaturan.update', ['appSetting' => $setting->id]) }}"
        data-updated-at="{{ $setting->updated_at?->toJSON() }}">

        <x-page-header title="Pengaturan Remunerasi"
            description="Atur nilai PIR dan batas skor IKI yang menjadi dasar semua simulasi."
            :breadcrumbs="[['label' => 'Remunerasi'], ['label' => 'Pengaturan']]">
            <x-slot:actions>
                <x-button icon="pencil" data-action="edit-setting">Ubah Pengaturan</x-button>
            </x-slot:actions>
        </x-page-header>

        <article class="ds-card p-5 flex flex-col gap-4">
            <h2 class="font-title text-title-md text-on-surface">Pengaturan yang digunakan</h2>
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <dt class="font-label text-label-md text-on-surface-variant">Price Index Rupiah (PIR)</dt>
                    <dd class="font-mono text-title-md text-on-surface tabular-nums" data-current-pir>
                        {{ $setting->pir !== null ? number_format((float) $setting->pir, 4, ',', '.') : 'Belum diatur' }}
                    </dd>
                </div>
                <div>
                    <dt class="font-label text-label-md text-on-surface-variant">Plafon skor IKI untuk P2</dt>
                    <dd class="font-mono text-title-md text-on-surface tabular-nums" data-current-plafon>
                        {{ number_format((float) $setting->p2_plafon_persen, 2, ',', '.') }}%
                    </dd>
                </div>
            </dl>
            <p class="font-body text-body-md text-on-surface-variant">
                P1 dihitung 30% dari JV × PIR. P2 dihitung 70% dari dasar remunerasi dikalikan skor IKI per 100. Plafon membatasi skor IKI yang diperhitungkan.
                Nilai plafon tidak dapat melebihi 200%.
            </p>
        </article>
    </section>
@endsection

@push('modals')
    <x-modal id="modal-app-setting" title="Ubah Pengaturan Remunerasi" size="md">
        <form novalidate data-form-app-setting>
            <div class="ds-modal__body flex flex-col gap-5">
                <p class="hidden px-4 py-3 rounded-md bg-error-container text-on-error-container font-body text-body-md"
                    role="alert" data-form-error></p>
                <input type="hidden" name="updated_at" value="{{ $setting->updated_at?->toJSON() }}">
                <x-form.field name="pir" label="Price Index Rupiah (PIR)" required
                    helper="Nilai PIR global, tidak terikat tahun anggaran; maksimal 100.000.">
                    <input id="pir" name="pir" type="number" min="0.0001" max="100000" step="0.0001" required
                        value="{{ $setting->pir }}" class="ds-input" aria-describedby="pir-helper pir-error">
                </x-form.field>
                <x-form.field name="p2_plafon_persen" label="Plafon skor IKI untuk P2 (%)" required
                    helper="Skor tertinggi yang diperhitungkan untuk P2. Maksimal 200%.">
                    <input id="p2_plafon_persen" name="p2_plafon_persen" type="number" min="0.01" max="200"
                        step="0.01" required value="{{ $setting->p2_plafon_persen }}"
                        class="ds-input" aria-describedby="p2_plafon_persen-helper p2_plafon_persen-error">
                </x-form.field>
            </div>
            <div class="ds-modal__footer">
                <x-button variant="secondary" data-modal-close>Batal</x-button>
                <x-button type="submit" icon="check" data-loading-text="Menyimpan…">Simpan Pengaturan</x-button>
            </div>
        </form>
    </x-modal>
@endpush

@section('script')
    <script src="{{ asset_v('js/remunerasi/pengaturan.js') }}"></script>
@endsection
