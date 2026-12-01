<?php

namespace Modules\Penugasan\Http\Controllers\Kinerja;

use App\Http\Controllers\Controller;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Penugasan\Http\Requests\Kinerja\BukaKunciPenilaianRequest;
use Modules\Penugasan\Http\Requests\Kinerja\SimpanUmpanBalikRhkRequest;
use Modules\Penugasan\Http\Requests\Kinerja\TetapkanPenilaianRequest;
use Modules\Penugasan\Models\PenilaianPeriodik;
use Modules\Penugasan\Models\UmpanBalikPerilaku;
use Modules\Penugasan\Services\DetailPenilaianPeriodik;
use Modules\Penugasan\Services\PenilaianPeriodikService;
use Modules\Penugasan\Services\PeriodeKinerja;

/**
 * Halaman pejabat penilai (PRD FR-6.8): daftar bawahan per bulan, lalu halaman penilaian
 * seorang pegawai berisi rekap, rekomendasi, umpan balik RHK & perilaku, dan penetapan.
 */
class PenilaianBawahanController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private readonly PenilaianPeriodikService $service,
        private readonly DetailPenilaianPeriodik $detail,
        private readonly PeriodeKinerja $periode,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', PenilaianPeriodik::class);

        [$tahun, $bulan] = $this->periodeDipilih($request);
        $bawahan = $request->user()->bawahanAsnLangsung()
            ->with('profile.jabatan:id,nama')
            ->orderBy('nama')
            ->get(['id', 'nama']);

        $penilaian = PenilaianPeriodik::query()
            ->whereIn('pegawai_id', $bawahan->pluck('id'))
            ->untukPeriode($tahun, $bulan)
            ->get()
            ->keyBy('pegawai_id');

        // Kunjungan pertama ke periode yang belum punya rekap: hitung langsung agar tabel terisi.
        if (! $this->periodeMendatang($tahun, $bulan)) {
            foreach ($bawahan->reject(fn (User $pegawai): bool => $penilaian->has($pegawai->id)) as $pegawai) {
                $penilaian->put($pegawai->id, $this->service->hitungUlang($pegawai, $tahun, $bulan));
            }
        }

        $perilaku = UmpanBalikPerilaku::query()
            ->whereIn('pegawai_id', $bawahan->pluck('id'))
            ->untukPeriode($tahun, $bulan)
            ->get()
            ->keyBy('pegawai_id');

        $baris = $bawahan->map(fn (User $pegawai): array => [
            'pegawai' => $pegawai,
            'penilaian' => $penilaian->get($pegawai->id),
            'perilaku' => $perilaku->get($pegawai->id),
        ]);

        return view('penugasan::kinerja.penilaian.index', [
            'tahun' => $tahun,
            'bulan' => $bulan,
            'baris' => $baris,
            'ringkasan' => [
                'ditetapkan' => $penilaian->filter(fn (PenilaianPeriodik $item): bool => $item->sudahDitetapkan())->count(),
                'belum' => $bawahan->count() - $penilaian->filter(fn (PenilaianPeriodik $item): bool => $item->sudahDitetapkan())->count(),
            ],
            'batasPenutupan' => $this->periode->batasPenutupan($tahun, $bulan),
            'sebelumBerlaku' => ! $this->periode->berlakuModelBaru($tahun, $bulan),
            'pilihanBulan' => $this->pilihanBulan(),
        ]);
    }

    public function show(Request $request, User $pegawai, int $tahun, int $bulan): View
    {
        abort_unless($this->service->dinilai($pegawai), 404);

        $penilaian = $this->service->temukanAtauBaru($pegawai, $tahun, $bulan);
        $this->authorize('view', $penilaian);

        if (! $penilaian->terkunci() && ! $this->periodeMendatang($tahun, $bulan)) {
            $penilaian = $this->service->hitungUlang($pegawai, $tahun, $bulan);
        }

        $user = $request->user();
        $sebelumnya = CarbonImmutable::create($tahun, $bulan, 1)->subMonthNoOverflow();
        $berikutnya = CarbonImmutable::create($tahun, $bulan, 1)->addMonthNoOverflow();

        return view('penugasan::kinerja.penilaian.show', $this->detail->susun($penilaian) + [
            'tahun' => $tahun,
            'bulan' => $bulan,
            'izin' => [
                'tetapkan' => $user->can('tetapkan', $penilaian),
                'bukaKunci' => $user->can('bukaKunci', $penilaian),
                'kelolaPerilaku' => $user->can('kelola', [UmpanBalikPerilaku::class, $pegawai, $tahun, $bulan]),
            ],
            'sebelumnya' => $sebelumnya,
            'berikutnya' => $berikutnya->lessThanOrEqualTo(now()->startOfMonth()) ? $berikutnya : null,
            'milikSendiri' => $user->is($pegawai),
        ]);
    }

    public function simpanUmpanBalikRhk(SimpanUmpanBalikRhkRequest $request): JsonResponse
    {
        $this->service->simpanUmpanBalikRhk($request->penilaian(), $request->validated('umpan_balik_rhk'));

        return response()->json(['success' => true, 'message' => 'Umpan balik hasil kerja tersimpan.']);
    }

    public function tetapkan(TetapkanPenilaianRequest $request): JsonResponse
    {
        $penilaian = $this->service->tetapkan($request->penilaian(), $request->validated(), $request->user());

        return response()->json([
            'success' => true,
            'message' => "Penilaian ditetapkan: predikat {$penilaian->predikat->label()}.",
        ]);
    }

    public function bukaKunci(BukaKunciPenilaianRequest $request): JsonResponse
    {
        $this->service->bukaKunci($request->penilaian(), $request->validated('alasan'), $request->user());

        return response()->json(['success' => true, 'message' => 'Kunci penilaian dibuka. Pembukaan tercatat di jejak audit.']);
    }

    /**
     * Bawaan: bulan lalu selama masa penutupan (sampai tanggal penutupan), selain itu bulan ini.
     *
     * @return array{0: int, 1: int}
     */
    private function periodeDipilih(Request $request): array
    {
        $bawaan = now()->day <= (int) config('penugasan.kinerja.tanggal_penutupan')
            ? now()->startOfMonth()->subMonthNoOverflow()
            : now();
        $periode = $request->string('periode')->toString();

        if (preg_match('/^(20\d{2})-(0[1-9]|1[0-2])$/', $periode, $cocok)) {
            return [(int) $cocok[1], (int) $cocok[2]];
        }

        return [(int) $bawaan->year, (int) $bawaan->month];
    }

    private function periodeMendatang(int $tahun, int $bulan): bool
    {
        return $tahun * 12 + $bulan > now()->year * 12 + now()->month;
    }

    /**
     * @return array<string, string> 'YYYY-MM' => label, 12 bulan terakhir
     */
    private function pilihanBulan(): array
    {
        return collect(range(0, 11))
            ->mapWithKeys(function (int $mundur): array {
                $tanggal = now()->startOfMonth()->subMonthsNoOverflow($mundur);

                return [$tanggal->format('Y-m') => $tanggal->locale('id')->translatedFormat('F Y')];
            })
            ->all();
    }
}
