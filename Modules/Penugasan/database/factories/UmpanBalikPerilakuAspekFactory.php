<?php

namespace Modules\Penugasan\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Penugasan\Enums\AspekBerakhlak;
use Modules\Penugasan\Models\UmpanBalikPerilaku;
use Modules\Penugasan\Models\UmpanBalikPerilakuAspek;

/**
 * @extends Factory<UmpanBalikPerilakuAspek>
 */
class UmpanBalikPerilakuAspekFactory extends Factory
{
    protected $model = UmpanBalikPerilakuAspek::class;

    public function definition(): array
    {
        return [
            'umpan_balik_perilaku_id' => UmpanBalikPerilaku::factory(),
            'aspek' => fake()->randomElement(AspekBerakhlak::cases()),
            'umpan_balik' => fake()->sentence(),
        ];
    }
}
