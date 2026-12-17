<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Menonaktifkan akun peserta magang yang masa magangnya sudah selesai lebih dari N hari.
 * Data tidak dihapus; admin bisa mengaktifkan lagi lewat menu Kelola Akun.
 *
 *   php artisan akun:nonaktifkan-selesai              (default sesuai konstanta HARI)
 *   php artisan akun:nonaktifkan-selesai --hari=60
 *   php artisan akun:nonaktifkan-selesai --dry-run    (hanya menampilkan, tidak mengubah)
 */
class NonaktifkanAkunSelesai extends Command
{
    /** Akun masih aktif sekian hari sejak magang selesai, lalu dinonaktifkan. Dipakai juga oleh notifikasi peserta. */
    public const HARI = 30;

    protected $signature = 'akun:nonaktifkan-selesai
                            {--hari= : Jumlah hari sejak tanggal selesai magang (default: konstanta HARI)}
                            {--dry-run : Tampilkan akun yang akan dinonaktifkan tanpa mengubah apa pun}';

    protected $description = 'Nonaktifkan akun peserta magang yang masa magangnya sudah selesai lebih dari N hari';

    public function handle(): int
    {
        $hari  = max(1, (int) ($this->option('hari') ?: self::HARI));
        $batas = now('Asia/Jakarta')->startOfDay()->subDays($hari)->toDateString();

        $akun = User::query()
            ->where('role', 'magang')
            ->where('status', 'active')
            ->whereExists(fn ($q) => $q->select(DB::raw(1))->from('profil_magang as p')
                ->whereColumn('p.user_id', 'users.id')
                ->whereNotNull('p.tgl_selesai')
                ->whereDate('p.tgl_selesai', '<', $batas))
            ->get();

        if ($akun->isEmpty()) {
            $this->info("Tidak ada akun yang perlu dinonaktifkan (selesai magang sebelum {$batas}).");

            return self::SUCCESS;
        }

        foreach ($akun as $u) {
            if ($this->option('dry-run')) {
                $this->line("[dry-run] {$u->name} <{$u->email}>");

                continue;
            }

            $u->update(['status' => 'nonaktif']);

            ActivityLog::catat(
                'akun_nonaktif',
                "Akun peserta dinonaktifkan otomatis (magang selesai > {$hari} hari): {$u->name} <{$u->email}>",
                'Akun',
                $u
            );
        }

        $this->info(($this->option('dry-run') ? 'Akan dinonaktifkan: ' : 'Dinonaktifkan: ').$akun->count().' akun.');

        return self::SUCCESS;
    }
}
