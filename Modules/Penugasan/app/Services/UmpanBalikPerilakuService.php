<?php

namespace Modules\Penugasan\Services;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Penugasan\Enums\AspekBerakhlak;
use Modules\Penugasan\Models\Skp;
use Modules\Penugasan\Models\UmpanBalikPerilaku;

/**
 * Umpan balik perilaku bulanan (PRD E5). Sistem sengaja tidak menghasilkan rekomendasi
 * rating perilaku (FR-5.2): rating sepenuhnya pilihan pejabat penilai.
 */
class UmpanBalikPerilakuService
{
    public function __construct(private readonly PenilaianPeriodikService $penilaian) {}

    /**
     * Umpan balik pegawai untuk satu bulan; model baru (belum tersimpan) bila belum pernah diisi.
     */
    public function untuk(User $pegawai, int $tahun, int $bulan): UmpanBalikPerilaku
    {
        return UmpanBalikPerilaku::query()
            ->with(['aspek', 'penilai:id,nama'])
            ->firstOrNew(['pegawai_id' => $pegawai->id, 'tahun' => $tahun, 'bulan' => $bulan]);
    }

    /**
     * Ekspektasi khusus pimpinan per aspek dari SKP aktif pegawai pada tahun itu (FR-5.4).
     *
     * @return Collection<string, string> key = nilai AspekBerakhlak
     */
    public function ekspektasiDariSkp(User $pegawai, int $tahun): Collection
    {
        $skp = Skp::query()
            ->where('pegawai_id', $pegawai->id)
            ->where('tahun', $tahun)
            ->aktif()
            ->with('ekspektasiPerilaku')
            ->first();

        return ($skp?->ekspektasiPerilaku ?? collect())
            ->mapWithKeys(fn ($item): array => [$item->aspek->value => $item->ekspektasi]);
    }

    /**
     * Simpan seluruh isi formulir: aspek yang tidak dikirim atau kosong dihapus.
     *
     * @param  array{rating_perilaku?: ?string, aspek?: array<string, ?string>}  $data
     */
    public function simpan(User $pegawai, int $tahun, int $bulan, array $data, User $penilai): UmpanBalikPerilaku
    {
        $umpanBalik = DB::transaction(function () use ($pegawai, $tahun, $bulan, $data, $penilai): UmpanBalikPerilaku {
            $umpanBalik = UmpanBalikPerilaku::query()->updateOrCreate(
                ['pegawai_id' => $pegawai->id, 'tahun' => $tahun, 'bulan' => $bulan],
                ['penilai_id' => $penilai->id, 'rating_perilaku' => $data['rating_perilaku'] ?? null],
            );

            $isian = collect($data['aspek'] ?? [])
                ->map(fn (?string $teks): string => trim((string) $teks))
                ->filter(fn (string $teks): bool => $teks !== '');

            $umpanBalik->aspek()->whereNotIn('aspek', $isian->keys()->all())->delete();

            foreach ($isian as $aspek => $teks) {
                $umpanBalik->aspek()->updateOrCreate(['aspek' => $aspek], ['umpan_balik' => $teks]);
            }

            $umpanBalik->touch();

            $this->penilaian->sinkronkanRatingPerilaku($pegawai, $tahun, $bulan, $umpanBalik->rating_perilaku, $penilai);

            return $umpanBalik;
        });

        return $umpanBalik->load(['aspek', 'penilai:id,nama']);
    }

    /**
     * Bentuk data bersama untuk tampilan web dan API: tujuh aspek berurutan beserta
     * ekspektasi SKP dan isian umpan baliknya.
     *
     * @return array<string, mixed>
     */
    public function susun(User $pegawai, int $tahun, int $bulan): array
    {
        $umpanBalik = $this->untuk($pegawai, $tahun, $bulan);
        $ekspektasi = $this->ekspektasiDariSkp($pegawai, $tahun);
        $isian = $umpanBalik->aspek->mapWithKeys(fn ($item): array => [$item->aspek->value => $item->umpan_balik]);

        return [
            'pegawai' => ['id' => $pegawai->id, 'nama' => $pegawai->nama],
            'tahun' => $tahun,
            'bulan' => $bulan,
            'periode_label' => CarbonImmutable::create($tahun, $bulan, 1)->locale('id')->translatedFormat('F Y'),
            'tersimpan' => $umpanBalik->exists,
            'rating_perilaku' => $umpanBalik->rating_perilaku?->value,
            'rating_perilaku_label' => $umpanBalik->rating_perilaku?->label(),
            'penilai' => $umpanBalik->penilai ? ['id' => $umpanBalik->penilai->id, 'nama' => $umpanBalik->penilai->nama] : null,
            'diperbarui_at' => $umpanBalik->updated_at?->toIso8601String(),
            'aspek' => collect(AspekBerakhlak::cases())->map(fn (AspekBerakhlak $aspek): array => [
                'aspek' => $aspek->value,
                'label' => $aspek->label(),
                'ekspektasi' => $ekspektasi->get($aspek->value),
                'umpan_balik' => $isian->get($aspek->value),
            ])->all(),
        ];
    }
}
