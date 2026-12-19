@extends('layouts.template')

@section('content')
    <section class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto flex flex-col gap-6"
        data-target-formula-page
        data-url-show="{{ route('iku.daftar.show', ['iku' => '__ID__']) }}"
        data-url-simulasi="{{ route('iku.daftar.simulasi', ['iku' => '__ID__']) }}"
        data-tahun="{{ $tahun->tahun }}">

        <header class="flex flex-col gap-2">
            <nav aria-label="Lokasi halaman">
                <ol class="flex flex-wrap items-center gap-2 font-body text-body-sm text-on-surface-variant">
                    <li><a href="{{ route('dashboard') }}" class="underline-offset-4 hover:underline">Dashboard</a></li>
                    <li aria-hidden="true">/</li>
                    <li><a href="{{ route('iku.daftar.index') }}" class="underline-offset-4 hover:underline">Indikator Kinerja Utama</a></li>
                    <li aria-hidden="true">/</li>
                    <li aria-current="page" class="text-on-surface font-medium">Target &amp; Formula IKU</li>
                </ol>
            </nav>
            <p class="font-label text-label-md font-semibold uppercase tracking-wide text-primary">
                SPESIFIKASI TEKNIS &amp; TRAYEKTORI RENSTRA
            </p>
            <h1 class="font-headline text-headline-lg text-on-surface text-balance">
                Target &amp; Formula Perhitungan IKU {{ $tahun->tahun }}
            </h1>
        </header>

        <div class="tf-layout">
            <aside class="ds-card p-4 sm:p-5 flex flex-col gap-4 min-w-0">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="font-title text-title-lg text-on-surface">Daftar IKU</h2>
                    <span class="ds-badge ds-badge-primary">{{ count($daftar) }} IKU</span>
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="cari-iku" class="font-label text-label-md text-on-surface-variant">Cari IKU</label>
                    <input id="cari-iku" type="search" autocomplete="off" placeholder="Cari kode atau indikator…"
                        class="ds-input" data-filter-iku aria-describedby="cari-iku-helper">
                    <p id="cari-iku-helper" class="font-body text-body-sm text-on-surface-variant">Ketik untuk menyaring daftar.</p>
                </div>

                <div class="tf-list" data-iku-list>
                    @forelse ($daftar as $item)
                        @php
                            $target = $item['target'];
                            $targetTeks = $target === null || $target === ''
                                ? '–'
                                : \Illuminate\Support\Number::format((float) $target, maxPrecision: 4, locale: 'id');
                        @endphp
                        <button type="button" class="iku-pick" data-iku-item data-id="{{ $item['id'] }}" aria-pressed="false">
                            <span class="flex flex-wrap items-start justify-between gap-x-2 gap-y-0.5">
                                <span class="iku-pick__kode font-mono text-mono-md text-primary font-semibold shrink-0 leading-snug">{{ $item['kode_iku'] }}</span>
                                <span class="text-right font-label text-label-md text-on-surface-variant tabular-nums whitespace-nowrap leading-snug">{{ $tahun->tahun }}: {{ $targetTeks }}</span>
                            </span>
                            <span class="iku-pick__indikator font-body text-body-md text-on-surface leading-snug">{{ $item['indikator'] }}</span>
                        </button>
                    @empty
                        <div class="p-4 rounded-lg border border-outline-variant bg-surface-container-low flex flex-col gap-2">
                            <p class="font-body text-body-md text-on-surface">Belum ada IKU untuk tahun anggaran {{ $tahun->tahun }}.</p>
                            <a href="{{ route('iku.daftar.index') }}"
                                class="font-label text-label-lg text-primary underline-offset-4 hover:underline min-h-11 inline-flex items-center">
                                Buka Daftar IKU
                            </a>
                        </div>
                    @endforelse
                </div>

                @if ($daftar !== [])
                    <p class="font-body text-body-sm text-on-surface-variant" data-list-empty hidden>
                        IKU tidak ditemukan. Coba kata kunci lain.
                    </p>
                @endif
            </aside>

            <div class="min-w-0" data-iku-panel>
                <div class="ds-card p-6 flex flex-col items-center justify-center text-center gap-3 min-h-[24rem]">
                    <span class="inline-flex items-center justify-center w-14 h-14 rounded-full bg-primary-container text-primary">
                        <x-lucide-calculator class="w-7 h-7" aria-hidden="true" />
                    </span>
                    <h2 class="font-title text-title-lg text-on-surface">Pilih IKU untuk melihat detail</h2>
                    <p class="font-body text-body-md text-on-surface-variant max-w-md">
                        Klik salah satu IKU di daftar sebelah kiri untuk melihat detail serta menghitung simulasi capaian.
                    </p>
                </div>
            </div>
        </div>
    </section>
@endsection

@section('style')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/katex@0.19.1/dist/katex.min.css"
        integrity="sha384-WwGtaC6ywCHxA5cstpj/3+xIZvTez8dq2IcBQaXRkenHZ7FVVq1ZROtURwfbtTlG" crossorigin="anonymous">
    <link rel="stylesheet" href="{{ asset_v('css/iku/formula.css') }}">
    <link rel="stylesheet" href="{{ asset_v('css/iku/target-formula.css') }}">
@endsection

@section('script')
    <script src="https://cdn.jsdelivr.net/npm/katex@0.19.1/dist/katex.min.js"
        integrity="sha384-a1WQdjRj162i159OYq041X6I4K8NenkrI09LlPmiHg0YOb7CR+wJOraXwK9abpnE" crossorigin="anonymous"></script>
    <script src="{{ asset_v('js/core/formula.js') }}"></script>
    <script src="{{ asset_v('js/iku/target-formula.js') }}"></script>
@endsection
