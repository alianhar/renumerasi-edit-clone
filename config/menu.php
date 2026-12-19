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
            ['label' => 'Golongan Pangkat', 'icon' => 'layers-3', 'route' => 'master.golongan-pangkat.index'],
            ['label' => 'Satuan', 'icon' => 'ruler', 'route' => 'master.satuan.index'],
            ['label' => 'Sumber Sistem', 'icon' => 'server', 'route' => 'master.sumber-sistem.index'],
            ['label' => 'Kelompok Indikator', 'icon' => 'layers', 'route' => 'master.kelompok-indikator.index'],
            ['label' => 'Sasaran Indikator', 'icon' => 'flag', 'route' => 'master.sasaran-indikator.index'],
            ['label' => 'Pangkat & Golongan', 'icon' => 'medal', 'route' => 'kepegawaian.pangkat.index'],
            ['label' => 'Jenis Kepegawaian', 'icon' => 'badge-check', 'route' => 'kepegawaian.jenis.index'],
            ['label' => 'Kategori Pegawai', 'icon' => 'user-cog', 'route' => 'kepegawaian.kategori.index'],
            ['label' => 'UNOR (Organisasi)', 'icon' => 'git-branch', 'route' => 'kepegawaian.unor.index'],
            ['label' => 'Data Pegawai', 'icon' => 'users-round', 'route' => 'kepegawaian.pegawai.index'],
        ],
    ],
    [
        'label' => 'Indikator Kinerja Utama',
        'ability' => 'admin',
        'items' => [
            ['label' => 'Daftar IKU', 'icon' => 'target', 'route' => 'iku.daftar.index'],
            ['label' => 'Target & Formula IKU', 'icon' => 'calculator', 'route' => 'iku.target-formula.index'],
            ['label' => 'Katalog Kegiatan', 'icon' => 'list-checks', 'route' => 'iku.katalog.index'],
        ],
    ],
    [
        'label' => 'Indikator Kinerja Individu',
        'ability' => 'admin',
        'items' => [
            [
                'label' => 'Daftar IKI',
                'icon' => 'award',
                'children' => [
                    ['label' => 'IKI Dosen', 'icon' => 'graduation-cap', 'route' => 'iki.dosen.index'],
                    ['label' => 'IKI Tendik', 'icon' => 'user-cog', 'route' => 'iki.tendik.index'],
                ],
            ],
            ['label' => 'Sifat Komponen', 'icon' => 'sliders-horizontal', 'route' => 'iki.sifat-komponen.index'],
        ],
    ],
    [
        'label' => 'Remunerasi',
        'ability' => 'admin',
        'items' => [
            ['label' => 'Pengaturan Remunerasi', 'icon' => 'settings-2', 'route' => 'remunerasi.pengaturan.index'],
            ['label' => 'Grade', 'icon' => 'layers-3', 'route' => 'remunerasi.grade.index'],
            ['label' => 'Rubrik Remunerasi', 'icon' => 'table-properties', 'route' => 'remunerasi.rubrik.index'],
            ['label' => 'Simulator Remunerasi', 'icon' => 'calculator', 'route' => 'remunerasi.simulator.index'],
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
