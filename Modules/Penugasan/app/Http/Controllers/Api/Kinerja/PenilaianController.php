<?php

namespace Modules\Penugasan\Http\Controllers\Api\Kinerja;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Penugasan\Http\Requests\Kinerja\BukaKunciPenilaianRequest;
use Modules\Penugasan\Http\Requests\Kinerja\SimpanUmpanBalikRhkRequest;
use Modules\Penugasan\Http\Requests\Kinerja\TetapkanPenilaianRequest;
use Modules\Penugasan\Models\PenilaianPeriodik;
use Modules\Penugasan\Services\DetailPenilaianPeriodik;
use Modules\Penugasan\Services\PenilaianPeriodikService;
use Modules\Penugasan\Services\RekapPimpinan;

/**
 * @OA\Tag(
 *     name="Kinerja - Penilaian Periodik",
 *     description="Rekap bulanan, rekomendasi rating hasil kerja (BR-5), umpan balik per RHK, penetapan rating & predikat oleh pejabat penilai, kunci periode. Selama SOP belum berlaku data berlabel uji_coba."
 * )
 *
 * @OA\Get(path="/kinerja/penilaian", security={{"bearerAuth":{}}}, tags={"Kinerja - Penilaian Periodik"},
 *     summary="Bawahan ASN langsung beserta rekap, rekomendasi, status perilaku, dan status penetapan untuk satu bulan",
 *
 *     @OA\Parameter(name="tahun", in="query", required=true, @OA\Schema(type="integer", example=2027)),
 *     @OA\Parameter(name="bulan", in="query", required=true, @OA\Schema(type="integer", example=3)),
 *
 *     @OA\Response(response=200, description="OK"),
 *     @OA\Response(response=403, description="Tidak punya bawahan ASN")
 * )
 *
 * @OA\Get(path="/kinerja/penilaian/{pegawai}/{tahun}/{bulan}", security={{"bearerAuth":{}}}, tags={"Kinerja - Penilaian Periodik"},
 *     summary="Detail penilaian: rekap, rekomendasi + alasan, tugas per RHK dengan verifikasi (termasuk dari pemberi tugas lain), umpan balik RHK & perilaku",
 *
 *     @OA\Parameter(name="pegawai", in="path", required=true, @OA\Schema(type="integer")),
 *     @OA\Parameter(name="tahun", in="path", required=true, @OA\Schema(type="integer")),
 *     @OA\Parameter(name="bulan", in="path", required=true, @OA\Schema(type="integer")),
 *
 *     @OA\Response(response=200, description="OK"),
 *     @OA\Response(response=403, description="Bukan penilai/pimpinan/admin; pegawai sendiri sebelum ditetapkan"),
 *     @OA\Response(response=404, description="Pegawai bukan ASN yang dinilai")
 * )
 *
 * @OA\Put(path="/kinerja/penilaian/{pegawai}/{tahun}/{bulan}/umpan-balik-rhk", security={{"bearerAuth":{}}}, tags={"Kinerja - Penilaian Periodik"},
 *     summary="Simpan umpan balik hasil kerja per RHK (key = id RHK SKP aktif). Nilai kosong menghapus.",
 *
 *     @OA\Parameter(name="pegawai", in="path", required=true, @OA\Schema(type="integer")),
 *     @OA\Parameter(name="tahun", in="path", required=true, @OA\Schema(type="integer")),
 *     @OA\Parameter(name="bulan", in="path", required=true, @OA\Schema(type="integer")),
 *
 *     @OA\RequestBody(required=true, @OA\JsonContent(required={"umpan_balik_rhk"},
 *
 *         @OA\Property(property="umpan_balik_rhk", type="object", example={"9d1c…-uuid": "Dokumen tersusun lengkap dan tepat waktu."})
 *     )),
 *
 *     @OA\Response(response=200, description="Tersimpan"),
 *     @OA\Response(response=403, description="Bukan pejabat penilai / periode dikunci"),
 *     @OA\Response(response=422, description="RHK bukan milik SKP aktif pegawai")
 * )
 *
 * @OA\Post(path="/kinerja/penilaian/{pegawai}/{tahun}/{bulan}/tetapkan", security={{"bearerAuth":{}}}, tags={"Kinerja - Penilaian Periodik"},
 *     summary="Tetapkan/ubah rating hasil kerja. Rating perilaku diambil dari umpan balik perilaku; predikat dihitung dari kuadran.",
 *
 *     @OA\Parameter(name="pegawai", in="path", required=true, @OA\Schema(type="integer")),
 *     @OA\Parameter(name="tahun", in="path", required=true, @OA\Schema(type="integer")),
 *     @OA\Parameter(name="bulan", in="path", required=true, @OA\Schema(type="integer")),
 *
 *     @OA\RequestBody(required=true, @OA\JsonContent(required={"rating_hasil_kerja"},
 *
 *         @OA\Property(property="rating_hasil_kerja", type="string", enum={"di_bawah_ekspektasi","sesuai_ekspektasi","di_atas_ekspektasi"}),
 *         @OA\Property(property="alasan_penyesuaian", type="string", description="Wajib bila berbeda dari rekomendasi"),
 *         @OA\Property(property="umpan_balik_rhk", type="object")
 *     )),
 *
 *     @OA\Response(response=200, description="Ditetapkan"),
 *     @OA\Response(response=403, description="Bukan pejabat penilai (atasan langsung) / periode dikunci"),
 *     @OA\Response(response=422, description="Rating perilaku belum ada / alasan kosong padahal berbeda dari rekomendasi / bulan mendatang")
 * )
 *
 * @OA\Post(path="/kinerja/penilaian/{pegawai}/{tahun}/{bulan}/buka-kunci", security={{"bearerAuth":{}}}, tags={"Kinerja - Penilaian Periodik"},
 *     summary="Admin membuka kunci penilaian (alasan wajib, tercatat di jejak audit)",
 *
 *     @OA\Parameter(name="pegawai", in="path", required=true, @OA\Schema(type="integer")),
 *     @OA\Parameter(name="tahun", in="path", required=true, @OA\Schema(type="integer")),
 *     @OA\Parameter(name="bulan", in="path", required=true, @OA\Schema(type="integer")),
 *
 *     @OA\RequestBody(required=true, @OA\JsonContent(required={"alasan"}, @OA\Property(property="alasan", type="string"))),
 *
 *     @OA\Response(response=200, description="Kunci dibuka"),
 *     @OA\Response(response=403, description="Bukan admin / penilaian tidak dikunci")
 * )
 *
 * @OA\Get(path="/kinerja/penilaian-saya", security={{"bearerAuth":{}}}, tags={"Kinerja - Penilaian Periodik"},
 *     summary="Penilaian milik user login per bulan; angka & rating hanya untuk bulan yang sudah ditetapkan",
 *
 *     @OA\Parameter(name="tahun", in="query", @OA\Schema(type="integer")),
 *
 *     @OA\Response(response=200, description="OK")
 * )
 *
 * @OA\Get(path="/kinerja/rekap-pimpinan", security={{"bearerAuth":{}}}, tags={"Kinerja - Penilaian Periodik"},
 *     summary="Sebaran predikat per bidang, penetapan tepat waktu, sebaran kualitas per penilai. Kabid hanya bidangnya.",
 *
 *     @OA\Parameter(name="tahun", in="query", required=true, @OA\Schema(type="integer")),
 *     @OA\Parameter(name="bulan", in="query", required=true, @OA\Schema(type="integer")),
 *
 *     @OA\Response(response=200, description="OK"),
 *     @OA\Response(response=403, description="Bukan Kaban/Sekban/Kabid/Admin")
 * )
 *
 * @OA\Get(path="/kinerja/penilaian/{pegawai}/{tahun}/triwulan/{triwulan}", security={{"bearerAuth":{}}}, tags={"Kinerja - Penilaian Periodik"},
 *     summary="Rekap triwulan (jumlah tiga bulan) beserta rekomendasi BR-5 atas totalnya",
 *
 *     @OA\Parameter(name="pegawai", in="path", required=true, @OA\Schema(type="integer")),
 *     @OA\Parameter(name="tahun", in="path", required=true, @OA\Schema(type="integer")),
 *     @OA\Parameter(name="triwulan", in="path", required=true, @OA\Schema(type="integer", minimum=1, maximum=4)),
 *
 *     @OA\Response(response=200, description="OK"),
 *     @OA\Response(response=403, description="Bukan penilai/pimpinan/admin")
 * )
 */
