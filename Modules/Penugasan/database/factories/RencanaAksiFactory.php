<?php

namespace Modules\Penugasan\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Penugasan\Models\RencanaAksi;
use Modules\Penugasan\Models\Rhk;

/**
 * @extends Factory<RencanaAksi>
 */
class RencanaAksiFactory extends Factory
{
    protected $model = RencanaAksi::class;

    public function definition(): array
    {
        return [
            'rhk_id' => Rhk::factory(),
            'tahun' => 2027,
            'bulan' => 1,
            'uraian' => 'Menyusun '.fake()->words(4, true),
            'target_kuantitas' => null,
            'satuan' => null,
        ];
    }

    public function untukBulan(int $tahun, int $bulan): static
    {
        return $this->state(fn (array $attributes): array => ['tahun' => $tahun, 'bulan' => $bulan]);
    }

    public function bertarget(float $target, string $satuan): static
    {
        return $this->state(fn (array $attributes): array => [
            'target_kuantitas' => $target,
            'satuan' => $satuan,
        ]);
    }
}
