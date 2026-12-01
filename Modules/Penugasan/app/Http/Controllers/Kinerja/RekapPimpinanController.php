<?php

namespace Modules\Penugasan\Http\Controllers\Kinerja;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Penugasan\Models\PenilaianPeriodik;
use Modules\Penugasan\Services\RekapPimpinan;

/**
 * FR-6.11: rekap predikat per bidang dan per bulan untuk pimpinan.
 */
class RekapPimpinanController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private readonly RekapPimpinan $rekap) {}

    public function index(Request $request): View
    {
        $this->authorize('lihatRekapPimpinan', PenilaianPeriodik::class);

        $user = $request->user();
        $periode = now()->day <= (int) config('penugasan.kinerja.tanggal_penutupan') ? now()->subMonthNoOverflow() : now();
        $tahun = (int) $request->integer('tahun', $periode->year);
        $bulan = min(12, max(1, (int) $request->integer('bulan', $periode->month)));
        $bidangId = $user->can('lihatSemuaBidang', PenilaianPeriodik::class) ? null : (int) $user->profile?->bidang_id;

        return view('penugasan::kinerja.rekap-pimpinan.index', $this->rekap->susun($tahun, $bulan, $bidangId) + [
            'tahun' => $tahun,
            'bulan' => $bulan,
            'satuBidang' => $bidangId !== null,
            'pilihanTahun' => range(now()->year, now()->year - 2),
        ]);
    }
}
