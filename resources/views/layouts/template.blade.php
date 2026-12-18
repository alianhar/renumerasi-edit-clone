<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
  @include('layouts.head')
  @stack('styles')
</head>
<body class="bg-surface text-on-surface font-body antialiased selection:bg-primary-container selection:text-on-primary-container">
  <div class="min-h-screen flex bg-surface">

    <div id="mobile-backdrop" hidden class="fixed inset-0 z-40 bg-on-surface/40 backdrop-blur-sm lg:hidden"></div>

    @include('layouts.sidebar')

    <!-- Main Column -->
    <div class="flex-1 flex flex-col min-w-0 min-h-screen bg-gradient-to-b from-surface via-surface to-surface-container-low/70">
      @include('layouts.header')

      <main class="flex-1 flex flex-col">
        @yield('content')
      </main>
    </div>
  </div>

  <!-- Slide-Over Detail Drawer (Lampiran 40 IKU) -->
  <aside id="iku-drawer" hidden class="fixed inset-y-0 right-0 z-50 w-full max-w-md bg-surface-container-lowest border-l border-outline-variant p-6 flex flex-col justify-between gap-6 overflow-y-auto shadow-2xl" aria-label="Panel Detail IKU">
    <div class="flex flex-col gap-5">
      <div class="flex items-start justify-between gap-3 pb-4 border-b border-outline-variant">
        <div>
          <span id="drawer-code" class="font-mono text-mono-md text-primary">IKU.UINSU.01</span>
          <h2 id="drawer-title" class="font-headline text-title-lg text-on-surface mt-1">Persentase Lulusan Bersertifikat Kompetensi / Profesi</h2>
        </div>
        <button id="close-drawer-btn" type="button" aria-label="Tutup panel detail" class="w-8 h-8 rounded border border-outline-variant flex items-center justify-center text-on-surface-variant hover:bg-surface-container-low shrink-0">
          <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"></path><path d="m6 6 12 12"></path></svg>
        </button>
      </div>

      <div class="flex flex-wrap items-center gap-2">
        <span id="drawer-group" class="font-label text-label-sm px-2.5 py-1 rounded-full bg-success-container text-on-success-container">Perkin Kemenag</span>
        <span id="drawer-satuan" class="font-label text-label-sm px-2.5 py-1 rounded-full bg-surface-container-low text-on-surface-variant">Satuan: %</span>
      </div>

      <div class="p-4 rounded-xl bg-surface-container-low border border-outline-variant flex flex-col gap-1">
        <span class="font-label text-label-sm text-on-surface-variant uppercase">Sasaran / Indikator Induk KONKIN</span>
        <p id="drawer-konkin" class="font-body text-body-md text-on-surface">Meningkatnya kualitas lulusan PTKI yang berdaya saing global</p>
      </div>

      <div class="grid grid-cols-2 gap-3">
        <div class="p-4 rounded-xl bg-surface-container-low border border-outline-variant">
          <span class="font-label text-label-sm text-on-surface-variant uppercase">Target Akhir 2029</span>
          <p id="drawer-target" class="font-headline text-headline-lg text-primary tabular-nums mt-1">85,0%</p>
        </div>
        <div class="p-4 rounded-xl bg-surface-container-low border border-outline-variant">
          <span class="font-label text-label-sm text-on-surface-variant uppercase">Penanggung Jawab</span>
          <p id="drawer-pic" class="font-title text-title-md text-on-surface mt-1">WR I / Dekan / LPM</p>
        </div>
      </div>
    </div>

    <div class="pt-4 border-t border-outline-variant flex items-center gap-3">
      <a href="#katalog-pekerjaan-iku" class="flex-1 text-center px-4 py-2.5 rounded bg-primary text-on-primary font-label text-label-lg hover:bg-on-primary-container">Lihat Matriks PIC</a>
      <button id="close-drawer-btn-2" type="button" class="px-4 py-2.5 rounded border border-outline-variant text-on-surface font-label text-label-lg hover:bg-surface-container-low">Tutup</button>
    </div>
  </aside>

  @stack('scripts')
</body>
</html>
