<?php

namespace Modules\Penugasan\Http\Controllers\Api\Kinerja;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Modules\Penugasan\Http\Requests\Kinerja\RencanaAksiPenerimaRequest;
use Modules\Penugasan\Http\Requests\Kinerja\SalinRencanaAksiRequest;
use Modules\Penugasan\Http\Requests\Kinerja\SimpanRencanaAksiRequest;
use Modules\Penugasan\Models\RencanaAksi;
use Modules\Penugasan\Models\Rhk;
use Modules\Penugasan\Models\Skp;
use Modules\Penugasan\Services\RencanaAksiService;

/**
 * @OA\Post(path="/kinerja/rhk/{rhk}/rencana-aksi", security={{"bearerAuth":{}}}, tags={"Kinerja - SKP"},
 *     summary="Tambah rencana aksi bulanan. Bulan berjalan hanya bisa diisi sampai tanggal 5 pukul 23.59 WIT.",
 *
 *     @OA\Parameter(name="rhk", in="path", required=true, @OA\Schema(type="string", format="uuid")),
 *
 *     @OA\RequestBody(required=true, @OA\JsonContent(required={"bulan","uraian"},
 *
 *         @OA\Property(property="bulan", type="integer", example=3),
 *         @OA\Property(property="uraian", type="string"),
 *         @OA\Property(property="target_kuantitas", type="number", nullable=true, example=3),
 *         @OA\Property(property="satuan", type="string", nullable=true, example="laporan", description="Wajib bila ada target_kuantitas")
 *     )),
 *
 *     @OA\Response(response=201, description="Dibuat"),
 *     @OA\Response(response=422, description="Validasi gagal / lewat batas pengisian")
 * )
 *
 * @OA\Put(path="/kinerja/rencana-aksi/{rencanaAksi}", security={{"bearerAuth":{}}}, tags={"Kinerja - SKP"},
 *     summary="Ubah rencana aksi (bulan tidak dapat diubah)",
 *
 *     @OA\Parameter(name="rencanaAksi", in="path", required=true, @OA\Schema(type="string", format="uuid")),
 *
 *     @OA\Response(response=200, description="OK")
 * )
 *
 * @OA\Delete(path="/kinerja/rencana-aksi/{rencanaAksi}", security={{"bearerAuth":{}}}, tags={"Kinerja - SKP"},
 *     summary="Hapus rencana aksi",
 *
 *     @OA\Parameter(name="rencanaAksi", in="path", required=true, @OA\Schema(type="string", format="uuid")),
 *
 *     @OA\Response(response=200, description="OK")
 * )
 *
 * @OA\Post(path="/kinerja/skp/{skp}/rencana-aksi/salin", security={{"bearerAuth":{}}}, tags={"Kinerja - SKP"},
 *     summary="Salin rencana aksi bulan sebelumnya ke bulan tujuan, untuk RHK yang belum punya rencana aksi di bulan tujuan",
 *
 *     @OA\Parameter(name="skp", in="path", required=true, @OA\Schema(type="string", format="uuid")),
 *
 *     @OA\RequestBody(required=true, @OA\JsonContent(required={"bulan"}, @OA\Property(property="bulan", type="integer", example=3))),
 *
 *     @OA\Response(response=201, description="Rencana aksi yang baru dibuat"),
 *     @OA\Response(response=422, description="Januari / lewat batas pengisian")
 * )
 *
 * @OA\Get(path="/kinerja/pegawai/{pegawai}/rencana-aksi", security={{"bearerAuth":{}}}, tags={"Kinerja - SKP"},
 *     summary="Rencana aksi penerima tugas pada bulan tertentu (dari SKP aktif yang sudah sesuai e-Kinerja), untuk form penugasan",
 *
 *     @OA\Parameter(name="pegawai", in="path", required=true, @OA\Schema(type="integer")),
 *     @OA\Parameter(name="tahun", in="query", required=true, @OA\Schema(type="integer", example=2027)),
 *     @OA\Parameter(name="bulan", in="query", required=true, @OA\Schema(type="integer", example=3)),
 *
 *     @OA\Response(response=200, description="OK"),
 *     @OA\Response(response=403, description="Bukan pegawai itu sendiri, atasan langsungnya, atau yang berwenang memberinya tugas")
 * )
 */
class RencanaAksiController extends ApiKinerjaController
{
    public function __construct(private readonly RencanaAksiService $rencanaAksiService) {}

    public function store(SimpanRencanaAksiRequest $request, Rhk $rhk): JsonResponse
    {
        $this->authorize('kelolaRencanaAksi', $rhk->skp);

        return $this->respon($this->rencanaAksiService->simpan($rhk, $request->validated()), 'Rencana aksi ditambahkan', 201);
    }

    public function update(SimpanRencanaAksiRequest $request, RencanaAksi $rencanaAksi): JsonResponse
    {
        $this->authorize('kelolaRencanaAksi', $rencanaAksi->rhk->skp);

        return $this->respon($this->rencanaAksiService->perbarui($rencanaAksi, $request->validated()), 'Rencana aksi diperbarui');
    }

    public function destroy(RencanaAksi $rencanaAksi): JsonResponse
    {
        $this->authorize('kelolaRencanaAksi', $rencanaAksi->rhk->skp);

        $this->rencanaAksiService->hapus($rencanaAksi);

        return $this->respon(null, 'Rencana aksi dihapus');
    }

    public function salin(SalinRencanaAksiRequest $request, Skp $skp): JsonResponse
    {
        $this->authorize('kelolaRencanaAksi', $skp);

        $dibuat = $this->rencanaAksiService->salinDariBulanSebelumnya($skp, (int) $request->validated('bulan'));

        return $this->respon($dibuat, "{$dibuat->count()} rencana aksi disalin", 201);
    }

    public function untukPegawai(RencanaAksiPenerimaRequest $request, User $pegawai): JsonResponse
    {
        $this->authorize('lihatRencanaAksiPegawai', [Skp::class, $pegawai]);

        return $this->respon($this->rencanaAksiService->daftarUntukPenerima(
            $pegawai,
            (int) $request->validated('tahun'),
            (int) $request->validated('bulan'),
        ));
    }
}
