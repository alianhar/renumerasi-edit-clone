<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Mengembalikan struktur tabel unit_kerja ke skema aplikasi semula
     * (kode_unit, nama_unit). Daftar nama unit diambil dari Simpra melalui seeder.
     */
    public function up(): void
    {
        Schema::table('unit_kerja', function (Blueprint $table) {
            $table->string('kode_unit', 30)->nullable()->after('id');
            $table->string('nama_unit', 150)->nullable()->change();
        });

        $petaBalik = [
            'FPSC' => 'FAK-PASCA',
            'AUPK' => 'BIRO-AUPK',
            'TKEU' => 'TIM-KEU',
            'AAKK' => 'BIRO-AAKK',
            'LP2M' => 'LP2M',
            'BAKD' => 'BAG-AKD',
            'PERP' => 'UPT-PERPUS',
            'HUMS' => 'HUMAS',
            'PUST' => 'PUSTIPADA',
            'BMN' => 'BMN',
            'PLI' => 'PLI',
            'TSDM' => 'TIM-SDM',
            'PSBG' => 'PUSBANGNIS',
            'TORL' => 'TIM-ORTALA',
            'PSBA' => 'PUSBA',
            'TREN' => 'TIM-REN',
            'SPI' => 'SPI',
            'TU' => 'TU',
        ];

        DB::table('unit_kerja')
            ->select(['id', 'sub_komponen'])
            ->orderBy('id')
            ->get()
            ->each(function (object $baris) use ($petaBalik): void {
                $kode = (string) ($baris->sub_komponen ?? '');
                DB::table('unit_kerja')
                    ->where('id', $baris->id)
                    ->update(['kode_unit' => $petaBalik[$kode] ?? ($kode !== '' ? $kode : $baris->id)]);
            });

        Schema::table('unit_kerja', function (Blueprint $table) {
            $table->dropColumn(['sub_komponen', 'nip', 'namapejabat', 'alamat', 'jabatan']);
        });

        Schema::table('unit_kerja', function (Blueprint $table) {
            $table->string('kode_unit', 30)->nullable(false)->change();
            $table->string('nama_unit', 150)->nullable(false)->change();
            $table->unique('kode_unit');
        });
    }

    public function down(): void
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

        DB::table('unit_kerja')
            ->select(['id', 'kode_unit'])
            ->orderBy('id')
            ->get()
            ->each(function (object $baris): void {
                $kode = (string) ($baris->kode_unit ?? '');
                if ($kode !== '') {
                    DB::table('unit_kerja')
                        ->where('id', $baris->id)
                        ->update(['sub_komponen' => substr($kode, 0, 4)]);
                }
            });

        Schema::table('unit_kerja', function (Blueprint $table) {
            $table->dropColumn('kode_unit');
        });
    }
};
