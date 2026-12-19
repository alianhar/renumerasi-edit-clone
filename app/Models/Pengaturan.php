<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Pengaturan umum aplikasi (satu baris singleton).
 */
#[Table('pengaturan')]
#[Fillable(['nama_aplikasi', 'nama_instansi', 'deskripsi_singkat', 'logo_path'])]
class Pengaturan extends Model
{
    use HasUuids;
}
