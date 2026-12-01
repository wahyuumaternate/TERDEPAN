<?php

use Illuminate\Support\Facades\Route;
use Modules\Penugasan\Http\Controllers\Api\Kinerja\LaporanBulananController as KinerjaLaporanBulananController;
use Modules\Penugasan\Http\Controllers\Api\Kinerja\PenilaianController as KinerjaPenilaianController;
use Modules\Penugasan\Http\Controllers\Api\Kinerja\RencanaAksiController as KinerjaRencanaAksiController;
use Modules\Penugasan\Http\Controllers\Api\Kinerja\RhkController as KinerjaRhkController;
use Modules\Penugasan\Http\Controllers\Api\Kinerja\SkpController as KinerjaSkpController;
use Modules\Penugasan\Http\Controllers\Api\Kinerja\UmpanBalikPerilakuController as KinerjaUmpanBalikPerilakuController;
use Modules\Penugasan\Http\Controllers\Api\PenugasanController;

Route::middleware(['auth:sanctum'])->prefix('v1')->group(function () {
    // Route statis/prefix khusus didaftarkan sebelum apiResource supaya tidak tertimpa wildcard {penugasan}
    Route::get('penugasan/atasan-mandiri', [PenugasanController::class, 'atasanMandiri'])->name('penugasan.atasan-mandiri');
    Route::post('penugasan/berikan-tugas-grup', [PenugasanController::class, 'berikanTugasGrup'])->name('penugasan.berikan-tugas-grup');

    Route::apiResource('penugasan', PenugasanController::class);

    Route::prefix('penugasan/{id}')->group(function () {
        Route::post('/terima', [PenugasanController::class, 'terima'])->name('penugasan.terima');
        Route::post('/tolak', [PenugasanController::class, 'tolak'])->name('penugasan.tolak');
        Route::post('/batalkan-penolakan', [PenugasanController::class, 'batalkanPenolakan'])->name('penugasan.batalkan-penolakan');
        Route::post('/approve-mandiri', [PenugasanController::class, 'approveMandiri'])->name('penugasan.approve-mandiri');
        Route::post('/reject-mandiri', [PenugasanController::class, 'rejectMandiri'])->name('penugasan.reject-mandiri');
        Route::post('/submit', [PenugasanController::class, 'submit'])->name('penugasan.submit');
        Route::get('/verifikasi', [PenugasanController::class, 'riwayatVerifikasi'])->name('penugasan.verifikasi.index');
        Route::post('/verifikasi', [PenugasanController::class, 'verifikasi'])->name('penugasan.verifikasi');
        Route::post('/progress', [PenugasanController::class, 'updateProgress'])->name('penugasan.progress');
        Route::post('/rencana-aksi', [PenugasanController::class, 'kaitkanRencanaAksi'])->name('penugasan.kaitkan-rencana-aksi');
        Route::get('/bukti-dukung', [PenugasanController::class, 'daftarBuktiDukung'])->name('penugasan.bukti-dukung.index');
        Route::post('/bukti-dukung', [PenugasanController::class, 'unggahBuktiDukung'])->name('penugasan.bukti-dukung.store');
        Route::post('/bukti-dukung/link', [PenugasanController::class, 'tambahLinkBuktiDukung'])->name('penugasan.bukti-dukung.link');
        Route::delete('/bukti-dukung/{bukti}', [PenugasanController::class, 'hapusBuktiDukung'])->name('penugasan.bukti-dukung.destroy');
        Route::post('/lampiran', [PenugasanController::class, 'tambahLampiran'])->name('penugasan.lampiran.store');
        Route::delete('/lampiran/{lampiran}', [PenugasanController::class, 'hapusLampiran'])->name('penugasan.lampiran.destroy');

        Route::get('/perpanjangan-waktu', [PenugasanController::class, 'riwayatPerpanjangan'])->name('penugasan.perpanjangan-waktu.index');
        Route::post('/perpanjangan-waktu', [PenugasanController::class, 'ajukanPerpanjangan'])->name('penugasan.perpanjangan-waktu.ajukan');
        Route::post('/perpanjangan-waktu/{perpanjanganId}/setujui', [PenugasanController::class, 'setujuiPerpanjangan'])->name('penugasan.perpanjangan-waktu.setujui');
        Route::post('/perpanjangan-waktu/{perpanjanganId}/tolak', [PenugasanController::class, 'tolakPerpanjangan'])->name('penugasan.perpanjangan-waktu.tolak');
    });
});

