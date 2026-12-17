<?php

namespace App\Providers;

use App\Models\ActivityLog;
use App\View\Composers\SidebarComposer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // AdminLTE memakai Bootstrap 4
        Paginator::useBootstrapFour();

        // Semua badge sidebar (pendaftar, kartu K3, izin menunggu, dll.) dihitung di composer, bukan di view.
        View::composer('layout._sidebar', SidebarComposer::class);

        $this->catatAktivitasModel();
    }

    /**
     * Log aktivitas otomatis: setiap tambah / ubah / hapus pada model yang terdaftar di
     * ActivityLog::MODEL dicatat lengkap dengan data lama dan baru.
     * Catatan: penghapusan berantai oleh database (ON DELETE CASCADE) tidak memicu event ini.
     */
    private function catatAktivitasModel(): void
    {
        Event::listen(
            ['eloquent.created: *', 'eloquent.updated: *', 'eloquent.deleted: *'],
            function (string $event, array $data) {
                $model = $data[0] ?? null;

                if ($model instanceof Model && preg_match('/^eloquent\.(\w+):/', $event, $m)) {
                    ActivityLog::dariModel($m[1], $model);
                }
            }
        );
    }
}
