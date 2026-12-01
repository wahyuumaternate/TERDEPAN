<?php

namespace App\Providers;

use App\Helpers\StorageHelper;
use App\Models\Panduan;
use App\Models\User;
use App\Policies\PanduanPolicy;
use App\Services\NomorDokumenService;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Modules\Penugasan\Models\HistoriRevisi;
use Modules\Penugasan\Models\PenilaianPeriodik;
use Modules\Penugasan\Models\Penugasan;
use Modules\Penugasan\Models\Progress;
use Modules\Penugasan\Models\RencanaAksi;
use Modules\Penugasan\Models\Rhk;
use Modules\Penugasan\Models\Skp;
use Modules\Penugasan\Models\Verifikasi;
use Modules\TerminalData\Models\TdFile;
use Modules\TerminalData\Models\TdFolder;
use Modules\TerminalData\Policies\TdFilePolicy;
use Modules\TerminalData\Policies\TdFolderPolicy;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Register NomorDokumenService sebagai singleton
        $this->app->singleton(NomorDokumenService::class, function ($app) {
            return new NomorDokumenService;
        });
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrap();

        // Morph map stabil untuk Spatie Permission (model_has_roles/model_has_permissions)
        // dan untuk relasi polymorphic attachable (td_files), supaya tidak terikat ke nama
        // class penuh yang bisa berubah lagi ke depannya.
        Relation::enforceMorphMap([
            'user' => User::class,
            'penugasan' => Penugasan::class,
            'penugasan_progress' => Progress::class,
            'penugasan_histori_revisi' => HistoriRevisi::class,
            'kinerja_skp' => Skp::class,
            'kinerja_rhk' => Rhk::class,
            'kinerja_rencana_aksi' => RencanaAksi::class,
            'kinerja_verifikasi' => Verifikasi::class,
            'kinerja_penilaian_periodik' => PenilaianPeriodik::class,
            'td_folder' => TdFolder::class,
            'td_file' => TdFile::class,
        ]);

        // Register policies
        Gate::policy(TdFolder::class, TdFolderPolicy::class);
        Gate::policy(TdFile::class, TdFilePolicy::class);
        Gate::policy(Panduan::class, PanduanPolicy::class);

        // App\Listeners\SimpanEmailTerkirimKeSentFolder didaftarkan otomatis oleh Laravel
        // (auto-discovery event berdasarkan type-hint parameter handle()) — TIDAK didaftarkan
        // manual lagi di sini, karena itu menyebabkan listener terpanggil dua kali per email.

        // Hitung total & penggunaan storage di disk 'public'
        $used = StorageHelper::getFolderSize(); // tanpa argumen, default ke public
        $total = 1000 * 1024 * 1024 * 1024; //  total kapasitas: 800 GB
        // $total = 200 * 1024 * 1024; // total kapasitas: 200 MB
        $percentage = ($used / $total) * 100;

        // Helper untuk format tanggal yang aman dari null
        View::share('formatDate', function ($date, $format = 'd M Y H:i', $default = 'Tidak diketahui') {
            return $date ? $date->format($format) : $default;
        });

        // Bagikan ke semua view
        View::share([
            'used' => StorageHelper::formatBytes($used),
            'total' => StorageHelper::formatBytes($total),
            'percentage' => round($percentage, 2),
        ]);
    }
}
