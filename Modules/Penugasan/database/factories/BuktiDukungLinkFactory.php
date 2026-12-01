<?php

namespace Modules\Penugasan\Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Modules\Penugasan\Models\BuktiDukungLink;

/**
 * @extends Factory<BuktiDukungLink>
 */
class BuktiDukungLinkFactory extends Factory
{
    protected $model = BuktiDukungLink::class;

    public function definition(): array
    {
        return [
            'rhk_id' => null,
            'pegawai_id' => User::factory(),
            'tahun' => 2027,
            'bulan' => 1,
            'token' => Str::random(48),
            'dibuat_oleh' => fn (array $attributes) => $attributes['pegawai_id'],
        ];
    }

    public function dicabut(): static
    {
        return $this->state(fn (array $attributes): array => ['dicabut_at' => now()]);
    }
}
