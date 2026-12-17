<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sertifikat sekarang dicetak lengkap oleh sistem di atas desain kop (logo, judul, "Diberikan kepada"):
 * nama peserta, masa magang, hasil, tanggal unduh, jabatan dan nama Senior Manajer bidang.
 *  - bidang.nama_senior_manajer      : nama Senior Manajer yang tanda tangan untuk bidang itu.
 *  - sertifikat_templates.pos_isi    : posisi vertikal kalimat "Telah melaksanakan..." (% dari atas).
 *  - sertifikat_templates.pos_ttd    : posisi vertikal blok tanggal + tanda tangan (% dari atas).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('bidang') && ! Schema::hasColumn('bidang', 'nama_senior_manajer')) {
            Schema::table('bidang', function (Blueprint $table) {
                $table->string('nama_senior_manajer', 100)->nullable()->after('keterangan');
            });
        }

        if (Schema::hasTable('sertifikat_templates')) {
            Schema::table('sertifikat_templates', function (Blueprint $table) {
                if (! Schema::hasColumn('sertifikat_templates', 'pos_isi')) {
                    $table->decimal('pos_isi', 5, 2)->default(58);
                }
                if (! Schema::hasColumn('sertifikat_templates', 'pos_ttd')) {
                    $table->decimal('pos_ttd', 5, 2)->default(71);
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('bidang', 'nama_senior_manajer')) {
            Schema::table('bidang', fn (Blueprint $t) => $t->dropColumn('nama_senior_manajer'));
        }

        Schema::table('sertifikat_templates', function (Blueprint $table) {
            foreach (['pos_isi', 'pos_ttd'] as $kolom) {
                if (Schema::hasColumn('sertifikat_templates', $kolom)) {
                    $table->dropColumn($kolom);
                }
            }
        });
    }
};
