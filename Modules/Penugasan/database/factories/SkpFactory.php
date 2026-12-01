<?php

namespace Modules\Penugasan\Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Penugasan\Models\Skp;

/**
 * @extends Factory<Skp>
 */
class SkpFactory extends Factory
{
    protected $model = Skp::class;

    public function definition(): array
    {
        return [
            'pegawai_id' => User::factory(),
            'pejabat_penilai_id' => User::factory(),
            'tahun' => 2027,
            'versi' => 1,
            'is_aktif' => true,
            'periode_mulai' => '2027-01-01',
            'periode_selesai' => '2027-12-31',
            'status' => Skp::STATUS_DRAF,
        ];
    }

    /**
     * SKP milik pegawai, dengan pejabat penilai = atasan langsungnya.
     */
    public function milik(User $pegawai): static
    {
        return $this->state(fn (array $attributes): array => [
            'pegawai_id' => $pegawai->id,
            'pejabat_penilai_id' => $pegawai->pejabatPenilai()?->id ?? $attributes['pejabat_penilai_id'],
        ]);
    }

    public function untukTahun(int $tahun): static
    {
        return $this->state(fn (array $attributes): array => [
            'tahun' => $tahun,
            'periode_mulai' => "{$tahun}-01-01",
            'periode_selesai' => "{$tahun}-12-31",
        ]);
    }

    public function sesuaiEkinerja(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => Skp::STATUS_SESUAI_EKINERJA,
            'diperiksa_oleh' => $attributes['pejabat_penilai_id'],
            'diperiksa_at' => now(),
        ]);
    }

    public function nonaktif(): static
    {
        return $this->state(fn (array $attributes): array => ['is_aktif' => false]);
    }
}
