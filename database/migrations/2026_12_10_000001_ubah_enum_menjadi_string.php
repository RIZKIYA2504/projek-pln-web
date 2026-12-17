<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Mengganti kolom ENUM menjadi VARCHAR biasa.
 *
 * Alasan: ENUM mengikat aplikasi ke MySQL (ALTER ... MODIFY) dan menambah nilai baru (mis. role baru)
 * butuh migrasi khusus. Nilai yang boleh tetap dijaga oleh validasi aplikasi (Rule::in / konstanta model).
 * Data tidak berubah. Memakai Schema builder sehingga jalan di MySQL/MariaDB maupun SQLite.
 */
return new class extends Migration
{
    /** tabel => [kolom => [panjang, default (null = tanpa default)]] */
    private const KOLOM = [
        'users'                  => ['role' => [30, 'peserta'], 'status' => [30, null]],
        'pendaftarans'           => ['status' => [30, 'draft']],
        'pengajuan_izins'        => ['jenis' => [30, null]],
        'pengumumans'            => ['jenis' => [30, 'info']],
        'kartu_akses'            => ['status' => [30, 'aktif']],
        'kartu_akses_pengajuans' => ['jenis' => [30, 'baru'], 'status' => [30, 'diajukan']],
    ];

    public function up(): void
    {
        foreach (self::KOLOM as $tabel => $kolom) {
            if (! Schema::hasTable($tabel)) {
                continue;
            }

            Schema::table($tabel, function (Blueprint $t) use ($tabel, $kolom) {
                foreach ($kolom as $nama => [$panjang, $default]) {
                    if (! Schema::hasColumn($tabel, $nama)) {
                        continue;
                    }

                    $def = $t->string($nama, $panjang);
                    if ($default !== null) {
                        $def->default($default);
                    }
                    $def->change();
                }
            });
        }
    }

    public function down(): void
    {
        // Sengaja kosong: kembali ke ENUM tidak diperlukan, dan VARCHAR tetap kompatibel dengan data lama.
    }
};
