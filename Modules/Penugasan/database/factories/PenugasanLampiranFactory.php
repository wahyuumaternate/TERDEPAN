<?php

namespace Modules\Penugasan\Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Penugasan\Models\Penugasan;
use Modules\Penugasan\Models\PenugasanLampiran;
use Modules\TerminalData\Models\TdFile;

/**
 * @extends Factory<PenugasanLampiran>
 */
class PenugasanLampiranFactory extends Factory
{
    protected $model = PenugasanLampiran::class;

    public function definition(): array
    {
        return [
            'penugasan_id' => Penugasan::factory(),
            'jenis' => PenugasanLampiran::JENIS_LINK,
            'url' => fake()->url(),
            'judul' => ucfirst(fake()->words(3, true)),
            'created_by' => User::factory(),
        ];
    }

    public function berkas(TdFile $file): static
    {
        return $this->state(fn (array $attributes) => [
            'jenis' => PenugasanLampiran::JENIS_BERKAS,
            'td_file_id' => $file->id,
            'url' => null,
            'judul' => $file->original_name,
        ]);
    }
}