/*
| API Pengelolaan Kinerja (PRD docs/05-prd_pengembangan_kinerja.md). Nama rute berawalan
| "api.kinerja." agar tidak bentrok dengan rute web "kinerja.*". Error di bawah prefix ini
| diubah ke envelope {status, message, data} oleh bootstrap/app.php.
*/
Route::middleware(['auth:sanctum'])->prefix('v1/kinerja')->name('api.kinerja.')->group(function () {
    // E1 — SKP, RHK, rencana aksi
    Route::get('skp', [KinerjaSkpController::class, 'index'])->name('skp.index');
    Route::post('skp', [KinerjaSkpController::class, 'store'])->name('skp.store');
    Route::get('skp/{skp}', [KinerjaSkpController::class, 'show'])->name('skp.show');
    Route::put('skp/{skp}', [KinerjaSkpController::class, 'update'])->name('skp.update');
    Route::put('skp/{skp}/ekspektasi-perilaku', [KinerjaSkpController::class, 'simpanEkspektasi'])->name('skp.ekspektasi-perilaku');
    Route::post('skp/{skp}/versi-baru', [KinerjaSkpController::class, 'versiBaru'])->name('skp.versi-baru');
    Route::post('skp/{skp}/periksa', [KinerjaSkpController::class, 'periksa'])->name('skp.periksa');
    Route::post('skp/{skp}/rhk', [KinerjaRhkController::class, 'store'])->name('rhk.store');
    Route::post('skp/{skp}/rencana-aksi/salin', [KinerjaRencanaAksiController::class, 'salin'])->name('rencana-aksi.salin');
    Route::get('skp-bawahan', [KinerjaSkpController::class, 'bawahan'])->name('skp-bawahan.index');

    Route::put('rhk/{rhk}', [KinerjaRhkController::class, 'update'])->name('rhk.update');
    Route::delete('rhk/{rhk}', [KinerjaRhkController::class, 'destroy'])->name('rhk.destroy');
    Route::post('rhk/{rhk}/pindah/{arah}', [KinerjaRhkController::class, 'pindah'])->whereIn('arah', ['naik', 'turun'])->name('rhk.pindah');
    Route::post('rhk/{rhk}/rencana-aksi', [KinerjaRencanaAksiController::class, 'store'])->name('rencana-aksi.store');

    Route::put('rencana-aksi/{rencanaAksi}', [KinerjaRencanaAksiController::class, 'update'])->name('rencana-aksi.update');
    Route::delete('rencana-aksi/{rencanaAksi}', [KinerjaRencanaAksiController::class, 'destroy'])->name('rencana-aksi.destroy');

    Route::get('pegawai/{pegawai}/rencana-aksi', [KinerjaRencanaAksiController::class, 'untukPegawai'])->name('pegawai.rencana-aksi');

    Route::get('penilaian/{pegawai}/{tahun}/{bulan}/perilaku', [KinerjaUmpanBalikPerilakuController::class, 'show'])
        ->where(['tahun' => '20[0-9]{2}', 'bulan' => '[1-9]|1[0-2]'])->name('penilaian.perilaku.show');
    Route::put('penilaian/{pegawai}/{tahun}/{bulan}/perilaku', [KinerjaUmpanBalikPerilakuController::class, 'update'])
        ->where(['tahun' => '20[0-9]{2}', 'bulan' => '[1-9]|1[0-2]'])->name('penilaian.perilaku.update');

    Route::get('penilaian', [KinerjaPenilaianController::class, 'index'])->name('penilaian.index');
    Route::get('penilaian-saya', [KinerjaPenilaianController::class, 'saya'])->name('penilaian-saya');
    Route::get('rekap-pimpinan', [KinerjaPenilaianController::class, 'rekapPimpinan'])->name('rekap-pimpinan');
    Route::get('penilaian/{pegawai}/{tahun}/triwulan/{triwulan}', [KinerjaPenilaianController::class, 'triwulan'])
        ->where(['tahun' => '20[0-9]{2}', 'triwulan' => '[1-4]'])->name('penilaian.triwulan');
    Route::prefix('penilaian/{pegawai}/{tahun}/{bulan}')
        ->where(['tahun' => '20[0-9]{2}', 'bulan' => '[1-9]|1[0-2]'])
        ->name('penilaian.')
        ->group(function () {
            Route::get('/', [KinerjaPenilaianController::class, 'show'])->name('show');
            Route::put('umpan-balik-rhk', [KinerjaPenilaianController::class, 'simpanUmpanBalikRhk'])->name('umpan-balik-rhk');
            Route::post('tetapkan', [KinerjaPenilaianController::class, 'tetapkan'])->name('tetapkan');
            Route::post('buka-kunci', [KinerjaPenilaianController::class, 'bukaKunci'])->name('buka-kunci');
        });

    Route::get('laporan', [KinerjaLaporanBulananController::class, 'show'])->name('laporan.show');
    Route::get('laporan/pegawai/{pegawai}', [KinerjaLaporanBulananController::class, 'showPegawai'])->whereNumber('pegawai')->name('laporan.pegawai');
    Route::put('laporan/rencana-aksi/{rencanaAksi}/realisasi', [KinerjaLaporanBulananController::class, 'simpanRealisasi'])->name('laporan.realisasi.simpan');
    Route::delete('laporan/rencana-aksi/{rencanaAksi}/realisasi', [KinerjaLaporanBulananController::class, 'resetRealisasi'])->name('laporan.realisasi.reset');
    Route::post('laporan/bukti-link/{link}/cabut', [KinerjaLaporanBulananController::class, 'cabutLink'])->name('laporan.bukti-link.cabut');
});