class PenilaianController extends ApiKinerjaController
{
    public function __construct(
        private readonly PenilaianPeriodikService $service,
        private readonly DetailPenilaianPeriodik $detail,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', PenilaianPeriodik::class);
        $data = $request->validate(['tahun' => 'required|integer|between:2000,2100', 'bulan' => 'required|integer|between:1,12']);

        $bawahan = $request->user()->bawahanAsnLangsung()->with('profile')->orderBy('nama')->get();

        $baris = $bawahan->map(function (User $pegawai) use ($data): array {
            $penilaian = PenilaianPeriodik::query()->where('pegawai_id', $pegawai->id)->untukPeriode($data['tahun'], $data['bulan'])->first()
                ?? $this->service->hitungUlang($pegawai, $data['tahun'], $data['bulan']);

            return [
                'pegawai' => ['id' => $pegawai->id, 'nama' => $pegawai->nama],
                'penilaian' => $penilaian,
                'status_tampilan' => $penilaian->statusTampilan()[0],
            ];
        });

        return $this->respon(['bawahan' => $baris, 'uji_coba' => ! config('penugasan.kinerja.sop_berlaku')]);
    }

    public function show(Request $request, User $pegawai, int $tahun, int $bulan): JsonResponse
    {
        abort_unless($this->service->dinilai($pegawai), 404);

        $penilaian = $this->service->temukanAtauBaru($pegawai, $tahun, $bulan);
        $this->authorize('view', $penilaian);

        if (! $penilaian->terkunci() && $tahun * 12 + $bulan <= now()->year * 12 + now()->month) {
            $penilaian = $this->service->hitungUlang($pegawai, $tahun, $bulan);
        }

        return $this->respon($this->detail->keArray($this->detail->susun($penilaian), $request->user()));
    }

