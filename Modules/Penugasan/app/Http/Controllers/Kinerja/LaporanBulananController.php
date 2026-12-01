<?php

namespace Modules\Penugasan\Http\Controllers\Kinerja;

use App\Http\Controllers\Controller;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Modules\Penugasan\Data\LaporanBulanan;
use Modules\Penugasan\Http\Requests\Kinerja\SimpanRealisasiTeksRequest;
use Modules\Penugasan\Models\BuktiDukungLink;
use Modules\Penugasan\Models\RealisasiTeks;
use Modules\Penugasan\Models\RencanaAksi;
use Modules\Penugasan\Services\BuktiDukungLinkService;
use Modules\Penugasan\Services\EksporLaporanBulanan;
use Modules\Penugasan\Services\LaporanBulananService;
use Modules\Penugasan\Services\PeriodeKinerja;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Laporan bulanan siap salin (PRD E7): milik sendiri (bisa disunting) atau milik bawahan
 * (baca-saja untuk atasan/pimpinan), plus ekspor PDF dan CSV.
 */
class LaporanBulananController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private readonly LaporanBulananService $service,
        private readonly BuktiDukungLinkService $linkService,
        private readonly PeriodeKinerja $periode,
        private readonly EksporLaporanBulanan $ekspor,
    ) {}

    public function show(Request $request): View
    {
        return $this->tampilkan($request, $request->user());
    }

    public function showPegawai(Request $request, User $pegawai): View
    {
        return $this->tampilkan($request, $pegawai);
    }

    public function simpanRealisasi(SimpanRealisasiTeksRequest $request, RencanaAksi $rencanaAksi): JsonResponse
    {
        $this->service->simpanRealisasi($rencanaAksi, $request->validated('teks_realisasi'), $request->user());

        return response()->json(['success' => true, 'message' => 'Kalimat realisasi tersimpan.']);
    }

    public function resetRealisasi(Request $request, RencanaAksi $rencanaAksi): JsonResponse
    {
        $this->authorize('sunting', [RealisasiTeks::class, $rencanaAksi]);
        $this->service->resetRealisasi($rencanaAksi);

        return response()->json(['success' => true, 'message' => 'Realisasi kembali memakai kalimat otomatis.']);
    }

    public function cabutLink(Request $request, BuktiDukungLink $link): JsonResponse
    {
        $this->authorize('cabut', $link);
        $this->linkService->cabut($link, $request->user());

        return response()->json(['success' => true, 'message' => 'Link dicabut. Link baru dibuat saat laporan dibuka kembali.']);
    }

    public function pdf(Request $request): Response
    {
        $laporan = $this->laporan($request, $request->user());

        return Pdf::loadView('penugasan::kinerja.laporan.pdf', ['laporan' => $laporan, 'teks' => $laporan->teksSalin()])
            ->setPaper('a4')
            ->download($this->namaBerkas($laporan, 'pdf'));
    }

    public function excel(Request $request): StreamedResponse
    {
        $laporan = $this->laporan($request, $request->user());

        return $this->ekspor->csv($laporan, $this->namaBerkas($laporan, 'csv'));
    }

    private function tampilkan(Request $request, User $pegawai): View
    {
        $laporan = $this->laporan($request, $pegawai);
        $user = $request->user();

        return view('penugasan::kinerja.laporan.show', [
            'laporan' => $laporan,
            'teks' => $laporan->teksSalin(),
            'milikSendiri' => $user->is($pegawai),
            'bisaSunting' => $user->is($pegawai) && ! $laporan->terkunci,
            'pilihanBulan' => collect(range(0, 11))->mapWithKeys(function (int $mundur): array {
                $tanggal = now()->startOfMonth()->subMonthsNoOverflow($mundur);

                return [$tanggal->format('Y-m') => $tanggal->locale('id')->translatedFormat('F Y')];
            })->all(),
        ]);
    }

    private function laporan(Request $request, User $pegawai): LaporanBulanan
    {
        $this->authorize('view', [LaporanBulanan::class, $pegawai]);
        [$tahun, $bulan] = $this->periodeDipilih($request);

        return $this->service->susun($pegawai, $tahun, $bulan, $request->user());
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function periodeDipilih(Request $request): array
    {
        if (preg_match('/^(20\d{2})-(0[1-9]|1[0-2])$/', $request->string('periode')->toString(), $cocok)) {
            return [(int) $cocok[1], (int) $cocok[2]];
        }

        $tahun = $request->integer('tahun');
        $bulan = $request->integer('bulan');

        return $tahun >= 2000 && $tahun <= 2100 && $bulan >= 1 && $bulan <= 12 ? [$tahun, $bulan] : $this->periode->periodeBawaan();
    }

    private function namaBerkas(LaporanBulanan $laporan, string $ekstensi): string
    {
        return sprintf('laporan-kinerja-%s-%d-%02d.%s', Str::slug($laporan->pegawai->nama), $laporan->tahun, $laporan->bulan, $ekstensi);
    }
}
