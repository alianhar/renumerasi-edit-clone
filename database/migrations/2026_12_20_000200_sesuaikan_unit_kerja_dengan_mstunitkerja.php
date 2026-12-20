<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menyesuaikan unit_kerja dengan struktur simpra.mstunitkerja
     * (sub_komponen, nama_unit, nip, namapejabat, alamat, jabatan), tetap memakai
     * konvensi Laravel: UUID primary key, timestamps, dan soft delete.
     */
    public function up(): void
    {
        Schema::table('unit_kerja', function (Blueprint $table) {
            $table->dropUnique(['kode_unit']);
        });

        Schema::table('unit_kerja', function (Blueprint $table) {
            $table->string('sub_komponen', 4)->nullable()->after('id');
            $table->string('nama_unit', 100)->nullable()->change();
            $table->string('nip', 50)->nullable()->after('nama_unit');
            $table->string('namapejabat', 100)->nullable()->after('nip');
            $table->string('alamat', 200)->nullable()->after('namapejabat');
            $table->string('jabatan', 50)->nullable()->after('alamat');
        });

        // Pertahankan makna kode lama pada data yang sudah ada sebelum kode_unit dihapus.
        $petaKode = [
            'FAK-PASCA' => 'FPSC',
            'BIRO-AUPK' => 'AUPK',
            'TIM-KEU' => 'TKEU',
            'BIRO-AAKK' => 'AAKK',
            'LP2M' => 'LP2M',
            'BAG-AKD' => 'BAKD',
            'UPT-PERPUS' => 'PERP',
            'HUMAS' => 'HUMS',
            'PUSTIPADA' => 'PUST',
            'BMN' => 'BMN',
            'PLI' => 'PLI',
            'TIM-SDM' => 'TSDM',
            'PUSBANGNIS' => 'PSBG',
            'TIM-ORTALA' => 'TORL',
            'PUSBA' => 'PSBA',
            'TIM-REN' => 'TREN',
            'SPI' => 'SPI',
            'TU' => 'TU',
        ];

        DB::table('unit_kerja')
            ->select(['id', 'kode_unit'])
            ->orderBy('id')
            ->get()
            ->each(function (object $baris) use ($petaKode): void {
                $kode = (string) ($baris->kode_unit ?? '');
                if ($kode === '') {
                    return;
                }
                DB::table('unit_kerja')
                    ->where('id', $baris->id)
                    ->update(['sub_komponen' => $petaKode[$kode] ?? substr($kode, 0, 4)]);
            });

        Schema::table('unit_kerja', function (Blueprint $table) {
            $table->dropColumn('kode_unit');
        });
    }

    public function down(): void
    {
        Schema::table('unit_kerja', function (Blueprint $table) {
            $table->string('kode_unit', 30)->nullable()->after('id');
            $table->string('nama_unit', 150)->nullable()->change();
        });

        DB::table('unit_kerja')
            ->select(['id', 'sub_komponen'])
            ->orderBy('id')
            ->get()
            ->each(function (object $baris): void {
                DB::table('unit_kerja')
                    ->where('id', $baris->id)
                    ->update(['kode_unit' => $baris->sub_komponen]);
            });

        Schema::table('unit_kerja', function (Blueprint $table) {
            $table->dropColumn(['sub_komponen', 'nip', 'namapejabat', 'alamat', 'jabatan']);
            $table->unique('kode_unit');
        });
    }
};
