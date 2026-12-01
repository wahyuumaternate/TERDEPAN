<?php

namespace Modules\Penugasan\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Penugasan\Models\Rhk;
use Modules\Penugasan\Models\Skp;

/**
 * @extends Factory<Rhk>
 */
class RhkFactory extends Factory
{
    protected $model = Rhk::class;

    public function definition(): array
    {
        return [
            'skp_id' => Skp::factory(),
            'urutan' => 1,
            'jenis' => Rhk::JENIS_UTAMA,
            'teks_rhk' => 'Tersusunnya '.fake()->sentence(6),
            'rhk_atasan_diintervensi' => null,
        ];
    }

    public function tambahan(): static
    {
        return $this->state(fn (array $attributes): array => ['jenis' => Rhk::JENIS_TAMBAHAN]);
    }
}
