<?php

namespace Modules\Penugasan\Http\Controllers\Kinerja;

use App\Http\Controllers\Controller;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Penugasan\Http\Requests\Kinerja\SimpanUmpanBalikPerilakuRequest;
use Modules\Penugasan\Models\UmpanBalikPerilaku;
use Modules\Penugasan\Services\UmpanBalikPerilakuService;

/**
 * Umpan balik perilaku bulanan (PRD E5). Sampai halaman penilaian bawahan (E6) tersedia,
 * GET menampilkan halaman tersendiri; permintaan JSON mendapat datanya saja.
 */
class UmpanBalikPerilakuController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private readonly UmpanBalikPerilakuService $service) {}

    public function show(Request $request, User $pegawai, int $tahun, int $bulan): View|JsonResponse
    {
        $this->authorize('view', [UmpanBalikPerilaku::class, $pegawai, $tahun, $bulan]);

        $data = $this->service->susun($pegawai, $tahun, $bulan);

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'data' => $data]);
        }

        $user = $request->user();
        $sekarang = CarbonImmutable::now();
        $periode = CarbonImmutable::create($tahun, $bulan, 1);
        $berikutnya = $periode->addMonthNoOverflow();

        return view('penugasan::kinerja.penilaian.perilaku', [
            'pegawai' => $pegawai->loadMissing('profile.jabatan:id,nama'),
            'data' => $data,
            'bisaKelola' => $user->can('kelola', [UmpanBalikPerilaku::class, $pegawai, $tahun, $bulan]),
            'adaBulanBerikutnya' => $berikutnya->lessThanOrEqualTo($sekarang->startOfMonth()),
            'bisaDiisi' => $periode->lessThanOrEqualTo($sekarang->startOfMonth()),
            'sebelumnya' => $periode->subMonthNoOverflow(),
            'berikutnya' => $berikutnya,
            'daftarBawahan' => $user->bawahanAsnLangsung()->orderBy('nama')->get(['id', 'nama']),
        ]);
    }

    public function update(SimpanUmpanBalikPerilakuRequest $request, User $pegawai, int $tahun, int $bulan): JsonResponse
    {
        $this->service->simpan($pegawai, $tahun, $bulan, $request->dataUmpanBalik(), $request->user());

        return response()->json([
            'success' => true,
            'message' => 'Umpan balik perilaku tersimpan.',
            'data' => $this->service->susun($pegawai, $tahun, $bulan),
        ]);
    }
}
