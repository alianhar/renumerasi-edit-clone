<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') — {{ config('app.name') }}</title>
    @fonts
    @vite(['resources/css/app.css'])
</head>
<body class="bg-surface text-on-surface font-body antialiased">
    <main class="min-h-screen flex items-center justify-center p-6">
        <div class="ds-card max-w-lg w-full p-8 flex flex-col gap-4 text-center items-center">
            <span class="font-mono text-mono-md text-on-surface-variant">Kode @yield('code')</span>
            <h1 class="font-headline text-headline-lg text-on-surface">@yield('title')</h1>
            <p class="font-body text-body-lg text-on-surface-variant text-pretty">@yield('message')</p>
            <div class="flex flex-wrap justify-center gap-3 pt-2">
                <a href="{{ url()->previous() }}"
                    class="inline-flex items-center justify-center min-h-12 px-5 rounded-md border border-surface-container-high text-on-surface font-label text-label-lg hover:bg-surface-container-low">
                    Kembali
                </a>
                <a href="{{ auth()->check() ? route('dashboard') : route('login') }}"
                    class="inline-flex items-center justify-center min-h-12 px-5 rounded-md bg-primary text-on-primary font-label text-label-lg hover:bg-on-primary-container">
                    {{ auth()->check() ? 'Ke Dashboard' : 'Ke Halaman Masuk' }}
                </a>
            </div>
        </div>
    </main>
</body>
</html>
