<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    @include('layouts.head')
    {{-- CSS khusus halaman: @section('style') <link rel="stylesheet" href="{{ asset_v('css/<modul>/<file>.css') }}"> @endsection --}}
    @yield('style')
</head>
<body data-flash-status="{{ session('status') }}"
    class="bg-surface text-on-surface font-body antialiased selection:bg-primary-container selection:text-on-primary-container">
    <a href="#konten-utama"
        class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[70] focus:px-4 focus:py-3 focus:rounded-md focus:bg-primary focus:text-on-primary">
        Langsung ke konten utama
    </a>

    <div class="min-h-screen flex bg-surface">
        <div id="mobile-backdrop" hidden class="fixed inset-0 z-40 bg-on-surface/40 lg:hidden"></div>

        @include('layouts.sidebar')

        <div class="flex-1 flex flex-col min-w-0 min-h-screen bg-gradient-to-b from-surface via-surface to-surface-container-low/70">
            @include('layouts.header')

            <main id="konten-utama" class="flex-1 flex flex-col" tabindex="-1">
                @yield('content')
            </main>
        </div>
    </div>

    @stack('modals')

    {{-- Library dari CDN: versi dikunci + integrity (SRI). Urutan penting: jQuery -> Select2 -> DataTables -> Responsive -> SweetAlert2. --}}
    <script src="https://cdn.jsdelivr.net/npm/jquery@4.1.0/dist/jquery.min.js"
        integrity="sha384-UGSi5euAzE1p4sK41+yKs3vtdPcidmaW6fY2NUITZkjIPyMVUUYB/BV4A5Oa8uu2" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.2.0/dist/js/select2.min.js"
        integrity="sha384-nEB/Xx8ti6PUiWx00gcjP9RyUQX/ppmeBceOxrjAGNtSlR0xeo046GmOnK0DOKJK" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/datatables.net@3.1.8/js/dataTables.min.js"
        integrity="sha384-db9oumPM423EegB6BjeUhpz9Z4frvJn1awTYn6d+g4tWBZR2yCZJapTLThWOLHCd" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/datatables.net-dt@3.1.8/js/dataTables.dataTables.min.js"
        integrity="sha384-H4zc+2soi+YcUQHEEQ9UHIqnrW0SIGyMrLkKwc+b3yJctlfzJVY8I9mG8Pp4iigI" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/datatables.net-responsive@4.1.1/js/dataTables.responsive.min.js"
        integrity="sha384-PQkuArYpt1S0q5TqF/LnSkmadKwFyLBnPgdKgxfzpZy+h8UOk/jF3895MC6ZbHof" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/datatables.net-responsive-dt@4.1.1/js/responsive.dataTables.min.js"
        integrity="sha384-xQ1IllGX/29oWvRn+RBc5Rp/CjeK6VkoaDUb6YPEHiQrbD0kQiVv4fQoJS2290HV" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.26.28/dist/sweetalert2.all.min.js"
        integrity="sha384-dBkkHCj71/ardnpAAutGl7bDkHoiAWtqr0+/eMoN90imydFo7Nb/eNmD/X6GvBzL" crossorigin="anonymous"></script>

    {{-- JS custom bersama (public/js/core): membentuk window.App. Urutan penting. --}}
    <script src="{{ asset_v('js/core/notify.js') }}"></script>
    <script src="{{ asset_v('js/core/ajax.js') }}"></script>
    <script src="{{ asset_v('js/core/format.js') }}"></script>
    <script src="{{ asset_v('js/core/modal.js') }}"></script>
    <script src="{{ asset_v('js/core/form.js') }}"></script>
    <script src="{{ asset_v('js/core/select.js') }}"></script>
    <script src="{{ asset_v('js/core/checklist.js') }}"></script>
    <script src="{{ asset_v('js/core/repeater.js') }}"></script>
    <script src="{{ asset_v('js/core/datatable.js') }}"></script>
    <script src="{{ asset_v('js/core/layout.js') }}"></script>

    {{-- JS khusus halaman: @section('script') <script src="{{ asset_v('js/<modul>/<file>.js') }}"></script> @endsection --}}
    @yield('script')
</body>
</html>
