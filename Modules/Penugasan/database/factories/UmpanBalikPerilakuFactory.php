<?php

namespace Modules\Penugasan\Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Penugasan\Enums\RatingEkspektasi;
use Modules\Penugasan\Models\UmpanBalikPerilaku;

/**
 * @extends Factory<UmpanBalikPerilaku>
 */
class UmpanBalikPerilakuFactory extends Factory
{
    protected $model = UmpanBalikPerilaku::class;

    public function definition(): array
    {
        return [
            'pegawai_id' => User::factory(),
            'penilai_id' => User::factory(),
            'tahun' => (int) now()->year,
            'bulan' => (int) now()->month,
            'rating_perilaku' => RatingEkspektasi::Sesuai,
        ];
    }

    public function untukPeriode(int $tahun, int $bulan): static
    {
        return $this->state(fn (array $attributes): array => ['tahun' => $tahun, 'bulan' => $bulan]);
    }

    public function diBawahEkspektasi(): static
    {
        return $this->state(fn (array $attributes): array => ['rating_perilaku' => RatingEkspektasi::DiBawah]);
    }

    public function sesuaiEkspektasi(): static
    {
        return $this->state(fn (array $attributes): array => ['rating_perilaku' => RatingEkspektasi::Sesuai]);
    }

    public function diAtasEkspektasi(): static
    {
        return $this->state(fn (array $attributes): array => ['rating_perilaku' => RatingEkspektasi::DiAtas]);
    }

    public function belumDiberiRating(): static
    {
        return $this->state(fn (array $attributes): array => ['rating_perilaku' => null]);
    }
}
