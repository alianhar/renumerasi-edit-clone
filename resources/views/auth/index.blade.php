@php
    $appName = $pengaturan['nama_aplikasi'] ?? config('app.name');
    $instansi = $pengaturan['nama_instansi'] ?? 'UIN Sumatera Utara Medan';
    $deskripsi = $pengaturan['deskripsi_singkat'] ?? 'Sistem informasi kinerja dan remunerasi perguruan tinggi.';
    $logoUrl = $pengaturan['logo_url'] ?? null;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Masuk — {{ $appName }}</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <script src="{{ asset_v('js/core/theme.js') }}"></script>
    @fonts
    <link rel="stylesheet" href="{{ asset_v('css/auth/style.css') }}">
    <link rel="stylesheet" href="{{ asset_v('css/core/theme.css') }}">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.26.28/dist/sweetalert2.all.min.js"
            integrity="sha384-dBkkHCj71/ardnpAAutGl7bDkHoiAWtqr0+/eMoN90imydFo7Nb/eNmD/X6GvBzL"
            crossorigin="anonymous" defer></script>
    <script src="{{ asset_v('js/auth/auth.js') }}" defer></script>
</head>
<body>
    <div class="auth">

        {{-- Panel merek --}}
        <aside class="brand">
            <div class="brand__logo">
                <div class="brand__mark" aria-hidden="true">
                    @if ($logoUrl)
                        <img src="{{ $logoUrl }}" alt="" width="24" height="24" loading="lazy">
                    @else
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18"/><path d="M5 21V7l7-4 7 4v14"/><path d="M9 21v-6h6v6"/></svg>
                    @endif
                </div>
                <div>
                    <p class="brand__name">{{ $appName }}</p>
                    <p class="brand__org">Sistem Remunerasi {{ $instansi }}</p>
                </div>
            </div>

            <div class="brand__body">
                <h2 class="brand__headline">Dari target sampai realisasi, kinerja Anda tercatat di sini.</h2>
                <p class="brand__lead">{{ $deskripsi ?: 'Susun SKP, laporkan realisasi, dan lihat hasil penilaian kinerja Anda dalam satu tempat.' }}</p>
            </div>

            <div class="brand__chart" aria-hidden="true">
                <svg class="chart" viewBox="0 0 580 300" focusable="false">
                    <defs>
                        <linearGradient id="chart-fill" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0" stop-color="#fff" stop-opacity="0.22"/>
                            <stop offset="1" stop-color="#fff" stop-opacity="0"/>
                        </linearGradient>
                    </defs>
                    <line class="chart__axis" x1="0" y1="280" x2="490" y2="280"/>
                    <line class="chart__target" x1="0" y1="236" x2="490" y2="100"/>
                    <path class="chart__area" d="M0 250 L70 238 L140 222 L210 196 L280 178 L350 142 L420 112 L490 78 L490 280 L0 280 Z"/>
                    <path class="chart__line" pathLength="1" d="M0 250 L70 238 L140 222 L210 196 L280 178 L350 142 L420 112 L490 78"/>
                    <circle class="chart__dot" cx="490" cy="78" r="7"/>
                    <text class="chart__label chart__label--actual" x="506" y="82">Realisasi</text>
                    <text class="chart__label chart__label--target" x="506" y="116">Target</text>
                </svg>
            </div>
        </aside>

        {{-- Panel form --}}
        <main class="panel">
            <div class="panel__main">
                <div class="login">
                    <h1 class="login__title">Masuk ke {{ $appName }}</h1>
                    <p class="login__hint">Gunakan username atau email akun Anda.</p>

                    {{-- Pesan dari server; ditampilkan lewat SweetAlert2 oleh auth.js --}}
                    <div id="auth-flash" hidden
                         data-errors="{{ json_encode($errors->all()) }}"
                         data-status="{{ session('status') }}"></div>

                    <form id="login-form" class="login__form" method="POST" action="{{ route('login.store') }}" novalidate>
                        @csrf

                        <div class="field">
                            <label class="field__label" for="login">Username atau email</label>
                            <div class="field__control">
                                <svg class="field__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                <input
                                    class="field__input"
                                    type="text"
                                    id="login"
                                    name="login"
                                    value="{{ old('login') }}"
                                    placeholder="Masukkan username atau email"
                                    autocomplete="username"
                                    autocapitalize="none"
                                    spellcheck="false"
                                    required
                                    autofocus
                                    @if ($errors->has('login')) aria-invalid="true" @endif
                                >
                            </div>
                        </div>

                        <div class="field">
                            <label class="field__label" for="password">Kata sandi</label>
                            <div class="field__control">
                                <svg class="field__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="11" x="3" y="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                <input
                                    class="field__input field__input--has-action"
                                    type="password"
                                    id="password"
                                    name="password"
                                    placeholder="Masukkan kata sandi"
                                    autocomplete="current-password"
                                    aria-describedby="caps-message"
                                    required
                                    @if ($errors->has('password')) aria-invalid="true" @endif
                                >
                                <button class="field__toggle" type="button" id="password-toggle" aria-label="Tampilkan kata sandi" aria-pressed="false">
                                    <svg class="icon-show" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                                    <svg class="icon-hide" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c6.5 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.53 13.53 0 0 0 2 12s3.5 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><path d="m2 2 20 20"/></svg>
                                </button>
                            </div>
                            <p class="field__message field__message--caps" id="caps-message" role="status" hidden>Caps Lock sedang aktif.</p>
                        </div>

                        <label class="remember">
                            <input class="remember__input" type="checkbox" name="remember" value="1" @checked(old('remember'))>
                            <span class="remember__box" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                            </span>
                            <span>Ingat saya di perangkat ini</span>
                        </label>

                        <button class="btn" type="submit" id="login-submit">
                            <span class="btn__spinner" aria-hidden="true"></span>
                            <span class="btn__label">Masuk</span>
                        </button>
                    </form>

                    <p class="login__help">Lupa kata sandi atau akun belum aktif? Hubungi admin kepegawaian unit kerja Anda.</p>
                </div>
            </div>

            <p class="panel__footer">&copy; {{ date('Y') }} {{ $instansi }}</p>
        </main>

    </div>
</body>
</html>
