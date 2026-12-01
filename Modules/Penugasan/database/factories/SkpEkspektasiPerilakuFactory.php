<?php

namespace Modules\Penugasan\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Penugasan\Enums\AspekBerakhlak;
use Modules\Penugasan\Models\Skp;
use Modules\Penugasan\Models\SkpEkspektasiPerilaku;

/**
 * @extends Factory<SkpEkspektasiPerilaku>
 */
class SkpEkspektasiPerilakuFactory extends Factory
{
    protected $model = SkpEkspektasiPerilaku::class;

    public function definition(): array
    {
        return [
            'skp_id' => Skp::factory(),
            'aspek' => AspekBerakhlak::Kolaboratif,
            'ekspektasi' => fake()->sentence(8),
        ];
    }
}
