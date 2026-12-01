<?php

namespace Modules\Penugasan\Http\Controllers\Api\Kinerja;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Penugasan\Http\Requests\Kinerja\PeriksaSkpRequest;
use Modules\Penugasan\Http\Requests\Kinerja\SimpanEkspektasiPerilakuRequest;
use Modules\Penugasan\Http\Requests\Kinerja\StoreSkpRequest;
use Modules\Penugasan\Http\Requests\Kinerja\UpdateSkpRequest;
use Modules\Penugasan\Models\Skp;
use Modules\Penugasan\Services\RencanaAksiService;
use Modules\Penugasan\Services\SkpService;

/**
 * @OA\Tag(
 *     name="Kinerja - SKP",
 *     description="Salinan SKP pegawai ASN dari e-Kinerja BKN: SKP, RHK, indikator, ekspektasi perilaku, rencana aksi bulanan. Tanggal dalam WIT dengan offset (+09:00)."
 * )
 *
 * @OA\Get(path="/kinerja/skp", security={{"bearerAuth":{}}}, tags={"Kinerja - SKP"},
 *     summary="Daftar SKP milik user login (semua tahun dan versi)",
 *
 *     @OA\Response(response=200, description="OK"),
 *     @OA\Response(response=403, description="Bukan pegawai ASN")
 * )
 *
 * @OA\Post(path="/kinerja/skp", security={{"bearerAuth":{}}}, tags={"Kinerja - SKP"},
 *     summary="Catat SKP tahunan. Pejabat penilai otomatis = atasan langsung. Satu SKP aktif per tahun.",
 *
 *     @OA\RequestBody(required=true, @OA\JsonContent(required={"tahun"},
 *
 *         @OA\Property(property="tahun", type="integer", example=2027),
 *         @OA\Property(property="periode_mulai", type="string", format="date", example="2027-01-01"),
 *         @OA\Property(property="periode_selesai", type="string", format="date", example="2027-12-31")
 *     )),
 *
 *     @OA\Response(response=201, description="Dibuat"),
 *     @OA\Response(response=422, description="Validasi gagal / SKP tahun itu sudah ada / atasan langsung belum tercatat")
 * )
 *
 * @OA\Get(path="/kinerja/skp/{skp}", security={{"bearerAuth":{}}}, tags={"Kinerja - SKP"},
 *     summary="Detail SKP beserta RHK, indikator, ekspektasi perilaku, dan rencana aksi bulan tertentu",
 *
 *     @OA\Parameter(name="skp", in="path", required=true, @OA\Schema(type="string", format="uuid")),
 *     @OA\Parameter(name="bulan", in="query", description="Bulan rencana aksi (1-12). Tanpa parameter: semua bulan", @OA\Schema(type="integer")),
 *
 *     @OA\Response(response=200, description="OK"),
 *     @OA\Response(response=403, description="Bukan pemilik, pejabat penilai, pimpinan, atau admin"),
 *     @OA\Response(response=404, description="Tidak ditemukan")
 * )
 *
 * @OA\Put(path="/kinerja/skp/{skp}", security={{"bearerAuth":{}}}, tags={"Kinerja - SKP"},
 *     summary="Ubah periode SKP. SKP yang sudah sesuai e-Kinerja kembali ke draf.",
 *
 *     @OA\Parameter(name="skp", in="path", required=true, @OA\Schema(type="string", format="uuid")),
 *
 *     @OA\RequestBody(required=true, @OA\JsonContent(required={"periode_mulai","periode_selesai"},
 *
 *         @OA\Property(property="periode_mulai", type="string", format="date"),
 *         @OA\Property(property="periode_selesai", type="string", format="date")
 *     )),
 *
 *     @OA\Response(response=200, description="OK"),
 *     @OA\Response(response=422, description="Validasi gagal")
 * )
 *
 * @OA\Put(path="/kinerja/skp/{skp}/ekspektasi-perilaku", security={{"bearerAuth":{}}}, tags={"Kinerja - SKP"},
 *     summary="Simpan ekspektasi khusus pimpinan per aspek BerAKHLAK. Nilai null/kosong menghapus aspek itu.",
 *
 *     @OA\Parameter(name="skp", in="path", required=true, @OA\Schema(type="string", format="uuid")),
 *
 *     @OA\RequestBody(required=true, @OA\JsonContent(required={"ekspektasi"},
 *
 *         @OA\Property(property="ekspektasi", type="object", example={"kolaboratif": "Aktif berkoordinasi lintas bidang", "loyal": null})
 *     )),
 *
 *     @OA\Response(response=200, description="OK")
 * )
 *
 * @OA\Post(path="/kinerja/skp/{skp}/versi-baru", security={{"bearerAuth":{}}}, tags={"Kinerja - SKP"},
 *     summary="Buat SKP versi baru (mutasi/perubahan jabatan): RHK disalin, versi lama dinonaktifkan",
 *
 *     @OA\Parameter(name="skp", in="path", required=true, @OA\Schema(type="string", format="uuid")),
 *
 *     @OA\Response(response=201, description="Dibuat")
 * )
 *
 * @OA\Post(path="/kinerja/skp/{skp}/periksa", security={{"bearerAuth":{}}}, tags={"Kinerja - SKP"},
 *     summary="Pejabat penilai menandai SKP sesuai e-Kinerja atau mengembalikannya ke draf",
 *
 *     @OA\Parameter(name="skp", in="path", required=true, @OA\Schema(type="string", format="uuid")),
 *
 *     @OA\RequestBody(required=true, @OA\JsonContent(required={"hasil"},
 *
 *         @OA\Property(property="hasil", type="string", enum={"sesuai","draf"}),
 *         @OA\Property(property="catatan", type="string", description="Wajib bila hasil = draf")
 *     )),
 *
 *     @OA\Response(response=200, description="OK"),
 *     @OA\Response(response=403, description="Bukan pejabat penilai SKP ini"),
 *     @OA\Response(response=422, description="Catatan kosong / SKP belum punya RHK")
 * )
 *
 * @OA\Get(path="/kinerja/skp-bawahan", security={{"bearerAuth":{}}}, tags={"Kinerja - SKP"},
 *     summary="Bawahan ASN langsung beserta SKP aktif dan statusnya",
 *
 *     @OA\Parameter(name="tahun", in="query", @OA\Schema(type="integer", example=2027)),
 *
 *     @OA\Response(response=200, description="OK"),
 *     @OA\Response(response=403, description="Tidak punya bawahan ASN")
 * )
 */
