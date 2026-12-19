<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="color-scheme" content="light">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ $pageTitle ?? 'Dashboard' }} — {{ config('app.name') }}</title>
<link rel="icon" href="{{ asset('favicon.ico') }}">
@fonts
{{-- Tailwind (token & utilitas) di-build Vite. --}}
@vite(['resources/css/app.css'])

{{-- Library dari CDN: versi dikunci + integrity (SRI). Ubah versi = hitung ulang hash (SECURITY.md §4). --}}
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/datatables.net-dt@3.1.8/css/dataTables.dataTables.min.css"
    integrity="sha384-IkYzSBi8dm4Cg6IWFobByqhtleZ+PI1q8HYZXz9QgfRw+9LiJ3uVKcGDIWZFa+0k" crossorigin="anonymous">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/datatables.net-responsive-dt@4.1.1/css/responsive.dataTables.min.css"
    integrity="sha384-rD9iFEGdmnGBfe9oe/nZnuBTF91n27kh4fXP+vDi05QaEVQ/nLvsSmFIjeYbNJYS" crossorigin="anonymous">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.2.0/dist/css/select2.min.css"
    integrity="sha384-LWAqW4PhB7ibZqsZXHttYN2giUJeGsKbCCr1oxiArX66v8BqGtJA53FENmvac1Di" crossorigin="anonymous">

{{-- CSS custom bersama (public/css/core). --}}
<link rel="stylesheet" href="{{ asset_v('css/core/modal.css') }}">
<link rel="stylesheet" href="{{ asset_v('css/core/datatables.css') }}">
<link rel="stylesheet" href="{{ asset_v('css/core/sweetalert.css') }}">
<link rel="stylesheet" href="{{ asset_v('css/core/select.css') }}">
