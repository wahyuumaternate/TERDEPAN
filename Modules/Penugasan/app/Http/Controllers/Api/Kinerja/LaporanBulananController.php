<?php

namespace Modules\Penugasan\Http\Controllers\Api\Kinerja;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Penugasan\Data\LaporanBulanan;
use Modules\Penugasan\Http\Requests\Kinerja\SimpanRealisasiTeksRequest;
use Modules\Penugasan\Models\BuktiDukungLink;
use Modules\Penugasan\Models\RealisasiTeks;
use Modules\Penugasan\Models\RencanaAksi;
use Modules\Penugasan\Services\BuktiDukungLinkService;
use Modules\Penugasan\Services\LaporanBulananService;

/**
 * @OA\Tag(
 *     name="Kinerja - Laporan Bulanan",
 *     description="Laporan bulanan siap salin per RHK (PRD E7). `teks_salin` berisi teks polos per kolom yang identik dengan tombol Salin di web."
 * )
 *
 * @OA\Get(path="/kinerja/laporan", security={{"bearerAuth":{}}}, tags={"Kinerja - Laporan Bulanan"},
 *     summary="Laporan bulanan milik user login. Pegawai Kontrak mendapat laporan kegiatan (tanpa RHK/rating).",
 *
 *     @OA\Parameter(name="tahun", in="query", required=true, @OA\Schema(type="integer", example=2027)),
 *     @OA\Parameter(name="bulan", in="query", required=true, @OA\Schema(type="integer", example=3)),
 *
 *     @OA\Response(response=200, description="OK")
 * )
 *
 * @OA\Get(path="/kinerja/laporan/pegawai/{pegawai}", security={{"bearerAuth":{}}}, tags={"Kinerja - Laporan Bulanan"},
 *     summary="Laporan bulanan bawahan (baca-saja) untuk atasan langsung, pimpinan, atau admin",
 *
 *     @OA\Parameter(name="pegawai", in="path", required=true, @OA\Schema(type="integer")),
 *     @OA\Parameter(name="tahun", in="query", required=true, @OA\Schema(type="integer")),
 *     @OA\Parameter(name="bulan", in="query", required=true, @OA\Schema(type="integer")),
 *
 *     @OA\Response(response=200, description="OK"),
 *     @OA\Response(response=403, description="Bukan atasan langsung/pimpinan/admin")
 * )
 *
 * @OA\Put(path="/kinerja/laporan/rencana-aksi/{rencanaAksi}/realisasi", security={{"bearerAuth":{}}}, tags={"Kinerja - Laporan Bulanan"},
 *     summary="Simpan suntingan kalimat realisasi rencana aksi",
 *
 *     @OA\Parameter(name="rencanaAksi", in="path", required=true, @OA\Schema(type="string", format="uuid")),
 *
 *     @OA\RequestBody(required=true, @OA\JsonContent(required={"teks_realisasi"}, @OA\Property(property="teks_realisasi", type="string"))),
 *
 *     @OA\Response(response=200, description="Tersimpan"),
 *     @OA\Response(response=403, description="Bukan pemilik / periode dikunci"),
 *     @OA\Response(response=422, description="Kosong atau lebih dari 5000 karakter")
 * )
 *
 * @OA\Delete(path="/kinerja/laporan/rencana-aksi/{rencanaAksi}/realisasi", security={{"bearerAuth":{}}}, tags={"Kinerja - Laporan Bulanan"},
 *     summary="Kembalikan realisasi ke kalimat otomatis",
 *
 *     @OA\Parameter(name="rencanaAksi", in="path", required=true, @OA\Schema(type="string", format="uuid")),
 *
 *     @OA\Response(response=200, description="OK"),
 *     @OA\Response(response=403, description="Bukan pemilik / periode dikunci")
 * )
 *
 * @OA\Post(path="/kinerja/laporan/bukti-link/{link}/cabut", security={{"bearerAuth":{}}}, tags={"Kinerja - Laporan Bulanan"},
 *     summary="Cabut link bukti dukung (pegawai pemilik atau Admin). Link baru dibuat saat laporan dibuka lagi.",
 *
 *     @OA\Parameter(name="link", in="path", required=true, @OA\Schema(type="string", format="uuid")),
 *
 *     @OA\Response(response=200, description="Dicabut"),
 *     @OA\Response(response=403, description="Bukan pemilik/admin atau sudah dicabut")
 * )
 */
class LaporanBulananController extends ApiKinerjaController
{
    public function __construct(
        private readonly LaporanBulananService $service,
        private readonly BuktiDukungLinkService $linkService,
    ) {}

    public function show(Request $request): JsonResponse
    {
        return $this->laporan($request, $request->user());
    }

    public function showPegawai(Request $request, User $pegawai): JsonResponse
    {
        return $this->laporan($request, $pegawai);
    }

    public function simpanRealisasi(SimpanRealisasiTeksRequest $request, RencanaAksi $rencanaAksi): JsonResponse
    {
        return $this->respon(
            $this->service->simpanRealisasi($rencanaAksi, $request->validated('teks_realisasi'), $request->user()),
            'Kalimat realisasi tersimpan',
        );
    }

    public function resetRealisasi(RencanaAksi $rencanaAksi): JsonResponse
    {
        $this->authorize('sunting', [RealisasiTeks::class, $rencanaAksi]);
        $this->service->resetRealisasi($rencanaAksi);

        return $this->respon(null, 'Realisasi kembali memakai kalimat otomatis');
    }

    public function cabutLink(Request $request, BuktiDukungLink $link): JsonResponse
    {
        $this->authorize('cabut', $link);
        $this->linkService->cabut($link, $request->user());

        return $this->respon(null, 'Link bukti dukung dicabut');
    }

    private function laporan(Request $request, User $pegawai): JsonResponse
    {
        $this->authorize('view', [LaporanBulanan::class, $pegawai]);
        $data = $request->validate(['tahun' => 'required|integer|between:2000,2100', 'bulan' => 'required|integer|between:1,12']);

        $laporan = $this->service->susun($pegawai, (int) $data['tahun'], (int) $data['bulan'], $request->user());

        return $this->respon([
            'pegawai' => ['id' => $laporan->pegawai->id, 'nama' => $laporan->pegawai->nama],
            'pejabat_penilai' => $laporan->pejabatPenilai?->only(['id', 'nama']),
            'tahun' => $laporan->tahun,
            'bulan' => $laporan->bulan,
            'status' => $laporan->status,
            'uji_coba' => $laporan->isUjiCoba,
            'mode_kegiatan' => $laporan->modeKegiatan,
            'terkunci' => $laporan->terkunci,
            'rhk' => $laporan->rhk,
            'tugas_lain_lain' => $laporan->tugasLainLain,
            'penutup' => $laporan->penutup,
            'teks_salin' => $laporan->teksSalin(),
        ]);
    }
}
