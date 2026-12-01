<?php

namespace Modules\Penugasan\Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Penugasan\Enums\Predikat;
use Modules\Penugasan\Enums\RatingEkspektasi;
use Modules\Penugasan\Models\PenilaianPeriodik;

/**
 * @extends Factory<PenilaianPeriodik>
 */
class PenilaianPeriodikFactory extends Factory
{
    protected $model = PenilaianPeriodik::class;

    public function definition(): array
    {
        return [
            'pegawai_id' => User::factory(),
            'penilai_id' => User::factory(),
            'tahun' => 2027,
            'bulan' => 1,
            'jumlah_tugas' => 4,
            'jumlah_tepat_waktu' => 4,
            'jumlah_terverifikasi' => 4,
            'jumlah_kuantitas_tercapai' => 4,
            'jumlah_kualitas_sesuai' => 4,
            'persentase_tepat_waktu' => 100,
            'rekomendasi_rating_hasil_kerja' => RatingEkspektasi::Sesuai,
            'rekomendasi_sementara' => false,
            'status' => PenilaianPeriodik::STATUS_BERJALAN,
            'rekap_dihitung_at' => now(),
            'is_uji_coba' => true,
        ];
    }

    public function untukPeriode(int $tahun, int $bulan): static
    {
        return $this->state(fn (array $attributes): array => ['tahun' => $tahun, 'bulan' => $bulan]);
    }

    public function ditetapkan(
        RatingEkspektasi $hasilKerja = RatingEkspektasi::Sesuai,
        RatingEkspektasi $perilaku = RatingEkspektasi::Sesuai,
    ): static {
        return $this->state(fn (array $attributes): array => [
            'status' => PenilaianPeriodik::STATUS_DITETAPKAN,
            'rating_hasil_kerja' => $hasilKerja,
            'rating_perilaku' => $perilaku,
            'predikat' => Predikat::dariKuadran($hasilKerja, $perilaku),
            'rekomendasi_saat_penetapan' => $attributes['rekomendasi_rating_hasil_kerja'] ?? null,
            'ditetapkan_at' => now(),
        ]);
    }

    public function dikunci(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => PenilaianPeriodik::STATUS_DIKUNCI,
            'dikunci_at' => now(),
        ]);
    }
}
