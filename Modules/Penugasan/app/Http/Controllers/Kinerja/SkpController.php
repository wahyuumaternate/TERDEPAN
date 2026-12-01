<?php

namespace Modules\Penugasan\Http\Controllers\Kinerja;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Penugasan\Enums\AspekBerakhlak;
use Modules\Penugasan\Http\Requests\Kinerja\SimpanEkspektasiPerilakuRequest;
use Modules\Penugasan\Http\Requests\Kinerja\StoreSkpRequest;
use Modules\Penugasan\Http\Requests\Kinerja\UpdateSkpRequest;
use Modules\Penugasan\Models\RencanaAksi;
use Modules\Penugasan\Models\Skp;
use Modules\Penugasan\Services\RencanaAksiService;
use Modules\Penugasan\Services\SkpService;

/**
 * Halaman "SKP Saya" (PRD E1).
 */
class SkpController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private readonly SkpService $skpService,
        private readonly RencanaAksiService $rencanaAksiService,
    ) {}

    public const TAB_RHK = 'rhk';

    public const TAB_RENCANA_AKSI = 'rencana-aksi';

    public const TAB_PERILAKU = 'perilaku';

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Skp::class);

        $daftarSkp = Skp::query()
            ->where('pegawai_id', $request->user()->id)
            ->with('pejabatPenilai:id,nama')
            ->withCount('rhk')
            ->orderByDesc('tahun')
            ->orderByDesc('versi')
            ->get();

        $tahunSekarang = now()->year;
        $tahunBerSkp = $daftarSkp->where('is_aktif', true)->pluck('tahun')->all();

        return view('penugasan::kinerja.skp.index', [
            'skpTahunIni' => $daftarSkp->first(fn (Skp $skp) => $skp->tahun === $tahunSekarang && $skp->is_aktif),
            'skpLainnya' => $daftarSkp->reject(fn (Skp $skp) => $skp->tahun === $tahunSekarang && $skp->is_aktif)->values(),
            'pilihanTahun' => array_values(array_diff([$tahunSekarang, $tahunSekarang + 1], $tahunBerSkp)),
            'pejabatPenilai' => $request->user()->pejabatPenilai(),
            'tahunSekarang' => $tahunSekarang,
        ]);
    }

    public function store(StoreSkpRequest $request): RedirectResponse
    {
        $this->authorize('create', Skp::class);

        $skp = $this->skpService->buat($request->user(), $request->validated());

        return redirect()->route('kinerja.skp.show', $skp)
            ->with('success', "SKP {$skp->tahun} dibuat. Tambahkan RHK sesuai e-Kinerja.");
    }

    public function show(Request $request, Skp $skp): View
    {
        $this->authorize('view', $skp);

        $bulan = (int) $request->integer('bulan', $skp->tahun === now()->year ? now()->month : 1);
        $bulan = min(max($bulan, 1), 12);

        $skp->load([
            'pegawai:id,nama',
            'pejabatPenilai:id,nama',
            'pemeriksa:id,nama',
            'ekspektasiPerilaku',
            'rhk.indikator',
            'rhk.rencanaAksi' => fn ($query) => $query->where('bulan', $bulan),
        ])->loadCount('rhk');

        $user = $request->user();
        $bisaKelolaSkp = $user->can('kelolaRencanaAksi', $skp);

        $jumlahRencanaAksiPerBulan = RencanaAksi::query()
            ->whereIn('rhk_id', $skp->rhk->pluck('id'))
            ->selectRaw('bulan, count(*) as jumlah')
            ->groupBy('bulan')
            ->pluck('jumlah', 'bulan');

        $bulanTerkunci = collect(range(1, 12))
            ->filter(fn (int $nomor): bool => $bisaKelolaSkp && ! $this->rencanaAksiService->bisaDiubah($skp, $nomor))
            ->values()
            ->all();

        return view('penugasan::kinerja.skp.show', [
            'skp' => $skp,
            'bulan' => $bulan,
            'tab' => $this->tabAktif($request, $skp),
            'aspekBerakhlak' => AspekBerakhlak::cases(),
            'ekspektasi' => $skp->ekspektasiPerilaku->mapWithKeys(fn ($item) => [$item->aspek->value => $item->ekspektasi]),
            'jumlahRencanaAksiPerBulan' => $jumlahRencanaAksiPerBulan,
            'bulanTerkunci' => $bulanTerkunci,
            'jumlahIndikator' => $skp->rhk->sum(fn ($rhk) => $rhk->indikator->count()),
            'bisaUbah' => $user->can('update', $skp),
            'bisaKelolaRencanaAksi' => $bisaKelolaSkp && ! in_array($bulan, $bulanTerkunci, true),
            'bisaPeriksa' => $user->can('periksa', $skp),
        ]);
    }

    /**
     * Tab dari query `tab`; bawaan "Rencana Aksi" untuk pemilik SKP yang sudah sesuai
     * (pekerjaan rutin bulanan), selainnya "RHK" (yang perlu dilengkapi/diperiksa).
     */
    private function tabAktif(Request $request, Skp $skp): string
    {
        $tab = $request->query('tab');

        if (in_array($tab, [self::TAB_RHK, self::TAB_RENCANA_AKSI, self::TAB_PERILAKU], true)) {
            return $tab;
        }

        return $skp->sesuaiEkinerja() && $request->user()->id === $skp->pegawai_id
            ? self::TAB_RENCANA_AKSI
            : self::TAB_RHK;
    }

    public function update(UpdateSkpRequest $request, Skp $skp): RedirectResponse
    {
        $this->authorize('update', $skp);

        $this->skpService->perbarui($skp, $request->validated());

        return back()->with('success', 'Periode SKP diperbarui.');
    }

    public function simpanEkspektasi(SimpanEkspektasiPerilakuRequest $request, Skp $skp): RedirectResponse
    {
        $this->authorize('update', $skp);

        $this->skpService->simpanEkspektasiPerilaku($skp, $request->validated('ekspektasi'));

        return back()->with('success', 'Ekspektasi perilaku disimpan.');
    }

    public function versiBaru(Skp $skp): RedirectResponse
    {
        $this->authorize('buatVersiBaru', $skp);

        $baru = $this->skpService->buatVersiBaru($skp);

        return redirect()->route('kinerja.skp.show', $baru)
            ->with('success', "SKP versi {$baru->versi} dibuat dari versi sebelumnya. Sesuaikan RHK dengan e-Kinerja.");
    }
}
