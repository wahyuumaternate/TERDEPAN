<?php

namespace Modules\Penugasan\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Modules\Penugasan\Models\Penugasan;
use Modules\Penugasan\Services\NotifikasiService;

/**
 * ApiController
 *
 * Menyediakan API endpoints untuk AJAX calls
 * Response format: JSON
 */
class ApiController extends Controller
{
    /**
     * Mendapatkan statistik dashboard pengguna
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function statistik(Request $request)
    {
        $user = $request->user();

        $stats = Cache::remember("api_stats_{$user->id}", 300, function () use ($user) {
            return [
                'tugas_pokok' => [
                    'total' => Penugasan::pokok()->where('pegawai_id', $user->id)->count(),
                    'aktif' => Penugasan::pokok()->where('pegawai_id', $user->id)
                        ->where('status', 'dikerjakan')->count(),
                    'selesai' => Penugasan::pokok()->where('pegawai_id', $user->id)
                        ->where('status', 'selesai')->count(),
                ],
                'tugas_harian' => DB::table('knj_penugasan')
                    ->select([
                        DB::raw('COUNT(*) as total'),
                        DB::raw('SUM(CASE WHEN status = \'pending\' THEN 1 ELSE 0 END) as pending'),
                        DB::raw('SUM(CASE WHEN status = \'dikerjakan\' THEN 1 ELSE 0 END) as dikerjakan'),
                        DB::raw('SUM(CASE WHEN status = \'validasi\' THEN 1 ELSE 0 END) as validasi'),
                        DB::raw('SUM(CASE WHEN status = \'selesai\' THEN 1 ELSE 0 END) as selesai'),
                    ])
                    ->where('pegawai_id', $user->id)
                    ->whereNull('deleted_at')
                    ->first(),
                'tugas_tambahan' => [
                    'total' => Penugasan::tambahan()->where('pegawai_id', $user->id)->count(),
                    'aktif' => Penugasan::tambahan()->where('pegawai_id', $user->id)
                        ->whereIn('status', ['dikerjakan', 'validasi'])->count(),
                ],
                'nilai_rata_rata' => round(Penugasan::where('pegawai_id', $user->id)
                    ->whereNotNull('nilai_akhir')
                    ->avg('nilai_akhir'), 2),
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $stats,
        ]);
    }

    /**
     * Mendapatkan data kalender tugas
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function kalender(Request $request)
    {
        $user = $request->user();
        $start = $request->input('start', now()->startOfMonth());
        $end = $request->input('end', now()->endOfMonth());

        $events = Penugasan::where('pegawai_id', $user->id)
            ->whereBetween('tanggal_selesai', [$start, $end])
            ->select('id', 'nama_tugas', 'tanggal_mulai', 'tanggal_selesai', 'status', 'jenis')
            ->get()
            ->map(function ($tugas) {
                return [
                    'id' => $tugas->id,
                    'title' => $tugas->nama_tugas,
                    'start' => $tugas->tanggal_mulai,
                    'end' => $tugas->tanggal_selesai,
                    'status' => $tugas->status,
                    'type' => $tugas->jenis,
                    'color' => $this->getStatusColor($tugas->status),
                ];
            });

        return response()->json([
            'success' => true,
            'data' => $events,
        ]);
    }

    /**
     * Mendapatkan notifikasi pengguna — dihitung langsung dari kondisi tugas
     * terkini lewat NotifikasiService (satu sumber logic yang sama dipakai
     * dropdown header & halaman notifikasi penuh).
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function notifikasi(Request $request, NotifikasiService $notifikasiService)
    {
        $notifikasi = $notifikasiService->untuk($request->user());

        return response()->json([
            'success' => true,
            'data' => $notifikasi,
            'count' => $notifikasi->count(),
        ]);
    }

    /**
     * Mendapatkan workload tim (untuk atasan)
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function workloadTim(Request $request)
    {
        $user = $request->user();

        $anggotaTim = User::whereRelation('profile', 'atasan_langsung_id', $user->id)
            ->whereRelation('profile', 'status_aktif', 'Aktif')
            ->select('id', 'nama')
            ->with('profile.jabatan:id,nama')
            ->withCount([
                'penugasan as tugas_aktif' => function ($q) {
                    $q->whereIn('status', ['dikerjakan', 'validasi']);
                },
                'penugasan as tugas_pending' => function ($q) {
                    $q->where('status', 'pending');
                },
            ])
            ->get()
            ->map(function ($anggota) {
                $workload = ($anggota->tugas_aktif + $anggota->tugas_pending) * 10;

                return [
                    'id' => $anggota->id,
                    'nama' => $anggota->nama,
                    'jabatan' => $anggota->profile->jabatan->nama ?? '-',
                    'tugas_aktif' => $anggota->tugas_aktif,
                    'tugas_pending' => $anggota->tugas_pending,
                    'workload_persen' => min($workload, 100),
                ];
            });

        return response()->json([
            'success' => true,
            'data' => $anggotaTim,
        ]);
    }

    /**
     * Mendapatkan progress anggota tim
     *
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function progressAnggota(Request $request, $id)
    {
        $user = $request->user();

        // Cek apakah pegawai adalah bawahan
        $pegawai = User::where('id', $id)
            ->whereRelation('profile', 'atasan_langsung_id', $user->id)
            ->firstOrFail();

        // Progress 30 hari terakhir
        $progress = DB::table('knj_progress')
            ->select([
                DB::raw('DATE(tanggal) as tanggal'),
                DB::raw('AVG(progress_persen) as avg_progress'),
                DB::raw('COUNT(*) as jumlah_update'),
            ])
            ->where('pegawai_id', $id)
            ->where('tanggal', '>=', now()->subDays(30))
            ->groupBy('tanggal')
            ->orderBy('tanggal')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'pegawai' => [
                    'id' => $pegawai->id,
                    'nama' => $pegawai->nama,
                ],
                'progress' => $progress,
            ],
        ]);
    }

    /**
     * Mendapatkan daftar penugasan (jenis pokok) berdasarkan pegawai
     * Digunakan untuk dropdown saat memberikan tugas
     *
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function tugasPokokByPegawai(Request $request, $id)
    {
        try {
            $user = $request->user();

            $pegawai = User::where('id', $id)->firstOrFail();

            if ($pegawai->profile?->atasan_langsung_id !== $user->id && $pegawai->id !== $user->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tidak memiliki akses',
                ], 403);
            }

            $tugasPokok = Penugasan::pokok()->where('pegawai_id', $id)
                ->whereIn('status', ['dikerjakan', 'pending'])
                ->select('id', 'nama_tugas', 'progress_persen', 'status', 'satuan')
                ->orderBy('nama_tugas')
                ->get()
                ->map(function ($tugas) {
                    return [
                        'id' => $tugas->id,
                        'nama_tugas' => $tugas->nama_tugas,
                        'progress_persen' => $tugas->progress_persen ?? 0,
                        'status' => $tugas->status,
                        'satuan' => $tugas->satuan ?? '',
                    ];
                });

            return response()->json($tugasPokok);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Pegawai tidak ditemukan',
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Laporan bulanan eviden kinerja per pegawai (dokumen & foto). Default ke pegawai &
     * bulan/tahun berjalan kalau tidak dispesifikasikan. Melihat laporan pegawai LAIN
     * dibatasi ke ADMIN/KABAN/SEKBAN atau atasan langsungnya — bukan bebas seperti
     * TdFilePolicy::view() yang memang tidak memfilter per bidang (lihat docs/analysis/
     * rekomendasi-arsitektur-eviden-kinerja.md §2.6, konsolidasi otorisasi belum menyentuh sini).
     */
    public function laporanEviden(Request $request)
    {
        $user = $request->user();
        $pegawaiId = $request->integer('pegawai_id') ?: $user->id;

        if ($pegawaiId !== $user->id) {
            $target = User::with('profile')->findOrFail($pegawaiId);
            $kodeJabatan = $user->profile?->jabatan?->kode;
            $bolehLihat = in_array($kodeJabatan, ['ADMIN', 'KABAN', 'SEKBAN'])
                || $user->id === $target->profile?->atasan_langsung_id;

            if (! $bolehLihat) {
                return response()->json(['success' => false, 'message' => 'Tidak memiliki izin untuk melihat laporan pegawai ini'], 403);
            }
        }

        $pegawai = $pegawaiId === $user->id ? $user : $target;
        $tahun = $request->integer('tahun') ?: (int) now()->format('Y');
        $bulan = $request->integer('bulan') ?: (int) now()->format('n');

        $service = app(\Modules\Penugasan\Services\EvidenKinerjaReportService::class);
        $eviden = $request->input('tipe') === 'foto'
            ? $service->fotoBulan($pegawai, $tahun, $bulan)
            : $service->evidenBulan($pegawai, $tahun, $bulan);

        return response()->json([
            'success' => true,
            'data' => [
                'pegawai_id' => $pegawai->id,
                'tahun' => $tahun,
                'bulan' => $bulan,
                'total' => $eviden->count(),
                'eviden' => $eviden->map(fn ($file) => [
                    'id' => $file->id,
                    'nama' => $file->original_name,
                    'extension' => $file->extension,
                    'nama_tugas' => $file->penugasan->first()?->nama_tugas,
                    'download_url' => route('terminaldata.filesData.download', $file->id),
                    'preview_url' => route('terminaldata.filesData.serve', $file->id),
                ])->values(),
                'link' => $request->input('tipe') === 'foto' ? [] : $service->linkBulan($pegawai, $tahun, $bulan)->map(fn ($bukti) => [
                    'id' => $bukti->id,
                    'judul' => $bukti->judul,
                    'url' => $bukti->url,
                    'nama_tugas' => $bukti->penugasan?->nama_tugas,
                ])->values(),
            ],
        ]);
    }

    /**
     * Helper: Get color based on status
     *
     * @param  string  $status
     * @return string
     */
    private function getStatusColor($status)
    {
        return match ($status) {
            'pending' => '#6c757d',    // gray
            'dikerjakan' => '#0dcaf0', // cyan
            'validasi' => '#ffc107',   // yellow
            'revisi' => '#fd7e14',     // orange
            'selesai' => '#198754',    // green
            default => '#6c757d'
        };
    }
}
