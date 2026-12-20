@extends('layouts.template')

@section('content')
    <section class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto flex flex-col gap-6"
        data-unor-page
        data-url-data="{{ route('kepegawaian.unor.data') }}"
        data-url-tree="{{ route('kepegawaian.unor.tree') }}"
        data-url-store="{{ route('kepegawaian.unor.store') }}"
        data-url-item="{{ route('kepegawaian.unor.update', ['unor' => '__ID__']) }}">

        <x-page-header title="UNOR (Unit Organisasi)"
            description="Kelola struktur organisasi berbasis parent_id dan lihat bagan pohon organisasi secara langsung."
            :breadcrumbs="[['label' => 'Data Master'], ['label' => 'UNOR']]">
            <x-slot:actions>
                <x-button variant="secondary" icon="git-branch" data-action="open-tree">Lihat Bagan Org Chart</x-button>
                <x-button icon="plus" data-action="create">Tambah UNOR</x-button>
            </x-slot:actions>
        </x-page-header>

        <x-table-shell id="tabel-unor" caption="Daftar Unit Organisasi (UNOR)">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Unit Organisasi</th>
                    <th>Tingkat &amp; Jenis</th>
                    <th>UNOR Induk</th>
                    <th>Pegawai</th>
                    <th>Aksi</th>
                </tr>
            </thead>
        </x-table-shell>
    </section>
@endsection

@push('modals')
    <x-modal id="modal-unor" title="Tambah UNOR" size="md">
        <form novalidate data-form-unor>
            <div class="ds-modal__body flex flex-col gap-4">
                <p class="hidden px-4 py-3 rounded-md bg-error-container text-on-error-container text-body-md" role="alert" data-form-error></p>
                <input type="hidden" name="updated_at">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-form.field name="kode" label="Kode UNOR" required>
                        <input id="kode" name="kode" type="text" maxlength="30" required placeholder="0250401001" class="ds-input font-mono">
                    </x-form.field>
                    <x-form.field name="level" label="Level Hierarki" required>
                        <input id="level" name="level" type="number" min="1" max="10" required value="4" class="ds-input font-mono">
                    </x-form.field>
                </div>
                <x-form.field name="nama" label="Nama Unit Organisasi" required>
                    <input id="nama" name="nama" type="text" maxlength="200" required placeholder="Contoh: Subbagian Perencanaan dan Keuangan" class="ds-input">
                </x-form.field>
                <x-form.field name="jenis_unor" label="Jenis UNOR" required>
                    <input id="jenis_unor" name="jenis_unor" type="text" maxlength="80" required placeholder="Contoh: Instansi Induk / Satker Induk / Eselon II / Unit Kerja" class="ds-input">
                </x-form.field>
                <x-form.field name="parent_id" label="UNOR Induk (Parent)"
                    helper="Pilihan induk mengikuti level hierarki: level 2 hanya menampilkan UNOR level 1, level 4 hanya UNOR level 3.">
                    <select id="parent_id" name="parent_id" class="ds-input"
                        aria-describedby="parent_id-helper parent_id-error">
                        <option value="">— Tidak ada (Akar) —</option>
                        @foreach ($opsiParent as $p)
                            <option value="{{ $p->id }}" data-level="{{ $p->level }}">[Lv.{{ $p->level }}] {{ $p->kode }} — {{ $p->nama }}</option>
                        @endforeach
                    </select>
                </x-form.field>
            </div>
            <div class="ds-modal__footer">
                <x-button variant="secondary" data-modal-close>Batal</x-button>
                <x-button type="submit" icon="check" data-loading-text="Menyimpan…">Simpan UNOR</x-button>
            </div>
        </form>
    </x-modal>

    <x-modal id="modal-unor-tree" title="Bagan Struktur Organisasi (UNOR)" size="xl">
        <div class="ds-modal__body flex flex-col gap-3">
            <p class="text-body-sm text-on-surface-variant">Pohon organisasi otomatis dirakit dari relasi <code class="font-mono">parent_id</code>. Gunakan toolbar untuk zoom, geser, dan buka-tutup cabang.</p>
            <div id="unor-org-chart" class="w-full h-[520px] rounded-xl border border-outline-variant bg-surface overflow-hidden flex items-center justify-center">
                <span class="text-body-md text-on-surface-variant">Memuat bagan UNOR…</span>
            </div>
        </div>
        <div class="ds-modal__footer">
            <x-button variant="secondary" data-modal-close>Tutup</x-button>
        </div>
    </x-modal>
@endpush

@section('script')
    <script src="https://cdn.jsdelivr.net/npm/apextree@1.6.1/apextree.min.js"
        integrity="sha384-fR+uu9zqX9QBY3OOkhftI2p1hajVtIbA3kkOfa8nbDp4wf3krQ5HFJcrwMwDC9o4" crossorigin="anonymous"></script>
    <script src="{{ asset_v('js/kepegawaian/unor.js') }}"></script>
@endsection
