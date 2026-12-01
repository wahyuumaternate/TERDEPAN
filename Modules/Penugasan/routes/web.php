<?php

use Illuminate\Support\Facades\Route;
use Modules\Penugasan\Http\Controllers\Api\PushSubscriptionController;
use Modules\Penugasan\Http\Controllers\ApiController;
use Modules\Penugasan\Http\Controllers\DashboardController;
use Modules\Penugasan\Http\Controllers\Kinerja\BuktiDukungPublikController;
use Modules\Penugasan\Http\Controllers\Kinerja\LaporanBulananController;
use Modules\Penugasan\Http\Controllers\Kinerja\PenilaianBawahanController;
use Modules\Penugasan\Http\Controllers\Kinerja\PenilaianSayaController;
use Modules\Penugasan\Http\Controllers\Kinerja\RekapPimpinanController;
use Modules\Penugasan\Http\Controllers\Kinerja\RencanaAksiController;
use Modules\Penugasan\Http\Controllers\Kinerja\RhkController;
use Modules\Penugasan\Http\Controllers\Kinerja\SkpBawahanController;
use Modules\Penugasan\Http\Controllers\Kinerja\SkpController;
use Modules\Penugasan\Http\Controllers\Kinerja\UmpanBalikPerilakuController;
use Modules\Penugasan\Http\Controllers\PenugasanController;

