<?php

namespace Modules\Penugasan\Http\Controllers\Api\Kinerja;

use Illuminate\Http\JsonResponse;
use Modules\Penugasan\Http\Requests\Kinerja\SimpanRhkRequest;
use Modules\Penugasan\Models\Rhk;
use Modules\Penugasan\Models\Skp;
use Modules\Penugasan\Services\SkpService;

/**
 * @OA\Post(path="/kinerja/skp/{skp}/rhk", security={{"bearerAuth":{}}}, tags={"Kinerja - SKP"},
 *     summary="Tambah RHK beserta indikator. teks_rhk disimpan persis (tidak di-trim). SKP yang sudah sesuai kembali ke draf.",
 *
 *     @OA\Parameter(name="skp", in="path", required=true, @OA\Schema(type="string", format="uuid")),
 *
 *     @OA\RequestBody(required=true, @OA\JsonContent(required={"jenis","teks_rhk","indikator"},
 *
 *         @OA\Property(property="jenis", type="string", enum={"utama","tambahan"}),
 *         @OA\Property(property="teks_rhk", type="string"),
 *         @OA\Property(property="rhk_atasan_diintervensi", type="string", nullable=true),
 *         @OA\Property(property="indikator", type="array", @OA\Items(
 *             required={"aspek","teks_indikator","target"},
 *             @OA\Property(property="aspek", type="string", enum={"kuantitas","kualitas","waktu"}),
 *             @OA\Property(property="teks_indikator", type="string"),
 *             @OA\Property(property="target", type="string", example="12 dokumen")
 *         ))
 *     )),
 *
 *     @OA\Response(response=201, description="Dibuat"),
 *     @OA\Response(response=422, description="Validasi gagal")
 * )
 *
 * @OA\Put(path="/kinerja/rhk/{rhk}", security={{"bearerAuth":{}}}, tags={"Kinerja - SKP"},
 *     summary="Ubah RHK. Daftar indikator dikirim lengkap dan menggantikan yang lama.",
 *
 *     @OA\Parameter(name="rhk", in="path", required=true, @OA\Schema(type="string", format="uuid")),
 *
 *     @OA\Response(response=200, description="OK")
 * )
 *
 * @OA\Delete(path="/kinerja/rhk/{rhk}", security={{"bearerAuth":{}}}, tags={"Kinerja - SKP"},
 *     summary="Hapus RHK beserta indikator dan rencana aksinya; urutan RHK lain dinomori ulang",
 *
 *     @OA\Parameter(name="rhk", in="path", required=true, @OA\Schema(type="string", format="uuid")),
 *
 *     @OA\Response(response=200, description="OK")
 * )
 *
 * @OA\Post(path="/kinerja/rhk/{rhk}/pindah/{arah}", security={{"bearerAuth":{}}}, tags={"Kinerja - SKP"},
 *     summary="Pindahkan urutan RHK satu langkah",
 *
 *     @OA\Parameter(name="rhk", in="path", required=true, @OA\Schema(type="string", format="uuid")),
 *     @OA\Parameter(name="arah", in="path", required=true, @OA\Schema(type="string", enum={"naik","turun"})),
 *
 *     @OA\Response(response=200, description="OK")
 * )
 */
class RhkController extends ApiKinerjaController
{
    public function __construct(private readonly SkpService $skpService) {}

    public function store(SimpanRhkRequest $request, Skp $skp): JsonResponse
    {
        $this->authorize('update', $skp);

        return $this->respon($this->skpService->simpanRhk($skp, $request->validated()), 'RHK ditambahkan', 201);
    }

    public function update(SimpanRhkRequest $request, Rhk $rhk): JsonResponse
    {
        $this->authorize('update', $rhk->skp);

        return $this->respon($this->skpService->simpanRhk($rhk->skp, $request->validated(), $rhk), 'RHK diperbarui');
    }

    public function destroy(Rhk $rhk): JsonResponse
    {
        $this->authorize('update', $rhk->skp);

        $this->skpService->hapusRhk($rhk->skp, $rhk);

        return $this->respon(null, 'RHK dihapus');
    }

    public function pindah(Rhk $rhk, string $arah): JsonResponse
    {
        $this->authorize('update', $rhk->skp);

        $this->skpService->pindahkanRhk($rhk->skp, $rhk, $arah);

        return $this->respon($rhk->skp->rhk()->get(['id', 'urutan']), 'Urutan RHK diperbarui');
    }
}
