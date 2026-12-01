<?php

namespace Modules\Penugasan\Http\Controllers\Kinerja;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Penugasan\Http\Requests\Kinerja\PeriksaSkpRequest;
use Modules\Penugasan\Models\Skp;
use Modules\Penugasan\Models\UmpanBalikPerilaku;
use Modules\Penugasan\Services\SkpService;

/**
 * Halaman "SKP Bawahan": pejabat penilai mencocokkan salinan SKP bawahan dengan
 * e-Kinerja dan menandainya sesuai (FR-1.5).
 */
class SkpBawahanController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private readonly SkpService $skpService) {}

    public function index(Request $request): View
    {
        $this->authorize('lihatSkpBawahan', Skp::class);

        $tahun = (int) $request->integer('tahun', now()->year);
        $bawahan = $request->user()->bawahanAsnLangsung()
            ->with('profile.jabatan:id,nama')
            ->orderBy('nama')
            ->get(['id', 'nama']);

        $skpPerPegawai = Skp::query()
            ->whereIn('pegawai_id', $bawahan->pluck('id'))
            ->where('tahun', $tahun)
            ->aktif()
            ->withCount('rhk')
            ->get()
            ->keyBy('pegawai_id');

        // Urutan: yang perlu diperiksa atasan lebih dulu, lalu yang masih ditunggu dari pegawai.
        $urutanTahap = ['menunggu' => 0, 'diperbarui' => 0, 'belum_dicatat' => 1, 'belum_ada_rhk' => 2, 'dikembalikan' => 3, 'sesuai' => 4];

        $baris = $bawahan->map(function ($pegawai) use ($skpPerPegawai): array {
            $skp = $skpPerPegawai->get($pegawai->id);

            return ['pegawai' => $pegawai, 'skp' => $skp, 'tahap' => $skp?->tahap() ?? 'belum_dicatat'];
        })->sortBy(fn (array $item): string => $urutanTahap[$item['tahap']].'-'.$item['pegawai']->nama)->values();

        $ringkasan = [
            'perlu_diperiksa' => $baris->whereIn('tahap', ['menunggu', 'diperbarui'])->count(),
            'menunggu_pegawai' => $baris->whereIn('tahap', ['belum_dicatat', 'belum_ada_rhk', 'dikembalikan'])->count(),
            'sesuai' => $baris->where('tahap', 'sesuai')->count(),
        ];

        // E5: status umpan balik perilaku bulan berjalan untuk tiap bawahan.
        $perilakuBulanIni = UmpanBalikPerilaku::query()
            ->whereIn('pegawai_id', $bawahan->pluck('id'))
            ->untukPeriode(now()->year, now()->month)
            ->get()
            ->keyBy('pegawai_id');

        return view('penugasan::kinerja.skp-bawahan.index', [
            'tahun' => $tahun,
            'perilakuBulanIni' => $perilakuBulanIni,
            'labelBulanIni' => now()->locale('id')->translatedFormat('F Y'),
            'baris' => $baris,
            'ringkasan' => $ringkasan,
            'pilihanTahun' => range(now()->year + 1, now()->year - 2),
        ]);
    }

    public function periksa(PeriksaSkpRequest $request, Skp $skp): RedirectResponse
    {
        $this->authorize('periksa', $skp);

        if ($request->validated('hasil') === PeriksaSkpRequest::HASIL_SESUAI) {
            $this->skpService->tandaiSesuaiEkinerja($skp, $request->user());

            return back()->with('success', 'SKP ditandai sesuai e-Kinerja.');
        }

        $this->skpService->kembalikanKeDraf($skp, $request->validated('catatan'), $request->user());

        return back()->with('success', 'SKP dikembalikan ke draf beserta catatan.');
    }
}
