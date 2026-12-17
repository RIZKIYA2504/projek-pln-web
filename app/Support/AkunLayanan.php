<?php

namespace App\Support;

use App\Models\ActivityLog;
use App\Models\PembimbingMagang;
use App\Models\Pendaftaran;
use App\Models\ProfilMagang;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Aturan akun yang dipakai bersama oleh Kelola Akun (tambah/ubah) dan Kelola Data (ubah/hapus),
 * supaya keduanya selalu sinkron: data mentor di pembimbing_magangs mengikuti akunnya, dan
 * pengarsipan menonaktifkan akun tanpa menghilangkan data, dan penghapusan permanen
 * (hanya akun yang sudah diarsipkan) membersihkan semua data serta berkas miliknya.
 */
class AkunLayanan
{
    /** Pesan bila mentor masih membimbing peserta, atau null bila aman diubah/dihapus. */
    public static function halanganMentor(User $user): ?string
    {
        if (! Schema::hasTable('pembimbing_magangs')) {
            return null;
        }

        $pembimbing = PembimbingMagang::cari($user);
        if (! $pembimbing) {
            return null;
        }

        $jumlah = Schema::hasTable('profil_magang')
            ? ProfilMagang::where('mentor_pembimbing_id', $pembimbing->id)->count()
            : 0;

        return $jumlah > 0
            ? "Mentor ini masih membimbing {$jumlah} peserta. Pindahkan pesertanya dulu lewat menu Penempatan & Mentor."
            : null;
    }

    /**
     * Samakan data mentor di pembimbing_magangs dengan akun setelah role/nama/email berubah.
     * Akun yang tidak lagi berrole mentor kehilangan baris pembimbingnya.
     */
    public static function sinkronMentor(User $user): void
    {
        if (! Schema::hasTable('pembimbing_magangs')) {
            return;
        }

        $pembimbing = PembimbingMagang::cari($user);
        if (! $pembimbing) {
            return;
        }

        if ($user->role === 'mentor') {
            $pembimbing->update(['name' => $user->name, 'email' => $user->email, 'user_id' => $user->id]);
        } else {
            $pembimbing->delete();
        }
    }

    /**
     * ARSIPKAN akun: dinonaktifkan (tidak bisa login) tetapi SEMUA data dan berkasnya tetap tersimpan
     * (absensi, logbook, nilai, laporan, sertifikat). Ini cara default "menghapus" akun; riwayatnya
     * tetap muncul di Riwayat Anak Magang dan akun bisa diaktifkan lagi lewat Kelola Akun.
     * Mengembalikan pesan galat bila tidak boleh diarsipkan, atau null bila berhasil.
     */
    public static function arsipkan(User $user): ?string
    {
        if ($user->role === 'superadmin') {
            return 'Akun superadmin tidak dapat diarsipkan.';
        }

        if ($pesan = self::halanganMentor($user)) {
            return $pesan;
        }

        if ($user->status === 'nonaktif') {
            return 'Akun ini sudah diarsipkan (nonaktif).';
        }

        $user->update(['status' => 'nonaktif']);

        ActivityLog::catat('akun_diarsipkan', "Akun diarsipkan (data tetap tersimpan): {$user->name} <{$user->email}>", 'Akun');

        return null;
    }

    /**
     * HAPUS PERMANEN akun beserta data dan berkasnya. Hanya untuk akun yang sudah diarsipkan. Mengembalikan pesan galat bila tidak boleh dihapus, atau null bila berhasil.
     */
    public static function hapus(User $user): ?string
    {
        if ($user->role === 'superadmin') {
            return 'Akun superadmin tidak dapat dihapus.';
        }

        if ($user->status !== 'nonaktif') {
            return 'Arsipkan akun dulu (nonaktif) sebelum menghapus permanen.';
        }

        if ($pesan = self::halanganMentor($user)) {
            return $pesan;
        }

        $pembimbing = Schema::hasTable('pembimbing_magangs') ? PembimbingMagang::cari($user) : null;

        // Kumpulkan path berkas milik akun sebelum barisnya terhapus (data DB ikut terhapus lewat FK cascade)
        $berkas = [];
        if ($user->pendaftaran) {
            foreach (array_keys(Pendaftaran::BERKAS) as $kunci) {
                $berkas[] = $user->pendaftaran->{"berkas_$kunci"};
            }
        }

        $berkas[] = $user->foto_profil;
        $berkas   = array_merge(
            $berkas,
            DB::table('pengajuan_izins')->where('user_id', $user->id)->pluck('bukti')->all(),
            DB::table('logbooks')->where('user_id', $user->id)->pluck('foto')->all(),
            DB::table('laporan_akhirs')->where('user_id', $user->id)->pluck('file_path')->all(),
        );

        $id = $user->id;

        DB::transaction(function () use ($user, $pembimbing) {
            if ($pembimbing) {
                $pembimbing->delete();
            }

            $user->delete();
        });

        // Bersihkan berkas yatim: path tercatat (termasuk lokasi lama) + seluruh folder akun di storage tunggal
        Berkas::hapus($berkas);
        Berkas::hapusSemuaMilik($id);

        return null;
    }
}