class SkpController extends ApiKinerjaController
{
    public function __construct(
        private readonly SkpService $skpService,
        private readonly RencanaAksiService $rencanaAksiService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Skp::class);

        return $this->respon(
            Skp::query()
                ->where('pegawai_id', $request->user()->id)
                ->with('pejabatPenilai:id,nama')
                ->withCount('rhk')
                ->orderByDesc('tahun')
                ->orderByDesc('versi')
                ->get(),
        );
    }

    public function store(StoreSkpRequest $request): JsonResponse
    {
        $this->authorize('create', Skp::class);

        $skp = $this->skpService->buat($request->user(), $request->validated());

        return $this->respon($this->detail($skp), 'SKP dibuat', 201);
    }

    public function show(Request $request, Skp $skp): JsonResponse
    {
        $this->authorize('view', $skp);

        $bulan = $request->filled('bulan') ? min(max($request->integer('bulan'), 1), 12) : null;

        return $this->respon($this->detail($skp, $bulan) + [
            'hak_akses' => [
                'ubah' => $request->user()->can('update', $skp),
                'kelola_rencana_aksi' => $request->user()->can('kelolaRencanaAksi', $skp),
                'periksa' => $request->user()->can('periksa', $skp),
            ],
        ]);
    }

    public function update(UpdateSkpRequest $request, Skp $skp): JsonResponse
    {
        $this->authorize('update', $skp);

        return $this->respon($this->detail($this->skpService->perbarui($skp, $request->validated())), 'SKP diperbarui');
    }

    public function simpanEkspektasi(SimpanEkspektasiPerilakuRequest $request, Skp $skp): JsonResponse
    {
        $this->authorize('update', $skp);

        $this->skpService->simpanEkspektasiPerilaku($skp, $request->validated('ekspektasi'));

        return $this->respon($skp->ekspektasiPerilaku()->get(), 'Ekspektasi perilaku disimpan');
    }

    public function versiBaru(Skp $skp): JsonResponse
    {
        $this->authorize('buatVersiBaru', $skp);

        return $this->respon($this->detail($this->skpService->buatVersiBaru($skp)), 'SKP versi baru dibuat', 201);
    }

    public function periksa(PeriksaSkpRequest $request, Skp $skp): JsonResponse
    {
        $this->authorize('periksa', $skp);

        $skp = $request->validated('hasil') === PeriksaSkpRequest::HASIL_SESUAI
            ? $this->skpService->tandaiSesuaiEkinerja($skp, $request->user())
            : $this->skpService->kembalikanKeDraf($skp, $request->validated('catatan'), $request->user());

        return $this->respon($skp->refresh(), 'Hasil pemeriksaan disimpan');
    }

    public function bawahan(Request $request): JsonResponse
    {
        $this->authorize('lihatSkpBawahan', Skp::class);

        $tahun = $request->integer('tahun', now()->year);
        $bawahan = $request->user()->bawahanAsnLangsung()->with('profile.jabatan:id,nama')->orderBy('nama')->get(['id', 'nama']);
        $skpPerPegawai = Skp::query()
            ->whereIn('pegawai_id', $bawahan->pluck('id'))
            ->where('tahun', $tahun)
            ->aktif()
            ->withCount('rhk')
            ->get()
            ->keyBy('pegawai_id');

        return $this->respon($bawahan->map(fn ($pegawai): array => [
            'pegawai' => ['id' => $pegawai->id, 'nama' => $pegawai->nama, 'jabatan' => $pegawai->profile?->jabatan?->nama],
            'skp' => $skpPerPegawai->get($pegawai->id),
        ])->values());
    }

    /**
     * @return array<string, mixed>
     */
    private function detail(Skp $skp, ?int $bulan = null): array
    {
        $skp->load([
            'pegawai:id,nama',
            'pejabatPenilai:id,nama',
            'ekspektasiPerilaku',
            'rhk.indikator',
            'rhk.rencanaAksi' => fn ($query) => $bulan ? $query->where('bulan', $bulan) : $query,
        ]);

        return $skp->toArray() + [
            'rencana_aksi_bisa_diubah' => $bulan ? $this->rencanaAksiService->bisaDiubah($skp, $bulan) : null,
        ];
    }
}