/*
|--------------------------------------------------------------------------
| Web Routes - Modul Penugasan
|--------------------------------------------------------------------------
| Struktur mengikuti docs/plan/08-rencana_implementasi_tampilan_web_penugasan.md:
| "Tugas Saya" dan "Tugas yang Saya Berikan" digabung jadi satu halaman
| (penugasan.tugas-saya) dengan query param ?tab=saya|diberikan (§4.1).
| Route lama form-berikan-tugas/daftar-validasi dipertahankan sebagai
| redirect supaya bookmark/link lama (termasuk dashboard.blade.php) tidak 404.
|--------------------------------------------------------------------------
| PENTING: rute statis (tim/*, api/*, daftar, tugas-saya, create) harus
| didaftarkan SEBELUM rute wildcard `/{id}` di bawah, supaya tidak ter-shadow
| oleh wildcard tersebut.
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'must_change_password'])->prefix('penugasan')->name('penugasan.')->group(function () {

    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // ============================================
    // PENUGASAN (gabungan Tugas Pokok + Tugas Tambahan + Tugas Harian)
    // ============================================
    Route::get('/daftar', [PenugasanController::class, 'index'])->name('index');
    Route::get('/tugas-saya', [PenugasanController::class, 'tugasSaya'])->name('tugas-saya');
    Route::get('/tugas-saya/data', [PenugasanController::class, 'tugasSayaData'])->name('tugas-saya.data');
    Route::get('/create', [PenugasanController::class, 'create'])->name('create');
    Route::post('/', [PenugasanController::class, 'store'])->name('store');
    Route::post('/grup', [PenugasanController::class, 'storeGrup'])->name('store-grup');

    // ============================================
    // TEAM (sisa endpoint yang masih dipakai halaman detail tugas + redirect kompatibilitas lama)
    // ============================================
    Route::prefix('tim')->name('tim.')->group(function () {

        // Redirect kompatibilitas — halaman lama digabung ke tab "diberikan" (dok. 08 §4.1)
        Route::get('/berikan-tugas', fn () => redirect()->route('penugasan.tugas-saya', ['tab' => 'diberikan']))
            ->name('form-berikan-tugas');
        Route::get('/validasi', fn () => redirect()->route('penugasan.tugas-saya', ['tab' => 'diberikan']))
            ->name('daftar-validasi');
    });

    // ============================================
    // API ENDPOINTS (untuk AJAX calls) — lihat dok. 08 §8, sebagian orphan
    // ============================================
    Route::prefix('api')->name('api.')->group(function () {
        Route::get('/statistik', [ApiController::class, 'statistik'])->name('statistik');
        Route::get('/kalender', [ApiController::class, 'kalender'])->name('kalender');
        Route::get('/notifikasi', [ApiController::class, 'notifikasi'])->name('notifikasi');
        Route::get('/laporan-eviden', [ApiController::class, 'laporanEviden'])->name('laporan-eviden');
        Route::get('/workload-tim', [ApiController::class, 'workloadTim'])->name('workload-tim');
        Route::get('/progress-anggota/{pegawai}', [ApiController::class, 'progressAnggota'])->name('progress-anggota');
        Route::get('/pegawai/{pegawai}/tugas-pokok', [ApiController::class, 'tugasPokokByPegawai'])->name('tugas-pokok-by-pegawai');

        // Web push subscription — dipanggil dari toggle "Aktifkan Notifikasi Browser" di header,
        // pakai sesi web yang sama (bukan token Sanctum) karena bukan API eksternal.
        Route::post('/push-subscription', [PushSubscriptionController::class, 'store'])->name('push-subscription.store');
        Route::delete('/push-subscription', [PushSubscriptionController::class, 'destroy'])->name('push-subscription.destroy');
    });

    // ============================================
    // PENUGASAN — rute wildcard /{id} (harus PALING BAWAH, lihat catatan di atas)
    // ============================================
    Route::get('/{id}', [PenugasanController::class, 'show'])->name('show');
    Route::get('/{id}/meta', [PenugasanController::class, 'meta'])->name('meta');
    Route::put('/{id}', [PenugasanController::class, 'update'])->name('update');
    Route::delete('/{id}', [PenugasanController::class, 'destroy'])->name('destroy');

    Route::post('/{id}/terima', [PenugasanController::class, 'terima'])->name('terima');
    Route::post('/{id}/tolak', [PenugasanController::class, 'tolak'])->name('tolak');
    Route::post('/{id}/batalkan-penolakan', [PenugasanController::class, 'batalkanPenolakan'])->name('batalkan-penolakan');
    Route::post('/{id}/submit', [PenugasanController::class, 'submit'])->name('submit');
    Route::post('/{id}/verifikasi', [PenugasanController::class, 'verifikasi'])->name('verifikasi');
    Route::post('/{id}/approve-mandiri', [PenugasanController::class, 'approveMandiri'])->name('approve-mandiri');
    Route::post('/{id}/reject-mandiri', [PenugasanController::class, 'rejectMandiri'])->name('reject-mandiri');

    Route::post('/{id}/perpanjangan-waktu', [PenugasanController::class, 'ajukanPerpanjangan'])->name('perpanjangan-waktu.ajukan');
    Route::post('/{id}/perpanjangan-waktu/{perpanjanganId}/setujui', [PenugasanController::class, 'setujuiPerpanjangan'])->name('perpanjangan-waktu.setujui');
    Route::post('/{id}/perpanjangan-waktu/{perpanjanganId}/tolak', [PenugasanController::class, 'tolakPerpanjangan'])->name('perpanjangan-waktu.tolak');

    Route::get('/{id}/upload-bukti', [PenugasanController::class, 'formUploadBukti'])->name('form-upload-bukti');
    Route::post('/{id}/upload-bukti', [PenugasanController::class, 'uploadBukti'])->name('upload-bukti');
    Route::delete('/{id}/upload-bukti/{fileId}', [PenugasanController::class, 'hapusBukti'])->name('hapus-bukti');
    Route::post('/{id}/bukti-link', [PenugasanController::class, 'tambahLinkBukti'])->name('bukti-link');
    Route::post('/{id}/update-progress', [PenugasanController::class, 'updateProgress'])->name('update-progress');

    // E2 — kaitan rencana aksi (FR-2.6) dan lampiran referensi (FR-2.10)
    Route::post('/{id}/rencana-aksi', [PenugasanController::class, 'kaitkanRencanaAksi'])->name('kaitkan-rencana-aksi');
    Route::post('/{id}/lampiran', [PenugasanController::class, 'tambahLampiran'])->name('lampiran.store');
    Route::delete('/{id}/lampiran/{lampiran}', [PenugasanController::class, 'hapusLampiran'])->name('lampiran.destroy');
    Route::get('/{id}/lampiran/{lampiran}/unduh', [PenugasanController::class, 'bukaLampiran'])->name('lampiran.unduh');
});

/*
|--------------------------------------------------------------------------
| Web Routes - Pengelolaan Kinerja (PRD docs/05-prd_pengembangan_kinerja.md)
|--------------------------------------------------------------------------
| Rute RHK dan rencana aksi sengaja datar (/kinerja/rhk/{rhk}, /kinerja/rencana-aksi/{id})
| alih-alih bersarang di bawah SKP: hak akses selalu dicek lewat SKP induknya di controller.
*/
Route::middleware(['auth', 'must_change_password'])->prefix('kinerja')->name('kinerja.')->group(function () {
    // E1 — SKP, RHK, rencana aksi
    Route::get('/skp', [SkpController::class, 'index'])->name('skp.index');
    Route::post('/skp', [SkpController::class, 'store'])->name('skp.store');
    Route::get('/skp/{skp}', [SkpController::class, 'show'])->name('skp.show');
    Route::put('/skp/{skp}', [SkpController::class, 'update'])->name('skp.update');
    Route::put('/skp/{skp}/ekspektasi-perilaku', [SkpController::class, 'simpanEkspektasi'])->name('skp.ekspektasi-perilaku');
    Route::post('/skp/{skp}/versi-baru', [SkpController::class, 'versiBaru'])->name('skp.versi-baru');
    Route::post('/skp/{skp}/periksa', [SkpBawahanController::class, 'periksa'])->name('skp.periksa');
    Route::post('/skp/{skp}/rhk', [RhkController::class, 'store'])->name('rhk.store');
    Route::post('/skp/{skp}/rencana-aksi/salin', [RencanaAksiController::class, 'salin'])->name('rencana-aksi.salin');

    Route::put('/rhk/{rhk}', [RhkController::class, 'update'])->name('rhk.update');
    Route::delete('/rhk/{rhk}', [RhkController::class, 'destroy'])->name('rhk.destroy');
    Route::post('/rhk/{rhk}/pindah/{arah}', [RhkController::class, 'pindah'])->whereIn('arah', ['naik', 'turun'])->name('rhk.pindah');
    Route::post('/rhk/{rhk}/rencana-aksi', [RencanaAksiController::class, 'store'])->name('rencana-aksi.store');

    Route::put('/rencana-aksi/{rencanaAksi}', [RencanaAksiController::class, 'update'])->name('rencana-aksi.update');
    Route::delete('/rencana-aksi/{rencanaAksi}', [RencanaAksiController::class, 'destroy'])->name('rencana-aksi.destroy');

    Route::get('/skp-bawahan', [SkpBawahanController::class, 'index'])->name('skp-bawahan.index');
    Route::get('/pegawai/{pegawai}/rencana-aksi', [RencanaAksiController::class, 'untukPegawai'])->name('pegawai.rencana-aksi');

    // E5 — umpan balik perilaku bulanan
    Route::prefix('/penilaian/{pegawai}/{tahun}/{bulan}/perilaku')
        ->where(['tahun' => '20[0-9]{2}', 'bulan' => '[1-9]|1[0-2]'])
        ->name('penilaian.perilaku.')
        ->group(function () {
            Route::get('/', [UmpanBalikPerilakuController::class, 'show'])->name('show');
            Route::put('/', [UmpanBalikPerilakuController::class, 'update'])->name('update');
        });

    // E6 — penilaian periodik
    Route::get('/penilaian', [PenilaianBawahanController::class, 'index'])->name('penilaian.index');
    Route::prefix('/penilaian/{pegawai}/{tahun}/{bulan}')
        ->where(['tahun' => '20[0-9]{2}', 'bulan' => '[1-9]|1[0-2]'])
        ->name('penilaian.')
        ->group(function () {
            Route::get('/', [PenilaianBawahanController::class, 'show'])->name('show');
            Route::put('/umpan-balik-rhk', [PenilaianBawahanController::class, 'simpanUmpanBalikRhk'])->name('umpan-balik-rhk');
            Route::post('/tetapkan', [PenilaianBawahanController::class, 'tetapkan'])->name('tetapkan');
            Route::post('/buka-kunci', [PenilaianBawahanController::class, 'bukaKunci'])->name('buka-kunci');
        });
    Route::get('/penilaian-saya', [PenilaianSayaController::class, 'index'])->name('penilaian-saya.index');
    Route::get('/rekap-pimpinan', [RekapPimpinanController::class, 'index'])->name('rekap-pimpinan.index');

    // E7 — laporan bulanan siap salin
    Route::get('/laporan', [LaporanBulananController::class, 'show'])->name('laporan.show');
    Route::get('/laporan/pdf', [LaporanBulananController::class, 'pdf'])->name('laporan.pdf');
    Route::get('/laporan/excel', [LaporanBulananController::class, 'excel'])->name('laporan.excel');
    Route::get('/laporan/pegawai/{pegawai}', [LaporanBulananController::class, 'showPegawai'])->whereNumber('pegawai')->name('laporan.pegawai');
    Route::put('/laporan/rencana-aksi/{rencanaAksi}/realisasi', [LaporanBulananController::class, 'simpanRealisasi'])->name('laporan.realisasi.simpan');
    Route::delete('/laporan/rencana-aksi/{rencanaAksi}/realisasi', [LaporanBulananController::class, 'resetRealisasi'])->name('laporan.realisasi.reset');
    Route::post('/laporan/bukti-link/{link}/cabut', [LaporanBulananController::class, 'cabutLink'])->name('laporan.bukti-link.cabut');
});

/*
| PRD BR-8: halaman publik bukti dukung, tanpa login. Token acak 48 karakter, dapat dicabut.
*/
Route::middleware('throttle:60,1')->prefix('bukti/{token}')->where(['token' => '[A-Za-z0-9]{48}'])->group(function () {
    Route::get('/', [BuktiDukungPublikController::class, 'show'])->name('bukti-dukung.publik');
    Route::get('/berkas/{bukti}', [BuktiDukungPublikController::class, 'unduh'])->middleware('signed')->name('bukti-dukung.publik.berkas');
});
