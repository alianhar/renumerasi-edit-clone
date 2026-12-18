<?php

/*
|--------------------------------------------------------------------------
| Menu sidebar
|--------------------------------------------------------------------------
| Grup -> item. Item yang route-nya belum terdaftar tampil "Segera hadir" (nonaktif).
| Modul baru cukup mendaftarkan route dengan nama di bawah; menu otomatis aktif.
| icon = nama ikon Lucide (https://lucide.dev/icons), dirender <x-lucide-{icon} />.
| ability = Gate yang wajib lolos agar grup/item tampil.
*/

return [
    [
        'label' => null,
        'items' => [
            ['label' => 'Dashboard', 'icon' => 'layout-dashboard', 'route' => 'dashboard'],
        ],
    ],
    [
        'label' => 'Data Master',
        'ability' => 'admin',
        'items' => [
            ['label' => 'Tahun Anggaran', 'icon' => 'calendar-range', 'route' => 'master.tahun-anggaran.index'],
            ['label' => 'Unit Kerja', 'icon' => 'building-2', 'route' => 'master.unit-kerja.index'],
            ['label' => 'Jabatan', 'icon' => 'briefcase', 'route' => 'master.jabatan.index'],
            ['label' => 'Satuan', 'icon' => 'ruler', 'route' => 'master.satuan.index'],
            ['label' => 'Sumber Sistem', 'icon' => 'server', 'route' => 'master.sumber-sistem.index'],
            ['label' => 'Kelompok Indikator', 'icon' => 'layers', 'route' => 'master.kelompok-indikator.index'],
            ['label' => 'Sasaran Indikator', 'icon' => 'flag', 'route' => 'master.sasaran-indikator.index'],
        ],
    ],
    [
        'label' => 'Indikator Kinerja Utama',
        'ability' => 'admin',
        'items' => [
            ['label' => 'Daftar IKU', 'icon' => 'target', 'route' => 'iku.daftar.index'],
            ['label' => 'Katalog Kegiatan', 'icon' => 'list-checks', 'route' => 'iku.katalog.index'],
        ],
    ],
    [
        'label' => 'Indikator Kinerja Individu',
        'ability' => 'admin',
        'items' => [
            ['label' => 'Daftar IKI', 'icon' => 'award', 'route' => 'iki.index'],
            ['label' => 'Sifat Komponen', 'icon' => 'sliders-horizontal', 'route' => 'iki.sifat-komponen.index'],
        ],
    ],
    [
        'label' => 'Pengguna',
        'ability' => 'admin',
        'items' => [
            ['label' => 'Pengguna', 'icon' => 'users', 'route' => 'pengguna.index'],
            ['label' => 'Riwayat Aktivitas', 'icon' => 'history', 'route' => 'pengguna.aktivitas.index'],
        ],
    ],
];
