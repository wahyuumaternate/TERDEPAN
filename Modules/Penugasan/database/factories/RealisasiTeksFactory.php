<?php

namespace Modules\Penugasan\Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Penugasan\Models\RealisasiTeks;
use Modules\Penugasan\Models\RencanaAksi;

/**
 * @extends Factory<RealisasiTeks>
 */
class RealisasiTeksFactory extends Factory
{
    protected $model = RealisasiTeks::class;

    public function definition(): array
    {
        return [
            'rencana_aksi_id' => RencanaAksi::factory(),
            'teks_realisasi' => fake()->sentence(10),
            'diubah_oleh' => User::factory(),
        ];
    }
}
