<?php

namespace Modules\Penugasan\Http\Controllers\Api\Kinerja;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Modules\Penugasan\Http\Requests\Kinerja\SimpanUmpanBalikPerilakuRequest;
use Modules\Penugasan\Models\UmpanBalikPerilaku;
use Modules\Penugasan\Services\UmpanBalikPerilakuService;

/**
 * @OA\Tag(
 *     name="Kinerja - Umpan Balik Perilaku",
 *     description="Umpan balik perilaku bulanan per aspek BerAKHLAK dan rating perilaku oleh pejabat penilai (atasan langsung). Sistem tidak memberi rekomendasi rating perilaku."
 * )
 *
 * @OA\Get(path="/kinerja/penilaian/{pegawai}/{tahun}/{bulan}/perilaku", security={{"bearerAuth":{}}}, tags={"Kinerja - Umpan Balik Perilaku"},
 *     summary="Umpan balik perilaku pegawai untuk satu bulan: tujuh aspek berurutan beserta ekspektasi khusus dari SKP aktif",
 *
 *     @OA\Parameter(name="pegawai", in="path", required=true, description="ID user pegawai", @OA\Schema(type="integer")),
 *     @OA\Parameter(name="tahun", in="path", required=true, @OA\Schema(type="integer", example=2027)),
 *     @OA\Parameter(name="bulan", in="path", required=true, @OA\Schema(type="integer", example=3)),
 *
 *     @OA\Response(response=200, description="OK. data.tersimpan = false bila belum pernah diisi"),
 *     @OA\Response(response=403, description="Bukan pejabat penilai, pimpinan, atau admin; atau pegawai bukan ASN"),
 *     @OA\Response(response=404, description="Pegawai tidak ditemukan / bulan tidak valid")
 * )
 *
 * @OA\Put(path="/kinerja/penilaian/{pegawai}/{tahun}/{bulan}/perilaku", security={{"bearerAuth":{}}}, tags={"Kinerja - Umpan Balik Perilaku"},
 *     summary="Simpan isi lengkap umpan balik perilaku (bisa bertahap). Aspek yang tidak dikirim atau kosong dihapus.",
 *
 *     @OA\Parameter(name="pegawai", in="path", required=true, @OA\Schema(type="integer")),
 *     @OA\Parameter(name="tahun", in="path", required=true, @OA\Schema(type="integer", example=2027)),
 *     @OA\Parameter(name="bulan", in="path", required=true, @OA\Schema(type="integer", example=3)),
 *
 *     @OA\RequestBody(required=true, @OA\JsonContent(
 *
 *         @OA\Property(property="rating_perilaku", type="string", nullable=true, enum={"di_bawah_ekspektasi","sesuai_ekspektasi","di_atas_ekspektasi"}, description="Boleh kosong selama belum penetapan. Bila bukan sesuai_ekspektasi, minimal satu aspek wajib diisi"),
 *         @OA\Property(property="aspek", type="object", description="Key: berorientasi_pelayanan, akuntabel, kompeten, harmonis, loyal, adaptif, kolaboratif", example={"kolaboratif": "Aktif berkoordinasi lintas bidang", "akuntabel": null})
 *     )),
 *
 *     @OA\Response(response=200, description="Tersimpan"),
 *     @OA\Response(response=403, description="Bukan pejabat penilai (atasan langsung) pegawai ASN ini"),
 *     @OA\Response(response=422, description="Validasi gagal / bulan yang akan datang / rating bukan Sesuai tanpa umpan balik aspek")
 * )
 */
class UmpanBalikPerilakuController extends ApiKinerjaController
{
    public function __construct(private readonly UmpanBalikPerilakuService $service) {}

    public function show(User $pegawai, int $tahun, int $bulan): JsonResponse
    {
        $this->authorize('view', [UmpanBalikPerilaku::class, $pegawai, $tahun, $bulan]);

        return $this->respon($this->service->susun($pegawai, $tahun, $bulan));
    }

    public function update(SimpanUmpanBalikPerilakuRequest $request, User $pegawai, int $tahun, int $bulan): JsonResponse
    {
        $this->service->simpan($pegawai, $tahun, $bulan, $request->dataUmpanBalik(), $request->user());

        return $this->respon($this->service->susun($pegawai, $tahun, $bulan), 'Umpan balik perilaku tersimpan');
    }
}
