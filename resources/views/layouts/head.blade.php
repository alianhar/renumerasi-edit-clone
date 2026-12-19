<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="color-scheme" content="light dark">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="description" content="{{ $pengaturan['deskripsi_singkat'] ?? '' }}">
<title>{{ $pageTitle ?? 'Dashboard' }} — {{ $pengaturan['nama_aplikasi'] ?? config('app.name') }}</title>
<link rel="icon" href="{{ asset('favicon.ico') }}">
<script src="{{ asset_v('js/core/theme.js') }}"></script>
@fonts
{{-- Tailwind (token & utilitas) di-build Vite. --}}
@vite(['resources/css/app.css'])

{{-- Library dari CDN: versi dikunci + integrity (SRI). Ubah versi = hitung ulang hash (SECURITY.md §4). --}}
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.2.0/dist/css/select2.min.css"
    integrity="sha384-LWAqW4PhB7ibZqsZXHttYN2giUJeGsKbCCr1oxiArX66v8BqGtJA53FENmvac1Di" crossorigin="anonymous">

{{-- CSS DataTables dimuat hanya di halaman yang memakai <x-table-shell>. --}}
@stack('table_styles')

{{-- CSS custom bersama (public/css/core). --}}
<link rel="stylesheet" href="{{ asset_v('css/core/theme.css') }}">
<link rel="stylesheet" href="{{ asset_v('css/core/modal.css') }}">
<link rel="stylesheet" href="{{ asset_v('css/core/sweetalert.css') }}">
<link rel="stylesheet" href="{{ asset_v('css/core/select.css') }}">
<link rel="stylesheet" href="{{ asset_v('css/core/sidebar.css') }}">
<link rel="stylesheet" href="{{ asset_v('css/core/header.css') }}">