    public function simpanUmpanBalikRhk(SimpanUmpanBalikRhkRequest $request): JsonResponse
    {
        $this->service->simpanUmpanBalikRhk($request->penilaian(), $request->validated('umpan_balik_rhk'));

        return $this->respon($request->penilaian()->umpanBalikRhk()->get(), 'Umpan balik hasil kerja tersimpan');
    }

    public function tetapkan(TetapkanPenilaianRequest $request): JsonResponse
    {
        $penilaian = $this->service->tetapkan($request->penilaian(), $request->validated(), $request->user());

        return $this->respon($penilaian, 'Penilaian ditetapkan');
    }

    public function bukaKunci(BukaKunciPenilaianRequest $request): JsonResponse
    {
        return $this->respon(
            $this->service->bukaKunci($request->penilaian(), $request->validated('alasan'), $request->user()),
            'Kunci penilaian dibuka',
        );
    }

    public function saya(Request $request): JsonResponse
    {
        $this->authorize('viewOwn', PenilaianPeriodik::class);
        $tahun = (int) $request->integer('tahun', now()->year);

        $penilaian = PenilaianPeriodik::query()
            ->with(['penilai:id,nama', 'umpanBalikRhk.rhk:id,teks_rhk'])
            ->where('pegawai_id', $request->user()->id)
            ->where('tahun', $tahun)
            ->orderBy('bulan')
            ->get()
            ->map(fn (PenilaianPeriodik $item): array => $item->sudahDitetapkan()
                ? $item->toArray()
                : ['bulan' => $item->bulan, 'status' => 'belum_ditetapkan']);

        return $this->respon(['tahun' => $tahun, 'penilaian' => $penilaian, 'uji_coba' => ! config('penugasan.kinerja.sop_berlaku')]);
    }

    public function rekapPimpinan(Request $request, RekapPimpinan $rekap): JsonResponse
    {
        $this->authorize('lihatRekapPimpinan', PenilaianPeriodik::class);
        $data = $request->validate(['tahun' => 'required|integer|between:2000,2100', 'bulan' => 'required|integer|between:1,12']);
        $user = $request->user();
        $bidangId = $user->can('lihatSemuaBidang', PenilaianPeriodik::class) ? null : (int) $user->profile?->bidang_id;

        return $this->respon($rekap->susun($data['tahun'], $data['bulan'], $bidangId));
    }

    public function triwulan(User $pegawai, int $tahun, int $triwulan): JsonResponse
    {
        abort_unless($this->service->dinilai($pegawai), 404);
        $this->authorize('view', $this->service->temukanAtauBaru($pegawai, $tahun, $triwulan * 3));
        abort_if(request()->user()->is($pegawai), 403);

        return $this->respon($this->service->rekapTriwulan($pegawai, $tahun, $triwulan));
    }
}
