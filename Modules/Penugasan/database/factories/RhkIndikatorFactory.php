<?php

namespace Modules\Penugasan\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Penugasan\Models\Rhk;
use Modules\Penugasan\Models\RhkIndikator;

/**
 * @extends Factory<RhkIndikator>
 */
class RhkIndikatorFactory extends Factory
{
    protected $model = RhkIndikator::class;

    public function definition(): array
    {
        return [
            'rhk_id' => Rhk::factory(),
            'aspek' => RhkIndikator::ASPEK_KUANTITAS,
            'teks_indikator' => 'Jumlah '.fake()->words(3, true),
            'target' => fake()->numberBetween(1, 12).' dokumen',
        ];
    }
}
