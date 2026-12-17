<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Support\Ekspor;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Log aktivitas (khusus superadmin, lihat routes/web.php). */
class LogAktivitasController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'dari'   => 'nullable|date',
            'sampai' => 'nullable|date',
        ]);

        return view('admin.log-aktivitas.index', [
            'daftar'    => $this->query($request)->paginate(25)->withQueryString(),
            'aksiList'  => ActivityLog::query()->distinct()->orderBy('aksi')->pluck('aksi'),
            'modulList' => ActivityLog::query()->whereNotNull('modul')->distinct()->orderBy('modul')->pluck('modul'),
            'total'     => ActivityLog::count(),
            'tertua'    => ActivityLog::min('created_at'),
        ]);
    }

    /** Unduh hasil filter saat ini sebagai CSV (maksimal 5.000 baris terbaru). */
    /** Unduh Excel / PDF hasil filter saat ini (maksimal 5.000 baris terbaru). */
    public function csv(Request $request)
    {
        $request->validate(['dari' => 'nullable|date', 'sampai' => 'nullable|date']);

        $data = [];

        foreach ($this->query($request)->limit(5000)->cursor() as $log) {
            $data[] = [
                $log->created_at?->format('d/m/Y H:i:s'),
                $log->user_nama ?: 'Sistem / tamu',
                $log->role,
                $log->aksi,
                $log->modul,
                $log->deskripsi,
                $log->ip_address,
            ];
        }

        return Ekspor::unduh($request, 'log-aktivitas', 'Log Aktivitas Sistem',
            ['Waktu', 'Pengguna', 'Role', 'Aksi', 'Modul', 'Deskripsi', 'IP'],
            $data,
            [
                'info' => [
                    'Pencarian' => trim((string) $request->query('q', '')),
                    'Dari'      => $request->query('dari') ? Carbon::parse($request->query('dari'))->format('d/m/Y') : null,
                    'Sampai'    => $request->query('sampai') ? Carbon::parse($request->query('sampai'))->format('d/m/Y') : null,
                    'Catatan'   => 'Maksimal 5.000 baris terbaru.',
                ],
                'rata' => ['c', 'l', 'c', 'c', 'c', 'l', 'c'],
            ]);
    }

    /**
     * Bersihkan log: hapus yang lebih tua dari N hari, atau hapus semuanya.
     * Pembersihan itu sendiri tetap dicatat (satu baris baru) supaya ada jejaknya.
     */
    public function bersihkan(Request $request)
    {
        $data = $request->validate([
            'mode' => 'required|in:lama,semua',
            'hari' => 'required_if:mode,lama|nullable|integer|min:1|max:3650',
        ], [
            'hari.required_if' => 'Isi jumlah hari.',
            'hari.min'         => 'Jumlah hari minimal 1.',
        ]);

        if ($data['mode'] === 'semua') {
            $jumlah = ActivityLog::query()->delete();

            ActivityLog::catat('hapus', "Membersihkan SEMUA log aktivitas ({$jumlah} baris)", 'Log Aktivitas');

            return redirect()->route('admin.log')->with('success', "Semua log dihapus ({$jumlah} baris).");
        }

        $hari   = (int) $data['hari'];
        $jumlah = ActivityLog::where('created_at', '<', now()->subDays($hari))->delete();

        // Tidak ada yang terhapus: beri tahu alasannya, jangan diam saja
        if ($jumlah === 0) {
            $tertua = ActivityLog::min('created_at');
            $info   = $tertua ? ' Log tertua tercatat '.Carbon::parse($tertua)->format('d/m/Y H:i').'.' : '';

            return redirect()->route('admin.log')->with('error',
                "Tidak ada log yang lebih tua dari {$hari} hari, jadi tidak ada yang dihapus.{$info} Perkecil jumlah hari, atau pilih \"Hapus semua log\".");
        }

        ActivityLog::catat('hapus', "Membersihkan log aktivitas yang lebih tua dari {$hari} hari ({$jumlah} baris)", 'Log Aktivitas');

        return redirect()->route('admin.log')->with('success', "{$jumlah} baris log yang lebih tua dari {$hari} hari dihapus.");
    }

    private function query(Request $request)
    {
        $q = ActivityLog::query()->latest('id');

        if ($cari = trim((string) $request->query('q'))) {
            $q->where(function ($w) use ($cari) {
                $w->where('deskripsi', 'like', "%{$cari}%")
                  ->orWhere('user_nama', 'like', "%{$cari}%")
                  ->orWhere('ip_address', 'like', "%{$cari}%");
            });
        }

        foreach (['aksi', 'modul', 'role'] as $kolom) {
            if ($request->filled($kolom)) {
                $q->where($kolom, $request->query($kolom));
            }
        }

        if ($request->filled('dari')) {
            $q->where('created_at', '>=', Carbon::parse($request->query('dari'))->startOfDay());
        }
        if ($request->filled('sampai')) {
            $q->where('created_at', '<=', Carbon::parse($request->query('sampai'))->endOfDay());
        }

        return $q;
    }
}
