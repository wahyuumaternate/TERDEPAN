<?php

namespace Modules\Penugasan\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Penugasan\Models\PenilaianPeriodik;
use Modules\Penugasan\Models\Rhk;
use Modules\Penugasan\Models\UmpanBalikRhk;

/**
 * @extends Factory<UmpanBalikRhk>
 */
class UmpanBalikRhkFactory extends Factory
{
    protected $model = UmpanBalikRhk::class;

    public function definition(): array
    {
        return [
            'penilaian_periodik_id' => PenilaianPeriodik::factory(),
            'rhk_id' => Rhk::factory(),
            'umpan_balik' => fake()->sentence(),
        ];
    }
}
