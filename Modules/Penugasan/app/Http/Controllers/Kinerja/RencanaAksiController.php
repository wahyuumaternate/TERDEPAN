<?php

namespace Modules\Penugasan\Http\Controllers\Kinerja;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Modules\Penugasan\Http\Requests\Kinerja\RencanaAksiPenerimaRequest;
use Modules\Penugasan\Http\Requests\Kinerja\SalinRencanaAksiRequest;
use Modules\Penugasan\Http\Requests\Kinerja\SimpanRencanaAksiRequest;
use Modules\Penugasan\Models\RencanaAksi;
use Modules\Penugasan\Models\Rhk;
use Modules\Penugasan\Models\Skp;
use Modules\Penugasan\Services\RencanaAksiService;

class RencanaAksiController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private readonly RencanaAksiService $rencanaAksiService) {}

    public function store(SimpanRencanaAksiRequest $request, Rhk $rhk): RedirectResponse
    {
        $this->authorize('kelolaRencanaAksi', $rhk->skp);

        $rencanaAksi = $this->rencanaAksiService->simpan($rhk, $request->validated());

        return redirect()->route('kinerja.skp.show', [$rhk->skp_id, 'tab' => SkpController::TAB_RENCANA_AKSI, 'bulan' => $rencanaAksi->bulan])
            ->with('success', 'Rencana aksi ditambahkan.');
    }

    public function update(SimpanRencanaAksiRequest $request, RencanaAksi $rencanaAksi): RedirectResponse
    {
        $this->authorize('kelolaRencanaAksi', $rencanaAksi->rhk->skp);

        $this->rencanaAksiService->perbarui($rencanaAksi, $request->validated());

        return back()->with('success', 'Rencana aksi diperbarui.');
    }

    public function destroy(RencanaAksi $rencanaAksi): RedirectResponse
    {
        $this->authorize('kelolaRencanaAksi', $rencanaAksi->rhk->skp);

        $this->rencanaAksiService->hapus($rencanaAksi);

        return back()->with('success', 'Rencana aksi dihapus.');
    }

    public function salin(SalinRencanaAksiRequest $request, Skp $skp): RedirectResponse
    {
        $this->authorize('kelolaRencanaAksi', $skp);

        $bulan = (int) $request->validated('bulan');
        $dibuat = $this->rencanaAksiService->salinDariBulanSebelumnya($skp, $bulan);

        return redirect()->route('kinerja.skp.show', [$skp, 'tab' => SkpController::TAB_RENCANA_AKSI, 'bulan' => $bulan])->with(
            'success',
            $dibuat->isEmpty()
                ? 'Tidak ada rencana aksi yang disalin (semua RHK sudah punya rencana aksi bulan ini, atau bulan lalu kosong).'
                : "{$dibuat->count()} rencana aksi disalin dari bulan sebelumnya.",
        );
    }

    /**
     * JSON rencana aksi penerima tugas untuk form penugasan (dipakai E2). Boleh dibuka
     * oleh pegawai itu sendiri (tugas mandiri) atau oleh yang berwenang memberinya tugas.
     */
    public function untukPegawai(RencanaAksiPenerimaRequest $request, User $pegawai): JsonResponse
    {
        $this->authorize('lihatRencanaAksiPegawai', [Skp::class, $pegawai]);

        $daftar = $this->rencanaAksiService->daftarUntukPenerima(
            $pegawai,
            (int) $request->validated('tahun'),
            (int) $request->validated('bulan'),
        );

        return response()->json([
            'status' => true,
            'message' => 'OK',
            'data' => $daftar->map(fn (RencanaAksi $rencanaAksi): array => [
                'id' => $rencanaAksi->id,
                'uraian' => $rencanaAksi->uraian,
                'target_kuantitas' => $rencanaAksi->target_kuantitas,
                'satuan' => $rencanaAksi->satuan,
                'rhk' => [
                    'id' => $rencanaAksi->rhk->id,
                    'urutan' => $rencanaAksi->rhk->urutan,
                    'jenis' => $rencanaAksi->rhk->jenis,
                    'teks_rhk' => $rencanaAksi->rhk->teks_rhk,
                ],
            ])->values(),
        ]);
    }
}
