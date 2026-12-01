<?php

namespace Modules\Penugasan\Http\Controllers\Kinerja;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Penugasan\Models\PenilaianPeriodik;
use Modules\Penugasan\Services\PenilaianPeriodikService;

/**
 * FR-6.9: pegawai melihat rekap, rating, predikat, dan umpan balik miliknya setelah ditetapkan.
 * FR-6.10: rekap triwulan dari tiga bulan yang seluruhnya sudah ditetapkan.
 */
class PenilaianSayaController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private readonly PenilaianPeriodikService $service) {}

    public function index(Request $request): View
    {
        $this->authorize('viewOwn', PenilaianPeriodik::class);

        $user = $request->user();
        $tahun = (int) $request->integer('tahun', now()->year);
        $bulanTerakhir = $tahun < now()->year ? 12 : ($tahun > now()->year ? 0 : now()->month);

        $penilaian = PenilaianPeriodik::query()
            ->with('penilai:id,nama')
            ->where('pegawai_id', $user->id)
            ->where('tahun', $tahun)
            ->get()
            ->keyBy('bulan');

        // Rekap triwulan hanya tampil bila ketiga bulannya sudah ditetapkan atasan (FR-6.9).
        $triwulan = collect(range(1, 4))
            ->filter(fn (int $ke): bool => collect(range($ke * 3 - 2, $ke * 3))
                ->every(fn (int $bulan): bool => (bool) $penilaian->get($bulan)?->sudahDitetapkan()))
            ->mapWithKeys(fn (int $ke): array => [$ke => $this->service->rekapTriwulan($user, $tahun, $ke)]);

        return view('penugasan::kinerja.penilaian-saya.index', [
            'tahun' => $tahun,
            'bulanTerakhir' => $bulanTerakhir,
            'penilaian' => $penilaian,
            'triwulan' => $triwulan,
            'pilihanTahun' => range(now()->year, now()->year - 2),
        ]);
    }
}
