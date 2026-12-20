<?php

namespace App\Enums;

/**
 * Nilai klasifikasi jabatan yang dipilih admin pada master jabatan (opsional).
 */
enum KlasifikasiJabatan: string
{
    case Struktural = 'STRUKTURAL';
    case Fungsional = 'FUNGSIONAL';
}
